<?php

declare(strict_types=1);

namespace App\Actions\Trades;

use App\Domain\Contracts\RiskCalculator;
use App\Domain\Data\ExitInput;
use App\Domain\Data\PnlInput;
use App\Domain\Data\RiskInput;
use App\Domain\Exceptions\InvalidRiskException;
use App\Domain\Services\PlannedRewardRiskCalculator;
use App\Domain\Services\TradeResultCalculator;
use App\Domain\ValueObjects\Decimal;
use App\Enums\TradeStatus;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class RecalculateTradeResultAction
{
    public function __construct(
        private RiskCalculator $riskCalculator,
        private PlannedRewardRiskCalculator $rewardRiskCalculator,
        private TradeResultCalculator $resultCalculator,
    ) {}

    /**
     * Recompute risk, result and lifecycle timestamps from the persisted story of a trade.
     */
    public function execute(Trade $trade): Trade
    {
        return DB::transaction(function () use ($trade): Trade {
            $trade->loadMissing(relations: ['account', 'symbol', 'exits']);

            $account = $trade->account;
            $symbol = $trade->symbol;

            if ($account === null || $symbol === null) {
                return $trade;
            }

            $risk = null;

            if ($trade->initial_stop_loss !== null) {
                try {
                    $risk = $this->riskCalculator->calculate(input: new RiskInput(
                        entryPrice: $trade->entry_price,
                        stopLoss: $trade->initial_stop_loss,
                        lotSize: $trade->lot_size,
                        contractSize: $symbol->contract_size,
                        conversionRate: $trade->conversion_rate,
                        accountBalance: $account->balance,
                    ));
                } catch (InvalidRiskException) {
                    $risk = null;
                }
            }

            $plannedRewardRisk = null;

            if ($trade->initial_stop_loss !== null) {
                try {
                    $plannedRewardRisk = $this->rewardRiskCalculator->calculate(
                        entryPrice: $trade->entry_price,
                        initialStopLoss: $trade->initial_stop_loss,
                        takeProfit: $trade->initial_take_profit,
                    );
                } catch (InvalidRiskException) {
                    $plannedRewardRisk = null;
                }
            }

            $exits = array_values($trade->exits
                ->map(static fn($exit): ExitInput => new ExitInput(
                    price: $exit->price,
                    lotSize: $exit->lot_size,
                ))
                ->all());

            $attributes = [
                'risk_amount'        => $risk?->riskAmount,
                'risk_percent'       => $risk?->riskPercent,
                'planned_rr'         => $plannedRewardRisk,
                'exited_lots'        => Decimal::zero(),
                'gross_pnl'          => null,
                'net_pnl'            => null,
                'r_multiple'         => null,
                'average_exit_price' => null,
            ];

            if ($exits !== []) {
                $result = $this->resultCalculator->calculate(
                    pnl: new PnlInput(
                        direction: $trade->direction,
                        entryPrice: $trade->entry_price,
                        contractSize: $symbol->contract_size,
                        conversionRate: $trade->conversion_rate,
                        exits: $exits,
                        commission: $trade->commission,
                        swap: $trade->swap,
                    ),
                    initialRiskAmount: $risk === null ? Decimal::zero() : $risk->riskAmount,
                    initialStopLoss: $trade->initial_stop_loss ?? $trade->entry_price,
                    maePrice: $trade->mae_price,
                    mfePrice: $trade->mfe_price,
                );

                $attributes['exited_lots'] = $result->pnl->exitedLots;
                $attributes['gross_pnl'] = $result->pnl->grossPnl;
                $attributes['net_pnl'] = $result->pnl->netPnl;
                $attributes['r_multiple'] = $result->rMultiple;

                if ($trade->balance_at_entry !== null && $trade->balance_at_entry->isPositive()) {
                    $attributes['pnl_percent'] = $result->pnl->netPnl
                        ->divide($trade->balance_at_entry)
                        ->multiply(Decimal::from(100));
                }
                $attributes['average_exit_price'] = $result->pnl->averageExitPrice;

                $isFullyExited = $result->pnl->exitedLots->greaterThanOrEqual($trade->lot_size);
                $closedAt = $trade->exits->max(static fn($exit): CarbonImmutable => $exit->exited_at);

                if ($isFullyExited && !$trade->status->isUnfilled()) {
                    $attributes['status'] = TradeStatus::Closed;
                    $attributes['closed_at'] = $closedAt;
                } elseif (!$isFullyExited && $trade->status === TradeStatus::Closed) {
                    $attributes['status'] = TradeStatus::Open;
                    $attributes['closed_at'] = null;
                }
            } elseif (!$trade->status->isUnfilled()) {
                $attributes['closed_at'] = null;
            }

            $trade->forceFill($attributes)->save();

            return $trade->refresh()->load(relations: ['account', 'symbol', 'exits', 'adjustments', 'tags', 'attachments']);
        }, attempts: 3);
    }
}
