<?php

declare(strict_types=1);

namespace App\Domain\Data\Import;

use App\Domain\ValueObjects\Decimal;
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
        public Decimal $volume,
        public Decimal $entryPrice,
        public Decimal $exitPrice,
        public ?Decimal $stopLoss,
        public ?Decimal $takeProfit,
        public Decimal $commission,
        public Decimal $swap,
        public Decimal $profit,
        public string $openedAtLocal,
        public string $closedAtLocal,
    ) {}
}
