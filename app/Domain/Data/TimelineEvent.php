<?php

declare(strict_types=1);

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
        public ?string $detail = null,
        public ?string $price = null,
        public ?string $lots = null,
        public ?string $note = null,
        public bool $marker = false,
    ) {}
}
