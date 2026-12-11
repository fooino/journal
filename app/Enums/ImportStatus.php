<?php

declare(strict_types=1);

namespace App\Enums;

enum ImportStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Return the human readable label for the import status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'Pending',
            self::Completed => 'Completed',
            self::Failed    => 'Failed',
        };
    }
}
