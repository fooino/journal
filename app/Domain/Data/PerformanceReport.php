<?php

declare(strict_types=1);

namespace App\Domain\Data;

/**
 * Complete report payload used by the dashboard and analytics page.
 */
final readonly class PerformanceReport
{
    /**
     * @param  list<EquityPoint>  $equityCurve
     * @param  list<DistributionBucket>  $rDistribution
     * @param  array<string, list<BreakdownRow>>  $breakdowns
     * @param  list<ClosedTradeRow>  $rows
     */
    public function __construct(
        public PerformanceSummary $summary,
        public array $equityCurve,
        public array $rDistribution,
        public array $breakdowns,
        public ManagementSummary $management,
        public ExitEfficiencyReport $exitEfficiency,
        public ConcentrationReport $concentration,
        public AdvancedMetrics $advanced,
        public MonteCarloReport $monteCarlo,
        public array $rows,
    ) {}
}
