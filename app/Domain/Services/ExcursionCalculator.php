<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Exceptions\InvalidRiskException;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;

final readonly class ExcursionCalculator
{
    /**
     * Express a favorable or adverse price extreme as a signed R multiple.
     */
    public function calculate(
        Direction $direction,
        Decimal $entryPrice,
        Decimal $initialStopLoss,
        Decimal $price,
    ): Decimal {
        $riskPerUnit = $entryPrice->subtract($initialStopLoss)->absolute();

        if ($riskPerUnit->isZero()) {
            throw InvalidRiskException::field(field: 'initial_stop_loss', reason: 'The initial stop loss must differ from the entry price.');
        }

        $priceMove = $direction === Direction::Sell
            ? $entryPrice->subtract($price)
            : $price->subtract($entryPrice);

        return $priceMove->divide($riskPerUnit);
    }
}
