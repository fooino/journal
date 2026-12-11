<?php

use App\Actions\Trades\CreateTradeAction;
use App\Actions\Trades\MoveStopLossAction;
use App\Actions\Trades\RecordTradeExitAction;
use App\Actions\Trades\UpdateTradeAction;
use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Exceptions\InvalidTradePlanException;
use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Emotion;
use App\Models\Symbol;
use App\Models\Tag;
use Carbon\CarbonImmutable;

function tradeData(Account $account, Symbol $symbol, array $overrides = []): TradeData
{
    return new TradeData(
        accountId: $overrides['accountId'] ?? $account->id,
        symbolId: $overrides['symbolId'] ?? $symbol->id,
        direction: $overrides['direction'] ?? Direction::Buy,
        orderType: $overrides['orderType'] ?? OrderType::Market,
        status: $overrides['status'] ?? TradeStatus::Open,
        openedAt: $overrides['openedAt'] ?? CarbonImmutable::parse('2026-11-29 10:37:00', 'UTC'),
        entryPrice: $overrides['entryPrice'] ?? '4020',
        initialStopLoss: $overrides['initialStopLoss'] ?? '4010',
        initialTakeProfit: array_key_exists('initialTakeProfit', $overrides)
            ? ($overrides['initialTakeProfit'] === null ? null : $overrides['initialTakeProfit'])
            : '4040',
        lotSize: $overrides['lotSize'] ?? '0.05',
        conversionRate: '1',
        commission: $overrides['commission'] ?? '0',
        swap: $overrides['swap'] ?? '0',
        maePrice: null,
        mfePrice: null,
        notes: $overrides['notes'] ?? null,
        tagIds: $overrides['tagIds'] ?? [],
        emotionIdsBefore: $overrides['emotionIdsBefore'] ?? [],
        emotionIdsAfter: $overrides['emotionIdsAfter'] ?? [],
    );
}

it('it stores before and after emotions per trade', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();
    $fomo = Emotion::query()->create(['name' => 'fomo']);
    $relieved = Emotion::query()->create(['name' => 'relieved']);

    $trade = app(CreateTradeAction::class)->execute(
        data: tradeData(account: $account, symbol: $symbol, overrides: [
            'emotionIdsBefore' => [$fomo->id],
            'emotionIdsAfter'  => [$relieved->id],
        ]),
    )->load('emotions');

    expect($trade->emotionsBefore)->toHaveCount(1)
        ->and($trade->emotionsBefore->first()?->name)->toBe('fomo')
        ->and($trade->emotionsAfter)->toHaveCount(1)
        ->and($trade->emotionsAfter->first()?->name)->toBe('relieved');
});

it('it creates an open trade with risk and planned rr', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();
    $tag = Tag::factory()->create(['name' => 'A+ setup']);

    $trade = app(CreateTradeAction::class)->execute(
        data: tradeData(account: $account, symbol: $symbol, overrides: ['tagIds' => [$tag->id]]),
    );

    expect($trade->status)->toBe(TradeStatus::Open)
        ->and(number((string) $trade->risk_amount))->toBe('50')
        ->and(number((string) $trade->risk_percent))->toBe('0.5')
        ->and(number((string) $trade->planned_rr))->toBe('2')
        ->and(number((string) $trade->current_stop_loss))->toBe('4010')
        ->and($trade->tags)->toHaveCount(1)
        ->and(isZero($trade->exited_lots))->toBeTrue();
});

it('it creates a closed trade with one full exit and calculates the result', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();

    $trade = app(CreateTradeAction::class)->execute(
        data: tradeData(account: $account, symbol: $symbol, overrides: ['status' => TradeStatus::Closed]),
        exit: new TradeExitInput(
            exitedAt: CarbonImmutable::parse('2026-11-29 12:07:00', 'UTC'),
            price: '4040',
            lotSize: '0.05',
        ),
    );

    expect($trade->status)->toBe(TradeStatus::Closed)
        ->and(number((string) $trade->gross_pnl))->toBe('100')
        ->and(number((string) $trade->net_pnl))->toBe('100')
        ->and(number((string) $trade->r_multiple))->toBe('2')
        ->and(number((string) $trade->average_exit_price))->toBe('4040')
        ->and($trade->closed_at?->format('Y-m-d H:i:s'))->toBe('2026-11-29 12:07:00');
});

