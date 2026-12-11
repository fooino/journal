<?php

namespace App\Domain\Services;

final readonly class RMultipleCalculator
{
    /**
     * Divide the net result by the initial risk amount.
     */
    public function calculate(string $netPnl, string $riskAmount): string|null
    {
        if (isZero($riskAmount)) {
            return null;
        }

        return divide($netPnl, $riskAmount);
    }
}
