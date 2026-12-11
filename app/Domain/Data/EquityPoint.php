<?php

namespace App\Domain\Data;

/**
 * One balance point on the equity curve.
 */
final readonly class EquityPoint
{
    public function __construct(
        public string $label,
        public string $equity,
        public string $drawdown,
        public string $drawdownPercent,
    ) {}
}
