<?php

namespace App\Livewire\Analytics;

use Fooino\Core\Facades\Math;

use App\Actions\News\SyncEconomicEventsAction;
use App\Enums\TradeStatus;
use App\Models\EconomicEvent;
use App\Models\Symbol;
use App\Models\Trade;
use App\Services\Analytics\ForexSessionResolver;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\LocalDateTime;
use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Title('News timeline')]
final class Timeline extends Component
{
    #[Url(as: 'symbol', except: '')]
    public string $symbol = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    public string|null $newsError = null;

    public string|null $lastSyncedAt = null;

    /**
     * Set the default range and refresh the high-impact calendar.
     */
    public function mount(): void
    {
        $timezone = app(TimezoneContext::class)->get();

        if ($this->from === '') {
            $this->from = CarbonImmutable::now($timezone)->subDays(14)->toDateString();
        }

        if ($this->to === '') {
            $this->to = CarbonImmutable::now($timezone)->toDateString();
        }

        if (!app()->runningUnitTests()) {
            $this->refreshNews();
        }
    }

    /**
     * Dispatch a chart refresh when a filter changes.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['symbol', 'from', 'to'], true)) {
            $this->dispatch('timeline:render', data: $this->timelinePayload());
        }
    }

    /**
     * Fetch the calendar when the sync window has expired.
     */
    public function refreshNews(): void
    {
        try {
            $sync = app(SyncEconomicEventsAction::class);
            $sync->execute();
            $this->lastSyncedAt = $sync->lastSyncedAt()?->setTimezone(app(TimezoneContext::class)->get())->format('M j, H:i');
            $this->newsError = null;

            if (!app()->runningUnitTests()) {
                $this->dispatch('timeline:render', data: $this->timelinePayload());
            }
        } catch (Throwable $exception) {
            $this->newsError = $exception->getMessage();
        }
    }

    /**
     * Render the event timeline.
     */
    public function render(): View
    {
        $payload = $this->timelinePayload();
        $timezone = app(TimezoneContext::class)->get();
        $fromUtc = $this->fromUtc();
        $toUtc = $this->toUtc();
        $events = $this->events(from: $fromUtc, to: $toUtc);

        return view(view: 'livewire.analytics.timeline', data: [
            'symbols'      => Symbol::query()->orderedByPriority()->get(['id', 'name']),
            'events'       => $events,
            'timelineData' => $payload,
            'chartHeight'  => max(280, 64 + count($payload['positions']) * 34),
            'timezone'     => $timezone,
            'lastSyncedAt' => $this->lastSyncedAt,
        ])->title('News timeline');
    }

    /**
     * Build the JSON-safe timeline payload for Chart.js.
     *
     * @return array<string, mixed>
     */
    private function timelinePayload(): array
    {
        $fromUtc = $this->fromUtc();
        $toUtc = $this->toUtc();
        $timezone = app(TimezoneContext::class)->get();
        $accountId = app(SelectedAccount::class)->id();
        $symbolId = $this->symbol === '' ? null : (int) $this->symbol;

        $trades = Trade::query()
            ->with(relations: ['symbol', 'account'])
            ->whereIn(column: (new Trade)->qualifyColumn(column: 'status'), values: [TradeStatus::Open->value, TradeStatus::Closed->value])
            ->where(column: (new Trade)->qualifyColumn(column: 'opened_at'), operator: '<=', value: $toUtc)
            ->where(function ($query) use ($fromUtc): void {
                $query->whereNull(columns: $query->qualifyColumn(column: 'closed_at'))->orWhere(column: $query->qualifyColumn(column: 'closed_at'), operator: '>=', value: $fromUtc);
            })
            ->forAccount($accountId)
            ->when($symbolId !== null, fn($query) => $query->where(column: $query->qualifyColumn(column: 'symbol_id'), value: $symbolId))
            ->orderBy(column: (new Trade)->qualifyColumn(column: 'opened_at'))
            ->limit(40)
            ->get();

        $positions = [];

        foreach ($trades as $trade) {
            if ($trade->opened_at === null) {
                continue;
            }

            $symbol = $trade->symbol;
            $account = $trade->account;

            if ($symbol === null || $account === null) {
                continue;
            }

            $end = $trade->closed_at ?? CarbonImmutable::now();
            $pnl = $trade->net_pnl;
            $pnlValue = $pnl === null ? null : (float) $pnl;
            $color = $pnl !== null && Math::greaterThan($pnl, 0) ? '#30d158' : ($pnl !== null && Math::lessThan($pnl, 0) ? '#ff453a' : '#ff6b00');

            $positions[] = [
                'label'    => $symbol->name . ' #' . $trade->id,
                'symbol'   => $symbol->name,
                'account'  => $account->name,
                'side'     => $trade->direction->label(),
                'status'   => $trade->status->label(),
                'start'    => $trade->opened_at->getTimestampMs(),
                'end'      => $end->getTimestampMs(),
                'open'     => $trade->closed_at === null,
                'pnl'      => $pnlValue,
                'pnlLabel' => $pnl !== null ? number_format((float) $pnl, 2) : '—',
                'currency' => $account->currency,
                'rLabel'   => $trade->r_multiple !== null ? number_format((float) $trade->r_multiple, 2) : null,
                'color'    => $color,
            ];
        }

        $events = [];
        $eventRows = $this->events(from: $fromUtc, to: $toUtc);

        foreach ($eventRows as $event) {
            $events[] = [
                'title'     => $event->title,
                'currency'  => $event->currency,
                'time'      => $event->scheduled_at->getTimestampMs(),
                'timeLabel' => $event->scheduled_at->setTimezone($timezone)->format('M j, H:i'),
                'actual'    => $event->actual,
                'forecast'  => $event->forecast,
                'previous'  => $event->previous,
                'unit'      => $event->unit,
                'impact'    => 'high',
            ];
        }

        return [
            'positions' => $positions,
            'events'    => $events,
            'sessions'  => app(ForexSessionResolver::class)->between(from: $fromUtc, to: $toUtc),
            'range'     => [
                'min' => $fromUtc->getTimestampMs(),
                'max' => $toUtc->getTimestampMs(),
            ],
        ];
    }

    /**
     * @return Collection<int, EconomicEvent>
     */
    private function events(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return EconomicEvent::query()
            ->where(column: (new EconomicEvent)->qualifyColumn(column: 'impact'), value: 'high')
            ->betweenUtc(from: $from, to: $to)
            ->orderBy(column: (new EconomicEvent)->qualifyColumn(column: 'scheduled_at'))
            ->get();
    }

    private function fromUtc(): CarbonImmutable
    {
        try {
            return app(LocalDateTime::class)->toUtc(value: $this->from);
        } catch (Throwable) {
            return CarbonImmutable::now()->subDays(14)->startOfDay();
        }
    }

    private function toUtc(): CarbonImmutable
    {
        try {
            return app(LocalDateTime::class)->toUtc(value: $this->to)->addDay();
        } catch (Throwable) {
            return CarbonImmutable::now()->endOfDay();
        }
    }
}
