<?php

declare(strict_types=1);

namespace App\Enums;

enum AdjustmentType: string
{
    case StopLossMoved = 'stop_loss_moved';
    case TakeProfitMoved = 'take_profit_moved';

    /**
     * Return the human readable label for the adjustment type.
     */
    public function label(): string
    {
        return match ($this) {
            self::StopLossMoved   => 'Stop loss moved',
            self::TakeProfitMoved => 'Take profit moved',
        };
    }
}
