<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * One trade on the MFE versus realized-R chart.
 */
final readonly class ExitEfficiencyPoint
{
    public function __construct(
        public int $tradeId,
        public string $label,
        public Decimal $mfeR,
        public Decimal $realizedR,
        public Decimal $capturePercent,
    ) {}
}
