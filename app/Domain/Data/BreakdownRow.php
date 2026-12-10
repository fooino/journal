<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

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
        public Decimal $netPnl,
        public ?Decimal $avgR,
        public ?Decimal $winRate,
        public ?Decimal $profitFactor,
    ) {}
}
