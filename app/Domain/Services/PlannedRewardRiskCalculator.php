<?php

namespace App\Domain\Services;

use Fooino\Core\Facades\Math;

use App\Domain\Exceptions\InvalidRiskException;

final readonly class PlannedRewardRiskCalculator
{
    /**
     * Compare the planned target distance with the initial stop distance.
     */
    public function calculate(string $entryPrice, string $initialStopLoss, ?string $takeProfit): ?string
    {
        if ($takeProfit === null) {
            return null;
        }

        $risk = subtract($entryPrice, $initialStopLoss);

        if (Math::lessThan($risk, 0)) {
            $risk = multiply($risk, '-1');
        }

        if (isZero($risk)) {
            throw InvalidRiskException::field(field: 'initial_stop_loss', reason: 'The initial stop loss must differ from the entry price.');
        }

        $reward = subtract($takeProfit, $entryPrice);

        if (Math::lessThan($reward, 0)) {
            $reward = multiply($reward, '-1');
        }

        return trimTrailingZeros(divide($reward, $risk));
    }
}
