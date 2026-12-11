<?php

namespace App\Services\Analytics;

use App\Domain\Data\AdvancedMetrics;
use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\RrrBucket;
use App\Enums\Direction;
use Fooino\Core\Facades\Math;

final readonly class AdvancedMetricsCalculator
{
    /**
     * Compute risk-adjusted statistics and target/stop proximity from closed rows.
     *
     * @param  list<ClosedTradeRow>  $rows
     */
    public function calculate(array $rows): AdvancedMetrics
    {
        $rValues = [];

        foreach ($rows as $row) {
            if ($row->rMultiple !== null) {
                $rValues[] = $row->rMultiple;
            }
        }

        [$standardDeviation, $sortino, $sharpe] = $this->rStatistics(values: $rValues);
        [$updraw, $drawdown] = $this->excursionPercentages(rows: $rows);

        return new AdvancedMetrics(
            standardDeviationR: $standardDeviation,
            sortinoRatio: $sortino,
            sharpeRatio: $sharpe,
            averageUpdrawPercent: $updraw,
            averageDrawdownPercent: $drawdown,
            rrrBuckets: $this->rrrBuckets(rows: $rows),
        );
    }

    /**
     * @param  list<string>  $values
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function rStatistics(array $values): array
    {
        $count = count($values);

        if ($count < 2) {
            return [null, null, null];
        }

        $sum = '0';

        foreach ($values as $value) {
            $sum = sum($sum, $value);
        }

        $mean = divide($sum, (string) $count);
        $varianceSum = '0';
        $downsideSum = '0';

        foreach ($values as $value) {
            $deviation = subtract($value, $mean);
            $varianceSum = sum($varianceSum, multiply($deviation, $deviation));

            if (Math::lessThan($value, 0)) {
                $downsideSum = sum($downsideSum, multiply($value, $value));
            }
        }

        $standardDeviationResult = Math::sqrt(divide($varianceSum, (string) $count));
        $downsideDeviationResult = Math::sqrt(divide($downsideSum, (string) $count));
        $standardDeviation = is_string($standardDeviationResult) ? $standardDeviationResult : '0';
        $downsideDeviation = is_string($downsideDeviationResult) ? $downsideDeviationResult : '0';

        return [
            trimTrailingZeros($standardDeviation),
            Math::greaterThan($downsideDeviation, 0) ? trimTrailingZeros(divide($mean, $downsideDeviation)) : null,
            Math::greaterThan($standardDeviation, 0) ? trimTrailingZeros(divide($mean, $standardDeviation)) : null,
        ];
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     * @return array{0: ?string, 1: ?string}
     */
    private function excursionPercentages(array $rows): array
    {
        $updrawSum = '0';
        $updrawCount = 0;
        $drawdownSum = '0';
        $drawdownCount = 0;

        foreach ($rows as $row) {
            $riskDistance = $row->initialStopLoss === null
                ? null
                : $this->absolute(subtract($row->entryPrice, $row->initialStopLoss));

            if ($riskDistance !== null && !isZero($riskDistance) && $row->maePrice !== null) {
                $adverseMove = $row->direction === Direction::Sell
                    ? subtract($row->maePrice, $row->entryPrice)
                    : subtract($row->entryPrice, $row->maePrice);

                if (Math::lessThan($adverseMove, 0)) {
                    $adverseMove = '0';
                }

                $drawdownSum = sum($drawdownSum, divide(multiply($adverseMove, 100), $riskDistance));
                $drawdownCount++;
            }

            $targetDistance = $row->initialTakeProfit === null
                ? null
                : $this->absolute(subtract($row->initialTakeProfit, $row->entryPrice));

            if ($targetDistance !== null && !isZero($targetDistance) && $row->mfePrice !== null) {
                $favorableMove = $row->direction === Direction::Sell
                    ? subtract($row->entryPrice, $row->mfePrice)
                    : subtract($row->mfePrice, $row->entryPrice);

                if (Math::lessThan($favorableMove, 0)) {
                    $favorableMove = '0';
                }

                $updrawSum = sum($updrawSum, divide(multiply($favorableMove, 100), $targetDistance));
                $updrawCount++;
            }
        }

        return [
            $updrawCount > 0 ? trimTrailingZeros(divide($updrawSum, (string) $updrawCount)) : null,
            $drawdownCount > 0 ? trimTrailingZeros(divide($drawdownSum, (string) $drawdownCount)) : null,
        ];
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     * @return list<RrrBucket>
     */
    private function rrrBuckets(array $rows): array
    {
        $definitions = [
            '< 1R'   => [null, '1'],
            '1–1.5R' => ['1', '1.5'],
            '1.5–2R' => ['1.5', '2'],
            '2–3R'   => ['2', '3'],
            '3R+'    => ['3', null],
        ];

        $groups = array_fill_keys(array_keys($definitions), []);

        foreach ($rows as $row) {
            if ($row->plannedRr === null || !Math::greaterThan($row->plannedRr, 0)) {
                continue;
            }

            foreach ($definitions as $label => [$minimum, $maximum]) {
                if (($minimum === null || Math::greaterThanOrEqual($row->plannedRr, $minimum))
                    && ($maximum === null || Math::lessThan($row->plannedRr, $maximum))) {
                    $groups[$label][] = $row;
                    break;
                }
            }
        }

        $buckets = [];

        foreach ($groups as $label => $group) {
            if ($group === []) {
                continue;
            }

            $count = count($group);
            $wins = 0;
            $rrSum = '0';

            foreach ($group as $row) {
                $rrSum = sum($rrSum, $row->plannedRr ?? '0');

                if ($row->isWin()) {
                    $wins++;
                }
            }

            $averageRr = divide($rrSum, (string) $count);
            $requiredWinRate = divide(100, sum('1', $averageRr));
            $actualWinRate = divide(multiply((string) $wins, 100), (string) $count);

            $status = match (true) {
                Math::greaterThanOrEqual($actualWinRate, sum($requiredWinRate, 5))      => 'green',
                Math::greaterThanOrEqual($actualWinRate, subtract($requiredWinRate, 5)) => 'amber',
                default                                                                 => 'red',
            };

            $buckets[] = new RrrBucket(
                label: $label,
                count: $count,
                averagePlannedRr: trimTrailingZeros($averageRr),
                requiredWinRate: trimTrailingZeros($requiredWinRate),
                actualWinRate: trimTrailingZeros($actualWinRate),
                status: $status,
            );
        }

        return $buckets;
    }

    /**
     * Return the absolute value of a numeric string.
     */
    private function absolute(string $value): string
    {
        return Math::lessThan($value, 0) ? multiply($value, '-1') : $value;
    }
}
