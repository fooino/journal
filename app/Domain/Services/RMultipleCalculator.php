<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\ValueObjects\Decimal;

final readonly class RMultipleCalculator
{
    /**
     * Divide the net result by the initial risk amount.
     */
    public function calculate(Decimal $netPnl, Decimal $riskAmount): ?Decimal
    {
        if ($riskAmount->isZero()) {
            return null;
        }

        return $netPnl->divide($riskAmount);
    }
}
