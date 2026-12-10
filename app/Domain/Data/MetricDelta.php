<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * One current-vs-baseline metric with a directional change.
 */
final readonly class MetricDelta
{
    public function __construct(
        public string $label,
        public string $current,
        public string $baseline,
        public ?Decimal $deltaPercent,
        public bool $higherIsBetter,
    ) {}
}
