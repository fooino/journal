<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Resampled outcome distribution from historical R multiples.
 */
final readonly class MonteCarloReport
{
    /**
     * @param  list<MonteCarloBand>  $bands
     * @param  list<DistributionBucket>  $finalDistribution
     */
    public function __construct(
        public array $bands,
        public array $finalDistribution,
        public ?Decimal $medianFinalR,
        public ?Decimal $p95Drawdown,
        public int $paths,
        public int $horizon,
        public int $sampleSize,
        public bool $lowSample,
    ) {}

    /**
     * Whether a simulation could be produced.
     */
    public function hasData(): bool
    {
        return $this->bands !== [];
    }
}
