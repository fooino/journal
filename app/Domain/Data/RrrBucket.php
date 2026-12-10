<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Break-even win rate versus actual win rate for a planned R:R band.
 */
final readonly class RrrBucket
{
    public function __construct(
        public string $label,
        public int $count,
        public ?Decimal $averagePlannedRr,
        public Decimal $requiredWinRate,
        public Decimal $actualWinRate,
        public string $status,
    ) {}
}
