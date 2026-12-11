<?php

namespace App\Actions\Accounts;

use Fooino\Core\Facades\Math;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class RecordAccountTransactionAction
{
    public function __construct(private RecalculateAccountBalanceAction $recalculateBalance) {}

    public function execute(
        Account $account,
        AccountTransactionType $type,
        string $amount,
        CarbonImmutable $occurredAt,
        string|null $note = null,
    ): AccountTransaction {
        $transaction = DB::transaction(function () use ($account, $type, $amount, $occurredAt, $note): AccountTransaction {
            $transaction = $account->transactions()->create([
                'type'        => $type,
                'amount'      => Math::lessThan($amount, 0) ? multiply($amount, '-1') : $amount,
                'occurred_at' => $occurredAt,
                'note'        => $note,
            ]);

            $this->recalculateBalance->execute($account);

            return $transaction;
        });

        return $transaction;
    }
}
