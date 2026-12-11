<?php

namespace App\Domain\Data;

use Fooino\Core\Facades\Math;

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
        public string $entryPrice,
        public ?string $initialStopLoss,
        public ?string $initialTakeProfit,
        public string $grossPnl,
        public string $netPnl,
        public string $commission,
        public string $swap,
        public ?string $riskPercent,
        public ?string $rMultiple,
        public ?string $plannedRr,
        public ?string $maePrice,
        public ?string $mfePrice,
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
        return Math::greaterThan($this->netPnl, 0);
    }

    /**
     * Determine whether the net result was a loss.
     */
    public function isLoss(): bool
    {
        return Math::lessThan($this->netPnl, 0);
    }
}
