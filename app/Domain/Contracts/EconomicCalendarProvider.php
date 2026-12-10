<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

use App\Domain\Data\EconomicEventData;
use Carbon\CarbonImmutable;

interface EconomicCalendarProvider
{
    /**
     * Fetch high-impact events inside a UTC date range.
     *
     * @return list<EconomicEventData>
     */
    public function fetch(CarbonImmutable $from, CarbonImmutable $to): array;
}
