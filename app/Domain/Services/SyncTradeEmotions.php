<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Models\Trade;
use Illuminate\Support\Facades\DB;

final readonly class SyncTradeEmotions
{
    /**
     * Replace the before/after emotion selections of a trade.
     *
     * @param  list<int>  $beforeIds
     * @param  list<int>  $afterIds
     */
    public function execute(Trade $trade, array $beforeIds, array $afterIds): void
    {
        DB::table('trade_emotions')->where('trade_emotions.trade_id', $trade->id)->delete();

        $now = now();
        $rows = [];

        foreach (['before' => $beforeIds, 'after' => $afterIds] as $phase => $ids) {
            foreach (array_unique(array_map(static fn($id): int => (int) $id, $ids)) as $id) {
                $rows[] = [
                    'trade_id'   => $trade->id,
                    'emotion_id' => $id,
                    'phase'      => $phase,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('trade_emotions')->insert($rows);
        }
    }
}
