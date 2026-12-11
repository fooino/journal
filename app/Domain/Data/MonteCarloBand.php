<?php

namespace App\Domain\Data;

/**
 * Percentile equity band at one step of a Monte Carlo simulation.
 */
final readonly class MonteCarloBand
{
    public function __construct(
        public int $step,
        public string $p5,
        public string $p50,
        public string $p95,
    ) {}
}
