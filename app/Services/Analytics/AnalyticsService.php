<?php

namespace App\Services\Analytics;

use Fooino\Core\Facades\Math;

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
            drawdown: '0',
            drawdownPercent: '0',
        )];

        foreach ($dataset->rows as $row) {
            $equity = sum($equity, $row->netPnl);

            if (Math::greaterThan($equity, $peak)) {
                $peak = $equity;
            }

            $drawdown = subtract($peak, $equity);
            $drawdownPercent = Math::greaterThan($peak, 0)
                ? trimTrailingZeros(divide(multiply($drawdown, 100), $peak))
                : '0';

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
        $net = '0';
        $grossProfit = '0';
        $grossLoss = '0';
        $rSum = '0';
        $rCount = 0;
        $plannedSum = '0';
        $plannedCount = 0;
        $maeSum = '0';
        $maeCount = 0;
        $mfeSum = '0';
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
        $maxDrawdown = '0';
        $maxDrawdownPercent = '0';

        foreach ($rows as $row) {
            $net = sum($net, $row->netPnl);

            if ($row->isWin()) {
                $wins++;
                $grossProfit = sum($grossProfit, $row->netPnl);
                $winStreak++;
                $lossStreak = 0;
            } elseif ($row->isLoss()) {
                $losses++;
                $grossLoss = sum($grossLoss, $this->absolute($row->netPnl));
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
                $rSum = sum($rSum, $row->rMultiple);
                $rCount++;
            }

            if ($row->plannedRr !== null) {
                $plannedSum = sum($plannedSum, $row->plannedRr);
                $plannedCount++;
            }

            if ($row->initialStopLoss !== null) {
                if ($row->maePrice !== null) {
                    try {
                        $maeSum = sum($maeSum, $this->excursionCalculator->calculate(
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
                        $mfeSum = sum($mfeSum, $this->excursionCalculator->calculate(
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
            if (Math::greaterThan($point->drawdown, $maxDrawdown)) {
                $maxDrawdown = $point->drawdown;
            }

            if (Math::greaterThan($point->drawdownPercent, $maxDrawdownPercent)) {
                $maxDrawdownPercent = $point->drawdownPercent;
            }
        }

        $winRate = $total > 0 ? trimTrailingZeros(divide(multiply((string) $wins, 100), (string) $total)) : '0';
        $avgWin = $wins > 0 ? trimTrailingZeros(divide($grossProfit, (string) $wins)) : null;
        $avgLoss = $losses > 0 ? trimTrailingZeros(divide($grossLoss, (string) $losses)) : null;
        $profitFactor = Math::greaterThan($grossLoss, 0) ? trimTrailingZeros(divide($grossProfit, $grossLoss)) : null;
        $payoffRatio = $avgWin !== null && $avgLoss !== null && Math::greaterThan($avgLoss, 0)
            ? trimTrailingZeros(divide($avgWin, $avgLoss))
            : null;

        return new PerformanceSummary(
            totalTrades: $total,
            wins: $wins,
            losses: $losses,
            breakevens: $breakevens,
            netPnl: trimTrailingZeros($net),
            grossProfit: trimTrailingZeros($grossProfit),
            grossLoss: trimTrailingZeros($grossLoss),
            profitFactor: $profitFactor,
            winRate: $winRate,
            avgR: $rCount > 0 ? trimTrailingZeros(divide($rSum, (string) $rCount)) : null,
            expectancy: $total > 0 ? trimTrailingZeros(divide($net, (string) $total)) : '0',
            avgWin: $avgWin,
            avgLoss: $avgLoss,
            payoffRatio: $payoffRatio,
            startingBalance: $dataset->startingBalance,
            endingBalance: trimTrailingZeros(sum($dataset->startingBalance, $net)),
            maxDrawdown: trimTrailingZeros($maxDrawdown),
            maxDrawdownPercent: trimTrailingZeros($maxDrawdownPercent),
            maxWinStreak: $maxWinStreak,
            maxLossStreak: $maxLossStreak,
            currentStreak: $currentStreak,
            avgMaeR: $maeCount > 0 ? trimTrailingZeros(divide($maeSum, (string) $maeCount)) : null,
            avgMfeR: $mfeCount > 0 ? trimTrailingZeros(divide($mfeSum, (string) $mfeCount)) : null,
            avgPlannedRr: $plannedCount > 0 ? trimTrailingZeros(divide($plannedSum, (string) $plannedCount)) : null,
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
            $this->metricDelta(label: 'Trades', current: $currentSummary->totalTrades, baseline: $baselineSummary->totalTrades, suffix: '', higherIsBetter: false),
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
        $captureSum = '0';
        $leftSum = '0';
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

            if (!Math::greaterThan($mfeR, 0)) {
                continue;
            }

            $realizedR = $row->rMultiple;
            $capture = trimTrailingZeros(divide(multiply($realizedR, 100), $mfeR));

            if (Math::greaterThanOrEqual($mfeR, 1) && Math::lessThan($realizedR, 1)) {
                $earlyExits++;
            }

            $captureSum = sum($captureSum, $capture);
            $leftSum = sum($leftSum, subtract($mfeR, $realizedR));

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
            averageCapturePercent: $count > 0 ? trimTrailingZeros(divide($captureSum, (string) $count)) : null,
            totalLeftR: $count > 0 ? trimTrailingZeros($leftSum) : null,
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
            callback: static fn(ClosedTradeRow $left, ClosedTradeRow $right): int => $right->netPnl <=> $left->netPnl,
        );

        $net = '0';
        $grossProfit = '0';
        $topWinners = [];
        $largestWinner = '0';

        foreach ($rows as $row) {
            $net = sum($net, $row->netPnl);

            if ($row->isWin()) {
                $grossProfit = sum($grossProfit, $row->netPnl);
                $topWinners[] = $row->netPnl;
            }
        }

        usort(
            array: $topWinners,
            callback: static fn(string $left, string $right): int => $right <=> $left,
        );
        $largestWinner = $topWinners[0] ?? '0';
        $top1 = $this->sumTop(values: $topWinners, count: 1);
        $top3 = $this->sumTop(values: $topWinners, count: 3);
        $top5 = $this->sumTop(values: $topWinners, count: 5);
        $topFivePercentCount = max(1, (int) ceil(count($rows) * 0.05));
        $topFivePercent = $this->sumTop(values: $topWinners, count: $topFivePercentCount);

        return new ConcentrationReport(
            totalTrades: count($rows),
            netPnl: trimTrailingZeros($net),
            netWithoutTop1: trimTrailingZeros(subtract($net, $top1)),
            netWithoutTop3: trimTrailingZeros(subtract($net, $top3)),
            netWithoutTop5: trimTrailingZeros(subtract($net, $top5)),
            largestWinner: trimTrailingZeros($largestWinner),
            largestWinnerShare: Math::greaterThan($grossProfit, 0) ? trimTrailingZeros(divide(multiply($largestWinner, 100), $grossProfit)) : null,
            topFivePercentShare: Math::greaterThan($grossProfit, 0) ? trimTrailingZeros(divide(multiply($topFivePercent, 100), $grossProfit)) : null,
            tradesFor50Percent: $this->tradesToReach(rows: $sorted, targetShare: 50),
            tradesFor80Percent: $this->tradesToReach(rows: $sorted, targetShare: 80),
        );
    }

    /**
     * @param  list<string>  $values
     */
    private function sumTop(array $values, int $count): string
    {
        $sum = '0';

        foreach (array_slice($values, 0, $count) as $value) {
            $sum = sum($sum, $value);
        }

        return $sum;
    }

    /**
     * @param  list<ClosedTradeRow>  $rows
     */
    private function tradesToReach(array $rows, int $targetShare): ?int
    {
        $grossProfit = '0';

        foreach ($rows as $row) {
            if ($row->isWin()) {
                $grossProfit = sum($grossProfit, $row->netPnl);
            }
        }

        if (!Math::greaterThan($grossProfit, 0)) {
            return null;
        }

        $target = divide(multiply($grossProfit, (string) $targetShare), 100);
        $cumulative = '0';

        foreach ($rows as $index => $row) {
            if (!$row->isWin()) {
                continue;
            }

            $cumulative = sum($cumulative, $row->netPnl);

            if (Math::greaterThanOrEqual($cumulative, $target)) {
                return $index + 1;
            }
        }

        return null;
    }

    private function metricDelta(
        string $label,
        string|int|null $current,
        string|int|null $baseline,
        string $suffix,
        bool $higherIsBetter,
    ): MetricDelta {
        $currentValue = $current === null ? null : trimTrailingZeros($current);
        $baselineValue = $baseline === null ? null : trimTrailingZeros($baseline);
        $delta = null;

        if ($currentValue !== null && $baselineValue !== null && !isZero($baselineValue)) {
            $delta = trimTrailingZeros(divide(
                multiply(subtract($currentValue, $baselineValue), 100),
                $this->absolute($baselineValue),
            ));
        }

        return new MetricDelta(
            label: $label,
            current: $currentValue === null ? '—' : $this->format($currentValue) . $suffix,
            baseline: $baselineValue === null ? '—' : $this->format($baselineValue) . $suffix,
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
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl <=> $left->netPnl,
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
                $risk === null                       => 'none',
                Math::lessThanOrEqual($risk, '0.25') => '0.25',
                Math::lessThanOrEqual($risk, '0.50') => '0.50',
                Math::lessThanOrEqual($risk, '0.75') => '0.75',
                default                              => 'above',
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
                Math::lessThan($r, -2) => 0,
                Math::lessThan($r, -1) => 1,
                Math::lessThan($r, 0)  => 2,
                Math::lessThan($r, 1)  => 3,
                Math::lessThan($r, 2)  => 4,
                Math::lessThan($r, 3)  => 5,
                default                => 6,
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
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl <=> $left->netPnl,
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
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl <=> $left->netPnl,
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
        $net = '0';
        $rSum = '0';
        $rCount = 0;
        $grossProfit = '0';
        $grossLoss = '0';

        foreach ($rows as $row) {
            $net = sum($net, $row->netPnl);

            if ($row->isWin()) {
                $wins++;
                $grossProfit = sum($grossProfit, $row->netPnl);
            } elseif ($row->isLoss()) {
                $grossLoss = sum($grossLoss, $this->absolute($row->netPnl));
            }

            if ($row->rMultiple !== null) {
                $rSum = sum($rSum, $row->rMultiple);
                $rCount++;
            }
        }

        return new BreakdownRow(
            key: $key,
            label: $label,
            count: $count,
            wins: $wins,
            netPnl: trimTrailingZeros($net),
            avgR: $rCount > 0 ? trimTrailingZeros(divide($rSum, (string) $rCount)) : null,
            winRate: $count > 0 ? trimTrailingZeros(divide(multiply((string) $wins, 100), (string) $count)) : null,
            profitFactor: Math::greaterThan($grossLoss, 0) ? trimTrailingZeros(divide($grossProfit, $grossLoss)) : null,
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
        $net = '0';
        $rSum = '0';
        $rCount = 0;
        $wins = 0;

        foreach ($rows as $row) {
            $net = sum($net, $row->netPnl);

            if ($row->isWin()) {
                $wins++;
            }

            if ($row->rMultiple !== null) {
                $rSum = sum($rSum, $row->rMultiple);
                $rCount++;
            }
        }

        return new BehaviorComparison(
            label: $label,
            count: $count,
            netPnl: trimTrailingZeros($net),
            avgR: $rCount > 0 ? trimTrailingZeros(divide($rSum, (string) $rCount)) : null,
            winRate: $count > 0 ? trimTrailingZeros(divide(multiply((string) $wins, 100), (string) $count)) : '0',
        );
    }

    /**
     * Return the absolute value of a numeric string.
     */
    private function absolute(string $value): string
    {
        return Math::lessThan($value, 0) ? multiply($value, '-1') : $value;
    }

    /**
     * Format a numeric string for metric display.
     */
    private function format(string $value): string
    {
        return number_format((float) $value, 2);
    }
}
