<?php

declare(strict_types=1);

namespace App\Actions\Trades;

use App\Models\TradeAttachment;
use Illuminate\Support\Facades\Storage;

final readonly class DeleteTradeAttachmentAction
{
    /**
     * Delete a screenshot from storage and from the trade.
     */
    public function execute(TradeAttachment $attachment): void
    {
        Storage::disk(name: $attachment->disk)->delete(paths: $attachment->path);
        $attachment->delete();
    }
}
