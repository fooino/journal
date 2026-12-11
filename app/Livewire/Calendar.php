<?php

namespace App\Livewire;

use Fooino\Core\Facades\Math;

use App\Enums\TradeStatus;
use App\Models\DailyNote;
use App\Models\Trade;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\LocalDateTime;
use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Title('Calendar')]
final class Calendar extends Component
{
    #[Url(as: 'month', except: '')]
    public string $month = '';

    public string|null $selectedDate = null;

    public string|null $preSessionNotes = null;

    public string|null $postSessionNotes = null;

    public string|null $marketNotes = null;

    /**
     * Start on the current local month.
     */
    public function mount(): void
    {
        if (!$this->isValidMonth(month: $this->month)) {
            $this->month = CarbonImmutable::now(app(TimezoneContext::class)->get())->format('Y-m');
        }
    }

    /**
     * Move to the previous month.
     */
    public function previousMonth(): void
    {
        $this->month = $this->monthStart()->subMonthNoOverflow()->format('Y-m');
        $this->closeDay();
    }

    /**
     * Move to the next month.
     */
    public function nextMonth(): void
    {
        $this->month = $this->monthStart()->addMonthNoOverflow()->format('Y-m');
        $this->closeDay();
    }

    /**
     * Return to the current month and select today.
     */
    public function goToToday(): void
    {
        $this->month = CarbonImmutable::now(app(TimezoneContext::class)->get())->format('Y-m');
        $this->selectDay(date: CarbonImmutable::now(app(TimezoneContext::class)->get())->toDateString());
    }

    /**
     * Open the daily-notes panel for a local date.
     */
    public function selectDay(string $date): void
    {
        try {
            $selected = CarbonImmutable::createFromFormat('Y-m-d', $date, app(TimezoneContext::class)->get());
        } catch (Throwable) {
            return;
        }

        if (!$selected instanceof CarbonImmutable) {
            return;
        }

        $this->selectedDate = $selected->toDateString();
        $note = DailyNote::query()->where(column: (new DailyNote)->qualifyColumn(column: 'note_date'), value: $this->selectedDate)->first();

        $this->preSessionNotes = $note?->pre_session_notes;
        $this->postSessionNotes = $note?->post_session_notes;
        $this->marketNotes = $note?->market_notes;
    }

    /**
     * Close the day panel without saving.
     */
    public function closeDay(): void
    {
        $this->selectedDate = null;
        $this->preSessionNotes = null;
        $this->postSessionNotes = null;
        $this->marketNotes = null;
        $this->resetValidation();
    }

