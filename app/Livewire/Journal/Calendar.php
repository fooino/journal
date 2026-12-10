<?php

declare(strict_types=1);

namespace App\Livewire\Journal;

use App\Domain\ValueObjects\Decimal;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\DailyJournal;
use App\Models\Trade;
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

    #[Url(as: 'account', except: '')]
    public string $account = '';

    public ?string $selectedDate = null;

    public string $preSessionNotes = '';

    public string $postSessionNotes = '';

    public string $marketNotes = '';

    /**
     * Start on the current local month.
     */
    public function mount(): void
    {
        if (! $this->isValidMonth(month: $this->month)) {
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
     * Open the journal panel for a local date.
     */
    public function selectDay(string $date): void
    {
        try {
            $selected = CarbonImmutable::createFromFormat('Y-m-d', $date, app(TimezoneContext::class)->get());
        } catch (Throwable) {
            return;
        }

        if (! $selected instanceof CarbonImmutable) {
            return;
        }

        $this->selectedDate = $selected->toDateString();
        $journal = DailyJournal::query()->where('journal_date', $this->selectedDate)->first();

        $this->preSessionNotes = $journal === null ? '' : ($journal->pre_session_notes ?? '');
        $this->postSessionNotes = $journal === null ? '' : ($journal->post_session_notes ?? '');
        $this->marketNotes = $journal === null ? '' : ($journal->market_notes ?? '');
    }

    /**
     * Close the day panel without saving.
     */
    public function closeDay(): void
    {
        $this->selectedDate = null;
        $this->preSessionNotes = '';
        $this->postSessionNotes = '';
        $this->marketNotes = '';
        $this->resetValidation();
    }

    /**
     * Save the daily journal notes for the selected day.
     */
    public function saveJournal(): void
    {
        if ($this->selectedDate === null) {
            return;
        }

        $validated = $this->validate([
            'selectedDate' => ['required', 'date_format:Y-m-d'],
            'preSessionNotes' => ['nullable', 'string', 'max:20000'],
            'postSessionNotes' => ['nullable', 'string', 'max:20000'],
            'marketNotes' => ['nullable', 'string', 'max:20000'],
        ]);

        DailyJournal::query()->updateOrCreate(
            attributes: ['journal_date' => $validated['selectedDate']],
            values: [
                'pre_session_notes' => trim((string) $this->preSessionNotes) ?: null,
                'post_session_notes' => trim((string) $this->postSessionNotes) ?: null,
                'market_notes' => trim((string) $this->marketNotes) ?: null,
            ],
        );

        $this->dispatch('notify', message: 'Daily journal saved.', variant: 'success');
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
        $accountId = $this->account === '' ? null : (int) $this->account;

        $openedTrades = Trade::query()
            ->with(relations: ['symbol', 'account'])
            ->whereIn('status', [TradeStatus::Open->value, TradeStatus::Closed->value])
            ->whereBetween('opened_at', [$startUtc, $endUtc])
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
            ->get();

        $closedTrades = Trade::query()
            ->with(relations: ['symbol', 'account'])
            ->where('status', TradeStatus::Closed->value)
            ->whereNotNull('closed_at')
            ->whereBetween('closed_at', [$startUtc, $endUtc])
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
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

        $journals = DailyJournal::query()
            ->whereBetween('journal_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->get()
            ->keyBy(static fn (DailyJournal $journal): string => $journal->journal_date->toDateString());

        $days = [];
        $monthlyNet = Decimal::zero();
        $monthlyR = Decimal::zero();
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
                $monthlyNet = $monthlyNet->add($net);
                $monthlyR = $monthlyR->add($r);
                $monthlyPositions += $openGroup->count();
                $monthlyCloses += $closedGroup->count();

                if ($net->isPositive()) {
                    $greenDays++;

                    if ($bestDay === null || $net->greaterThan($bestDay['net'])) {
                        $bestDay = ['date' => $key, 'net' => $net];
                    }
                } elseif ($net->isNegative()) {
                    $redDays++;

                    if ($worstDay === null || $net->lessThan($worstDay['net'])) {
                        $worstDay = ['date' => $key, 'net' => $net];
                    }
                }
            }

            $days[] = [
                'date' => $key,
                'day' => $date->day,
                'in_month' => $isInMonth,
                'is_today' => $date->isToday(),
                'net' => $net,
                'r' => $r,
                'positions' => $openGroup->count(),
                'closes' => $closedGroup->count(),
                'has_journal' => $journals->has($key),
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
                        $query->whereBetween('opened_at', [$selectedStart, $selectedEnd])
                            ->orWhereBetween('closed_at', [$selectedStart, $selectedEnd]);
                    })
                    ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
                    ->orderBy('opened_at')
                    ->get();
            } catch (Throwable) {
                $selectedTrades = collect();
            }
        }

        $accounts = Account::query()->orderBy('name')->get(['id', 'name', 'currency']);
        $selectedAccount = $accountId === null ? null : $accounts->firstWhere('id', $accountId);
        $currency = $selectedAccount === null ? 'USD' : $selectedAccount->currency;

        return view(view: 'livewire.journal.calendar', data: [
            'days' => $days,
            'weeks' => array_chunk($days, 7),
            'monthLabel' => $monthStart->format('F Y'),
            'monthlyNet' => $monthlyNet,
            'monthlyR' => $monthlyR,
            'monthlyPositions' => $monthlyPositions,
            'monthlyCloses' => $monthlyCloses,
            'greenDays' => $greenDays,
            'redDays' => $redDays,
            'journaledDays' => $days === [] ? 0 : count(array_filter($days, static fn (array $day): bool => $day['in_month'] && $day['has_journal'])),
            'bestDay' => $bestDay,
            'worstDay' => $worstDay,
            'selectedTrades' => $selectedTrades,
            'accounts' => $accounts,
            'currency' => $currency,
        ])->title('Calendar');
    }

    /**
     * Sum net PnL of trades in a local day.
     *
     * @param  Collection<int, Trade>  $rows
     */
    private function sumNet(Collection $rows): Decimal
    {
        return $rows->reduce(
            callback: static fn (Decimal $carry, Trade $trade): Decimal => $carry->add($trade->net_pnl ?? Decimal::zero()),
            initial: Decimal::zero(),
        );
    }

    /**
     * Sum R multiples of trades closed in a local day.
     *
     * @param  Collection<int, Trade>  $rows
     */
    private function sumR(Collection $rows): Decimal
    {
        return $rows->reduce(
            callback: static fn (Decimal $carry, Trade $trade): Decimal => $carry->add($trade->r_multiple ?? Decimal::zero()),
            initial: Decimal::zero(),
        );
    }

    /**
     * Resolve the selected month start in the browser timezone.
     */
    private function monthStart(): CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat('Y-m-d', $this->month.'-01', app(TimezoneContext::class)->get());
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
