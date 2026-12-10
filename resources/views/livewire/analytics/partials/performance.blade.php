<div class="grid gap-5 xl:grid-cols-2">
    <section class="border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Edge by instrument</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Net P&amp;L by symbol</h2>
        </div>
        <div class="h-[260px] p-4">
            <canvas data-chart="{{ json_encode($symbolChart) }}" data-chart-key="analytics-symbols"></canvas>
        </div>
    </section>

    <section class="border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Risk profile</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Net P&amp;L by risk band</h2>
        </div>
        <div class="h-[260px] p-4">
            <canvas data-chart="{{ json_encode($riskChart) }}" data-chart-key="analytics-risk"></canvas>
        </div>
    </section>
</div>

<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="By symbol" description="Which instruments carry the edge.">
        <x-ui.breakdown-table :rows="$report->breakdowns['symbol']" :currency="$summary->currency" />
    </x-ui.card>

    <x-ui.card title="By tag" description="Setups, mistakes and context labels.">
        <x-ui.breakdown-table :rows="$report->breakdowns['tag']" :currency="$summary->currency" />
    </x-ui.card>

    <x-ui.card title="By risk band" description="Are you actually trading the risk tier you think you are?">
        <x-ui.breakdown-table :rows="$report->breakdowns['risk']" :currency="$summary->currency" :limit="5" />
    </x-ui.card>

    <div class="grid gap-5">
        <x-ui.card title="By direction" description="Long versus short.">
            <x-ui.breakdown-table :rows="$report->breakdowns['direction']" :currency="$summary->currency" :limit="2" />
        </x-ui.card>
        <x-ui.card title="By order type" description="Market, limit, stop.">
            <x-ui.breakdown-table :rows="$report->breakdowns['order_type']" :currency="$summary->currency" :limit="4" />
        </x-ui.card>
    </div>
</div>
