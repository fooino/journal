<?php

namespace App\Domain\Data;

use App\Enums\Direction;

/**
 * A complete set of exits plus trade-level costs for profit calculation.
 */
final readonly class PnlInput
{
    /**
     * @param  list<ExitInput>  $exits
     */
    public function __construct(
        public Direction $direction,
        public string $entryPrice,
        public string $contractSize,
        public string $conversionRate,
        public array $exits,
        public string $commission,
        public string $swap,
    ) {}
}
