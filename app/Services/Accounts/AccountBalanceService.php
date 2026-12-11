<?php

namespace App\Services\Accounts;

use App\Enums\AccountTransactionType;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Trade;
use Carbon\CarbonImmutable;

final readonly class AccountBalanceService
{
    /**
     * Calculate the account balance at a point in time, or now when null.
     */
    public function balanceAt(Account $account, ?CarbonImmutable $at = null): string
    {
        $trades = $account->trades()
            ->where((new Trade)->qualifyColumn('status'), TradeStatus::Closed->value)
            ->when($at !== null, fn($query) => $query->where($query->qualifyColumn('closed_at'), '<', $at));

        $realized = $trades->sum('net_pnl');
        $balance = $account->balance;

        if ($realized !== null) {
            $balance = sum($balance, (string) $realized);
        }

        $transactions = $account->transactions()
            ->when($at !== null, fn($query) => $query->where($query->qualifyColumn('occurred_at'), '<=', $at));

        $deposits = $transactions->clone()
            ->where((new AccountTransaction)->qualifyColumn('type'), AccountTransactionType::Deposit->value)
            ->sum('amount');
        $withdrawals = $transactions->clone()
            ->where((new AccountTransaction)->qualifyColumn('type'), AccountTransactionType::Withdrawal->value)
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
