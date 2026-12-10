<?php

declare(strict_types=1);

use App\Http\Middleware\ResolveTimezone;
use App\Support\Timezone\LocalDateTime;
use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;

test('it converts a local datetime input to utc', function (): void {
    app(TimezoneContext::class)->set(timezone: 'Asia/Tehran');
    $converter = app(LocalDateTime::class);

    $utc = $converter->toUtc(value: '2026-11-29T14:07');

    expect($utc->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:37:00')
        ->and($utc->getTimezone()->getName())->toBe('UTC');
});

test('it formats utc values back into local input and display values', function (): void {
    app(TimezoneContext::class)->set(timezone: 'Asia/Tehran');
    $converter = app(LocalDateTime::class);
    $utc = CarbonImmutable::parse('2026-11-29 10:37:00', 'UTC');

    expect($converter->toInput(value: $utc))->toBe('2026-11-29T14:07')
        ->and($converter->toLocal(value: $utc)->format('Y-m-d H:i:s'))->toBe('2026-11-29 14:07:00');
});

test('it accepts a custom browser timezone from the request header', function (): void {
    Route::get('/timezone-probe', fn (): string => app(TimezoneContext::class)->get())
        ->middleware(ResolveTimezone::class);

    $this->withHeader('X-Timezone', 'Europe/Berlin')
        ->get('/timezone-probe')
        ->assertOk()
        ->assertSee('Europe/Berlin');
});

test('it falls back to the configured timezone for an invalid header', function (): void {
    Route::get('/timezone-probe', fn (): string => app(TimezoneContext::class)->get())
        ->middleware(ResolveTimezone::class);

    $this->withHeader('X-Timezone', 'Not/AZone')
        ->get('/timezone-probe')
        ->assertOk()
        ->assertSee((string) config('app.display_timezone'));
});
