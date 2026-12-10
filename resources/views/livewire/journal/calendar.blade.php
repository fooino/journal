@php
    $maxAbsNet = 0.0;

    foreach ($days as $day) {
        if ($day['in_month']) {
            $maxAbsNet = max($maxAbsNet, abs($day['net']->toFloat()));
        }
    }
@endphp

<div class="space-y-6">
    <x-ui.page-header
        title="Calendar"
        eyebrow="Daily journal"
        description="The shape of your trading month. Each day carries its realized P&L, position count and private session notes."
    >
        <x-slot:actions>
            <button type="button" wire:click="goToToday" class="inline-flex h-10 items-center gap-2 border border-line px-3 text-[11px] font-semibold text-muted hover:border-line-strong hover:text-ink">
                Today
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat
            label="Monthly net"
            :value="$currency.' '.$monthlyNet->format(precision: 2)"
            :hint="$monthlyR->format(precision: 2).'R · '.$greenDays.' green days · '.$redDays.' red days'"
            :tone="$monthlyNet->isPositive() ? 'positive' : ($monthlyNet->isNegative() ? 'negative' : 'neutral')"
            icon="chart"
        />
        <x-ui.stat label="Positions opened" :value="$monthlyPositions" :hint="$monthlyCloses.' closed trades'" icon="trades" />
        <x-ui.stat label="Days journaled" :value="$journaledDays" hint="Daily notes present" icon="book" />
        <x-ui.stat
            label="Best / worst day"
            :value="$bestDay ? $currency.' '.$bestDay['net']->format(precision: 2) : '—'"
            :hint="$bestDay ? Illuminate\Support\Carbon::parse($bestDay['date'])->format('M j') : 'No green day yet'"
            tone="brand"
            icon="target"
        />
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <section class="border border-line bg-surface">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="previousMonth" class="flex size-8 items-center justify-center border border-line text-muted hover:border-line-strong hover:text-ink" aria-label="Previous month">
                        <x-ui.icon name="chevron-left" class="size-4" />
                    </button>
                    <h2 class="min-w-[150px] text-center text-sm font-semibold tracking-[-0.02em] text-ink">{{ $monthLabel }}</h2>
                    <button type="button" wire:click="nextMonth" class="flex size-8 items-center justify-center border border-line text-muted hover:border-line-strong hover:text-ink" aria-label="Next month">
                        <x-ui.icon name="chevron-right" class="size-4" />
                    </button>
                </div>

                <select wire:model.live="account" class="h-8 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none">
                    <option value="">All accounts</option>
                    @foreach ($accounts as $accountOption)
                        <option value="{{ $accountOption->id }}">{{ $accountOption->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-7 border-b border-line">
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $label)
                    <div class="px-2 py-2 text-center text-[9px] font-semibold uppercase tracking-[0.12em] text-faint">{{ $label }}</div>
                @endforeach
            </div>

            <div class="divide-y divide-line">
                @foreach ($weeks as $week)
                    <div class="grid grid-cols-7 divide-x divide-line">
                        @foreach ($week as $day)
                            @php
                                $isSelected = $selectedDate === $day['date'];
                                $net = $day['net'];
                                $hasNet = $net->isPositive() || $net->isNegative();
                                $intensity = $maxAbsNet > 0 ? min(0.24, 0.055 + (abs($net->toFloat()) / $maxAbsNet) * 0.18) : 0;
                                $cellStyle = ! $hasNet ? '' : 'background-color: rgba('.($net->isPositive() ? '48,209,88' : '255,69,58').','.$intensity.')';
                            @endphp
                            <button
                                type="button"
                                wire:click="selectDay('{{ $day['date'] }}')"
                                wire:key="day-{{ $day['date'] }}"
                                class="relative min-h-[100px] p-2 text-left align-top transition-colors hover:bg-raised/40 {{ $day['in_month'] ? '' : 'opacity-30' }} {{ $isSelected ? 'ring-2 ring-inset ring-brand' : '' }}"
                                style="{{ $cellStyle }}"
                                aria-label="Open {{ $day['date'] }}"
                            >
                                <div class="flex items-start justify-between gap-1">
                                    <span class="tabular text-[11px] {{ $day['is_today'] ? 'flex size-5 items-center justify-center bg-brand font-bold text-black' : 'text-muted' }}">{{ $day['day'] }}</span>
                                    <div class="flex items-center gap-1">
                                        @if ($day['has_journal'])
                                            <span class="size-1.5 bg-brand" title="Daily journal present"></span>
                                        @endif
                                    </div>
                                </div>

                                @if ($hasNet)
                                    <p class="tabular mt-4 text-[11px] font-semibold {{ $net->isPositive() ? 'text-positive' : 'text-negative' }}">{{ $net->format(precision: 2) }}</p>
                                @endif
                                @if ($day['r']->isPositive() || $day['r']->isNegative())
                                    <p class="tabular text-[9px] {{ $day['r']->isPositive() ? 'text-positive/80' : 'text-negative/80' }}">{{ $day['r']->format(precision: 2) }}R</p>
                                @endif

                                <div class="absolute bottom-2 left-2 flex items-center gap-2 text-[9px] text-faint">
                                    @if ($day['positions'] > 0)
                                        <span>{{ $day['positions'] }} pos</span>
                                    @endif
                                    @if ($day['closes'] > 0)
                                        <span>{{ $day['closes'] }} closed</span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-between border-t border-line px-5 py-3 text-[10px] text-faint">
                <span>P&L is grouped by local close time; position count by local entry time.</span>
                <span class="text-brand">Journal dot</span>
            </div>
        </section>

        <aside class="space-y-5">
            @if ($selectedDate)
                <section class="border border-brand/30 bg-brand/5">
                    <div class="flex items-start justify-between gap-3 border-b border-brand/20 px-5 py-4">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Daily journal</p>
                            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">{{ Illuminate\Support\Carbon::parse($selectedDate)->format('l, M j, Y') }}</h2>
                        </div>
                        <button type="button" wire:click="closeDay" class="p-1 text-faint hover:text-ink" aria-label="Close day">
                            <x-ui.icon name="x" class="size-4" />
                        </button>
                    </div>

                    <form wire:submit="saveJournal" class="space-y-3 p-4">
                        <x-ui.textarea name="preSessionNotes" label="Before the session" wire:model="preSessionNotes" rows="3" placeholder="Bias, levels, plan, news, expectations…" />
                        <x-ui.textarea name="postSessionNotes" label="After the session" wire:model="postSessionNotes" rows="3" placeholder="What worked, what did not, discipline…" />
                        <x-ui.textarea name="marketNotes" label="Market observations" wire:model="marketNotes" rows="2" placeholder="Conditions, surprises, context…" />
                        <x-ui.button type="submit" class="w-full" icon="check">Save daily journal</x-ui.button>
                    </form>
                </section>

                <x-ui.card title="That day's trades" description="Positions opened or closed on this local date.">
                    @if ($selectedTrades->isEmpty())
                        <p class="py-4 text-center text-[11px] text-faint">No trades on this day.</p>
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($selectedTrades as $trade)
                                <a href="{{ route('trades.show', $trade) }}" wire:navigate class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="text-[12px] font-medium text-ink">{{ $trade->symbol->name }} <span class="text-faint">·</span> {{ $trade->account->name }}</p>
                                        <p class="mt-0.5 text-[9px] uppercase tracking-[0.1em] text-faint">{{ $trade->direction->label() }} · {{ $trade->status->label() }}</p>
                                    </div>
                                    <span class="tabular text-[11px] {{ $trade->net_pnl?->isPositive() ? 'text-positive' : ($trade->net_pnl?->isNegative() ? 'text-negative' : 'text-faint') }}">
                                        {{ $trade->net_pnl?->format(precision: 2) ?? '—' }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            @else
                <x-ui.card title="Daily journal" description="Write the plan before the session and the recap after it.">
                    <p class="text-[12px] leading-6 text-muted">Select any day in the calendar to open its notes. The journal is local to that date; you can fill it before or after trading.</p>
                    <div class="mt-4 border-l border-brand/40 pl-3 text-[11px] leading-5 text-faint">
                        Up to three positions a day is a useful rhythm, not a hard cap.
                    </div>
                </x-ui.card>

                <x-ui.card title="Month at a glance" description="The days that need a second look.">
                    <dl class="space-y-3 text-[11px]">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-faint">Best day</dt>
                            <dd class="tabular text-positive">{{ $bestDay ? Illuminate\Support\Carbon::parse($bestDay['date'])->format('M j').' · '.$currency.' '.$bestDay['net']->format(precision: 2) : '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-faint">Worst day</dt>
                            <dd class="tabular text-negative">{{ $worstDay ? Illuminate\Support\Carbon::parse($worstDay['date'])->format('M j').' · '.$currency.' '.$worstDay['net']->format(precision: 2) : '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-faint">Closed trades</dt>
                            <dd class="tabular text-muted">{{ $monthlyCloses }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @endif
        </aside>
    </div>
</div>
