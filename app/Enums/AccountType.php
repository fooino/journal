<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountType: string
{
    case Demo = 'demo';
    case Real = 'real';
    case PropDemo = 'prop_demo';
    case PropReal = 'prop_real';

    /**
     * Return the human readable label for the account type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Demo     => 'Demo',
            self::Real     => 'Real',
            self::PropDemo => 'Prop demo',
            self::PropReal => 'Prop real',
        };
    }

    public function isProp(): bool
    {
        return $this === self::PropDemo || $this === self::PropReal;
    }

    public function requiresTarget(): bool
    {
        return $this === self::PropDemo;
    }
}
