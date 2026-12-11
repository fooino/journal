<?php

namespace App\Domain\Data;

use Carbon\CarbonImmutable;

/**
 * Typed filter for performance reports. Dates are UTC boundaries.
 */
final readonly class ReportFilter
{
    public function __construct(
        public int|null $accountId = null,
        public int|null $symbolId = null,
        public int|null $tagId = null,
        public CarbonImmutable|null $fromUtc = null,
        public CarbonImmutable|null $toUtc = null,
        public string $timezone = 'UTC',
    ) {}
}
