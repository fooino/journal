<?php

namespace App\Services\Accounts;

use App\Models\Account;
use Carbon\CarbonImmutable;

final readonly class AccountBalanceService
{
    /**
     * Calculate the account balance at a point in time, or now when null.
     */
    public function balanceAt(Account $account, ?CarbonImmutable $at = null): string
    {
        $trades = $account->closedTrades()
            ->when($at !== null, fn($query) => $query->where(column: $query->qualifyColumn(column: 'closed_at'), operator: '<', value: $at));

        $realized = $trades->sum('net_pnl');
        $balance = $account->balance;

        if ($realized !== null) {
            $balance = sum($balance, (string) $realized);
        }

        $deposits = $account->deposits()
            ->when($at !== null, fn($query) => $query->where(column: $query->qualifyColumn(column: 'occurred_at'), operator: '<=', value: $at))
            ->sum('amount');
        $withdrawals = $account->withdrawals()
            ->when($at !== null, fn($query) => $query->where(column: $query->qualifyColumn(column: 'occurred_at'), operator: '<=', value: $at))
            ->sum('amount');

        if ($deposits !== null) {
            $balance = sum($balance, (string) $deposits);
        }

        if ($withdrawals !== null) {
            $balance = subtract($balance, (string) $withdrawals);
        }

        return trimTrailingZeros($balance);
    }
}
