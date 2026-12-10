<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Domain\Data\BehaviorComparison;
use App\Domain\Data\BreakdownRow;
use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\DistributionBucket;
use App\Domain\Data\EquityPoint;
use App\Domain\Data\ManagementSummary;
use App\Domain\Data\PerformanceReport;
use App\Domain\Data\PerformanceSummary;
use App\Domain\Data\ReportDataset;
use App\Domain\Data\ReportFilter;
use App\Domain\Services\ExcursionCalculator;
use App\Domain\ValueObjects\Decimal;
use App\Queries\Analytics\ClosedTradeReportQuery;
use Throwable;

final readonly class AnalyticsService
{
    public function __construct(
        private ClosedTradeReportQuery $query,
        private ExcursionCalculator $excursionCalculator,
    ) {}

    /**
     * Build the full performance report for a filter.
     */
    public function build(ReportFilter $filter): PerformanceReport
    {
        $dataset = $this->query->fetch(filter: $filter);
        $equityCurve = $this->equityCurve(dataset: $dataset, timezone: $filter->timezone);

        return new PerformanceReport(
            summary: $this->summary(dataset: $dataset, equityCurve: $equityCurve),
            equityCurve: $equityCurve,
            rDistribution: $this->rDistribution(rows: $dataset->rows),
            breakdowns: [
                'symbol' => $this->breakdown(rows: $dataset->rows, key: static fn (ClosedTradeRow $row): string => $row->symbol, label: static fn (ClosedTradeRow $row): string => $row->symbol),
                'tag' => $this->tagBreakdown(rows: $dataset->rows),
                'direction' => $this->breakdown(rows: $dataset->rows, key: static fn (ClosedTradeRow $row): string => $row->direction->value, label: static fn (ClosedTradeRow $row): string => $row->direction->label()),
                'order_type' => $this->breakdown(rows: $dataset->rows, key: static fn (ClosedTradeRow $row): string => $row->orderType->value, label: static fn (ClosedTradeRow $row): string => $row->orderType->label()),
                'weekday' => $this->breakdown(rows: $dataset->rows, key: static fn (ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('D'), label: static fn (ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('l')),
                'hour' => $this->breakdown(rows: $dataset->rows, key: static fn (ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('H:00'), label: static fn (ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('H:00')),
            ],
            management: $this->management(rows: $dataset->rows),
        );
    }

    /**
     * Create the equity and drawdown curve.
     *
     * @return list<EquityPoint>
     */
    private function equityCurve(ReportDataset $dataset, string $timezone): array
    {
        $equity = $dataset->startingBalance;
        $peak = $dataset->startingBalance;
        $points = [new EquityPoint(
            label: 'Start',
            equity: $equity,
            drawdown: Decimal::zero(),
            drawdownPercent: Decimal::zero(),
        )];

        foreach ($dataset->rows as $row) {
            $equity = $equity->add($row->netPnl);

            if ($equity->greaterThan($peak)) {
                $peak = $equity;
            }

            $drawdown = $peak->subtract($equity);
            $drawdownPercent = $peak->isPositive() ? $drawdown->divide($peak)->multiply(Decimal::from(100)) : Decimal::zero();

            $points[] = new EquityPoint(
                label: $row->closedAt->setTimezone($timezone)->format('M j'),
                equity: $equity,
                drawdown: $drawdown,
                drawdownPercent: $drawdownPercent,
            );
        }

        return $points;
    }

    /**
     * Aggregate headline statistics.
     *
     * @param  list<EquityPoint>  $equityCurve
     */
    private function summary(ReportDataset $dataset, array $equityCurve): PerformanceSummary
    {
        $rows = $dataset->rows;
        $total = count($rows);
        $wins = 0;
        $losses = 0;
        $breakevens = 0;
        $net = Decimal::zero();
        $grossProfit = Decimal::zero();
        $grossLoss = Decimal::zero();
        $rSum = Decimal::zero();
        $rCount = 0;
        $plannedSum = Decimal::zero();
        $plannedCount = 0;
        $maeSum = Decimal::zero();
        $maeCount = 0;
        $mfeSum = Decimal::zero();
        $mfeCount = 0;
        $holdSum = 0;
        $holdCount = 0;
        $winStreak = 0;
        $lossStreak = 0;
        $maxWinStreak = 0;
        $maxLossStreak = 0;
        $currentStreak = 0;
        $movedStopCount = 0;
        $riskFreeCount = 0;
        $partialExitCount = 0;
        $maxDrawdown = Decimal::zero();
        $maxDrawdownPercent = Decimal::zero();

        foreach ($rows as $row) {
            $net = $net->add($row->netPnl);

            if ($row->isWin()) {
                $wins++;
                $grossProfit = $grossProfit->add($row->netPnl);
                $winStreak++;
                $lossStreak = 0;
            } elseif ($row->isLoss()) {
                $losses++;
                $grossLoss = $grossLoss->add($row->netPnl->absolute());
                $lossStreak++;
                $winStreak = 0;
            } else {
                $breakevens++;
                $winStreak = 0;
                $lossStreak = 0;
            }

            $maxWinStreak = max($maxWinStreak, $winStreak);
            $maxLossStreak = max($maxLossStreak, $lossStreak);
            $currentStreak = $winStreak > 0 ? $winStreak : -$lossStreak;

            if ($row->rMultiple !== null) {
                $rSum = $rSum->add($row->rMultiple);
                $rCount++;
            }

            if ($row->plannedRr !== null) {
                $plannedSum = $plannedSum->add($row->plannedRr);
                $plannedCount++;
            }

            if ($row->initialStopLoss !== null) {
                if ($row->maePrice !== null) {
                    try {
                        $maeSum = $maeSum->add($this->excursionCalculator->calculate(
                            direction: $row->direction,
                            entryPrice: $row->entryPrice,
                            initialStopLoss: $row->initialStopLoss,
                            price: $row->maePrice,
                        ));
                        $maeCount++;
                    } catch (Throwable) {
                        //
                    }
                }

                if ($row->mfePrice !== null) {
                    try {
                        $mfeSum = $mfeSum->add($this->excursionCalculator->calculate(
                            direction: $row->direction,
                            entryPrice: $row->entryPrice,
                            initialStopLoss: $row->initialStopLoss,
                            price: $row->mfePrice,
                        ));
                        $mfeCount++;
                    } catch (Throwable) {
                        //
                    }
                }
            }

            $holdSum += (int) $row->openedAt->diffInSeconds($row->closedAt, true);
            $holdCount++;

            if ($row->stopAdjustmentCount > 0) {
                $movedStopCount++;
            }

            if ($row->riskFree) {
                $riskFreeCount++;
            }

            if ($row->exitCount > 1) {
                $partialExitCount++;
            }
        }

        foreach ($equityCurve as $point) {
            if ($point->drawdown->greaterThan($maxDrawdown)) {
                $maxDrawdown = $point->drawdown;
            }

            if ($point->drawdownPercent->greaterThan($maxDrawdownPercent)) {
                $maxDrawdownPercent = $point->drawdownPercent;
            }
        }

        $winRate = $total > 0 ? Decimal::from($wins)->divide(Decimal::from($total))->multiply(Decimal::from(100)) : Decimal::zero();
        $avgWin = $wins > 0 ? $grossProfit->divide(Decimal::from($wins)) : null;
        $avgLoss = $losses > 0 ? $grossLoss->divide(Decimal::from($losses)) : null;
        $profitFactor = $grossLoss->isPositive() ? $grossProfit->divide($grossLoss) : null;
        $payoffRatio = $avgWin !== null && $avgLoss !== null && $avgLoss->isPositive() ? $avgWin->divide($avgLoss) : null;

        return new PerformanceSummary(
            totalTrades: $total,
            wins: $wins,
            losses: $losses,
            breakevens: $breakevens,
            netPnl: $net,
            grossProfit: $grossProfit,
            grossLoss: $grossLoss,
            profitFactor: $profitFactor,
            winRate: $winRate,
            avgR: $rCount > 0 ? $rSum->divide(Decimal::from($rCount)) : null,
            expectancy: $total > 0 ? $net->divide(Decimal::from($total)) : Decimal::zero(),
            avgWin: $avgWin,
            avgLoss: $avgLoss,
            payoffRatio: $payoffRatio,
            startingBalance: $dataset->startingBalance,
            endingBalance: $dataset->startingBalance->add($net),
            maxDrawdown: $maxDrawdown,
            maxDrawdownPercent: $maxDrawdownPercent,
            maxWinStreak: $maxWinStreak,
            maxLossStreak: $maxLossStreak,
            currentStreak: $currentStreak,
            avgMaeR: $maeCount > 0 ? $maeSum->divide(Decimal::from($maeCount)) : null,
            avgMfeR: $mfeCount > 0 ? $mfeSum->divide(Decimal::from($mfeCount)) : null,
            avgPlannedRr: $plannedCount > 0 ? $plannedSum->divide(Decimal::from($plannedCount)) : null,
            avgHoldSeconds: $holdCount > 0 ? intdiv($holdSum, $holdCount) : null,
            movedStopCount: $movedStopCount,
            riskFreeCount: $riskFreeCount,
            partialExitCount: $partialExitCount,
            currency: $dataset->currency,
        );
    }

    /**
     * Bucket trades by realized R multiple.
     *
     * @param  list<ClosedTradeRow>  $rows
     * @return list<DistributionBucket>
     */
    private function rDistribution(array $rows): array
    {
        $labels = ['< -2R', '-2 to -1R', '-1 to 0R', '0 to 1R', '1 to 2R', '2 to 3R', '> 3R'];
        $counts = array_fill_keys(array_keys($labels), 0);

        foreach ($rows as $row) {
            $r = $row->rMultiple;

            if ($r === null) {
                continue;
            }

            $index = match (true) {
                $r->lessThan(Decimal::from(-2)) => 0,
                $r->lessThan(Decimal::from(-1)) => 1,
                $r->lessThan(Decimal::zero()) => 2,
                $r->lessThan(Decimal::from(1)) => 3,
                $r->lessThan(Decimal::from(2)) => 4,
                $r->lessThan(Decimal::from(3)) => 5,
                default => 6,
            };

            $counts[$index]++;
        }

        $buckets = [];

        foreach ($labels as $index => $label) {
            $buckets[] = new DistributionBucket(label: $label, count: $counts[$index]);
        }

        return $buckets;
    }

    /**
     * Group rows by one dimension and compute comparable stats.
     *
     * @param  list<ClosedTradeRow>  $rows
     * @param  callable(ClosedTradeRow): string  $key
     * @param  callable(ClosedTradeRow): string  $label
     * @return list<BreakdownRow>
     */
    private function breakdown(array $rows, callable $key, callable $label): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $groupKey = $key($row);
            $groups[$groupKey]['label'] = $label($row);
            $groups[$groupKey]['rows'][] = $row;
        }

        $result = [];

        foreach ($groups as $groupKey => $group) {
            $result[] = $this->breakdownRow(
                key: (string) $groupKey,
                label: (string) $group['label'],
                rows: $group['rows'],
            );
        }

        usort(
            array: $result,
            callback: static fn (BreakdownRow $left, BreakdownRow $right): int => $right->netPnl->compare($left->netPnl),
        );

        return $result;
    }

    /**
     * Group trades by tag; a trade can contribute to more than one tag.
     *
     * @param  list<ClosedTradeRow>  $rows
     * @return list<BreakdownRow>
     */
    private function tagBreakdown(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $tags = $row->tags === [] ? ['Untagged'] : $row->tags;

            foreach ($tags as $tag) {
                $groups[$tag]['rows'][] = $row;
            }
        }

        $result = [];

        foreach ($groups as $tag => $group) {
            $result[] = $this->breakdownRow(key: (string) $tag, label: (string) $tag, rows: $group['rows']);
        }

        usort(
            array: $result,
            callback: static fn (BreakdownRow $left, BreakdownRow $right): int => $right->netPnl->compare($left->netPnl),
        );

        return $result;
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     */
    private function breakdownRow(string $key, string $label, array $rows): BreakdownRow
    {
        $count = count($rows);
        $wins = 0;
        $net = Decimal::zero();
        $rSum = Decimal::zero();
        $rCount = 0;
        $grossProfit = Decimal::zero();
        $grossLoss = Decimal::zero();

        foreach ($rows as $row) {
            $net = $net->add($row->netPnl);

            if ($row->isWin()) {
                $wins++;
                $grossProfit = $grossProfit->add($row->netPnl);
            } elseif ($row->isLoss()) {
                $grossLoss = $grossLoss->add($row->netPnl->absolute());
            }

            if ($row->rMultiple !== null) {
                $rSum = $rSum->add($row->rMultiple);
                $rCount++;
            }
        }

        return new BreakdownRow(
            key: $key,
            label: $label,
            count: $count,
            wins: $wins,
            netPnl: $net,
            avgR: $rCount > 0 ? $rSum->divide(Decimal::from($rCount)) : null,
            winRate: $count > 0 ? Decimal::from($wins)->divide(Decimal::from($count))->multiply(Decimal::from(100)) : null,
            profitFactor: $grossLoss->isPositive() ? $grossProfit->divide($grossLoss) : null,
        );
    }

    /**
     * Compare outcomes with and without each management behavior.
     *
     * @param  list<ClosedTradeRow>  $rows
     */
    private function management(array $rows): ManagementSummary
    {
        $stopMoved = [];
        $stopNotMoved = [];
        $riskFree = [];
        $notRiskFree = [];
        $partials = [];
        $noPartials = [];

        foreach ($rows as $row) {
            if ($row->stopAdjustmentCount > 0) {
                $stopMoved[] = $row;
            } else {
                $stopNotMoved[] = $row;
            }

            if ($row->riskFree) {
                $riskFree[] = $row;
            } else {
                $notRiskFree[] = $row;
            }

            if ($row->exitCount > 1) {
                $partials[] = $row;
            } else {
                $noPartials[] = $row;
            }
        }

        return new ManagementSummary(
            stopMoved: $this->behavior(label: 'Moved stop', rows: $stopMoved),
            stopNotMoved: $this->behavior(label: 'Left stop alone', rows: $stopNotMoved),
            riskFree: $this->behavior(label: 'Went risk-free', rows: $riskFree),
            notRiskFree: $this->behavior(label: 'Never risk-free', rows: $notRiskFree),
            partialExits: $this->behavior(label: 'Took partials', rows: $partials),
            noPartialExits: $this->behavior(label: 'No partials', rows: $noPartials),
            totalTrades: count($rows),
        );
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     */
    private function behavior(string $label, array $rows): BehaviorComparison
    {
        $count = count($rows);
        $net = Decimal::zero();
        $rSum = Decimal::zero();
        $rCount = 0;
        $wins = 0;

        foreach ($rows as $row) {
            $net = $net->add($row->netPnl);

            if ($row->isWin()) {
                $wins++;
            }

            if ($row->rMultiple !== null) {
                $rSum = $rSum->add($row->rMultiple);
                $rCount++;
            }
        }

        return new BehaviorComparison(
            label: $label,
            count: $count,
            netPnl: $net,
            avgR: $rCount > 0 ? $rSum->divide(Decimal::from($rCount)) : null,
            winRate: $count > 0 ? Decimal::from($wins)->divide(Decimal::from($count))->multiply(Decimal::from(100)) : Decimal::zero(),
        );
    }
}
