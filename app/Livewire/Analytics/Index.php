<?php

declare(strict_types=1);

namespace App\Livewire\Analytics;

use App\Domain\Data\ReportFilter;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\Tag;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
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
    #[Url(as: 'account', except: '')]
    public string $account = '';

    #[Url(as: 'symbol', except: '')]
    public string $symbol = '';

    #[Url(as: 'tag', except: '')]
    public string $tag = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    /**
     * Reset every report filter.
     */
    public function clearFilters(): void
    {
        $this->reset(['account', 'symbol', 'tag', 'from', 'to']);
    }

    /**
     * Render the performance report.
     */
    public function render(): View
    {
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
            accountId: $this->account === '' ? null : (int) $this->account,
            symbolId: $this->symbol === '' ? null : (int) $this->symbol,
            tagId: $this->tag === '' ? null : (int) $this->tag,
            fromUtc: $fromUtc,
            toUtc: $toUtc,
            timezone: app(TimezoneContext::class)->get(),
        );

        $report = app(AnalyticsService::class)->build(filter: $filter);
        $charts = app(ChartData::class);

        return view(view: 'livewire.analytics.index', data: [
            'report' => $report,
            'equityChart' => $charts->equity(report: $report),
            'rChart' => $charts->rDistribution(report: $report),
            'symbolChart' => $charts->breakdown(rows: $report->breakdowns['symbol']),
            'accounts' => Account::query()->orderBy('name')->get(['id', 'name', 'currency']),
            'symbols' => Symbol::query()->orderBy('name')->get(['id', 'name']),
            'tags' => Tag::query()->orderBy('name')->get(['id', 'name']),
            'hasFilters' => $this->account !== '' || $this->symbol !== '' || $this->tag !== '' || $this->from !== '' || $this->to !== '',
        ])->title('Analytics');
    }
}
