<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;
use Carbon\CarbonImmutable;

/**
 * A close or partial close supplied when a trade is first journaled.
 */
final readonly class TradeExitInput
{
    public function __construct(
        public CarbonImmutable $exitedAt,
        public Decimal $price,
        public Decimal $lotSize,
        public ?string $note = null,
    ) {}
}
