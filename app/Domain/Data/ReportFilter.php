<?php

declare(strict_types=1);

namespace App\Domain\Data;

use Carbon\CarbonImmutable;

/**
 * Typed filter for performance reports. Dates are UTC boundaries.
 */
final readonly class ReportFilter
{
    public function __construct(
        public ?int $accountId = null,
        public ?int $symbolId = null,
        public ?int $tagId = null,
        public ?CarbonImmutable $fromUtc = null,
        public ?CarbonImmutable $toUtc = null,
        public string $timezone = 'UTC',
    ) {}
}