    /**
     * Save the daily notes for the selected day.
     */
    public function saveNotes(): void
    {
        if ($this->selectedDate === null) {
            return;
        }

        $validated = $this->doValidation();

        DailyNote::query()->updateOrCreate(
            attributes: ['note_date' => $validated['selectedDate']],
            values: [
                'pre_session_notes'  => $validated['preSessionNotes'],
                'post_session_notes' => $validated['postSessionNotes'],
                'market_notes'       => $validated['marketNotes'],
            ],
        );

        $this->dispatch('notify', message: 'Daily notes saved.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->preSessionNotes = $this->preSessionNotes === null ? null : nullIfBlank(value: $this->preSessionNotes);
        $this->postSessionNotes = $this->postSessionNotes === null ? null : nullIfBlank(value: $this->postSessionNotes);
        $this->marketNotes = $this->marketNotes === null ? null : nullIfBlank(value: $this->marketNotes);

        return $this->validate([
            'selectedDate' => [
                'required',
                'date_format:Y-m-d',
            ],
            'preSessionNotes' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'postSessionNotes' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'marketNotes' => [
                'nullable',
                'string',
                'max:20000',
            ],
        ]);
    }

    /**
     * Render the month calendar and its daily aggregation.
     */
    public function render(): View
    {
        $timezone = app(TimezoneContext::class)->get();
        $monthStart = $this->monthStart();
        $monthEnd = $monthStart->endOfMonth();
        $gridStart = $monthStart->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $monthEnd->endOfWeek(CarbonImmutable::SUNDAY);
        $localDateTime = app(LocalDateTime::class);
        $startUtc = $localDateTime->toUtc(value: $gridStart->toDateString());
        $endUtc = $localDateTime->toUtc(value: $gridEnd->toDateString())->addDay();
        $accountId = app(SelectedAccount::class)->id();

        $openedTrades = Trade::query()
            ->with(relations: ['symbol', 'account'])
            ->whereIn(column: (new Trade)->qualifyColumn(column: 'status'), values: [TradeStatus::Open->value, TradeStatus::Closed->value])
            ->whereBetween(column: (new Trade)->qualifyColumn(column: 'opened_at'), values: [$startUtc, $endUtc])
            ->forAccount($accountId)
            ->get();

        $closedTrades = Trade::query()
            ->with(relations: ['symbol', 'account'])
            ->where(column: (new Trade)->qualifyColumn(column: 'status'), value: TradeStatus::Closed->value)
            ->whereNotNull(columns: (new Trade)->qualifyColumn(column: 'closed_at'))
            ->whereBetween(column: (new Trade)->qualifyColumn(column: 'closed_at'), values: [$startUtc, $endUtc])
            ->forAccount($accountId)
            ->get();

        $openedByDate = $openedTrades->groupBy(static function (Trade $trade) use ($timezone): string {
            if ($trade->opened_at === null) {
                return 'unknown';
            }

            return CarbonImmutable::instance($trade->opened_at)->setTimezone($timezone)->toDateString();
        });

        $closedByDate = $closedTrades->groupBy(static function (Trade $trade) use ($timezone): string {
            if ($trade->closed_at === null) {
                return 'unknown';
            }

            return CarbonImmutable::instance($trade->closed_at)->setTimezone($timezone)->toDateString();
        });

        $notes = DailyNote::query()
            ->whereBetween(column: (new DailyNote)->qualifyColumn(column: 'note_date'), values: [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->get()
            ->keyBy(static fn(DailyNote $note): string => $note->note_date->toDateString());

        $days = [];
        $monthlyNet = '0';
        $monthlyR = '0';
        $monthlyPositions = 0;
        $monthlyCloses = 0;
        $greenDays = 0;
        $redDays = 0;
        $bestDay = null;
        $worstDay = null;

        for ($date = $gridStart; $date->lessThanOrEqualTo($gridEnd); $date = $date->addDay()) {
            $key = $date->toDateString();
            $openGroup = $openedByDate->get($key, collect());
            $closedGroup = $closedByDate->get($key, collect());
            $net = $this->sumNet(rows: $closedGroup);
            $r = $this->sumR(rows: $closedGroup);
            $isInMonth = $date->month === $monthStart->month && $date->year === $monthStart->year;

            if ($isInMonth) {
                $monthlyNet = sum($monthlyNet, $net);
                $monthlyR = sum($monthlyR, $r);
                $monthlyPositions += $openGroup->count();
                $monthlyCloses += $closedGroup->count();

                if (Math::greaterThan($net, 0)) {
                    $greenDays++;

                    if ($bestDay === null || Math::greaterThan($net, $bestDay['net'])) {
                        $bestDay = ['date' => $key, 'net' => $net];
                    }
                } elseif (Math::lessThan($net, 0)) {
                    $redDays++;

                    if ($worstDay === null || Math::lessThan($net, $worstDay['net'])) {
                        $worstDay = ['date' => $key, 'net' => $net];
                    }
                }
            }

            $days[] = [
                'date'      => $key,
                'day'       => $date->day,
                'in_month'  => $isInMonth,
                'is_today'  => $date->isToday(),
                'net'       => $net,
                'r'         => $r,
                'positions' => $openGroup->count(),
                'closes'    => $closedGroup->count(),
                'has_notes' => $notes->has($key),
            ];
        }

        $selectedTrades = collect();

        if ($this->selectedDate !== null) {
            try {
                $selectedStart = $localDateTime->toUtc(value: $this->selectedDate);
                $selectedEnd = $selectedStart->addDay();

                $selectedTrades = Trade::query()
                    ->with(relations: ['symbol', 'account'])
                    ->where(function ($query) use ($selectedStart, $selectedEnd): void {
                        $query->whereBetween(column: $query->qualifyColumn(column: 'opened_at'), values: [$selectedStart, $selectedEnd])
                            ->orWhereBetween(column: $query->qualifyColumn(column: 'closed_at'), values: [$selectedStart, $selectedEnd]);
                    })
                    ->forAccount($accountId)
                    ->orderBy(column: (new Trade)->qualifyColumn(column: 'opened_at'))
                    ->get();
            } catch (Throwable) {
                $selectedTrades = collect();
            }
        }

        $currency = 'USD';

        return view(view: 'livewire.calendar.index', data: [
            'days'             => $days,
            'weeks'            => array_chunk($days, 7),
            'monthLabel'       => $monthStart->format('F Y'),
            'monthlyNet'       => $monthlyNet,
            'monthlyR'         => $monthlyR,
            'monthlyPositions' => $monthlyPositions,
            'monthlyCloses'    => $monthlyCloses,
            'greenDays'        => $greenDays,
            'redDays'          => $redDays,
            'notedDays'        => $days === [] ? 0 : count(array_filter($days, static fn(array $day): bool => $day['in_month'] && $day['has_notes'])),
            'bestDay'          => $bestDay,
            'worstDay'         => $worstDay,
            'selectedTrades'   => $selectedTrades,
            'currency'         => $currency,
        ])->title('Calendar');
    }

    /**
     * Sum net PnL of trades in a local day.
     *
     * @param  Collection<int, Trade>  $rows
     */
    private function sumNet(Collection $rows): string
    {
        return $rows->reduce(
            callback: static fn(string $carry, Trade $trade): string => sum($carry, $trade->net_pnl ?? '0'),
            initial: '0',
        );
    }

    /**
     * Sum R multiples of trades closed in a local day.
     *
     * @param  Collection<int, Trade>  $rows
     */
    private function sumR(Collection $rows): string
    {
        return $rows->reduce(
            callback: static fn(string $carry, Trade $trade): string => sum($carry, $trade->r_multiple ?? '0'),
            initial: '0',
        );
    }

    /**
     * Resolve the selected month start in the browser timezone.
     */
    private function monthStart(): CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat('Y-m-d', $this->month . '-01', app(TimezoneContext::class)->get());
        } catch (Throwable) {
            $date = null;
        }

        return $date instanceof CarbonImmutable
            ? $date->startOfMonth()
            : CarbonImmutable::now(app(TimezoneContext::class)->get())->startOfMonth();
    }

    /**
     * Determine whether a month string is valid.
     */
    private function isValidMonth(string $month): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;
    }
}
