<?php

declare(strict_types=1);

namespace App\Domain\Data\Import;

use App\Domain\ValueObjects\Decimal;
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
        public Decimal $volume,
        public ?Decimal $price,
        public ?Decimal $stopLoss,
        public ?Decimal $takeProfit,
        public string $openedAtLocal,
        public ?string $changedAtLocal,
        public ?string $comment,
    ) {}
}
