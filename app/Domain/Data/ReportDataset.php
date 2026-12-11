<?php

namespace App\Domain\Data;

/**
 * Rows plus the account context needed to build an equity curve.
 */
final readonly class ReportDataset
{
    /**
     * @param  list<ClosedTradeRow>  $rows
     */
    public function __construct(
        public array $rows,
        public string $startingBalance,
        public string $currency,
        public string|null $accountName,
    ) {}
}
