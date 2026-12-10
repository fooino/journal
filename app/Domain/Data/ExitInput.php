<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * A single full or partial exit from a position.
 */
final readonly class ExitInput
{
    public function __construct(
        public Decimal $price,
        public Decimal $lotSize,
    ) {}
}
