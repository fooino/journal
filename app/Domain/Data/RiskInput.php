<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Everything needed to size the initial risk of a trade.
 */
final readonly class RiskInput
{
    public function __construct(
        public Decimal $entryPrice,
        public Decimal $stopLoss,
        public Decimal $lotSize,
        public Decimal $contractSize,
        public Decimal $conversionRate,
        public Decimal $accountBalance,
    ) {}
}
