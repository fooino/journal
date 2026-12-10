<?php

declare(strict_types=1);

namespace App\Domain\Data;

/**
 * A labeled bucket in a result distribution.
 */
final readonly class DistributionBucket
{
    public function __construct(
        public string $label,
        public int $count,
    ) {}
}
