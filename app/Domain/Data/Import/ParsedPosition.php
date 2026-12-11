<?php

namespace App\Domain\Data\Import;

use App\Enums\Direction;

/**
 * One closed position from an MT5 report.
 */
final readonly class ParsedPosition
{
    public function __construct(
        public string $ticket,
        public string $symbol,
        public Direction $direction,
        public string $volume,
        public string $entryPrice,
        public string $exitPrice,
        public string|null $stopLoss,
        public string|null $takeProfit,
        public string $commission,
        public string $swap,
        public string $profit,
        public string $openedAtLocal,
        public string $closedAtLocal,
    ) {}
}
