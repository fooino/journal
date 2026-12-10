<?php

declare(strict_types=1);

namespace App\Domain\Data;

use Carbon\CarbonImmutable;

/**
 * Current period versus the immediately preceding baseline period.
 */
final readonly class BaselineComparison
{
    /**
     * @param  list<MetricDelta>  $metrics
     */
    public function __construct(
        public PerformanceSummary $current,
        public PerformanceSummary $baseline,
        public CarbonImmutable $currentFrom,
        public CarbonImmutable $currentTo,
        public CarbonImmutable $baselineFrom,
        public CarbonImmutable $baselineTo,
        public int $baselineDays,
        public array $metrics,
        public bool $lowSample,
    ) {}
}
