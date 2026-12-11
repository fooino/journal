<?php

namespace App\Domain\Data;

/**
 * Headline performance statistics for a filtered set of closed trades.
 */
final readonly class PerformanceSummary
{
    public function __construct(
        public int $totalTrades,
        public int $wins,
        public int $losses,
        public int $breakevens,
        public string $netPnl,
        public string $grossProfit,
        public string $grossLoss,
        public ?string $profitFactor,
        public string $winRate,
        public ?string $avgR,
        public string $expectancy,
        public ?string $avgWin,
        public ?string $avgLoss,
        public ?string $payoffRatio,
        public string $startingBalance,
        public string $endingBalance,
        public string $maxDrawdown,
        public string $maxDrawdownPercent,
        public int $maxWinStreak,
        public int $maxLossStreak,
        public int $currentStreak,
        public ?string $avgMaeR,
        public ?string $avgMfeR,
        public ?string $avgPlannedRr,
        public ?int $avgHoldSeconds,
        public int $movedStopCount,
        public int $riskFreeCount,
        public int $partialExitCount,
        public string $currency = 'USD',
    ) {}
}
