<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Domain\Data\BaselineComparison;
use App\Domain\Data\BehaviorComparison;
use App\Domain\Data\BreakdownRow;
use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\ConcentrationReport;
use App\Domain\Data\DistributionBucket;
use App\Domain\Data\EquityPoint;
use App\Domain\Data\ExitEfficiencyPoint;
use App\Domain\Data\ExitEfficiencyReport;
use App\Domain\Data\ManagementSummary;
use App\Domain\Data\MetricDelta;
use App\Domain\Data\PerformanceReport;
use App\Domain\Data\PerformanceSummary;
use App\Domain\Data\ReportDataset;
use App\Domain\Data\ReportFilter;
use App\Domain\Services\ExcursionCalculator;
use App\Domain\ValueObjects\Decimal;
use App\Queries\Analytics\ClosedTradeReportQuery;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class AnalyticsService
{
    public function __construct(
        private ClosedTradeReportQuery $query,
        private ExcursionCalculator $excursionCalculator,
        private AdvancedMetricsCalculator $advancedMetricsCalculator,
        private MonteCarloSimulator $monteCarloSimulator,
    ) {}

    /**
     * Build the full performance report for a filter.
     */
    public function build(ReportFilter $filter): PerformanceReport
    {
        $dataset = $this->query->fetch(filter: $filter);
        $equityCurve = $this->equityCurve(dataset: $dataset, timezone: $filter->timezone);

        return new PerformanceReport(
            summary: $this->summarize(dataset: $dataset, equityCurve: $equityCurve),
            equityCurve: $equityCurve,
            rDistribution: $this->rDistribution(rows: $dataset->rows),
            breakdowns: [
                'symbol'         => $this->breakdown(rows: $dataset->rows, key: static fn(ClosedTradeRow $row): string => $row->symbol, label: static fn(ClosedTradeRow $row): string => $row->symbol),
                'tag'            => $this->tagBreakdown(rows: $dataset->rows),
                'emotion_before' => $this->emotionBreakdown(rows: $dataset->rows, phase: 'before'),
                'emotion_after'  => $this->emotionBreakdown(rows: $dataset->rows, phase: 'after'),
                'risk'           => $this->riskBreakdown(rows: $dataset->rows),
                'direction'      => $this->breakdown(rows: $dataset->rows, key: static fn(ClosedTradeRow $row): string => $row->direction->value, label: static fn(ClosedTradeRow $row): string => $row->direction->label()),
                'order_type'     => $this->breakdown(rows: $dataset->rows, key: static fn(ClosedTradeRow $row): string => $row->orderType->value, label: static fn(ClosedTradeRow $row): string => $row->orderType->label()),
                'weekday'        => $this->breakdown(rows: $dataset->rows, key: static fn(ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('D'), label: static fn(ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('l')),
                'hour'           => $this->breakdown(rows: $dataset->rows, key: static fn(ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('H:00'), label: static fn(ClosedTradeRow $row): string => $row->closedAt->setTimezone($filter->timezone)->format('H:00')),
            ],
            management: $this->management(rows: $dataset->rows),
            exitEfficiency: $this->exitEfficiency(rows: $dataset->rows),
            concentration: $this->concentration(rows: $dataset->rows),
            advanced: $this->advancedMetricsCalculator->calculate(rows: $dataset->rows),
            monteCarlo: $this->monteCarloSimulator->simulate(rows: $dataset->rows),
            rows: $dataset->rows,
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
    private function summarize(ReportDataset $dataset, array $equityCurve): PerformanceSummary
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
     * Build the headline summary for an arbitrary filter.
     */
    public function summary(ReportFilter $filter): PerformanceSummary
    {
        $dataset = $this->query->fetch(filter: $filter);

        return $this->summarize(
            dataset: $dataset,
            equityCurve: $this->equityCurve(dataset: $dataset, timezone: $filter->timezone),
        );
    }

    /**
     * Compare the filtered period with the immediately preceding period.
     */
    public function compare(ReportFilter $filter, int $baselineDays = 30): BaselineComparison
    {
        $now = CarbonImmutable::now();
        $currentTo = $filter->toUtc ?? $now;
        $currentFrom = $filter->fromUtc ?? $currentTo->subDays($baselineDays);
        $duration = max(1, (int) $currentFrom->diffInSeconds($currentTo));
        $baselineTo = $currentFrom;
        $baselineFrom = $currentFrom->subSeconds($duration);

        $currentSummary = $this->summary(filter: new ReportFilter(
            accountId: $filter->accountId,
            symbolId: $filter->symbolId,
            tagId: $filter->tagId,
            fromUtc: $currentFrom,
            toUtc: $currentTo,
            timezone: $filter->timezone,
        ));

        $baselineSummary = $this->summary(filter: new ReportFilter(
            accountId: $filter->accountId,
            symbolId: $filter->symbolId,
            tagId: $filter->tagId,
            fromUtc: $baselineFrom,
            toUtc: $baselineTo,
            timezone: $filter->timezone,
        ));

        $metrics = [
            $this->metricDelta(label: 'Net P&L', current: $currentSummary->netPnl, baseline: $baselineSummary->netPnl, suffix: '', higherIsBetter: true),
            $this->metricDelta(label: 'Win rate', current: $currentSummary->winRate, baseline: $baselineSummary->winRate, suffix: '%', higherIsBetter: true),
            $this->metricDelta(label: 'Average R', current: $currentSummary->avgR, baseline: $baselineSummary->avgR, suffix: 'R', higherIsBetter: true),
            $this->metricDelta(label: 'Profit factor', current: $currentSummary->profitFactor, baseline: $baselineSummary->profitFactor, suffix: '', higherIsBetter: true),
            $this->metricDelta(label: 'Expectancy', current: $currentSummary->expectancy, baseline: $baselineSummary->expectancy, suffix: '', higherIsBetter: true),
            $this->metricDelta(label: 'Trades', current: Decimal::from($currentSummary->totalTrades), baseline: Decimal::from($baselineSummary->totalTrades), suffix: '', higherIsBetter: false),
            $this->metricDelta(label: 'Max drawdown', current: $currentSummary->maxDrawdownPercent, baseline: $baselineSummary->maxDrawdownPercent, suffix: '%', higherIsBetter: false),
        ];

        return new BaselineComparison(
            current: $currentSummary,
            baseline: $baselineSummary,
            currentFrom: $currentFrom,
            currentTo: $currentTo,
            baselineFrom: $baselineFrom,
            baselineTo: $baselineTo,
            baselineDays: max(1, (int) $baselineFrom->diffInDays($baselineTo)),
            metrics: $metrics,
            lowSample: $currentSummary->totalTrades < 20 || $baselineSummary->totalTrades < 20,
        );
    }

    /**
     * Build the MFE-versus-realized exit efficiency report.
     *
     * @param  list<ClosedTradeRow>  $rows
     */
    private function exitEfficiency(array $rows): ExitEfficiencyReport
    {
        $points = [];
        $captureSum = Decimal::zero();
        $leftSum = Decimal::zero();
        $earlyExits = 0;

        foreach ($rows as $row) {
            if ($row->mfePrice === null || $row->initialStopLoss === null || $row->rMultiple === null) {
                continue;
            }

            try {
                $mfeR = $this->excursionCalculator->calculate(
                    direction: $row->direction,
                    entryPrice: $row->entryPrice,
                    initialStopLoss: $row->initialStopLoss,
                    price: $row->mfePrice,
                );
            } catch (Throwable) {
                continue;
            }

            if (!$mfeR->isPositive()) {
                continue;
            }

            $realizedR = $row->rMultiple;
            $capture = $realizedR->divide($mfeR)->multiply(Decimal::from(100));

            if ($mfeR->greaterThanOrEqual(Decimal::from(1)) && $realizedR->lessThan(Decimal::from(1))) {
                $earlyExits++;
            }

            $captureSum = $captureSum->add($capture);
            $leftSum = $leftSum->add($mfeR->subtract($realizedR));

            $points[] = new ExitEfficiencyPoint(
                tradeId: $row->id,
                label: $row->symbol . ' #' . $row->id,
                mfeR: $mfeR,
                realizedR: $realizedR,
                capturePercent: $capture,
            );
        }

        $count = count($points);

        return new ExitEfficiencyReport(
            points: $points,
            total: $count,
            earlyExits: $earlyExits,
            averageCapturePercent: $count > 0 ? $captureSum->divide(Decimal::from($count)) : null,
            totalLeftR: $count > 0 ? $leftSum : null,
        );
    }

    /**
     * Measure how much of the net result depends on the largest winners.
     *
     * @param  list<ClosedTradeRow>  $rows
     */
    private function concentration(array $rows): ConcentrationReport
    {
        $sorted = $rows;
        usort(
            array: $sorted,
            callback: static fn(ClosedTradeRow $left, ClosedTradeRow $right): int => $right->netPnl->compare($left->netPnl),
        );

        $net = Decimal::zero();
        $grossProfit = Decimal::zero();
        $topWinners = [];
        $largestWinner = Decimal::zero();

        foreach ($rows as $row) {
            $net = $net->add($row->netPnl);

            if ($row->isWin()) {
                $grossProfit = $grossProfit->add($row->netPnl);
                $topWinners[] = $row->netPnl;
            }
        }

        usort(
            array: $topWinners,
            callback: static fn(Decimal $left, Decimal $right): int => $right->compare($left),
        );
        $largestWinner = $topWinners[0] ?? Decimal::zero();
        $top1 = $this->sumTop(values: $topWinners, count: 1);
        $top3 = $this->sumTop(values: $topWinners, count: 3);
        $top5 = $this->sumTop(values: $topWinners, count: 5);
        $topFivePercentCount = max(1, (int) ceil(count($rows) * 0.05));
        $topFivePercent = $this->sumTop(values: $topWinners, count: $topFivePercentCount);

        return new ConcentrationReport(
            totalTrades: count($rows),
            netPnl: $net,
            netWithoutTop1: $net->subtract($top1),
            netWithoutTop3: $net->subtract($top3),
            netWithoutTop5: $net->subtract($top5),
            largestWinner: $largestWinner,
            largestWinnerShare: $grossProfit->isPositive() ? $largestWinner->divide($grossProfit)->multiply(Decimal::from(100)) : null,
            topFivePercentShare: $grossProfit->isPositive() ? $topFivePercent->divide($grossProfit)->multiply(Decimal::from(100)) : null,
            tradesFor50Percent: $this->tradesToReach(rows: $sorted, targetShare: 50),
            tradesFor80Percent: $this->tradesToReach(rows: $sorted, targetShare: 80),
        );
    }

    /**
     * @param  list<Decimal>  $values
     */
    private function sumTop(array $values, int $count): Decimal
    {
        $sum = Decimal::zero();

        foreach (array_slice($values, 0, $count) as $value) {
            $sum = $sum->add($value);
        }

        return $sum;
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     */
    private function tradesToReach(array $rows, int $targetShare): ?int
    {
        $grossProfit = Decimal::zero();

        foreach ($rows as $row) {
            if ($row->isWin()) {
                $grossProfit = $grossProfit->add($row->netPnl);
            }
        }

        if (!$grossProfit->isPositive()) {
            return null;
        }

        $target = $grossProfit->multiply(Decimal::from($targetShare))->divide(Decimal::from(100));
        $cumulative = Decimal::zero();

        foreach ($rows as $index => $row) {
            if (!$row->isWin()) {
                continue;
            }

            $cumulative = $cumulative->add($row->netPnl);

            if ($cumulative->greaterThanOrEqual($target)) {
                return $index + 1;
            }
        }

        return null;
    }

    private function metricDelta(
        string $label,
        Decimal|int|null $current,
        Decimal|int|null $baseline,
        string $suffix,
        bool $higherIsBetter,
    ): MetricDelta {
        $currentDecimal = $current === null ? null : ($current instanceof Decimal ? $current : Decimal::from($current));
        $baselineDecimal = $baseline === null ? null : ($baseline instanceof Decimal ? $baseline : Decimal::from($baseline));
        $delta = null;

        if ($currentDecimal !== null && $baselineDecimal !== null && !$baselineDecimal->isZero()) {
            $delta = $currentDecimal->subtract($baselineDecimal)->divide($baselineDecimal->absolute())->multiply(Decimal::from(100));
        }

        return new MetricDelta(
            label: $label,
            current: $currentDecimal === null ? '—' : $currentDecimal->format(precision: 2) . $suffix,
            baseline: $baselineDecimal === null ? '—' : $baselineDecimal->format(precision: 2) . $suffix,
            deltaPercent: $delta,
            higherIsBetter: $higherIsBetter,
        );
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     * @return list<BreakdownRow>
     */
    private function emotionBreakdown(array $rows, string $phase): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $emotions = $phase === 'after' ? $row->emotionsAfter : $row->emotionsBefore;
            $emotions = $emotions === [] ? ['Not recorded'] : $emotions;

            foreach ($emotions as $emotion) {
                $groups[$emotion]['rows'][] = $row;
            }
        }

        $result = [];

        foreach ($groups as $emotion => $group) {
            $result[] = $this->breakdownRow(key: (string) $emotion, label: (string) $emotion, rows: $group['rows']);
        }

        usort(
            array: $result,
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl->compare($left->netPnl),
        );

        return $result;
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     * @return list<BreakdownRow>
     */
    private function riskBreakdown(array $rows): array
    {
        $order = ['0.25' => 1, '0.50' => 2, '0.75' => 3, 'above' => 4, 'none' => 5];
        $groups = [];

        foreach ($rows as $row) {
            $risk = $row->riskPercent;

            $key = match (true) {
                $risk === null                                => 'none',
                $risk->lessThanOrEqual(Decimal::from('0.25')) => '0.25',
                $risk->lessThanOrEqual(Decimal::from('0.50')) => '0.50',
                $risk->lessThanOrEqual(Decimal::from('0.75')) => '0.75',
                default                                       => 'above',
            };

            $groups[$key][] = $row;
        }

        $labels = [
            '0.25'  => '≤ 0.25%',
            '0.50'  => '0.25–0.50%',
            '0.75'  => '0.50–0.75%',
            'above' => '> 0.75%',
            'none'  => 'No risk data',
        ];

        $result = [];

        foreach ($groups as $key => $group) {
            $result[] = $this->breakdownRow(key: $key, label: $labels[$key], rows: $group);
        }

        usort(
            array: $result,
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => ($order[$left->key] ?? 99) <=> ($order[$right->key] ?? 99),
        );

        return $result;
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
                $r->lessThan(Decimal::zero())   => 2,
                $r->lessThan(Decimal::from(1))  => 3,
                $r->lessThan(Decimal::from(2))  => 4,
                $r->lessThan(Decimal::from(3))  => 5,
                default                         => 6,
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
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl->compare($left->netPnl),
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
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl->compare($left->netPnl),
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
