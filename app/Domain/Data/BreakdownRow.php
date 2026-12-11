<?php

namespace App\Domain\Data;

/**
 * Performance metrics for one group (symbol, tag, weekday, …).
 */
final readonly class BreakdownRow
{
    public function __construct(
        public string $key,
        public string $label,
        public int $count,
        public int $wins,
        public string $netPnl,
        public string|null $avgR,
        public string|null $winRate,
        public string|null $profitFactor,
    ) {}
}
