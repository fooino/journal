<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * One balance point on the equity curve.
 */
final readonly class EquityPoint
{
    public function __construct(
        public string $label,
        public Decimal $equity,
        public Decimal $drawdown,
        public Decimal $drawdownPercent,
    ) {}
}
