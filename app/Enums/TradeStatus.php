<?php

declare(strict_types=1);

namespace App\Enums;

enum TradeStatus: string
{
    case Planned = 'planned';
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
    case NotFilled = 'not_filled';

    /**
     * Return the human readable label for the trade status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Planned   => 'Planned',
            self::Open      => 'Open',
            self::Closed    => 'Closed',
            self::Cancelled => 'Cancelled',
            self::NotFilled => 'Not filled',
        };
    }

    /**
     * Determine whether the trade is currently live.
     */
    public function isOpen(): bool
    {
        return $this === self::Open;
    }

    /**
     * Determine whether the trade has a final result.
     */
    public function isClosed(): bool
    {
        return $this === self::Closed;
    }

    /**
     * Determine whether the trade never produced a position.
     */
    public function isUnfilled(): bool
    {
        return $this === self::Planned
            || $this === self::Cancelled
            || $this === self::NotFilled;
    }

    /**
     * Determine whether no further execution changes are expected.
     */
    public function isTerminal(): bool
    {
        return $this === self::Closed
            || $this === self::Cancelled
            || $this === self::NotFilled;
    }
}
