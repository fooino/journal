<?php

namespace App\Actions\Trades;

use App\Models\Trade;

final readonly class DeleteTradeAction
{
    /**
     * Soft-delete a trade so an accidental deletion remains recoverable.
     */
    public function execute(Trade $trade): void
    {
        $trade->delete();
    }
}
