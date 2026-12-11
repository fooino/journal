<?php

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
        public string|null $actual = null,
        public string|null $forecast = null,
        public string|null $previous = null,
        public string|null $unit = null,
        public array $raw = [],
    ) {}
}
