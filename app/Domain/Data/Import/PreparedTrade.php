<?php

declare(strict_types=1);

namespace App\Domain\Data\Import;

use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use App\Domain\ValueObjects\Decimal;
use Carbon\CarbonImmutable;

/**
 * A statement row mapped to the journal's write model, before persistence.
 */
final readonly class PreparedTrade
{
    public function __construct(
        public TradeData $data,
        public ?TradeExitInput $exit,
        public ?CarbonImmutable $closedAt,
        public ?Decimal $currentStopLoss,
        public ?Decimal $currentTakeProfit,
        public string $externalId,
        public bool $isOrder,
        public bool $duplicate,
    ) {}
}
