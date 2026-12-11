<?php

declare(strict_types=1);

namespace App\Services\News;

use App\Domain\Contracts\EconomicCalendarProvider;
use App\Domain\Data\EconomicEventData;
use App\Domain\Exceptions\EconomicCalendarUnavailableException;
use Carbon\CarbonImmutable;

final readonly class EconomicCalendarManager
{
    /**
     * Resolve the configured calendar driver.
     */
    public function driver(?string $name = null): EconomicCalendarProvider
    {
        $name ??= (string) config('news.driver');

        return match ($name) {
            'forexfactory' => app(ForexFactoryEconomicCalendarProvider::class),
            'finnhub'      => app(FinnhubEconomicCalendarProvider::class),
            default        => throw new EconomicCalendarUnavailableException(message: sprintf('Unknown economic calendar driver [%s].', $name)),
        };
    }

    /**
     * Fetch high-impact events from the active driver.
     *
     * @return list<EconomicEventData>
     */
    public function fetch(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->driver()->fetch(from: $from, to: $to);
    }
}
