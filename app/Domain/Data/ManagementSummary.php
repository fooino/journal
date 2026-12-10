<?php

declare(strict_types=1);

namespace App\Domain\Data;

/**
 * Answers the "does my management help?" question with paired outcomes.
 */
final readonly class ManagementSummary
{
    public function __construct(
        public BehaviorComparison $stopMoved,
        public BehaviorComparison $stopNotMoved,
        public BehaviorComparison $riskFree,
        public BehaviorComparison $notRiskFree,
        public BehaviorComparison $partialExits,
        public BehaviorComparison $noPartialExits,
        public int $totalTrades,
    ) {}
}
