<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;
use App\Enums\OrderType;
use Carbon\CarbonImmutable;

/**
 * Flat, analytics-ready snapshot of a closed trade.
 */
final readonly class ClosedTradeRow
{
    /**
     * @param  list<string>  $tags
     * @param  list<string>  $emotionsBefore
     * @param  list<string>  $emotionsAfter
     */
    public function __construct(
        public int $id,
        public string $symbol,
        public string $account,
        public string $currency,
        public Direction $direction,
        public OrderType $orderType,
        public CarbonImmutable $openedAt,
        public CarbonImmutable $closedAt,
        public Decimal $entryPrice,
        public ?Decimal $initialStopLoss,
        public ?Decimal $initialTakeProfit,
        public Decimal $grossPnl,
        public Decimal $netPnl,
        public Decimal $commission,
        public Decimal $swap,
        public ?Decimal $riskPercent,
        public ?Decimal $rMultiple,
        public ?Decimal $plannedRr,
        public ?Decimal $maePrice,
        public ?Decimal $mfePrice,
        public bool $riskFree,
        public int $stopAdjustmentCount,
        public int $exitCount,
        public array $tags,
        public array $emotionsBefore = [],
        public array $emotionsAfter = [],
    ) {}

    /**
     * Determine whether the net result was a win.
     */
    public function isWin(): bool
    {
        return $this->netPnl->isPositive();
    }

    /**
     * Determine whether the net result was a loss.
     */
    public function isLoss(): bool
    {
        return $this->netPnl->isNegative();
    }
}
