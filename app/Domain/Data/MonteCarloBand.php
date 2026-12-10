<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Percentile equity band at one step of a Monte Carlo simulation.
 */
final readonly class MonteCarloBand
{
    public function __construct(
        public int $step,
        public Decimal $p5,
        public Decimal $p50,
        public Decimal $p95,
    ) {}
}