it('it records partial exits and closes the trade on the final lot', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();
    $trade = app(CreateTradeAction::class)->execute(data: tradeData(account: $account, symbol: $symbol));

    $trade = app(RecordTradeExitAction::class)->execute(
        trade: $trade,
        input: new TradeExitInput(
            exitedAt: CarbonImmutable::parse('2026-11-29 12:00:00', 'UTC'),
            price: '4030',
            lotSize: '0.02',
            note: 'TP1',
        ),
    );

    expect($trade->status)->toBe(TradeStatus::Open)
        ->and(number($trade->exited_lots))->toBe('0.02')
        ->and(number((string) $trade->gross_pnl))->toBe('20')
        ->and(number((string) $trade->r_multiple))->toBe('0.4');

    $trade = app(RecordTradeExitAction::class)->execute(
        trade: $trade,
        input: new TradeExitInput(
            exitedAt: CarbonImmutable::parse('2026-11-29 13:00:00', 'UTC'),
            price: '4040',
            lotSize: '0.03',
            note: 'TP2',
        ),
    );

    expect($trade->status)->toBe(TradeStatus::Closed)
        ->and(number($trade->exited_lots))->toBe('0.05')
        ->and(number((string) $trade->gross_pnl))->toBe('80')
        ->and(number((string) $trade->r_multiple))->toBe('1.6')
        ->and(number((string) $trade->average_exit_price))->toBe('4036');
});

it('it marks a stop at entry as risk free', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();
    $trade = app(CreateTradeAction::class)->execute(data: tradeData(account: $account, symbol: $symbol));

    $trade = app(MoveStopLossAction::class)->execute(
        trade: $trade,
        occurredAt: CarbonImmutable::parse('2026-11-29 12:00:00', 'UTC'),
        price: '4020',
        note: 'Risk free',
    );

    expect(number((string) $trade->current_stop_loss))->toBe('4020')
        ->and($trade->became_risk_free_at?->format('Y-m-d H:i:s'))->toBe('2026-11-29 12:00:00')
        ->and($trade->adjustments)->toHaveCount(1);
});

it('it rejects a stop loss on the wrong side of a buy', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();

    app(CreateTradeAction::class)->execute(
        data: tradeData(account: $account, symbol: $symbol, overrides: ['initialStopLoss' => '4030']),
    );
})->throws(InvalidTradePlanException::class);

it('it rejects an exit larger than the remaining position', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();
    $trade = app(CreateTradeAction::class)->execute(data: tradeData(account: $account, symbol: $symbol));

    app(RecordTradeExitAction::class)->execute(
        trade: $trade,
        input: new TradeExitInput(
            exitedAt: CarbonImmutable::parse('2026-11-29 12:00:00', 'UTC'),
            price: '4040',
            lotSize: '0.06',
        ),
    );
})->throws(InvalidTradeException::class);

it('it refuses to shrink the plan below already exited lots', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();
    $trade = app(CreateTradeAction::class)->execute(data: tradeData(account: $account, symbol: $symbol));

    $trade = app(RecordTradeExitAction::class)->execute(
        trade: $trade,
        input: new TradeExitInput(
            exitedAt: CarbonImmutable::parse('2026-11-29 12:00:00', 'UTC'),
            price: '4040',
            lotSize: '0.04',
        ),
    );

    app(UpdateTradeAction::class)->execute(
        trade: $trade,
        data: tradeData(
            account: $account,
            symbol: $symbol,
            overrides: ['lotSize' => '0.03', 'notes' => 'edited'],
        ),
    );
})->throws(InvalidTradeException::class);
