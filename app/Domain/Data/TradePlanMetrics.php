<?php

namespace App\Domain\Data;

/**
 * Risk and planned reward-to-risk values derived from a trade plan.
 */
final readonly class TradePlanMetrics
{
    public function __construct(
        public ?RiskResult $risk,
        public ?string $plannedRewardRisk,
    ) {}
}
