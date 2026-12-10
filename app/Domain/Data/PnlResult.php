<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Gross and net profit plus the weighted average exit information.
 */
final readonly class PnlResult
{
    public function __construct(
        public Decimal $grossPnl,
        public Decimal $netPnl,
        public Decimal $exitedLots,
        public ?Decimal $averageExitPrice,
    ) {}
}
