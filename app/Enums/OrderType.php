<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderType: string
{
    case Market = 'market';
    case Limit = 'limit';
    case Stop = 'stop';
    case StopLimit = 'stop_limit';

    /**
     * Return the human readable label for the order type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Market    => 'Market',
            self::Limit     => 'Limit',
            self::Stop      => 'Stop',
            self::StopLimit => 'Stop limit',
        };
    }
}
