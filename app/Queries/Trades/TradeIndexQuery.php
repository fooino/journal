<?php

namespace App\Queries\Trades;

use App\Enums\Direction;
use App\Enums\TradeStatus;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class TradeIndexQuery
{
    /**
     * @return LengthAwarePaginator<int, Trade>
     */
    public function paginate(
        int|null $accountId = null,
        int|null $symbolId = null,
        TradeStatus|null $status = null,
        Direction|null $direction = null,
        string $search = '',
        CarbonImmutable|null $fromUtc = null,
        CarbonImmutable|null $toUtc = null,
        int $perPage = 20,
    ): LengthAwarePaginator {
        return Trade::query()
            ->with(relations: ['account', 'symbol', 'tags'])
            ->withCount('attachments')
            ->forAccount($accountId)
            ->forSymbol($symbolId)
            ->withStatus($status)
            ->withDirection($direction)
            ->openedBetween($fromUtc, $toUtc)
            ->search($search)
            ->orderedByOpened()
            ->paginate(perPage: $perPage);
    }
}
