<?php

namespace App\Domain\Data;

use Carbon\CarbonImmutable;

/**
 * A close or partial close supplied when a trade is first logged.
 */
final readonly class TradeExitInput
{
    public function __construct(
        public CarbonImmutable $exitedAt,
        public string $price,
        public string $lotSize,
        public string|null $note = null,
    ) {}
}
