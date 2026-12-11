<?php

namespace App\Livewire;

use App\Domain\Data\ReportFilter;
use App\Models\Account;
use App\Models\Trade;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\TimezoneContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
final class Dashboard extends Component
{
    /**
     * Render the Taursa overview.
     */
    public function render(): View
    {
        $selectedAccount = app(SelectedAccount::class)->account();

        if ($selectedAccount === null) {
            return view(view: 'livewire.dashboard', data: [
                'report'          => null,
                'selectedAccount' => null,
                'equityChart'     => null,
                'rChart'          => null,
                'recentTrades'    => collect(),
                'accountCount'    => 0,
                'tradeCount'      => 0,
                'openTradeCount'  => 0,
            ])->title('Dashboard');
        }

        $accountId = $selectedAccount->id;
        $report = app(AnalyticsService::class)->build(filter: new ReportFilter(
            accountId: $accountId,
            timezone: app(TimezoneContext::class)->get(),
        ));

        return view(view: 'livewire.dashboard', data: [
            'report'          => $report,
            'selectedAccount' => $selectedAccount,
            'equityChart'     => app(ChartData::class)->equity(report: $report),
            'rChart'          => app(ChartData::class)->rDistribution(report: $report),
            'recentTrades'    => Trade::query()
                ->with(relations: ['account', 'symbol'])
                ->forAccount($accountId)
                ->orderByDesc(column: (new Trade)->qualifyColumn(column: 'opened_at'))
                ->limit(6)
                ->get(),
            'accountCount'   => Account::query()->count(),
            'tradeCount'     => Trade::query()->forAccount($accountId)->count(),
            'openTradeCount' => Trade::query()->forAccount($accountId)->withStatus('open')->count(),
        ])->title('Dashboard');
    }
}
