<?php

declare(strict_types=1);

namespace App\Queries\Analytics;

use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\ReportDataset;
use App\Domain\Data\ReportFilter;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AdjustmentType;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Trade;
use Carbon\CarbonImmutable;

final readonly class ClosedTradeReportQuery
{
    /**
     * Load the flat rows and account context for a report.
     */
    public function fetch(ReportFilter $filter): ReportDataset
    {
        $trades = Trade::query()
            ->with(relations: ['symbol:id,name', 'account:id,name,currency', 'tags:id,name', 'emotions:id,name'])
            ->withCount([
                'adjustments as stop_adjustments_count' => fn ($query) => $query->where('type', AdjustmentType::StopLossMoved->value),
                'exits as exits_count',
            ])
            ->where('status', TradeStatus::Closed->value)
            ->whereNotNull('closed_at')
            ->when($filter->accountId !== null, fn ($query) => $query->where('account_id', $filter->accountId))
            ->when($filter->symbolId !== null, fn ($query) => $query->where('symbol_id', $filter->symbolId))
            ->when($filter->tagId !== null, fn ($query) => $query->whereHas('tags', fn ($tagQuery) => $tagQuery->whereKey($filter->tagId)))
            ->when($filter->fromUtc !== null, fn ($query) => $query->where('closed_at', '>=', $filter->fromUtc))
            ->when($filter->toUtc !== null, fn ($query) => $query->where('closed_at', '<', $filter->toUtc))
            ->orderBy('closed_at')
            ->get();

        $rows = [];

        foreach ($trades as $trade) {
            $tags = [];

            foreach ($trade->tags as $tag) {
                $tags[] = $tag->name;
            }

            $emotionsBefore = [];
            $emotionsAfter = [];

            foreach ($trade->emotions as $emotion) {
                if ($emotion->phase() === 'before') {
                    $emotionsBefore[] = $emotion->name;
                } else {
                    $emotionsAfter[] = $emotion->name;
                }
            }

            $symbolName = $trade->symbol === null ? '—' : $trade->symbol->name;
            $account = $trade->account;
            $accountName = $account === null ? '—' : $account->name;
            $currency = $account === null ? 'USD' : $account->currency;
            if ($trade->closed_at === null) {
                continue;
            }

            $rows[] = new ClosedTradeRow(
                id: $trade->id,
                symbol: $symbolName,
                account: $accountName,
                currency: $currency,
                direction: $trade->direction,
                orderType: $trade->order_type,
                openedAt: CarbonImmutable::instance($trade->opened_at ?? $trade->closed_at),
                closedAt: CarbonImmutable::instance($trade->closed_at),
                entryPrice: $trade->entry_price,
                initialStopLoss: $trade->initial_stop_loss,
                initialTakeProfit: $trade->initial_take_profit,
                grossPnl: $trade->gross_pnl ?? Decimal::zero(),
                netPnl: $trade->net_pnl ?? Decimal::zero(),
                commission: $trade->commission,
                swap: $trade->swap,
                riskPercent: $trade->risk_percent,
                rMultiple: $trade->r_multiple,
                plannedRr: $trade->planned_rr,
                maePrice: $trade->mae_price,
                mfePrice: $trade->mfe_price,
                riskFree: $trade->became_risk_free_at !== null,
                stopAdjustmentCount: (int) $trade->stop_adjustments_count,
                exitCount: (int) $trade->exits_count,
                tags: $tags,
                emotionsBefore: $emotionsBefore,
                emotionsAfter: $emotionsAfter,
            );
        }

        $accounts = Account::query()
            ->when($filter->accountId !== null, fn ($query) => $query->whereKey($filter->accountId))
            ->get(columns: ['id', 'name', 'currency', 'balance']);

        $startingBalance = $accounts->reduce(
            callback: static fn (Decimal $carry, Account $account): Decimal => $carry->add($account->balance),
            initial: Decimal::zero(),
        );

        $currencies = $accounts->pluck('currency')->unique()->values();
        $currency = $currencies->count() === 1 ? (string) $currencies->first() : 'USD';
        $accountName = $accounts->count() === 1 ? $accounts->first()?->name : null;

        return new ReportDataset(
            rows: $rows,
            startingBalance: $startingBalance,
            currency: $currency,
            accountName: $accountName,
        );
    }
}
