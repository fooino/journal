<?php

declare(strict_types=1);

use App\Actions\News\SyncEconomicEventsAction;
use App\Domain\Exceptions\EconomicCalendarUnavailableException;
use App\Models\Account;
use App\Models\EconomicEvent;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\User;
use App\Services\News\FinnhubEconomicCalendarProvider;
use App\Services\News\ForexFactoryEconomicCalendarProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function forexFactoryPayload(): array
{
    return [
        [
            'title'    => 'US CPI',
            'country'  => 'USD',
            'date'     => CarbonImmutable::now()->subDay()->setTimezone('America/New_York')->format('Y-m-d\T12:30:00P'),
            'impact'   => 'High',
            'actual'   => '3.1%',
            'forecast' => '3.0%',
            'previous' => '2.9%',
        ],
        [
            'title'   => 'Low impact event',
            'country' => 'EUR',
            'date'    => CarbonImmutable::now()->subDay()->setTimezone('America/New_York')->format('Y-m-d\T09:00:00P'),
            'impact'  => 'Low',
        ],
    ];
}

test('the free forex factory driver keeps only high impact events and normalizes utc', function (): void {
    config(['news.driver' => 'forexfactory']);
    Http::fake([
        'nfs.faireconomy.media/*' => Http::response(forexFactoryPayload()),
    ]);

    $events = app(ForexFactoryEconomicCalendarProvider::class)->fetch(
        from: CarbonImmutable::now()->subDays(7),
        to: CarbonImmutable::now()->addDays(7),
    );

    expect($events)->toHaveCount(1)
        ->and($events[0]->title)->toBe('US CPI')
        ->and($events[0]->currency)->toBe('USD')
        ->and($events[0]->scheduledAt->timezoneName)->toBe('UTC');
});

test('the sync action upserts high impact events idempotently', function (): void {
    config(['news.driver' => 'forexfactory']);
    Cache::flush();
    Http::fake([
        'nfs.faireconomy.media/*' => Http::response(forexFactoryPayload()),
    ]);

    $sync = app(SyncEconomicEventsAction::class);
    $count = $sync->execute(force: true);

    expect($count)->toBe(1)
        ->and(EconomicEvent::query()->count())->toBe(1)
        ->and($sync->lastSyncedAt())->not->toBeNull();

    $second = $sync->execute(force: true);

    expect($second)->toBe(1)
        ->and(EconomicEvent::query()->count())->toBe(1);
});

test('a finnhub key without calendar access produces a clear error', function (): void {
    config([
        'news.driver'              => 'finnhub',
        'news.drivers.finnhub.key' => 'test-key',
    ]);
    Http::fake([
        'finnhub.io/*' => Http::response(['error' => 'forbidden'], 403),
    ]);

    app(FinnhubEconomicCalendarProvider::class)->fetch(
        from: CarbonImmutable::now(),
        to: CarbonImmutable::now()->addDay(),
    );
})->throws(EconomicCalendarUnavailableException::class);

test('the timeline page renders saved high impact events', function (): void {
    $user = User::factory()->create();
    $account = Account::factory()->create();
    $symbol = Symbol::factory()->gold()->create();

    Trade::factory()->closedWin()->create([
        'account_id' => $account->id,
        'symbol_id'  => $symbol->id,
        'opened_at'  => '2026-12-07 08:00:00',
        'closed_at'  => '2026-12-07 10:00:00',
    ]);

    EconomicEvent::query()->create([
        'source'       => 'forexfactory',
        'external_id'  => 'test-event',
        'title'        => 'US Non-Farm Payrolls',
        'currency'     => 'USD',
        'impact'       => 'high',
        'scheduled_at' => '2026-12-07 13:30:00',
        'actual'       => '200K',
        'forecast'     => '180K',
    ]);

    $this->actingAs($user)
        ->get('/analytics/timeline')
        ->assertOk()
        ->assertSee('Market timeline')
        ->assertSee('US Non-Farm Payrolls')
        ->assertSee('XAUUSD');
});
