<?php

namespace App\Domain\Data;

use Carbon\CarbonImmutable;

/**
 * One normalized event in the life of a trade.
 */
final readonly class TimelineEvent
{
    public function __construct(
        public string $type,
        public string $title,
        public CarbonImmutable $occurredAt,
        public string|null $detail = null,
        public string|null $price = null,
        public string|null $lots = null,
        public string|null $note = null,
        public bool $marker = false,
    ) {}
}
