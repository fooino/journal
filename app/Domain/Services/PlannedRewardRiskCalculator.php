<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Exceptions\InvalidRiskException;
use App\Domain\ValueObjects\Decimal;

final readonly class PlannedRewardRiskCalculator
{
    /**
     * Compare the planned target distance with the initial stop distance.
     */
    public function calculate(Decimal $entryPrice, Decimal $initialStopLoss, ?Decimal $takeProfit): ?Decimal
    {
        if ($takeProfit === null) {
            return null;
        }

        $risk = $entryPrice->subtract($initialStopLoss)->absolute();

        if ($risk->isZero()) {
            throw InvalidRiskException::field(field: 'initial_stop_loss', reason: 'The initial stop loss must differ from the entry price.');
        }

        return $takeProfit->subtract($entryPrice)->absolute()->divide($risk);
    }
}
