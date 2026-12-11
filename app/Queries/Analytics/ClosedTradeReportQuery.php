<?php

namespace App\Queries\Analytics;

use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\ReportDataset;
use App\Domain\Data\ReportFilter;
use App\Enums\AdjustmentType;
use App\Models\Account;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use RuntimeException;

final readonly class ClosedTradeReportQuery
{
    /**
     * Load the flat rows and account context for a report.
     */
    public function fetch(ReportFilter $filter): ReportDataset
    {
        $query = Trade::query();

        $trades = $query
            ->with(relations: ['symbol:id,name', 'account:id,name,client_id', 'tags:id,name', 'emotions:id,name'])
            ->withCount([
                'adjustments as stop_adjustments_count' => fn($query) => $query->where(column: $query->qualifyColumn(column: 'type'), value: AdjustmentType::StopLossMoved->value),
                'exits as exits_count',
            ])
            ->closed()
            ->whereNotNull(columns: $query->qualifyColumn(column: 'closed_at'))
            ->forAccount($filter->accountId)
            ->when($filter->symbolId !== null, fn($query) => $query->where(column: $query->qualifyColumn(column: 'symbol_id'), value: $filter->symbolId))
            ->when($filter->tagId !== null, fn($query) => $query->whereHas(relation: 'tags', callback: fn($tagQuery) => $tagQuery->whereKey(id: $filter->tagId)))
            ->when($filter->fromUtc !== null, fn($query) => $query->where(column: $query->qualifyColumn(column: 'closed_at'), operator: '>=', value: $filter->fromUtc))
            ->when($filter->toUtc !== null, fn($query) => $query->where(column: $query->qualifyColumn(column: 'closed_at'), operator: '<', value: $filter->toUtc))
            ->orderBy(column: $query->qualifyColumn(column: 'closed_at'))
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
            $currency = 'USD';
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
                grossPnl: $trade->gross_pnl ?? '0',
                netPnl: $trade->net_pnl ?? '0',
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
            ->when($filter->accountId !== null, fn($query) => $query->whereKey(id: $filter->accountId))
            ->get(columns: ['id', 'name', 'balance']);

        $balances = $accounts->pluck('balance')->filter(static fn($balance): bool => $balance !== null)->all();
        $startingBalance = match (count($balances)) {
            0       => throw new RuntimeException('Cannot build a report without an account.'),
            1       => trimTrailingZeros((string) $balances[0]),
            default => trimTrailingZeros(sum(...$balances)),
        };

        $currency = 'USD';
        $accountName = $accounts->count() === 1 ? $accounts->first()?->name : null;

        return new ReportDataset(
            rows: $rows,
            startingBalance: $startingBalance,
            currency: $currency,
            accountName: $accountName,
        );
    }
}
