<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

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
        public Decimal $netPnl,
        public Decimal $grossProfit,
        public Decimal $grossLoss,
        public ?Decimal $profitFactor,
        public Decimal $winRate,
        public ?Decimal $avgR,
        public Decimal $expectancy,
        public ?Decimal $avgWin,
        public ?Decimal $avgLoss,
        public ?Decimal $payoffRatio,
        public Decimal $startingBalance,
        public Decimal $endingBalance,
        public Decimal $maxDrawdown,
        public Decimal $maxDrawdownPercent,
        public int $maxWinStreak,
        public int $maxLossStreak,
        public int $currentStreak,
        public ?Decimal $avgMaeR,
        public ?Decimal $avgMfeR,
        public ?Decimal $avgPlannedRr,
        public ?int $avgHoldSeconds,
        public int $movedStopCount,
        public int $riskFreeCount,
        public int $partialExitCount,
        public string $currency = 'USD',
    ) {}
}
