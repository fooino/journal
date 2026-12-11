<?php

declare(strict_types=1);

namespace App\Enums;

enum TradeSource: string
{
    case Manual = 'manual';
    case Mt5Html = 'mt5_html';

    /**
     * Return the human readable label for the trade source.
     */
    public function label(): string
    {
        return match ($this) {
            self::Manual  => 'Manual',
            self::Mt5Html => 'MetaTrader 5 statement',
        };
    }
}
