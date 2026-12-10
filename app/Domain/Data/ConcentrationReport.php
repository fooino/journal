<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Dependency of net profit on a small number of winning trades.
 */
final readonly class ConcentrationReport
{
    public function __construct(
        public int $totalTrades,
        public Decimal $netPnl,
        public Decimal $netWithoutTop1,
        public Decimal $netWithoutTop3,
        public Decimal $netWithoutTop5,
        public Decimal $largestWinner,
        public ?Decimal $largestWinnerShare,
        public ?Decimal $topFivePercentShare,
        public ?int $tradesFor50Percent,
        public ?int $tradesFor80Percent,
    ) {}

    /**
     * Whether the report is based on any trades.
     */
    public function hasData(): bool
    {
        return $this->totalTrades > 0;
    }
}
