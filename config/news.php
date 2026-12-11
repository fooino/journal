<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Economic calendar driver
    |--------------------------------------------------------------------------
    |
    | finnhub requires a plan with economic-calendar access. forexfactory is a
    | free weekly JSON feed and is the default local driver.
    |
    */

    'driver' => env('ECONOMIC_CALENDAR_DRIVER', 'forexfactory'),

    'sync_ttl_minutes' => (int) env('ECONOMIC_CALENDAR_SYNC_MINUTES', 30),

    'drivers' => [
        'finnhub' => [
            'base_url' => 'https://finnhub.io/api/v1',
            'key'      => env('FINNHUB_API_KEY'),
        ],
        'forexfactory' => [
            'url' => env(
                'ECONOMIC_CALENDAR_FF_URL',
                'https://nfs.faireconomy.media/ff_calendar_thisweek.json',
            ),
        ],
    ],
];
