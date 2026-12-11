<?php

declare(strict_types=1);

namespace App\Actions\Trades;

use App\Domain\Data\TradeData;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Services\SyncTradeEmotions;
use App\Domain\Services\SyncTradeTags;
use App\Domain\Services\TradePlanningService;
use App\Domain\Services\TradePlanValidator;
use App\Domain\ValueObjects\Decimal;
use App\Enums\TradeStatus;
use App\Models\Trade;
use App\Services\Accounts\AccountBalanceService;
use Illuminate\Support\Facades\DB;

final readonly class UpdateTradeAction
{
    public function __construct(
        private TradePlanValidator $planValidator,
        private TradePlanningService $planningService,
        private SyncTradeTags $syncTradeTags,
        private SyncTradeEmotions $syncTradeEmotions,
        private RecalculateTradeResultAction $recalculateTradeResult,
        private AccountBalanceService $balanceService,
    ) {}

    /**
     * Update the plan and review fields of an existing trade.
     */
    public function execute(Trade $trade, TradeData $data): Trade
    {
        $this->planValidator->validate(
            direction: $data->direction,
            entryPrice: $data->entryPrice,
            stopLoss: $data->initialStopLoss,
            takeProfit: $data->initialTakeProfit,
            lotSize: $data->lotSize,
        );

        if ($data->openedAt === null) {
            throw InvalidTradeException::field(field: 'opened_at', message: 'The opening time is required.');
        }

        return DB::transaction(function () use ($trade, $data): Trade {
            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);
            $locked->loadMissing(relations: ['account', 'symbol', 'exits']);
            $account = $locked->account;
            $symbol = $locked->symbol;

            if ($account === null || $symbol === null) {
                return $locked;
            }

            $exitedLots = $locked->exits->reduce(
                callback: static fn(Decimal $carry, $exit): Decimal => $carry->add($exit->lot_size),
                initial: Decimal::zero(),
            );

            if ($exitedLots->greaterThan($data->lotSize)) {
                throw InvalidTradeException::field(field: 'lot_size', message: 'Lot size can not be smaller than the already exited lots.');
            }

            if ($data->status->isUnfilled() && !$exitedLots->isZero()) {
                throw InvalidTradeException::field(field: 'status', message: 'A trade with exits can not be marked unfilled.');
            }

            if ($data->status === TradeStatus::Closed && !$exitedLots->equals($data->lotSize)) {
                throw InvalidTradeException::field(field: 'status', message: 'A closed trade must be fully exited.');
            }

            $metrics = $this->planningService->calculate(
                accountBalance: $account->balance,
                contractSize: $symbol->contract_size,
                conversionRate: $data->conversionRate,
                entryPrice: $data->entryPrice,
                initialStopLoss: $data->initialStopLoss,
                initialTakeProfit: $data->initialTakeProfit,
                lotSize: $data->lotSize,
            );

            if ($locked->balance_at_entry === null || $locked->opened_at?->ne($data->openedAt)) {
                $locked->balance_at_entry = $this->balanceService->balanceAt(account: $account, at: $data->openedAt);
            }

            $hasStopAdjustments = $locked->stopLossAdjustments()->exists();
            $hasTakeProfitAdjustments = $locked->takeProfitAdjustments()->exists();

            $locked->fill([
                'direction'           => $data->direction,
                'order_type'          => $data->orderType,
                'status'              => $data->status,
                'opened_at'           => $data->openedAt,
                'entry_price'         => $data->entryPrice,
                'initial_stop_loss'   => $data->initialStopLoss,
                'initial_take_profit' => $data->initialTakeProfit,
                'current_stop_loss'   => $hasStopAdjustments ? $locked->current_stop_loss : $data->initialStopLoss,
                'current_take_profit' => $hasTakeProfitAdjustments ? $locked->current_take_profit : $data->initialTakeProfit,
                'lot_size'            => $data->lotSize,
                'risk_amount'         => $metrics->risk?->riskAmount,
                'risk_percent'        => $metrics->risk?->riskPercent,
                'planned_rr'          => $metrics->plannedRewardRisk,
                'conversion_rate'     => $data->conversionRate,
                'commission'          => $data->commission,
                'swap'                => $data->swap,
                'mae_price'           => $data->maePrice,
                'mfe_price'           => $data->mfePrice,
                'notes'               => $data->notes,
            ]);

            $locked->save();

            $this->syncTradeTags->execute(trade: $locked, tagIds: $data->tagIds);
            $this->syncTradeEmotions->execute(trade: $locked, beforeIds: $data->emotionIdsBefore, afterIds: $data->emotionIdsAfter);

            $locked = $this->recalculateTradeResult->execute(trade: $locked);

            if ($data->status === TradeStatus::Closed && !$locked->isClosed()) {
                throw InvalidTradeException::field(field: 'status', message: 'A closed trade must be fully exited.');
            }

            return $locked;
        }, attempts: 3);
    }
}
