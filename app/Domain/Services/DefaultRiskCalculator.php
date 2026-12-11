<?php

namespace App\Domain\Services;

use Fooino\Core\Facades\Math;

use App\Domain\Contracts\RiskCalculator;
use App\Domain\Data\RiskInput;
use App\Domain\Data\RiskResult;
use App\Domain\Exceptions\InvalidRiskException;

final readonly class DefaultRiskCalculator implements RiskCalculator
{
    /**
     * Calculate the initial risk using contract specification and account balance.
     */
    public function calculate(RiskInput $input): RiskResult
    {
        $this->validate(input: $input);

        $riskPerUnit = subtract($input->entryPrice, $input->stopLoss);

        if (Math::lessThan($riskPerUnit, 0)) {
            $riskPerUnit = multiply($riskPerUnit, '-1');
        }

        if (isZero($riskPerUnit)) {
            throw InvalidRiskException::field(field: 'stop_loss', reason: 'The stop loss must differ from the entry price.');
        }

        $riskAmount = multiply($riskPerUnit, $input->contractSize, $input->lotSize, $input->conversionRate);
        $riskPercent = divide(multiply($riskAmount, 100), $input->accountBalance);

        return new RiskResult(
            riskPerUnit: trimTrailingZeros($riskPerUnit),
            riskAmount: trimTrailingZeros($riskAmount),
            riskPercent: trimTrailingZeros($riskPercent),
        );
    }

    /**
     * Ensure every sizing input can produce a meaningful risk result.
     */
    private function validate(RiskInput $input): void
    {
        if (!Math::greaterThan($input->entryPrice, 0)) {
            throw InvalidRiskException::field(field: 'entry_price', reason: 'The entry price must be greater than zero.');
        }

        if (!Math::greaterThan($input->stopLoss, 0)) {
            throw InvalidRiskException::field(field: 'stop_loss', reason: 'The stop loss must be greater than zero.');
        }

        if (!Math::greaterThan($input->lotSize, 0)) {
            throw InvalidRiskException::field(field: 'lot_size', reason: 'The lot size must be greater than zero.');
        }

        if (!Math::greaterThan($input->contractSize, 0)) {
            throw InvalidRiskException::field(field: 'contract_size', reason: 'The contract size must be greater than zero.');
        }

        if (!Math::greaterThan($input->conversionRate, 0)) {
            throw InvalidRiskException::field(field: 'conversion_rate', reason: 'The conversion rate must be greater than zero.');
        }

        if (!Math::greaterThan($input->accountBalance, 0)) {
            throw InvalidRiskException::field(field: 'account_balance', reason: 'The account balance must be greater than zero.');
        }
    }
}
