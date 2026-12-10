<?php

declare(strict_types=1);

use App\Actions\Trades\CreateTradeAction;
use App\Domain\Data\TradeData;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeStatus;
use App\Livewire\Trades\Form;
use App\Livewire\Trades\Show;
use App\Models\Account;
use App\Models\Emotion;
use App\Models\Symbol;
use App\Models\Tag;
use App\Models\Trade;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function tradeFormContext(): array
{
    return [
        'account' => Account::factory()->create(['balance' => '10000']),
        'symbol' => Symbol::factory()->gold()->create(),
    ];
}

test('the trades index and create pages render', function (): void {
    $user = User::factory()->create();
    $account = Account::factory()->create();
    $symbol = Symbol::factory()->gold()->create();

    $this->actingAs($user)->get('/trades')->assertOk()->assertSee('Trades');
    $this->actingAs($user)->get('/trades/create')->assertOk()->assertSee('New trade')->assertSee('Risk preview');

    $trade = Trade::factory()->create([
        'account_id' => $account->id,
        'symbol_id' => $symbol->id,
    ]);

    $this->actingAs($user)->get('/trades/'.$trade->id)->assertOk()->assertSee($symbol->name);
    $this->actingAs($user)->get('/trades/'.$trade->id.'/edit')->assertOk()->assertSee('Edit trade');
});

test('the form journals an open trade with a live risk calculation', function (): void {
    ['account' => $account, 'symbol' => $symbol] = tradeFormContext();

    Livewire::test(Form::class)
        ->set('account_id', $account->id)
        ->set('symbol_id', $symbol->id)
        ->set('direction', 'buy')
        ->set('order_type', 'market')
        ->set('status', 'open')
        ->set('opened_at_local', '2026-11-29T14:07')
        ->set('entry_price', '4020')
        ->set('initial_stop_loss', '4010')
        ->set('initial_take_profit', '4040')
        ->set('lot_size', '0.05')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $trade = Trade::query()->firstOrFail();

    expect($trade->entry_price->value())->toBe('4020')
        ->and($trade->risk_amount?->value())->toBe('50')
        ->and($trade->risk_percent?->value())->toBe('0.5')
        ->and($trade->opened_at?->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:37:00');
});

test('the form journals a closed backfill with its first exit', function (): void {
    ['account' => $account, 'symbol' => $symbol] = tradeFormContext();

    Livewire::test(Form::class)
        ->set('account_id', $account->id)
        ->set('symbol_id', $symbol->id)
        ->set('status', 'closed')
        ->set('opened_at_local', '2026-11-29T14:07')
        ->set('entry_price', '4020')
        ->set('initial_stop_loss', '4010')
        ->set('initial_take_profit', '4040')
        ->set('lot_size', '0.05')
        ->set('exit_at_local', '2026-11-29T15:07')
        ->set('exit_price', '4040')
        ->set('exit_lots', '0.05')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $trade = Trade::query()->firstOrFail();

    expect($trade->isClosed())->toBeTrue()
        ->and($trade->net_pnl?->value())->toBe('100')
        ->and($trade->r_multiple?->value())->toBe('2')
        ->and($trade->exits)->toHaveCount(1);
});

test('the form can create and select tags', function (): void {
    ['account' => $account, 'symbol' => $symbol] = tradeFormContext();

    Livewire::test(Form::class)
        ->set('account_id', $account->id)
        ->set('symbol_id', $symbol->id)
        ->set('entry_price', '4020')
        ->set('initial_stop_loss', '4010')
        ->set('lot_size', '0.05')
        ->set('tag_search', 'Early entry')
        ->call('addTagFromSearch')
        ->assertSet('tag_search', '')
        ->call('save')
        ->assertHasNoErrors();

    expect(Tag::query()->where('name', 'Early entry')->exists())->toBeTrue()
        ->and(Trade::query()->firstOrFail()->tags)->toHaveCount(1);
});

test('the trade page records a partial exit and a stop move', function (): void {
    ['account' => $account, 'symbol' => $symbol] = tradeFormContext();

    $trade = app(CreateTradeAction::class)->execute(
        data: new TradeData(
            accountId: $account->id,
            symbolId: $symbol->id,
            direction: Direction::Buy,
            orderType: OrderType::Market,
            status: TradeStatus::Open,
            openedAt: CarbonImmutable::parse('2026-11-29 10:37:00', 'UTC'),
            entryPrice: Decimal::from('4020'),
            initialStopLoss: Decimal::from('4010'),
            initialTakeProfit: Decimal::from('4040'),
            lotSize: Decimal::from('0.05'),
            conversionRate: Decimal::from('1'),
            commission: Decimal::from('0'),
            swap: Decimal::from('0'),
            maePrice: null,
            mfePrice: null,
            notes: null,
            tagIds: [],
        ),
    );

    Livewire::test(Show::class, ['trade' => $trade])
        ->call('openAction', 'reduce')
        ->set('exit_price', '4030')
        ->set('exit_lots', '0.02')
        ->set('exit_at_local', '2026-11-29T15:00')
        ->call('recordExit')
        ->assertHasNoErrors();

    Livewire::test(Show::class, ['trade' => $trade])
        ->call('openAction', 'stop')
        ->set('level_price', '4020')
        ->set('level_at_local', '2026-11-29T15:10')
        ->call('moveStop')
        ->assertHasNoErrors();

    $trade = $trade->fresh();

    expect($trade->exits)->toHaveCount(1)
        ->and($trade->current_stop_loss?->value())->toBe('4020')
        ->and($trade->became_risk_free_at)->not->toBeNull();
});

test('the trade form stores before and after emotions', function (): void {
    ['account' => $account, 'symbol' => $symbol] = tradeFormContext();
    $before = Emotion::query()->create(['name' => 'fomo']);
    $after = Emotion::query()->create(['name' => 'relieved']);

    Livewire::test(Form::class)
        ->set('account_id', $account->id)
        ->set('symbol_id', $symbol->id)
        ->set('entry_price', '4020')
        ->set('initial_stop_loss', '4010')
        ->set('lot_size', '0.05')
        ->set('emotion_ids_before', [$before->id])
        ->set('emotion_ids_after', [$after->id])
        ->call('save')
        ->assertHasNoErrors();

    $trade = Trade::query()->firstOrFail()->load('emotions');

    expect($trade->emotionsBefore)->toHaveCount(1)
        ->and($trade->emotionsAfter)->toHaveCount(1);
});
