<?php

namespace App\Domain\Data;

/**
 * One current-vs-baseline metric with a directional change.
 */
final readonly class MetricDelta
{
    public function __construct(
        public string $label,
        public string $current,
        public string $baseline,
        public string|null $deltaPercent,
        public bool $higherIsBetter,
    ) {}
}
