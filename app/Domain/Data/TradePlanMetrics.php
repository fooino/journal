<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Risk and planned reward-to-risk values derived from a trade plan.
 */
final readonly class TradePlanMetrics
{
    public function __construct(
        public ?RiskResult $risk,
        public ?Decimal $plannedRewardRisk,
    ) {}
}
