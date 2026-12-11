<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Domain\ValueObjects\Decimal;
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
    public function balanceAt(Account $account, ?CarbonImmutable $at = null): Decimal
    {
        $trades = $account->trades()
            ->where((new Trade)->qualifyColumn('status'), TradeStatus::Closed->value)
            ->when($at !== null, fn($query) => $query->where($query->qualifyColumn('closed_at'), '<', $at));

        $realized = Decimal::from((string) (($trades->sum('net_pnl')) ?? 0));

        $transactions = $account->transactions()
            ->when($at !== null, fn($query) => $query->where($query->qualifyColumn('occurred_at'), '<=', $at));

        $deposits = (string) $transactions->clone()
            ->where((new AccountTransaction)->qualifyColumn('type'), AccountTransactionType::Deposit->value)
            ->sum('amount');
        $withdrawals = (string) $transactions->clone()
            ->where((new AccountTransaction)->qualifyColumn('type'), AccountTransactionType::Withdrawal->value)
            ->sum('amount');

        return $account->balance
            ->add($realized)
            ->add(Decimal::from((string) ($deposits ?: 0)))
            ->subtract(Decimal::from((string) ($withdrawals ?: 0)));
    }
}
