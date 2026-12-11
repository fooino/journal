<?php

namespace App\Domain\Data;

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
        public string|null $medianFinalR,
        public string|null $p95Drawdown,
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
