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
        public ?string $standardDeviationR,
        public ?string $sortinoRatio,
        public ?string $sharpeRatio,
        public ?string $averageUpdrawPercent,
        public ?string $averageDrawdownPercent,
        public array $rrrBuckets,
    ) {}
}
