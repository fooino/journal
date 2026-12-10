<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Exceptions\InvalidTradePlanException;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;

final readonly class TradePlanValidator
{
    /**
     * Enforce the geometry of a trade plan independently of the presentation layer.
     */
    public function validate(
        Direction $direction,
        Decimal $entryPrice,
        ?Decimal $stopLoss,
        ?Decimal $takeProfit,
        Decimal $lotSize,
    ): void {
        if (! $entryPrice->isPositive()) {
            throw InvalidTradePlanException::field(field: 'entry_price', message: 'Entry price must be greater than zero.');
        }

        if (! $lotSize->isPositive()) {
            throw InvalidTradePlanException::field(field: 'lot_size', message: 'Lot size must be greater than zero.');
        }

        if ($stopLoss !== null) {
            if (! $stopLoss->isPositive()) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'Stop loss must be greater than zero.');
            }

            if ($stopLoss->equals($entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'Stop loss must differ from entry price.');
            }

            if ($direction === Direction::Buy && ! $stopLoss->lessThan($entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'For a buy, the stop loss must be below entry.');
            }

            if ($direction === Direction::Sell && ! $stopLoss->greaterThan($entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'For a sell, the stop loss must be above entry.');
            }
        }

        if ($takeProfit !== null) {
            if (! $takeProfit->isPositive()) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'Take profit must be greater than zero.');
            }

            if ($direction === Direction::Buy && ! $takeProfit->greaterThan($entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'For a buy, the take profit must be above entry.');
            }

            if ($direction === Direction::Sell && ! $takeProfit->lessThan($entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'For a sell, the take profit must be below entry.');
            }
        }
    }
}
