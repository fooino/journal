<?php

declare(strict_types=1);

use App\Models\Trade;
use App\Support\Timezone\TimezoneContext;

test('trade timestamps have gregorian and calendar-aware local accessors', function (): void {
    app(TimezoneContext::class)->set(timezone: 'Asia/Tehran');

    $trade = Trade::factory()->create([
        'opened_at' => '2026-11-29 10:37:00',
        'closed_at' => '2026-11-29 12:07:00',
    ])->fresh();

    expect($trade->opened_at_local)->toBe('2026-11-29 14:07:00')
        ->and($trade->closed_at_local)->toBe('2026-11-29 15:37:00')
        ->and($trade->opened_at_tz)->toBe('1405-09-08 14:07:00')
        ->and($trade->opened_at_iso)->toBe('2026-11-29T10:37:00+00:00');
});

test('timezone is never persisted on the user or trade tables', function (): void {
    expect(Schema::hasColumn('users', 'timezone'))->toBeFalse()
        ->and(Schema::hasColumn('trades', 'timezone'))->toBeFalse();
});
