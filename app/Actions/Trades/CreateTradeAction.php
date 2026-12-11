<?php

namespace App\Actions\Trades;

use Fooino\Core\Facades\Math;

use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Exceptions\InvalidTradePlanException;
use App\Domain\Services\SyncTradeEmotions;
use App\Domain\Services\SyncTradeTags;
use App\Domain\Services\TradePlanningService;
use App\Domain\Services\TradePlanValidator;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use App\Services\Accounts\AccountBalanceService;
use Illuminate\Support\Facades\DB;

final readonly class CreateTradeAction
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
     * Log a new trade and its optional first exit atomically.
     */
    public function execute(TradeData $data, TradeExitInput|null $exit = null): Trade
    {
        $this->planValidator->validate(
            direction: $data->direction,
            entryPrice: $data->entryPrice,
            stopLoss: $data->initialStopLoss,
            takeProfit: $data->initialTakeProfit,
            lotSize: $data->lotSize,
        );

        $this->validateLifecycle(data: $data, exit: $exit);

        return DB::transaction(function () use ($data, $exit): Trade {
            $account = Account::query()->findOrFail($data->accountId);
            $symbol = Symbol::query()->findOrFail($data->symbolId);

            $metrics = $this->planningService->calculate(
                accountBalance: $account->balance,
                contractSize: $symbol->contract_size,
                conversionRate: $data->conversionRate,
                entryPrice: $data->entryPrice,
                initialStopLoss: $data->initialStopLoss,
                initialTakeProfit: $data->initialTakeProfit,
                lotSize: $data->lotSize,
            );

            $balanceAtEntry = $this->balanceService->balanceAt(
                account: $account,
                at: $data->openedAt,
            );

            $trade = Trade::query()->create([
                'account_id'          => $account->id,
                'symbol_id'           => $symbol->id,
                'import_batch_id'     => $data->importBatchId,
                'direction'           => $data->direction,
                'order_type'          => $data->orderType,
                'status'              => $data->status,
                'opened_at'           => $data->openedAt,
                'closed_at'           => null,
                'entry_price'         => $data->entryPrice,
                'initial_stop_loss'   => $data->initialStopLoss,
                'initial_take_profit' => $data->initialTakeProfit,
                'current_stop_loss'   => $data->initialStopLoss,
                'current_take_profit' => $data->initialTakeProfit,
                'lot_size'            => $data->lotSize,
                'risk_amount'         => $metrics->risk?->riskAmount,
                'risk_percent'        => $metrics->risk?->riskPercent,
                'balance_at_entry'    => $balanceAtEntry,
                'pnl_percent'         => null,
                'planned_rr'          => $metrics->plannedRewardRisk,
                'conversion_rate'     => $data->conversionRate,
                'commission'          => $data->commission,
                'swap'                => $data->swap,
                'gross_pnl'           => null,
                'net_pnl'             => null,
                'r_multiple'          => null,
                'average_exit_price'  => null,
                'exited_lots'         => 0,
                'mae_price'           => $data->maePrice,
                'mfe_price'           => $data->mfePrice,
                'notes'               => $data->notes,
                'source'              => $data->source,
                'external_id'         => $data->externalId,
            ]);

            if ($exit !== null) {
                $trade->exits()->create([
                    'exited_at' => $exit->exitedAt,
                    'price'     => $exit->price,
                    'lot_size'  => $exit->lotSize,
                    'note'      => $exit->note,
                ]);
            }

            $this->syncTradeTags->execute(trade: $trade, tagIds: $data->tagIds);
            $this->syncTradeEmotions->execute(trade: $trade, beforeIds: $data->emotionIdsBefore, afterIds: $data->emotionIdsAfter);

            $trade = $this->recalculateTradeResult->execute(trade: $trade);

            if ($data->status === TradeStatus::Closed && !$trade->isClosed()) {
                throw InvalidTradeException::field(field: 'status', message: 'A closed trade must be fully exited.');
            }

            return $trade;
        }, attempts: 3);
    }

    /**
     * Ensure the requested status agrees with the supplied exit.
     */
    private function validateLifecycle(TradeData $data, TradeExitInput|null $exit): void
    {
        if ($data->openedAt === null) {
            throw InvalidTradePlanException::field(field: 'opened_at', message: 'The opening time is required.');
        }

        if ($data->status === TradeStatus::Closed && $exit === null) {
            throw InvalidTradeException::field(field: 'exit_price', message: 'A closed trade needs an exit price.');
        }

        if ($data->status === TradeStatus::Open && $exit !== null) {
            throw InvalidTradeException::field(field: 'status', message: 'An open trade can not be created with an exit. Close it from the trade page instead.');
        }

        if ($data->status->isUnfilled() && $exit !== null) {
            throw InvalidTradeException::field(field: 'status', message: 'An unfilled trade can not have an exit.');
        }

        if ($exit !== null) {
            if (!Math::greaterThan($exit->price, 0) || !Math::greaterThan($exit->lotSize, 0)) {
                throw InvalidTradeException::field(field: 'exit_price', message: 'Exit price and lot must be greater than zero.');
            }

            if (!Math::equal($exit->lotSize, $data->lotSize)) {
                throw InvalidTradeException::field(field: 'exit_lots', message: 'A trade created as closed must exit the full lot size.');
            }

            if ($exit->exitedAt->lessThan($data->openedAt)) {
                throw InvalidTradeException::field(field: 'exit_at', message: 'The exit time can not be before the entry time.');
            }
        }
    }
}
