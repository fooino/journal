<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Aggregate result of a trade, including risk-normalized excursions.
 */
final readonly class TradeResult
{
    public function __construct(
        public PnlResult $pnl,
        public ?Decimal $rMultiple,
        public ?Decimal $maeR,
        public ?Decimal $mfeR,
    ) {}
}
