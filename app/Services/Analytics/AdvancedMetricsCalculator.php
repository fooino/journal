<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Domain\Data\AdvancedMetrics;
use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\RrrBucket;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;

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
     * @param  list<Decimal>  $values
     * @return array{0: ?Decimal, 1: ?Decimal, 2: ?Decimal}
     */
    private function rStatistics(array $values): array
    {
        $count = count($values);

        if ($count < 2) {
            return [null, null, null];
        }

        $sum = Decimal::zero();

        foreach ($values as $value) {
            $sum = $sum->add($value);
        }

        $mean = $sum->divide(Decimal::from($count));
        $varianceSum = Decimal::zero();
        $downsideSum = Decimal::zero();

        foreach ($values as $value) {
            $deviation = $value->subtract($mean);
            $varianceSum = $varianceSum->add($deviation->multiply($deviation));

            if ($value->isNegative()) {
                $downsideSum = $downsideSum->add($value->multiply($value));
            }
        }

        $standardDeviation = $varianceSum->divide(Decimal::from($count))->squareRoot();
        $downsideDeviation = $downsideSum->divide(Decimal::from($count))->squareRoot();

        return [
            $standardDeviation,
            $downsideDeviation->isPositive() ? $mean->divide($downsideDeviation) : null,
            $standardDeviation->isPositive() ? $mean->divide($standardDeviation) : null,
        ];
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     * @return array{0: ?Decimal, 1: ?Decimal}
     */
    private function excursionPercentages(array $rows): array
    {
        $updrawSum = Decimal::zero();
        $updrawCount = 0;
        $drawdownSum = Decimal::zero();
        $drawdownCount = 0;

        foreach ($rows as $row) {
            $riskDistance = $row->initialStopLoss === null
                ? null
                : $row->entryPrice->subtract($row->initialStopLoss)->absolute();

            if ($riskDistance !== null && !$riskDistance->isZero() && $row->maePrice !== null) {
                $adverseMove = $row->direction === Direction::Sell
                    ? $row->maePrice->subtract($row->entryPrice)
                    : $row->entryPrice->subtract($row->maePrice);

                if ($adverseMove->isNegative()) {
                    $adverseMove = Decimal::zero();
                }

                $drawdownSum = $drawdownSum->add(
                    $adverseMove->divide($riskDistance)->multiply(Decimal::from(100)),
                );
                $drawdownCount++;
            }

            $targetDistance = $row->initialTakeProfit === null
                ? null
                : $row->initialTakeProfit->subtract($row->entryPrice)->absolute();

            if ($targetDistance !== null && !$targetDistance->isZero() && $row->mfePrice !== null) {
                $favorableMove = $row->direction === Direction::Sell
                    ? $row->entryPrice->subtract($row->mfePrice)
                    : $row->mfePrice->subtract($row->entryPrice);

                if ($favorableMove->isNegative()) {
                    $favorableMove = Decimal::zero();
                }

                $updrawSum = $updrawSum->add(
                    $favorableMove->divide($targetDistance)->multiply(Decimal::from(100)),
                );
                $updrawCount++;
            }
        }

        return [
            $updrawCount > 0 ? $updrawSum->divide(Decimal::from($updrawCount)) : null,
            $drawdownCount > 0 ? $drawdownSum->divide(Decimal::from($drawdownCount)) : null,
        ];
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     * @return list<RrrBucket>
     */
    private function rrrBuckets(array $rows): array
    {
        $definitions = [
            '< 1R'   => [null, Decimal::from('1')],
            '1–1.5R' => [Decimal::from('1'), Decimal::from('1.5')],
            '1.5–2R' => [Decimal::from('1.5'), Decimal::from('2')],
            '2–3R'   => [Decimal::from('2'), Decimal::from('3')],
            '3R+'    => [Decimal::from('3'), null],
        ];

        $groups = array_fill_keys(array_keys($definitions), []);

        foreach ($rows as $row) {
            if ($row->plannedRr === null || !$row->plannedRr->isPositive()) {
                continue;
            }

            foreach ($definitions as $label => [$minimum, $maximum]) {
                if (($minimum === null || $row->plannedRr->greaterThanOrEqual($minimum))
                    && ($maximum === null || $row->plannedRr->lessThan($maximum))) {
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
            $rrSum = Decimal::zero();

            foreach ($group as $row) {
                $rrSum = $rrSum->add($row->plannedRr ?? Decimal::zero());

                if ($row->isWin()) {
                    $wins++;
                }
            }

            $averageRr = $rrSum->divide(Decimal::from($count));
            $requiredWinRate = Decimal::from(100)->divide(Decimal::from('1')->add($averageRr));
            $actualWinRate = Decimal::from($wins)->divide(Decimal::from($count))->multiply(Decimal::from(100));

            $status = match (true) {
                $actualWinRate->greaterThanOrEqual($requiredWinRate->add(Decimal::from(5)))      => 'green',
                $actualWinRate->greaterThanOrEqual($requiredWinRate->subtract(Decimal::from(5))) => 'amber',
                default                                                                          => 'red',
            };

            $buckets[] = new RrrBucket(
                label: $label,
                count: $count,
                averagePlannedRr: $averageRr,
                requiredWinRate: $requiredWinRate,
                actualWinRate: $actualWinRate,
                status: $status,
            );
        }

        return $buckets;
    }
}
