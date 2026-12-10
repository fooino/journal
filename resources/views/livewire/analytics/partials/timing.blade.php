<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="By weekday" description="Close date in your browser timezone.">
        <x-ui.breakdown-table :rows="$report->breakdowns['weekday']" :currency="$summary->currency" :limit="7" />
    </x-ui.card>

    <x-ui.card title="By close hour" description="Close time in your browser timezone.">
        <x-ui.breakdown-table :rows="$report->breakdowns['hour']" :currency="$summary->currency" :limit="12" />
    </x-ui.card>
</div>

<section class="border border-line bg-surface p-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Market timeline</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">See positions against sessions and high-impact events</h2>
            <p class="mt-1 max-w-2xl text-[11px] leading-5 text-muted">The timeline is a separate view so this report stays fast and focused. It shows entry/exit bars, session bands and scheduled high-impact economic events.</p>
        </div>
        @if (Route::has('analytics.timeline'))
            <x-ui.button :href="route('analytics.timeline')" icon="clock">Open timeline</x-ui.button>
        @else
            <x-ui.badge variant="muted">Timeline next</x-ui.badge>
        @endif
    </div>
</section>

<p class="text-[10px] leading-4 text-faint">
    Session/timeframe fields are intentionally deferred to the position-score stage. The timeline derives session bands from timestamps and does not require a strategy field.
</p>
