<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Domain\Data\ReportFilter;
use App\Models\Account;
use App\Models\Trade;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Support\Timezone\TimezoneContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
final class Dashboard extends Component
{
    /**
     * Render the journal overview.
     */
    public function render(): View
    {
        $report = app(AnalyticsService::class)->build(filter: new ReportFilter(
            timezone: app(TimezoneContext::class)->get(),
        ));

        return view(view: 'livewire.dashboard', data: [
            'report' => $report,
            'equityChart' => app(ChartData::class)->equity(report: $report),
            'rChart' => app(ChartData::class)->rDistribution(report: $report),
            'recentTrades' => Trade::query()
                ->with(relations: ['account', 'symbol'])
                ->orderByDesc('opened_at')
                ->limit(6)
                ->get(),
            'accountCount' => Account::query()->where('is_archived', false)->count(),
            'tradeCount' => Trade::query()->count(),
            'openTradeCount' => Trade::query()->where('status', 'open')->count(),
        ])->title('Dashboard');
    }
}
