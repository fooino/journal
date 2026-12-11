<?php

namespace App\Domain\Data;

/**
 * Aggregate result of a trade, including risk-normalized excursions.
 */
final readonly class TradeResult
{
    public function __construct(
        public PnlResult $pnl,
        public ?string $rMultiple,
        public ?string $maeR,
        public ?string $mfeR,
    ) {}
}
