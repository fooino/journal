<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Outcome comparison for a management behavior.
 */
final readonly class BehaviorComparison
{
    public function __construct(
        public string $label,
        public int $count,
        public Decimal $netPnl,
        public ?Decimal $avgR,
        public Decimal $winRate,
    ) {}
}
