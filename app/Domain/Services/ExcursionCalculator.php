<?php

namespace App\Domain\Services;

use Fooino\Core\Facades\Math;

use App\Domain\Exceptions\InvalidRiskException;
use App\Enums\Direction;

final readonly class ExcursionCalculator
{
    /**
     * Express a favorable or adverse price extreme as a signed R multiple.
     */
    public function calculate(
        Direction $direction,
        string $entryPrice,
        string $initialStopLoss,
        string $price,
    ): string {
        $riskPerUnit = subtract($entryPrice, $initialStopLoss);

        if (Math::lessThan($riskPerUnit, 0)) {
            $riskPerUnit = multiply($riskPerUnit, '-1');
        }

        if (isZero($riskPerUnit)) {
            throw InvalidRiskException::field(field: 'initial_stop_loss', reason: 'The initial stop loss must differ from the entry price.');
        }

        $priceMove = $direction === Direction::Sell
            ? subtract($entryPrice, $price)
            : subtract($price, $entryPrice);

        return trimTrailingZeros(divide($priceMove, $riskPerUnit));
    }
}
