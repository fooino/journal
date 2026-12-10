<?php

declare(strict_types=1);

namespace App\Domain\Data;

use Carbon\CarbonImmutable;

/**
 * Provider-neutral high-impact economic event.
 */
final readonly class EconomicEventData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $source,
        public string $externalId,
        public string $title,
        public string $currency,
        public CarbonImmutable $scheduledAt,
        public ?string $actual = null,
        public ?string $forecast = null,
        public ?string $previous = null,
        public ?string $unit = null,
        public array $raw = [],
    ) {}
}
