@php
    $summary = $report->summary;
    $pnlTone = $summary->netPnl->isPositive() ? 'positive' : ($summary->netPnl->isNegative() ? 'negative' : 'neutral');
@endphp

<div class="space-y-7">
    <x-ui.page-header
        title="Analytics"
        eyebrow="Performance"
        description="Read the result, then move through the process: baseline, breakdowns, behavior, timing and advanced risk."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('journal.calendar')" icon="calendar">Calendar</x-ui.button>
            @if (Route::has('analytics.timeline'))
                <x-ui.button variant="secondary" :href="route('analytics.timeline')" icon="clock">News timeline</x-ui.button>
            @endif
            <x-ui.button :href="route('trades.index')" variant="secondary" icon="trades">Trades</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="border border-line bg-surface">
        <div class="grid gap-3 p-4 md:grid-cols-2 xl:grid-cols-12">
            <select wire:model.live="account" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-2">
                <option value="">All accounts</option>
                @foreach ($accounts as $accountOption)
                    <option value="{{ $accountOption->id }}">{{ $accountOption->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="symbol" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-2">
                <option value="">All symbols</option>
                @foreach ($symbols as $symbolOption)
                    <option value="{{ $symbolOption->id }}">{{ $symbolOption->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="tag" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-2">
                <option value="">All tags</option>
                @foreach ($tags as $tagOption)
                    <option value="{{ $tagOption->id }}">{{ $tagOption->name }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 md:col-span-2 xl:col-span-3">
                <input type="date" wire:model.live="from" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="From date" />
                <span class="text-faint">→</span>
                <input type="date" wire:model.live="to" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="To date" />
            </div>

            <select wire:model.live="baselineDays" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[11px] text-muted focus:border-brand/60 focus:outline-none xl:col-span-2" aria-label="Baseline length">
                <option value="30">Baseline · 30d</option>
                <option value="90">Baseline · 90d</option>
            </select>

            <div class="flex items-center justify-end xl:col-span-1">
                @if ($hasFilters)
                    <button type="button" wire:click="clearFilters" class="text-[10px] font-semibold uppercase tracking-[0.12em] text-brand hover:text-brand-bright">Clear</button>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-2.5 text-[10px] uppercase tracking-[0.12em] text-faint">
            <span>{{ $summary->totalTrades }} closed {{ Illuminate\Support\Str::plural('trade', $summary->totalTrades) }}</span>
            <span>{{ $summary->currency }} · {{ $summary->startingBalance->format(precision: 2) }} starting balance</span>
        </div>
    </section>

    <nav class="no-scrollbar flex gap-1 overflow-x-auto border-b border-line">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                wire:click="$set('tab', '{{ $key }}')"
                class="relative shrink-0 px-4 py-3 text-[11px] font-semibold uppercase tracking-[0.12em] transition-colors {{ $tab === $key ? 'text-ink' : 'text-faint hover:text-muted' }}"
            >
                {{ $label }}
                @if ($tab === $key)
                    <span class="absolute inset-x-3 bottom-0 h-px bg-brand"></span>
                @endif
            </button>
        @endforeach
    </nav>

    @if ($summary->totalTrades === 0)
        <x-ui.empty-state
            icon="chart"
            title="No closed trades match this filter"
            description="Close a trade or adjust the date range, account, symbol or tag filters."
        />
    @else
        @if ($tab === 'overview')
            @include('livewire.analytics.partials.overview')
        @elseif ($tab === 'performance')
            @include('livewire.analytics.partials.performance')
        @elseif ($tab === 'behavior')
            @include('livewire.analytics.partials.behavior')
        @elseif ($tab === 'timing')
            @include('livewire.analytics.partials.timing')
        @else
            @include('livewire.analytics.partials.advanced')
        @endif
    @endif
</div>
