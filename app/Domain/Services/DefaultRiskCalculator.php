<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Contracts\RiskCalculator;
use App\Domain\Data\RiskInput;
use App\Domain\Data\RiskResult;
use App\Domain\Exceptions\InvalidRiskException;
use App\Domain\ValueObjects\Decimal;

final readonly class DefaultRiskCalculator implements RiskCalculator
{
    /**
     * Calculate the initial risk using contract specification and account balance.
     */
    public function calculate(RiskInput $input): RiskResult
    {
        $this->validate(input: $input);

        $riskPerUnit = $input->entryPrice->subtract($input->stopLoss)->absolute();

        if ($riskPerUnit->isZero()) {
            throw InvalidRiskException::field(field: 'stop_loss', reason: 'The stop loss must differ from the entry price.');
        }

        $riskAmount = $riskPerUnit->multiply($input->contractSize, $input->lotSize, $input->conversionRate);
        $riskPercent = $riskAmount->divide($input->accountBalance)->multiply(Decimal::from(100));

        return new RiskResult(
            riskPerUnit: $riskPerUnit,
            riskAmount: $riskAmount,
            riskPercent: $riskPercent,
        );
    }

    /**
     * Ensure every sizing input can produce a meaningful risk result.
     */
    private function validate(RiskInput $input): void
    {
        if (! $input->entryPrice->isPositive()) {
            throw InvalidRiskException::field(field: 'entry_price', reason: 'The entry price must be greater than zero.');
        }

        if (! $input->stopLoss->isPositive()) {
            throw InvalidRiskException::field(field: 'stop_loss', reason: 'The stop loss must be greater than zero.');
        }

        if (! $input->lotSize->isPositive()) {
            throw InvalidRiskException::field(field: 'lot_size', reason: 'The lot size must be greater than zero.');
        }

        if (! $input->contractSize->isPositive()) {
            throw InvalidRiskException::field(field: 'contract_size', reason: 'The contract size must be greater than zero.');
        }

        if (! $input->conversionRate->isPositive()) {
            throw InvalidRiskException::field(field: 'conversion_rate', reason: 'The conversion rate must be greater than zero.');
        }

        if (! $input->accountBalance->isPositive()) {
            throw InvalidRiskException::field(field: 'account_balance', reason: 'The account balance must be greater than zero.');
        }
    }
}
