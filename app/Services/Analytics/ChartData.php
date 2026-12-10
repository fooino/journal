<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Domain\Data\BreakdownRow;
use App\Domain\Data\DistributionBucket;
use App\Domain\Data\EquityPoint;
use App\Domain\Data\PerformanceReport;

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
                'labels' => array_map(static fn (EquityPoint $point): string => $point->label, $report->equityCurve),
                'datasets' => [[
                    'label' => 'Equity',
                    'data' => array_map(static fn (EquityPoint $point): float => $point->equity->toFloat(), $report->equityCurve),
                    'borderColor' => '#ff6b00',
                    'backgroundColor' => 'rgba(255, 107, 0, 0.10)',
                    'pointBackgroundColor' => '#ff6b00',
                    'pointBorderColor' => '#08080a',
                    'pointRadius' => 0,
                    'pointHoverRadius' => 3,
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.24,
                ]],
            ],
            'options' => $this->lineOptions(),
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
                'labels' => array_map(static fn (DistributionBucket $bucket): string => $bucket->label, $report->rDistribution),
                'datasets' => [[
                    'label' => 'Trades',
                    'data' => array_map(static fn (DistributionBucket $bucket): int => $bucket->count, $report->rDistribution),
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                    'borderRadius' => 0,
                    'barPercentage' => 0.74,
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
            static fn (BreakdownRow $row): string => $row->netPnl->isNegative() ? '#ff453a' : '#30d158',
            $rows,
        );

        return [
            'type' => 'bar',
            'data' => [
                'labels' => array_map(static fn (BreakdownRow $row): string => $row->label, $rows),
                'datasets' => [[
                    'label' => 'Net P&L',
                    'data' => array_map(static fn (BreakdownRow $row): float => $row->netPnl->toFloat(), $rows),
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                    'borderRadius' => 0,
                    'barPercentage' => 0.7,
                ]],
            ],
            'options' => $this->barOptions(horizontal: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lineOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => [
                'legend' => ['display' => false],
                'tooltip' => ['backgroundColor' => '#15151a', 'borderColor' => '#35353e', 'borderWidth' => 1, 'titleColor' => '#f3f3f5', 'bodyColor' => '#8c8c96'],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                    'ticks' => ['color' => '#5b5b64', 'maxRotation' => 0, 'autoSkip' => true, 'maxTicksLimit' => 7],
                ],
                'y' => [
                    'grid' => ['color' => 'rgba(255,255,255,0.05)'],
                    'border' => ['display' => false],
                    'ticks' => ['color' => '#5b5b64'],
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
            'grid' => ['color' => 'rgba(255,255,255,0.05)', 'drawBorder' => false],
            'border' => ['display' => false],
            'ticks' => ['color' => '#5b5b64', 'precision' => 0],
        ];
        $labelAxis = [
            'grid' => ['display' => false],
            'border' => ['display' => false],
            'ticks' => ['color' => '#8c8c96', 'font' => ['size' => 10]],
        ];

        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'indexAxis' => $horizontal ? 'y' : 'x',
            'plugins' => [
                'legend' => ['display' => false],
                'tooltip' => ['backgroundColor' => '#15151a', 'borderColor' => '#35353e', 'borderWidth' => 1, 'titleColor' => '#f3f3f5', 'bodyColor' => '#8c8c96'],
            ],
            'scales' => $horizontal
                ? ['x' => $valueAxis, 'y' => $labelAxis]
                : ['x' => $labelAxis, 'y' => $valueAxis],
        ];
    }
}
