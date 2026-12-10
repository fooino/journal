<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('analytics.index') }}" wire:navigate class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-faint hover:text-ink">
            <x-ui.icon name="chevron-left" class="size-3.5" />
            Analytics
        </a>

        <div class="flex items-center gap-2">
            <span class="text-[10px] uppercase tracking-[0.12em] text-faint">
                {{ $lastSyncedAt ? 'Calendar synced '.$lastSyncedAt : 'Calendar not synced' }}
            </span>
            <x-ui.button type="button" variant="secondary" size="sm" wire:click="refreshNews" icon="upload">Refresh news</x-ui.button>
        </div>
    </div>

    <x-ui.page-header
        title="Market timeline"
        eyebrow="Timing & news"
        description="Positions in time, session bands and scheduled high-impact events. The chart shows the relationship; it does not claim the news caused the result."
    />

    @if ($newsError)
        <x-ui.alert variant="warning">
            Calendar sync: {{ $newsError }}
            <span class="block text-[10px] opacity-80">Positions and saved events still render. Check the driver in <code>config/news.php</code>.</span>
        </x-ui.alert>
    @endif

    <section class="border border-line bg-surface">
        <div class="grid gap-3 border-b border-line p-4 md:grid-cols-2 xl:grid-cols-6">
            <select wire:model.live="account" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none">
                <option value="">All accounts</option>
                @foreach ($accounts as $accountOption)
                    <option value="{{ $accountOption->id }}">{{ $accountOption->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="symbol" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none">
                <option value="">All symbols</option>
                @foreach ($symbols as $symbolOption)
                    <option value="{{ $symbolOption->id }}">{{ $symbolOption->name }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 md:col-span-2 xl:col-span-3">
                <input type="date" wire:model.live="from" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="From date" />
                <span class="text-faint">→</span>
                <input type="date" wire:model.live="to" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="To date" />
            </div>

            <div class="flex items-center justify-end text-[10px] font-semibold uppercase tracking-[0.12em] text-faint">
                {{ config('news.driver') }}
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 border-b border-line px-4 py-3 text-[9px] uppercase tracking-[0.1em] text-faint">
            <span class="flex items-center gap-1.5"><span class="size-2.5" style="background: rgba(100,210,255,.35)"></span>Tokyo</span>
            <span class="flex items-center gap-1.5"><span class="size-2.5" style="background: rgba(255,107,0,.35)"></span>London</span>
            <span class="flex items-center gap-1.5"><span class="size-2.5" style="background: rgba(48,209,88,.35)"></span>New York</span>
            <span class="ml-auto flex items-center gap-1.5"><span class="text-positive">■</span>Winner <span class="text-negative">■</span>Loser <span class="text-warning">▲</span>High-impact event</span>
        </div>

        @if ($timelineData['positions'] === [] && $events->isEmpty())
            <div class="p-6">
                <x-ui.empty-state
                    icon="clock"
                    title="Nothing in this time window"
                    description="There are no positions or high-impact events in the selected range. Widen the dates or import a statement."
                />
            </div>
        @else
            <div wire:ignore id="timeline-chart-container" class="p-4" style="height: {{ $chartHeight }}px">
                <canvas id="timeline-canvas"></canvas>
            </div>
        @endif
    </section>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <x-ui.card title="High-impact events" description="Scheduled economic events in this range, newest first.">
            @forelse ($events as $event)
                <div class="flex items-start gap-3 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                    <span class="mt-1 flex size-6 shrink-0 items-center justify-center border border-warning/30 bg-warning/5 text-[9px] font-bold text-warning">{{ $event->currency }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12px] font-medium text-ink">{{ $event->title }}</p>
                        <p class="mt-0.5 text-[10px] text-faint">
                            <x-ui.time :value="$event->scheduled_at" />
                        </p>
                    </div>
                    <div class="text-right text-[10px] leading-4 text-muted">
                        <p>A <span class="text-ink">{{ $event->actual ?? '—' }}</span></p>
                        <p>F <span class="text-ink">{{ $event->forecast ?? '—' }}</span></p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-[11px] leading-5 text-faint">
                    No high-impact events are stored for this range.<br>
                    The free Forex Factory feed covers the current week only; historical weeks are not backfilled.
                </p>
            @endforelse
        </x-ui.card>

        <x-ui.card title="How to read it" description="The chart is evidence, not a verdict.">
            <ul class="space-y-3 text-[11px] leading-5 text-muted">
                <li><span class="text-brand">01</span> Each row is one position. The bar starts at entry and ends at exit; a live position ends now.</li>
                <li><span class="text-brand">02</span> Session bands are drawn from each city's local session hours, converted to your timezone.</li>
                <li><span class="text-brand">03</span> Yellow triangles are scheduled high-impact events. Hover for actual and forecast values.</li>
                <li><span class="text-brand">04</span> A position open across an event is visible. Whether you knew about the event belongs in your notes/tags, not in the chart.</li>
            </ul>
            <p class="mt-4 border-t border-line pt-3 text-[10px] leading-4 text-faint">
                The free feed only covers the current week. For historical news, choose a paid calendar provider or store events going forward.
            </p>
        </x-ui.card>
    </div>
</div>

@script
<script>
    const timelineData = @json($timelineData);
    const bootTimeline = () => {
        if (window.JournalTimeline) {
            window.JournalTimeline.render(timelineData);
            return;
        }
        window.setTimeout(bootTimeline, 60);
    };
    bootTimeline();

    $wire.on('timeline:render', (payload) => {
        const next = payload?.data ?? payload;
        if (next && window.JournalTimeline) {
            window.JournalTimeline.render(next);
        }
    });
</script>
@endscript
