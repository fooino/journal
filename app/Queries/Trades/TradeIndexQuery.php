<?php

declare(strict_types=1);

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
        ?int $accountId = null,
        ?int $symbolId = null,
        ?TradeStatus $status = null,
        ?Direction $direction = null,
        string $search = '',
        ?CarbonImmutable $fromUtc = null,
        ?CarbonImmutable $toUtc = null,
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
