<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountTransactionType: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';

    public function label(): string
    {
        return match ($this) {
            self::Deposit    => 'Deposit',
            self::Withdrawal => 'Withdrawal',
        };
    }

    public function sign(): int
    {
        return $this === self::Deposit ? 1 : -1;
    }
}
