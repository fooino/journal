<?php

declare(strict_types=1);

namespace App\Actions\Accounts;

use App\Domain\ValueObjects\Decimal;
use App\Enums\TradeStatus;
use App\Models\Account;

final readonly class RecalculateAccountBalanceAction
{
    public function execute(Account|int $accountId): Account
    {
        $account = $accountId instanceof Account
            ? $accountId
            : Account::query()->findOrFail($accountId);

        $realized = $account->trades()
            ->where('status', TradeStatus::Closed->value)
            ->sum('net_pnl');

        $account->forceFill([
            'current_balance' => $account->balance->add(Decimal::from((string) ($realized ?? 0))),
        ])->save();

        return $account;
    }
}
