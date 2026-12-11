<div class="space-y-6">
    <x-ui.page-header
        title="Trades"
        eyebrow="Taursa"
        description="The full record: what you planned, how you managed it, and what the market paid."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="Route::has('imports.create') ? route('imports.create') : '#'" icon="upload">Import</x-ui.button>
            <x-ui.button :href="route('trades.create')" icon="plus">New trade</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="border border-line bg-surface">
        <div class="grid gap-3 border-b border-line p-4 md:grid-cols-2 xl:grid-cols-12">
            <div class="relative xl:col-span-3">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search notes, symbols, tags, client ID…"
                    class="h-10 w-full rounded-[4px] border border-line bg-canvas pl-9 pr-3 text-[12px] text-ink placeholder:text-muted focus:border-brand/60 focus:outline-none focus:ring-1 focus:ring-brand/20"
                />
            </div>

            <select wire:model.live="symbol" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-2">
                <option value="">All symbols</option>
                @foreach ($symbols as $symbolOption)
                    <option value="{{ $symbolOption->id }}">{{ $symbolOption->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="status" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-2">
                <option value="all">All states</option>
                @foreach (App\Enums\TradeStatus::cases() as $statusOption)
                    <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                @endforeach
            </select>

            <select wire:model.live="direction" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none xl:col-span-1">
                <option value="all">Side</option>
                @foreach (App\Enums\Direction::cases() as $directionOption)
                    <option value="{{ $directionOption->value }}">{{ $directionOption->label() }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 xl:col-span-2">
                <input type="date" wire:model.live="from" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="From date" />
                <span class="text-muted">→</span>
                <input type="date" wire:model.live="to" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="To date" />
            </div>
        </div>

        <div class="flex items-center justify-between gap-4 border-b border-line px-4 py-2.5 text-[10px] uppercase tracking-[0.12em] text-muted">
            <span>{{ $trades->total() }} {{ Illuminate\Support\Str::plural('trade', $trades->total()) }}</span>
            @if ($hasFilters)
                <button type="button" wire:click="clearFilters" class="text-brand hover:text-brand-bright">Clear filters</button>
            @endif
        </div>

        @if ($trades->isEmpty())
            <div class="p-6">
                <x-ui.empty-state
                    icon="trades"
                    title="No trades match this view"
                    description="Log a trade manually or import an MT5 statement. Filters can be cleared at any time."
                >
                    <x-slot:action>
                        <x-ui.button :href="route('trades.create')" icon="plus">Log a trade</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[1050px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line text-[9px] uppercase tracking-[0.14em] text-muted">
                            <th class="px-4 py-3 font-medium">Opened</th>
                            <th class="px-3 py-3 font-medium">Symbol</th>
                            <th class="px-3 py-3 font-medium">Side</th>
                            <th class="px-3 py-3 font-medium">State</th>
                            <th class="px-3 py-3 text-right font-medium">Lots</th>
                            <th class="px-3 py-3 text-right font-medium">Entry</th>
                            <th class="px-3 py-3 text-right font-medium">SL / TP</th>
                            <th class="px-3 py-3 text-right font-medium">Exit</th>
                            <th class="px-3 py-3 text-right font-medium">Net P&amp;L</th>
                            <th class="px-3 py-3 text-right font-medium">R</th>
                            <th class="px-3 py-3 font-medium">Tags</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($trades as $trade)
                            @php
                                $statusVariant = match ($trade->status) {
                                    App\Enums\TradeStatus::Open => 'brand',
                                    App\Enums\TradeStatus::Closed => 'neutral',
                                    App\Enums\TradeStatus::Cancelled => 'negative',
                                    App\Enums\TradeStatus::NotFilled => 'warning',
                                    App\Enums\TradeStatus::Planned => 'info',
                                };
                                $pnl = $trade->net_pnl;
                                $r = $trade->r_multiple;
                            @endphp
                            <tr class="group text-[12px] transition-colors hover:bg-raised/60">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-ui.time :value="$trade->opened_at" />
                                    <p class="mt-0.5 text-[9px] uppercase tracking-[0.1em] text-muted">{{ $trade->account->name }} · {{ $trade->account->client_id }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('trades.show', $trade) }}" wire:navigate class="font-semibold text-ink hover:text-brand">{{ $trade->symbol->name }}</a>
                                    <p class="text-[9px] uppercase tracking-[0.1em] text-muted">{{ $trade->order_type->label() }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <x-ui.badge :variant="$trade->direction === App\Enums\Direction::Buy ? 'positive' : 'negative'">{{ $trade->direction->label() }}</x-ui.badge>
                                </td>
                                <td class="px-3 py-3"><x-ui.badge :variant="$statusVariant">{{ $trade->status->label() }}</x-ui.badge></td>
                                <td class="tabular px-3 py-3 text-right text-muted">{{ math(precision: 4)->number($trade->lot_size) }}</td>
                                <td class="tabular px-3 py-3 text-right text-muted">{{ math(precision: 6)->number($trade->entry_price) }}</td>
                                <td class="tabular px-3 py-3 text-right text-[11px] text-muted">
                                    {{ $trade->initial_stop_loss !== null ? math(precision: 6)->number($trade->initial_stop_loss) : '—' }}
                                    <span class="text-muted"> / </span>
                                    {{ $trade->initial_take_profit !== null ? math(precision: 6)->number($trade->initial_take_profit) : '—' }}
                                </td>
                                <td class="tabular px-3 py-3 text-right text-muted">{{ $trade->average_exit_price !== null ? math(precision: 6)->number($trade->average_exit_price) : '—' }}</td>
                                <td class="tabular px-3 py-3 text-right font-semibold {{ $pnl !== null && greaterThan($pnl, 0) ? 'text-positive' : ($pnl !== null && lessThan($pnl, 0) ? 'text-negative' : 'text-muted') }}">
                                    {{ $pnl !== null ? number_format((float) $pnl, 2) : '—' }}
                                </td>
                                <td class="tabular px-3 py-3 text-right font-semibold {{ $r !== null && greaterThan($r, 0) ? 'text-positive' : ($r !== null && lessThan($r, 0) ? 'text-negative' : 'text-muted') }}">
                                    {{ $r !== null ? (greaterThan($r, 0) ? '+' : '').number_format((float) $r, 2).'R' : '—' }}
                                    <p class="text-[9px] font-normal text-muted">{{ $trade->pnl_percent !== null ? number_format((float) $trade->pnl_percent, 2).'%' : '—' }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($trade->tags->take(2) as $tag)
                                            <span class="border border-line px-1.5 py-0.5 text-[9px] text-muted">{{ $tag->name }}</span>
                                        @endforeach
                                        @if ($trade->tags->count() > 2)
                                            <span class="text-[9px] text-muted">+{{ $trade->tags->count() - 2 }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('trades.show', $trade) }}" wire:navigate class="inline-flex size-7 items-center justify-center border border-transparent text-muted transition-colors group-hover:border-line group-hover:text-ink" aria-label="Open trade">
                                        <x-ui.icon name="chevron-right" class="size-4" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-line md:hidden">
                @foreach ($trades as $trade)
                    @php($pnl = $trade->net_pnl)
                    <a href="{{ route('trades.show', $trade) }}" wire:navigate class="block p-4 transition-colors hover:bg-raised/50">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-ink">{{ $trade->symbol->name }}</span>
                                    <x-ui.badge :variant="$trade->direction === App\Enums\Direction::Buy ? 'positive' : 'negative'">{{ $trade->direction->label() }}</x-ui.badge>
                                    <x-ui.badge variant="neutral">{{ $trade->status->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-1 text-[10px] text-muted">{{ $trade->account->name }} · {{ $trade->account->client_id }} · {{ math(precision: 4)->number($trade->lot_size) }} lots</p>
                            </div>
                            <div class="text-right">
                                <p class="tabular text-sm font-semibold {{ $pnl !== null && greaterThan($pnl, 0) ? 'text-positive' : ($pnl !== null && lessThan($pnl, 0) ? 'text-negative' : 'text-muted') }}">{{ $pnl !== null ? number_format((float) $pnl, 2) : '—' }}</p>
                                <p class="tabular mt-0.5 text-[10px] text-muted">{{ $trade->r_multiple !== null ? number_format((float) $trade->r_multiple, 2).'R' : '—' }}</p>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-line pt-3">
                            <x-ui.time :value="$trade->opened_at" />
                            <span class="text-[10px] text-muted">{{ math(precision: 6)->number($trade->entry_price) }} → {{ $trade->average_exit_price !== null ? math(precision: 6)->number($trade->average_exit_price) : 'open' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>

            @if ($trades->hasPages())
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3">
                    <p class="text-[10px] uppercase tracking-[0.12em] text-muted">Page {{ $trades->currentPage() }} of {{ $trades->lastPage() }}</p>
                    <div class="flex items-center gap-2">
                        <x-ui.button size="sm" variant="secondary" wire:click="previousPage" :disabled="$trades->onFirstPage()" icon="chevron-left">Previous</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="nextPage" :disabled="! $trades->hasMorePages()">Next</x-ui.button>
                    </div>
                </div>
            @endif
        @endif
    </section>
</div>
