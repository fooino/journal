<?php

declare(strict_types=1);

namespace App\Enums;

enum Direction: string
{
    case Buy = 'buy';
    case Sell = 'sell';

    /**
     * Return the sign used when converting a price move into profit or loss.
     */
    public function sign(): int
    {
        return match ($this) {
            self::Buy  => 1,
            self::Sell => -1,
        };
    }

    /**
     * Return the human readable label for the direction.
     */
    public function label(): string
    {
        return match ($this) {
            self::Buy  => 'Buy',
            self::Sell => 'Sell',
        };
    }

    /**
     * Return the opposite direction.
     */
    public function opposite(): self
    {
        return match ($this) {
            self::Buy  => self::Sell,
            self::Sell => self::Buy,
        };
    }
}
