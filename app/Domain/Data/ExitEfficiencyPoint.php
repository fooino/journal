<?php

namespace App\Domain\Data;

/**
 * One trade on the MFE versus realized-R chart.
 */
final readonly class ExitEfficiencyPoint
{
    public function __construct(
        public int $tradeId,
        public string $label,
        public string $mfeR,
        public string $realizedR,
        public string $capturePercent,
    ) {}
}
