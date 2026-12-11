<?php

declare(strict_types=1);

namespace App\Enums;

enum SymbolType: string
{
    case Forex = 'forex';
    case Metal = 'metal';
    case Crypto = 'crypto';
    case Index = 'index';
    case Commodity = 'commodity';
    case Stock = 'stock';
    case Other = 'other';

    /**
     * Return the human readable label for the symbol type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Forex     => 'Forex',
            self::Metal     => 'Metal',
            self::Crypto    => 'Crypto',
            self::Index     => 'Index',
            self::Commodity => 'Commodity',
            self::Stock     => 'Stock',
            self::Other     => 'Other',
        };
    }
}
