<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Domain\Data\BreakdownRow;
use App\Domain\Data\ClosedTradeRow;
use App\Domain\Data\DistributionBucket;
use App\Domain\Data\EquityPoint;
use App\Domain\Data\ExitEfficiencyPoint;
use App\Domain\Data\ExitEfficiencyReport;
use App\Domain\Data\MonteCarloBand;
use App\Domain\Data\MonteCarloReport;
use App\Domain\Data\PerformanceReport;
use App\Domain\ValueObjects\Decimal;

final readonly class ChartData
{
    /**
     * Build the Chart.js configuration for the equity curve.
     *
     * @return array<string, mixed>
     */
    public function equity(PerformanceReport $report): array
    {
        return [
            'type' => 'line',
            'data' => [
                'labels'   => array_map(static fn(EquityPoint $point): string => $point->label, $report->equityCurve),
                'datasets' => [[
                    'label'                => 'Equity',
                    'data'                 => array_map(static fn(EquityPoint $point): float => $point->equity->toFloat(), $report->equityCurve),
                    'borderColor'          => '#ff6b00',
                    'backgroundColor'      => 'rgba(255, 107, 0, 0.10)',
                    'pointBackgroundColor' => '#ff6b00',
                    'pointBorderColor'     => '#08080a',
                    'pointRadius'          => 0,
                    'pointHoverRadius'     => 3,
                    'borderWidth'          => 2,
                    'fill'                 => true,
                    'tension'              => 0.24,
                ]],
            ],
            'options' => $this->lineOptions(),
        ];
    }

    /**
     * Plot the balance against prop-account failure and target lines.
     *
     * @return array<string, mixed>
     */
    public function accountGuardrails(PerformanceReport $report, \App\Models\Account $account): array
    {
        $labels = array_map(static fn(EquityPoint $point): string => $point->label, $report->equityCurve);
        $equity = array_map(static fn(EquityPoint $point): float => $point->equity->toFloat(), $report->equityCurve);
        $labels[] = 'Current';
        $equity[] = $account->current_balance->toFloat();

        $datasets = [[
            'label'           => 'Current balance',
            'data'            => $equity,
            'borderColor'     => '#ff6b00',
            'backgroundColor' => 'rgba(255, 107, 0, 0.08)',
            'borderWidth'     => 2,
            'pointRadius'     => 0,
            'fill'            => true,
            'tension'         => 0.2,
        ]];

        $lines = [
            ['label' => 'Max drawdown floor', 'value' => $account->maxDrawdownFloor(), 'color' => '#ff453a'],
            ['label' => 'Daily drawdown floor', 'value' => $account->dailyDrawdownFloor(), 'color' => '#ffd60a'],
            ['label' => 'Profit target', 'value' => $account->targetLevel(), 'color' => '#30d158'],
        ];

        foreach ($lines as $line) {
            if ($line['value'] === null) {
                continue;
            }

            $datasets[] = [
                'label'       => $line['label'],
                'data'        => array_fill(0, count($labels), $line['value']->toFloat()),
                'borderColor' => $line['color'],
                'borderDash'  => [5, 4],
                'borderWidth' => 1,
                'pointRadius' => 0,
                'fill'        => false,
            ];
        }

        $options = $this->lineOptions();
        $options['plugins']['legend']['display'] = true;
        $options['plugins']['legend']['labels'] = ['color' => '#b7b7c2', 'boxWidth' => 10, 'font' => ['size' => 10]];

        return [
            'type'    => 'line',
            'data'    => ['labels' => $labels, 'datasets' => $datasets],
            'options' => $options,
        ];
    }

    /**
     * Build the R-multiple distribution bar chart.
     *
     * @return array<string, mixed>
     */
    public function rDistribution(PerformanceReport $report): array
    {
        $colors = ['#ff453a', '#ff6b5a', '#a35a45', '#5a5a64', '#6a9a5b', '#30d158', '#64d2ff'];

        return [
            'type' => 'bar',
            'data' => [
                'labels'   => array_map(static fn(DistributionBucket $bucket): string => $bucket->label, $report->rDistribution),
                'datasets' => [[
                    'label'           => 'Trades',
                    'data'            => array_map(static fn(DistributionBucket $bucket): int => $bucket->count, $report->rDistribution),
                    'backgroundColor' => $colors,
                    'borderWidth'     => 0,
                    'borderRadius'    => 0,
                    'barPercentage'   => 0.74,
                ]],
            ],
            'options' => $this->barOptions(horizontal: false),
        ];
    }

    /**
     * Build a horizontal net P&L breakdown chart.
     *
     * @param  list<BreakdownRow>  $rows
     * @return array<string, mixed>
     */
    public function breakdown(array $rows, int $limit = 8): array
    {
        $rows = array_slice($rows, 0, $limit);
        $colors = array_map(
            static fn(BreakdownRow $row): string => $row->netPnl->isNegative() ? '#ff453a' : '#30d158',
            $rows,
        );

        return [
            'type' => 'bar',
            'data' => [
                'labels'   => array_map(static fn(BreakdownRow $row): string => $row->label, $rows),
                'datasets' => [[
                    'label'           => 'Net P&L',
                    'data'            => array_map(static fn(BreakdownRow $row): float => $row->netPnl->toFloat(), $rows),
                    'backgroundColor' => $colors,
                    'borderWidth'     => 0,
                    'borderRadius'    => 0,
                    'barPercentage'   => 0.7,
                ]],
            ],
            'options' => $this->barOptions(horizontal: true),
        ];
    }

    /**
     * Build the MFE-versus-realized scatter chart.
     *
     * @return array<string, mixed>
     */
    public function exitEfficiency(ExitEfficiencyReport $report): array
    {
        $points = array_map(
            static fn(ExitEfficiencyPoint $point): array => [
                'x' => $point->mfeR->toFloat(),
                'y' => $point->realizedR->toFloat(),
            ],
            $report->points,
        );

        $max = 0.0;

        foreach ($report->points as $point) {
            $max = max($max, $point->mfeR->toFloat(), $point->realizedR->toFloat());
        }

        $max = max(1.0, ceil($max));

        return [
            'type' => 'scatter',
            'data' => [
                'datasets' => [
                    [
                        'label'            => 'Trades',
                        'data'             => $points,
                        'backgroundColor'  => 'rgba(255, 107, 0, 0.65)',
                        'borderColor'      => '#ff6b00',
                        'pointRadius'      => 4,
                        'pointHoverRadius' => 6,
                    ],
                    [
                        'type'        => 'line',
                        'label'       => 'Perfect capture',
                        'data'        => [['x' => 0, 'y' => 0], ['x' => $max, 'y' => $max]],
                        'borderColor' => 'rgba(140, 140, 150, 0.45)',
                        'borderDash'  => [4, 4],
                        'borderWidth' => 1,
                        'pointRadius' => 0,
                        'fill'        => false,
                    ],
                ],
            ],
            'options' => [
                'responsive'          => true,
                'maintainAspectRatio' => false,
                'plugins'             => [
                    'legend'  => ['display' => true, 'labels' => ['color' => '#8c8c96', 'boxWidth' => 10]],
                    'tooltip' => ['backgroundColor' => '#15151a', 'borderColor' => '#35353e', 'borderWidth' => 1, 'titleColor' => '#f3f3f5', 'bodyColor' => '#8c8c96'],
                ],
                'scales' => [
                    'x' => [
                        'title' => ['display' => true, 'text' => 'MFE (R)', 'color' => '#5b5b64'],
                        'grid'  => ['color' => 'rgba(255,255,255,0.05)'],
                        'ticks' => ['color' => '#5b5b64'],
                    ],
                    'y' => [
                        'title' => ['display' => true, 'text' => 'Realized R', 'color' => '#5b5b64'],
                        'grid'  => ['color' => 'rgba(255,255,255,0.05)'],
                        'ticks' => ['color' => '#5b5b64'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Build the concentration Pareto chart from the largest winners.
     *
     * @param  list<ClosedTradeRow>  $rows
     * @return array<string, mixed>
     */
    public function pareto(array $rows): array
    {
        $sorted = $rows;
        usort(
            array: $sorted,
            callback: static fn(ClosedTradeRow $left, ClosedTradeRow $right): int => $right->netPnl->compare($left->netPnl),
        );
        $sorted = array_slice($sorted, 0, 30);

        $net = Decimal::zero();
        $cumulative = [];

        foreach ($sorted as $row) {
            $net = $net->add($row->netPnl);
            $cumulative[] = $net->toFloat();
        }

        return [
            'type' => 'bar',
            'data' => [
                'labels'   => array_map(static fn(ClosedTradeRow $row): string => $row->symbol . ' #' . $row->id, $sorted),
                'datasets' => [
                    [
                        'label'           => 'Trade P&L',
                        'data'            => array_map(static fn(ClosedTradeRow $row): float => $row->netPnl->toFloat(), $sorted),
                        'backgroundColor' => array_map(static fn(ClosedTradeRow $row): string => $row->netPnl->isNegative() ? '#ff453a' : '#30d158', $sorted),
                        'borderWidth'     => 0,
                        'borderRadius'    => 0,
                    ],
                    [
                        'type'            => 'line',
                        'label'           => 'Cumulative',
                        'data'            => $cumulative,
                        'borderColor'     => '#ff6b00',
                        'backgroundColor' => '#ff6b00',
                        'pointRadius'     => 0,
                        'borderWidth'     => 2,
                        'yAxisID'         => 'y1',
                    ],
                ],
            ],
            'options' => [
                'responsive'          => true,
                'maintainAspectRatio' => false,
                'plugins'             => [
                    'legend'  => ['display' => true, 'labels' => ['color' => '#8c8c96', 'boxWidth' => 10]],
                    'tooltip' => ['backgroundColor' => '#15151a', 'borderColor' => '#35353e', 'borderWidth' => 1, 'titleColor' => '#f3f3f5', 'bodyColor' => '#8c8c96'],
                ],
                'scales' => [
                    'x'  => ['grid' => ['display' => false], 'ticks' => ['color' => '#5b5b64', 'maxRotation' => 45]],
                    'y'  => ['grid' => ['color' => 'rgba(255,255,255,0.05)'], 'ticks' => ['color' => '#5b5b64']],
                    'y1' => ['position' => 'right', 'grid' => ['display' => false], 'ticks' => ['color' => '#5b5b64']],
                ],
            ],
        ];
    }

    /**
     * Build the Monte Carlo percentile-band chart.
     *
     * @return array<string, mixed>
     */
    public function monteCarlo(MonteCarloReport $report): array
    {
        return [
            'type' => 'line',
            'data' => [
                'labels'   => array_map(static fn(MonteCarloBand $band): int => $band->step + 1, $report->bands),
                'datasets' => [
                    [
                        'label'           => '95th percentile',
                        'data'            => array_map(static fn(MonteCarloBand $band): float => $band->p95->toFloat(), $report->bands),
                        'borderColor'     => 'rgba(48, 209, 88, 0.7)',
                        'backgroundColor' => 'rgba(48, 209, 88, 0.05)',
                        'borderWidth'     => 1,
                        'pointRadius'     => 0,
                        'fill'            => '+1',
                    ],
                    [
                        'label'           => 'Median',
                        'data'            => array_map(static fn(MonteCarloBand $band): float => $band->p50->toFloat(), $report->bands),
                        'borderColor'     => '#ff6b00',
                        'backgroundColor' => 'transparent',
                        'borderWidth'     => 2,
                        'pointRadius'     => 0,
                    ],
                    [
                        'label'           => '5th percentile',
                        'data'            => array_map(static fn(MonteCarloBand $band): float => $band->p5->toFloat(), $report->bands),
                        'borderColor'     => 'rgba(255, 69, 58, 0.7)',
                        'backgroundColor' => 'rgba(255, 69, 58, 0.05)',
                        'borderWidth'     => 1,
                        'pointRadius'     => 0,
                        'fill'            => false,
                    ],
                ],
            ],
            'options' => $this->lineOptions(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lineOptions(): array
    {
        return [
            'responsive'          => true,
            'maintainAspectRatio' => false,
            'interaction'         => ['mode' => 'index', 'intersect' => false],
            'plugins'             => [
                'legend'  => ['display' => false],
                'tooltip' => ['backgroundColor' => '#15151a', 'borderColor' => '#35353e', 'borderWidth' => 1, 'titleColor' => '#f3f3f5', 'bodyColor' => '#8c8c96'],
            ],
            'scales' => [
                'x' => [
                    'grid'   => ['display' => false],
                    'border' => ['display' => false],
                    'ticks'  => ['color' => '#5b5b64', 'maxRotation' => 0, 'autoSkip' => true, 'maxTicksLimit' => 7],
                ],
                'y' => [
                    'grid'   => ['color' => 'rgba(255,255,255,0.05)'],
                    'border' => ['display' => false],
                    'ticks'  => ['color' => '#5b5b64'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function barOptions(bool $horizontal): array
    {
        $valueAxis = [
            'grid'   => ['color' => 'rgba(255,255,255,0.05)', 'drawBorder' => false],
            'border' => ['display' => false],
            'ticks'  => ['color' => '#5b5b64', 'precision' => 0],
        ];
        $labelAxis = [
            'grid'   => ['display' => false],
            'border' => ['display' => false],
            'ticks'  => ['color' => '#8c8c96', 'font' => ['size' => 10]],
        ];

        return [
            'responsive'          => true,
            'maintainAspectRatio' => false,
            'indexAxis'           => $horizontal ? 'y' : 'x',
            'plugins'             => [
                'legend'  => ['display' => false],
                'tooltip' => ['backgroundColor' => '#15151a', 'borderColor' => '#35353e', 'borderWidth' => 1, 'titleColor' => '#f3f3f5', 'bodyColor' => '#8c8c96'],
            ],
            'scales' => $horizontal
                ? ['x' => $valueAxis, 'y' => $labelAxis]
                : ['x' => $labelAxis, 'y' => $valueAxis],
        ];
    }
}
