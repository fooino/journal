<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Contracts\RiskCalculator;
use App\Domain\Data\RiskInput;
use App\Domain\Data\TradePlanMetrics;
use App\Domain\ValueObjects\Decimal;

final readonly class TradePlanningService
{
    public function __construct(
        private RiskCalculator $riskCalculator,
        private PlannedRewardRiskCalculator $rewardRiskCalculator,
    ) {}

    /**
     * Derive risk amount, risk percent and planned RR from a plan.
     */
    public function calculate(
        Decimal $accountBalance,
        Decimal $contractSize,
        Decimal $conversionRate,
        Decimal $entryPrice,
        ?Decimal $initialStopLoss,
        ?Decimal $initialTakeProfit,
        Decimal $lotSize,
    ): TradePlanMetrics {
        $risk = null;
        $plannedRewardRisk = null;

        if ($initialStopLoss !== null) {
            $risk = $this->riskCalculator->calculate(input: new RiskInput(
                entryPrice: $entryPrice,
                stopLoss: $initialStopLoss,
                lotSize: $lotSize,
                contractSize: $contractSize,
                conversionRate: $conversionRate,
                accountBalance: $accountBalance,
            ));

            $plannedRewardRisk = $this->rewardRiskCalculator->calculate(
                entryPrice: $entryPrice,
                initialStopLoss: $initialStopLoss,
                takeProfit: $initialTakeProfit,
            );
        }

        return new TradePlanMetrics(risk: $risk, plannedRewardRisk: $plannedRewardRisk);
    }
}
