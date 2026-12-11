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

        $realized = (string) (($trades->sum('net_pnl')) ?? 0);

        $transactions = $account->transactions()
            ->when($at !== null, fn($query) => $query->where($query->qualifyColumn('occurred_at'), '<=', $at));

        $deposits = $transactions->clone()
            ->where((new AccountTransaction)->qualifyColumn('type'), AccountTransactionType::Deposit->value)
            ->sum('amount');
        $withdrawals = $transactions->clone()
            ->where((new AccountTransaction)->qualifyColumn('type'), AccountTransactionType::Withdrawal->value)
            ->sum('amount');

        return trimTrailingZeros(sum(
            $account->balance,
            $realized,
            (string) $deposits,
            subtract('0', (string) $withdrawals),
        ));
    }
}
