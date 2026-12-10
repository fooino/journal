<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;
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
        public ?CarbonImmutable $openedAt,
        public Decimal $entryPrice,
        public ?Decimal $initialStopLoss,
        public ?Decimal $initialTakeProfit,
        public Decimal $lotSize,
        public Decimal $conversionRate,
        public Decimal $commission,
        public Decimal $swap,
        public ?Decimal $maePrice,
        public ?Decimal $mfePrice,
        public ?string $notes,
        public array $tagIds,
        public TradeSource $source = TradeSource::Manual,
        public ?string $externalId = null,
        public ?int $importBatchId = null,
        public array $emotionIdsBefore = [],
        public array $emotionIdsAfter = [],
    ) {}
}
