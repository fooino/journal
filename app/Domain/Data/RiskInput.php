<?php

namespace App\Domain\Data;

/**
 * Everything needed to size the initial risk of a trade.
 */
final readonly class RiskInput
{
    public function __construct(
        public string $entryPrice,
        public string $stopLoss,
        public string $lotSize,
        public string $contractSize,
        public string $conversionRate,
        public string $accountBalance,
    ) {}
}
