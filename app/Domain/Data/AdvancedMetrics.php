<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Risk-adjusted and trade-management statistics beyond the basics.
 */
final readonly class AdvancedMetrics
{
    /**
     * @param  list<RrrBucket>  $rrrBuckets
     */
    public function __construct(
        public ?Decimal $standardDeviationR,
        public ?Decimal $sortinoRatio,
        public ?Decimal $sharpeRatio,
        public ?Decimal $averageUpdrawPercent,
        public ?Decimal $averageDrawdownPercent,
        public array $rrrBuckets,
    ) {}
}
