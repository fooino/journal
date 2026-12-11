<?php

namespace App\Domain\Data\Import;

use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use Carbon\CarbonImmutable;

/**
 * A statement row mapped to Taursa's write model, before persistence.
 */
final readonly class PreparedTrade
{
    public function __construct(
        public TradeData $data,
        public ?TradeExitInput $exit,
        public ?CarbonImmutable $closedAt,
        public ?string $currentStopLoss,
        public ?string $currentTakeProfit,
        public string $externalId,
        public bool $isOrder,
        public bool $duplicate,
    ) {}
}
