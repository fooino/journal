<?php

namespace App\Domain\Data;

/**
 * Break-even win rate versus actual win rate for a planned R:R band.
 */
final readonly class RrrBucket
{
    public function __construct(
        public string $label,
        public int $count,
        public string|null $averagePlannedRr,
        public string $requiredWinRate,
        public string $actualWinRate,
        public string $status,
    ) {}
}
