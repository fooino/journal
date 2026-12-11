<?php

namespace App\Domain\Data\Import;

use App\Enums\Direction;
use App\Enums\OrderType;

/**
 * One order from an MT5 report, used for original stops and unfilled orders.
 */
final readonly class ParsedOrder
{
    public function __construct(
        public string $ticket,
        public string $symbol,
        public Direction $direction,
        public OrderType $orderType,
        public string $state,
        public string $volume,
        public string|null $price,
        public string|null $stopLoss,
        public string|null $takeProfit,
        public string $openedAtLocal,
        public string|null $changedAtLocal,
        public string|null $comment,
    ) {}
}
