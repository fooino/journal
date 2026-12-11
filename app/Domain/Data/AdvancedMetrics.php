<?php

namespace App\Domain\Data;

/**
 * Risk-adjusted and trade-management statistics beyond the basics.
 */
final readonly class AdvancedMetrics
{
    /**
     * @param  list<RrrBucket>  $rrrBuckets
     */
    public function __construct(
        public string|null $standardDeviationR,
        public string|null $sortinoRatio,
        public string|null $sharpeRatio,
        public string|null $averageUpdrawPercent,
        public string|null $averageDrawdownPercent,
        public array $rrrBuckets,
    ) {}
}
