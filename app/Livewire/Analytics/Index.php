<?php

namespace App\Livewire\Analytics;

use App\Domain\Data\ReportFilter;
use App\Models\Symbol;
use App\Models\Tag;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\LocalDateTime;
use App\Support\Timezone\TimezoneContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Title('Analytics')]
final class Index extends Component
{
    #[Url(as: 'symbol', except: '')]
    public string $symbol = '';

    #[Url(as: 'tag', except: '')]
    public string $tag = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    #[Url(as: 'tab', except: 'overview')]
    public string $tab = 'overview';

    #[Url(as: 'baseline', except: 30)]
    public int $baselineDays = 30;

    /**
     * Reset every report filter.
     */
    public function clearFilters(): void
    {
        $this->reset(['symbol', 'tag', 'from', 'to']);
    }

    /**
     * Render the performance report.
     */
    public function render(): View
    {
        $selectedAccount = app(SelectedAccount::class)->account();

        if ($selectedAccount === null) {
            return view(view: 'livewire.analytics.empty')->title('Analytics');
        }

        $localDateTime = app(LocalDateTime::class);
        $fromUtc = null;
        $toUtc = null;

        try {
            $fromUtc = $this->from === '' ? null : $localDateTime->toUtc(value: $this->from);
            $toUtc = $this->to === '' ? null : $localDateTime->toUtc(value: $this->to)->addDay();
        } catch (Throwable) {
            $fromUtc = null;
            $toUtc = null;
        }

        $filter = new ReportFilter(
            accountId: $selectedAccount->id,
            symbolId: $this->symbol === '' ? null : (int) $this->symbol,
            tagId: $this->tag === '' ? null : (int) $this->tag,
            fromUtc: $fromUtc,
            toUtc: $toUtc,
            timezone: app(TimezoneContext::class)->get(),
        );

        $analytics = app(AnalyticsService::class);
        $report = $analytics->build(filter: $filter);
        $baseline = $analytics->compare(filter: $filter, baselineDays: $this->baselineDays);
        $charts = app(ChartData::class);

        return view(view: 'livewire.analytics.index', data: [
            'report'   => $report,
            'baseline' => $baseline,
            'tabs'     => [
                'overview'    => 'Overview',
                'performance' => 'Performance',
                'behavior'    => 'Behavior',
                'timing'      => 'Timing',
                'advanced'    => 'Advanced',
            ],
            'equityChart'     => $charts->equity(report: $report),
            'rChart'          => $charts->rDistribution(report: $report),
            'symbolChart'     => $charts->breakdown(rows: $report->breakdowns['symbol']),
            'riskChart'       => $charts->breakdown(rows: $report->breakdowns['risk']),
            'exitChart'       => $charts->exitEfficiency(report: $report->exitEfficiency),
            'paretoChart'     => $charts->pareto(rows: $report->rows),
            'monteCarloChart' => $charts->monteCarlo(report: $report->monteCarlo),
            'selectedAccount' => $selectedAccount,
            'guardrailChart'  => $selectedAccount !== null && ($selectedAccount->maxDrawdownFloor() !== null || $selectedAccount->dailyDrawdownFloor() !== null || $selectedAccount->targetLevel() !== null)
                ? $charts->accountGuardrails(report: $report, account: $selectedAccount)
                : null,
            'symbols'    => Symbol::query()->orderedByPriority()->get(['id', 'name']),
            'tags'       => Tag::query()->orderBy(column: 'name')->get(['id', 'name']),
            'hasFilters' => $this->symbol !== '' || $this->tag !== '' || $this->from !== '' || $this->to !== '',
        ])->title('Analytics');
    }
}
