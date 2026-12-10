<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use Throwable;

final readonly class ForexSessionResolver
{
    /**
     * Session definitions by city local time.
     *
     * @var list<array{label: string, timezone: string, open: int, close: int, color: string}>
     */
    private const array SESSIONS = [
        ['label' => 'Tokyo', 'timezone' => 'Asia/Tokyo', 'open' => 9, 'close' => 18, 'color' => 'rgba(100, 210, 255, 0.065)'],
        ['label' => 'London', 'timezone' => 'Europe/London', 'open' => 8, 'close' => 17, 'color' => 'rgba(255, 107, 0, 0.065)'],
        ['label' => 'New York', 'timezone' => 'America/New_York', 'open' => 8, 'close' => 17, 'color' => 'rgba(48, 209, 88, 0.055)'],
    ];

    /**
     * Build session bands intersecting a UTC range.
     *
     * @return list<array{start: int, end: int, label: string, color: string}>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $bands = [];
        $cursor = $from->subDay()->startOfDay();

        while ($cursor->lessThanOrEqualTo($to->addDay())) {
            foreach (self::SESSIONS as $session) {
                try {
                    $start = CarbonImmutable::create(
                        year: $cursor->year,
                        month: $cursor->month,
                        day: $cursor->day,
                        hour: $session['open'],
                        minute: 0,
                        second: 0,
                        timezone: $session['timezone'],
                    );
                    $end = CarbonImmutable::create(
                        year: $cursor->year,
                        month: $cursor->month,
                        day: $cursor->day,
                        hour: $session['close'],
                        minute: 0,
                        second: 0,
                        timezone: $session['timezone'],
                    );
                } catch (Throwable) {
                    continue;
                }

                if (! $start instanceof CarbonImmutable || ! $end instanceof CarbonImmutable) {
                    continue;
                }

                $start = $start->utc();
                $end = $end->utc();

                if ($end->lessThanOrEqualTo($from) || $start->greaterThanOrEqualTo($to)) {
                    continue;
                }

                $bands[] = [
                    'start' => $start->getTimestampMs(),
                    'end' => $end->getTimestampMs(),
                    'label' => $session['label'],
                    'color' => $session['color'],
                ];
            }

            $cursor = $cursor->addDay();
        }

        return $bands;
    }
}
