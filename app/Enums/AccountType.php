<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountType: string
{
    case Demo = 'demo';
    case Real = 'real';

    /**
     * Return the human readable label for the account type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Demo => 'Demo',
            self::Real => 'Real',
        };
    }
}
