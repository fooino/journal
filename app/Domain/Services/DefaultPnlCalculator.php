<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Contracts\PnlCalculator;
use App\Domain\Data\PnlInput;
use App\Domain\Data\PnlResult;
use App\Domain\Exceptions\InvalidPnlException;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;

final readonly class DefaultPnlCalculator implements PnlCalculator
{
    /**
     * Calculate profit from every exit, then subtract commission and apply signed swap.
     */
    public function calculate(PnlInput $input): PnlResult
    {
        $this->validate(input: $input);

        if ($input->exits === []) {
            return new PnlResult(
                grossPnl: Decimal::zero(),
                netPnl: Decimal::zero(),
                exitedLots: Decimal::zero(),
                averageExitPrice: null,
            );
        }

        $grossPnl = Decimal::zero();
        $exitedLots = Decimal::zero();
        $weightedExitValue = Decimal::zero();

        foreach ($input->exits as $exit) {
            $priceMove = $exit->price->subtract($input->entryPrice);

            if ($input->direction === Direction::Sell) {
                $priceMove = $priceMove->negated();
            }

            $grossPnl = $grossPnl->add(
                $priceMove->multiply($input->contractSize, $input->conversionRate, $exit->lotSize),
            );

            $exitedLots = $exitedLots->add($exit->lotSize);
            $weightedExitValue = $weightedExitValue->add($exit->price->multiply($exit->lotSize));
        }

        $averageExitPrice = $weightedExitValue->divide($exitedLots);
        $netPnl = $grossPnl->subtract($input->commission)->add($input->swap);

        return new PnlResult(
            grossPnl: $grossPnl,
            netPnl: $netPnl,
            exitedLots: $exitedLots,
            averageExitPrice: $averageExitPrice,
        );
    }

    /**
     * Ensure every profit input is usable before calculating totals.
     */
    private function validate(PnlInput $input): void
    {
        if (! $input->entryPrice->isPositive()) {
            throw InvalidPnlException::field(field: 'entry_price', reason: 'The entry price must be greater than zero.');
        }

        if (! $input->contractSize->isPositive()) {
            throw InvalidPnlException::field(field: 'contract_size', reason: 'The contract size must be greater than zero.');
        }

        if (! $input->conversionRate->isPositive()) {
            throw InvalidPnlException::field(field: 'conversion_rate', reason: 'The conversion rate must be greater than zero.');
        }

        if ($input->commission->isNegative()) {
            throw InvalidPnlException::field(field: 'commission', reason: 'Commission is a cost and may not be negative.');
        }

        foreach ($input->exits as $exit) {
            if (! $exit->price->isPositive()) {
                throw InvalidPnlException::field(field: 'exit_price', reason: 'Every exit price must be greater than zero.');
            }

            if (! $exit->lotSize->isPositive()) {
                throw InvalidPnlException::field(field: 'exit_lot_size', reason: 'Every exit lot size must be greater than zero.');
            }
        }
    }
}
