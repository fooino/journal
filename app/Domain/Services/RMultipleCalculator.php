<?php

namespace App\Domain\Services;

final readonly class RMultipleCalculator
{
    /**
     * Divide the net result by the initial risk amount.
     */
    public function calculate(string $netPnl, string $riskAmount): ?string
    {
        if (isZero($riskAmount)) {
            return null;
        }

        return trimTrailingZeros(divide($netPnl, $riskAmount));
    }
}
