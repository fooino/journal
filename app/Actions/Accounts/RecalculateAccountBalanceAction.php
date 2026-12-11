<?php

declare(strict_types=1);

namespace App\Actions\Accounts;

use App\Models\Account;
use App\Services\Accounts\AccountBalanceService;

final readonly class RecalculateAccountBalanceAction
{
    public function __construct(private AccountBalanceService $balanceService) {}

    public function execute(Account|int $accountId): Account
    {
        $account = $accountId instanceof Account
            ? $accountId
            : Account::query()->findOrFail($accountId);

        $account->forceFill([
            'current_balance' => $this->balanceService->balanceAt($account),
        ])->save();

        return $account;
    }
}
