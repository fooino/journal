<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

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
        public Decimal $startingBalance,
        public string $currency,
        public ?string $accountName,
    ) {}
}
