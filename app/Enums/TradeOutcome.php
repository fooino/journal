<?php

declare(strict_types=1);

namespace App\Enums;

enum TradeOutcome: string
{
    case Win = 'win';
    case Loss = 'loss';
    case Breakeven = 'breakeven';

    /**
     * Return the outcome implied by a signed net result.
     */
    public static function fromNetResult(int $comparison): self
    {
        return match ($comparison) {
            1       => self::Win,
            -1      => self::Loss,
            default => self::Breakeven,
        };
    }

    /**
     * Return the human readable label for the outcome.
     */
    public function label(): string
    {
        return match ($this) {
            self::Win       => 'Win',
            self::Loss      => 'Loss',
            self::Breakeven => 'Breakeven',
        };
    }
}
