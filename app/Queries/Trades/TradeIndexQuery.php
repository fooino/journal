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
     * Build the filtered, paginated trade list.
     *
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
        $statusValue = $status?->value;
        $directionValue = $direction?->value;

        return Trade::query()
            ->with(relations: ['account', 'symbol', 'tags'])
            ->withCount('attachments')
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
            ->when($symbolId !== null, fn ($query) => $query->where('symbol_id', $symbolId))
            ->when($statusValue !== null, fn ($query) => $query->where('status', $statusValue))
            ->when($directionValue !== null, fn ($query) => $query->where('direction', $directionValue))
            ->when($fromUtc !== null, fn ($query) => $query->where('opened_at', '>=', $fromUtc))
            ->when($toUtc !== null, fn ($query) => $query->where('opened_at', '<', $toUtc))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('notes', 'like', '%'.$search.'%')
                        ->orWhereHas('symbol', fn ($symbolQuery) => $symbolQuery->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('tags', fn ($tagQuery) => $tagQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('opened_at')
            ->orderByDesc('id')
            ->paginate(perPage: $perPage);
    }
}
