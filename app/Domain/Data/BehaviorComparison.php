<?php

namespace App\Domain\Data;

/**
 * Outcome comparison for a management behavior.
 */
final readonly class BehaviorComparison
{
    public function __construct(
        public string $label,
        public int $count,
        public string $netPnl,
        public string|null $avgR,
        public string $winRate,
    ) {}
}
