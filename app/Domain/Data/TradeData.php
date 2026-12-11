<?php

namespace App\Domain\Data;

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use Carbon\CarbonImmutable;

/**
 * Typed plan for creating or updating a trade.
 */
final readonly class TradeData
{
    /**
     * @param  list<int>  $tagIds
     * @param  list<int>  $emotionIdsBefore
     * @param  list<int>  $emotionIdsAfter
     */
    public function __construct(
        public int $accountId,
        public int $symbolId,
        public Direction $direction,
        public OrderType $orderType,
        public TradeStatus $status,
        public CarbonImmutable|null $openedAt,
        public string $entryPrice,
        public string|null $initialStopLoss,
        public string|null $initialTakeProfit,
        public string $lotSize,
        public string $conversionRate,
        public string $commission,
        public string $swap,
        public string|null $maePrice,
        public string|null $mfePrice,
        public string|null $notes,
        public array $tagIds,
        public TradeSource $source = TradeSource::Manual,
        public string|null $externalId = null,
        public int|null $importBatchId = null,
        public array $emotionIdsBefore = [],
        public array $emotionIdsAfter = [],
    ) {}
}
