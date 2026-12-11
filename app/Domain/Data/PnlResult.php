<?php

namespace App\Domain\Data;

/**
 * Gross and net profit plus the weighted average exit information.
 */
final readonly class PnlResult
{
    public function __construct(
        public string $grossPnl,
        public string $netPnl,
        public string $exitedLots,
        public string|null $averageExitPrice,
    ) {}
}
