<?php

declare(strict_types=1);

namespace App\Actions\Accounts;

use App\Domain\ValueObjects\Decimal;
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
        Decimal $amount,
        CarbonImmutable $occurredAt,
        ?string $note = null,
    ): AccountTransaction {
        $transaction = DB::transaction(function () use ($account, $type, $amount, $occurredAt, $note): AccountTransaction {
            $transaction = $account->transactions()->create([
                'type'        => $type,
                'amount'      => $amount->absolute(),
                'occurred_at' => $occurredAt,
                'note'        => $note,
            ]);

            $this->recalculateBalance->execute($account);

            return $transaction;
        });

        return $transaction;
    }
}
