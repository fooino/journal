<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Contracts\PnlCalculator;
use App\Domain\Data\PnlInput;
use App\Domain\Data\TradeResult;
use App\Domain\ValueObjects\Decimal;

final readonly class TradeResultCalculator
{
    public function __construct(
        private PnlCalculator $pnlCalculator,
        private RMultipleCalculator $rMultipleCalculator,
        private ExcursionCalculator $excursionCalculator,
    ) {}

    /**
     * Calculate the complete result of a position from its exits and plan.
     */
    public function calculate(
        PnlInput $pnl,
        Decimal $initialRiskAmount,
        Decimal $initialStopLoss,
        ?Decimal $maePrice,
        ?Decimal $mfePrice,
    ): TradeResult {
        $pnlResult = $this->pnlCalculator->calculate(input: $pnl);
        $rMultiple = $this->rMultipleCalculator->calculate(
            netPnl: $pnlResult->netPnl,
            riskAmount: $initialRiskAmount,
        );

        $maeR = $maePrice === null ? null : $this->excursionCalculator->calculate(
            direction: $pnl->direction,
            entryPrice: $pnl->entryPrice,
            initialStopLoss: $initialStopLoss,
            price: $maePrice,
        );

        $mfeR = $mfePrice === null ? null : $this->excursionCalculator->calculate(
            direction: $pnl->direction,
            entryPrice: $pnl->entryPrice,
            initialStopLoss: $initialStopLoss,
            price: $mfePrice,
        );

        return new TradeResult(
            pnl: $pnlResult,
            rMultiple: $rMultiple,
            maeR: $maeR,
            mfeR: $mfeR,
        );
    }
}
