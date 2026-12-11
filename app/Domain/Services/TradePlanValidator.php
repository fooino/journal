<?php

namespace App\Domain\Services;

use Fooino\Core\Facades\Math;

use App\Domain\Exceptions\InvalidTradePlanException;
use App\Enums\Direction;

final readonly class TradePlanValidator
{
    /**
     * Enforce the geometry of a trade plan independently of the presentation layer.
     */
    public function validate(
        Direction $direction,
        string $entryPrice,
        string|null $stopLoss,
        string|null $takeProfit,
        string $lotSize,
    ): void {
        if (!Math::greaterThan($entryPrice, 0)) {
            throw InvalidTradePlanException::field(field: 'entry_price', message: 'Entry price must be greater than zero.');
        }

        if (!Math::greaterThan($lotSize, 0)) {
            throw InvalidTradePlanException::field(field: 'lot_size', message: 'Lot size must be greater than zero.');
        }

        if ($stopLoss !== null) {
            if (!Math::greaterThan($stopLoss, 0)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'Stop loss must be greater than zero.');
            }

            if (Math::equal($stopLoss, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'Stop loss must differ from entry price.');
            }

            if ($direction === Direction::Buy && !Math::lessThan($stopLoss, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'For a buy, the stop loss must be below entry.');
            }

            if ($direction === Direction::Sell && !Math::greaterThan($stopLoss, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'For a sell, the stop loss must be above entry.');
            }
        }

        if ($takeProfit !== null) {
            if (!Math::greaterThan($takeProfit, 0)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'Take profit must be greater than zero.');
            }

            if ($direction === Direction::Buy && !Math::greaterThan($takeProfit, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'For a buy, the take profit must be above entry.');
            }

            if ($direction === Direction::Sell && !Math::lessThan($takeProfit, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'For a sell, the take profit must be below entry.');
            }
        }
    }
}
