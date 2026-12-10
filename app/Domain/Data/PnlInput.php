<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;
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
        public Decimal $entryPrice,
        public Decimal $contractSize,
        public Decimal $conversionRate,
        public array $exits,
        public Decimal $commission,
        public Decimal $swap,
    ) {}
}
