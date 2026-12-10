<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Models\Trade;

final readonly class SyncTradeTags
{
    /**
     * Replace the tag set of a trade with the selected tag identifiers.
     *
     * @param  list<int>  $tagIds
     */
    public function execute(Trade $trade, array $tagIds): void
    {
        $trade->tags()->sync($tagIds);
    }
}
