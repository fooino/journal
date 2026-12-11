<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\DistributionBucket;
use App\Domain\Data\MonteCarloBand;
use App\Domain\Data\MonteCarloReport;
use App\Domain\ValueObjects\Decimal;

final readonly class MonteCarloSimulator
{
    private const int SCALE = 1_000_000;

    /**
     * Resample historical R multiples into possible equity paths.
     *
     * @param  list<ClosedTradeRow>  $rows
     */
    public function simulate(array $rows, int $paths = 400, ?int $horizon = null, ?int $seed = null): MonteCarloReport
    {
        $rValues = [];

        foreach ($rows as $row) {
            if ($row->rMultiple !== null) {
                $rValues[] = (int) $row->rMultiple
                    ->multiply(Decimal::from(self::SCALE))
                    ->toStorage(scale: 0);
            }
        }

        $sampleSize = count($rValues);
        $paths = max(1, min($paths, 1_000));
        $horizon = $horizon ?? max(30, min(200, $sampleSize * 2));

        if ($sampleSize < 5) {
            return new MonteCarloReport(
                bands: [],
                finalDistribution: [],
                medianFinalR: null,
                p95Drawdown: null,
                paths: $paths,
                horizon: $horizon,
                sampleSize: $sampleSize,
                lowSample: true,
            );
        }

        if ($seed !== null) {
            mt_srand($seed);
        }

        $stepValues = array_fill(0, $horizon, []);
        $finalValues = [];
        $drawdowns = [];

        for ($path = 0; $path < $paths; $path++) {
            $equity = 0;
            $peak = 0;
            $maxDrawdown = 0;

            for ($step = 0; $step < $horizon; $step++) {
                $equity += $rValues[mt_rand(0, $sampleSize - 1)];
                $stepValues[$step][] = $equity;

                if ($equity > $peak) {
                    $peak = $equity;
                }

                $drawdown = $peak - $equity;

                if ($drawdown > $maxDrawdown) {
                    $maxDrawdown = $drawdown;
                }
            }

            $finalValues[] = $equity;
            $drawdowns[] = $maxDrawdown;
        }

        $bands = [];

        foreach ($stepValues as $step => $values) {
            sort($values);
            $bands[] = new MonteCarloBand(
                step: $step,
                p5: $this->fromMicro($this->percentile($values, 5)),
                p50: $this->fromMicro($this->percentile($values, 50)),
                p95: $this->fromMicro($this->percentile($values, 95)),
            );
        }

        sort($finalValues);
        sort($drawdowns);

        return new MonteCarloReport(
            bands: $bands,
            finalDistribution: $this->distribution(values: $finalValues),
            medianFinalR: $this->fromMicro($this->percentile($finalValues, 50)),
            p95Drawdown: $this->fromMicro($this->percentile($drawdowns, 95)),
            paths: $paths,
            horizon: $horizon,
            sampleSize: $sampleSize,
            lowSample: $sampleSize < 20,
        );
    }

    /**
     * @param  list<int>  $values
     */
    private function percentile(array $values, int $percentile): int
    {
        $index = (int) floor((count($values) - 1) * ($percentile / 100));

        return $values[$index] ?? 0;
    }

    /**
     * @param  list<int>  $values
     * @return list<DistributionBucket>
     */
    private function distribution(array $values): array
    {
        $labels = ['< -10R', '-10 to 0R', '0 to 10R', '10 to 20R', '> 20R'];
        $counts = array_fill_keys(array_keys($labels), 0);

        foreach ($values as $value) {
            $index = match (true) {
                $value < -10 * self::SCALE => 0,
                $value < 0                 => 1,
                $value < 10 * self::SCALE  => 2,
                $value < 20 * self::SCALE  => 3,
                default                    => 4,
            };

            $counts[$index]++;
        }

        $buckets = [];

        foreach ($labels as $index => $label) {
            $buckets[] = new DistributionBucket(label: $label, count: $counts[$index]);
        }

        return $buckets;
    }

    private function fromMicro(int $value): Decimal
    {
        return Decimal::from($value)->divide(Decimal::from(self::SCALE));
    }
}
