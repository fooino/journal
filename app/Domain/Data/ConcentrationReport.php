<?php

namespace App\Domain\Data;

/**
 * Dependency of net profit on a small number of winning trades.
 */
final readonly class ConcentrationReport
{
    public function __construct(
        public int $totalTrades,
        public string $netPnl,
        public string $netWithoutTop1,
        public string $netWithoutTop3,
        public string $netWithoutTop5,
        public string $largestWinner,
        public ?string $largestWinnerShare,
        public ?string $topFivePercentShare,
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
