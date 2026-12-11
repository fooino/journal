@php
    $pnl = $trade->net_pnl;
    $r = $trade->r_multiple;
    $pnlTone = $pnl !== null && greaterThan($pnl, 0) ? 'text-positive' : ($pnl !== null && lessThan($pnl, 0) ? 'text-negative' : 'text-muted');
    $statusVariant = match ($trade->status) {
        App\Enums\TradeStatus::Open => 'brand',
        App\Enums\TradeStatus::Closed => 'neutral',
        App\Enums\TradeStatus::Cancelled => 'negative',
        App\Enums\TradeStatus::NotFilled => 'warning',
        App\Enums\TradeStatus::Planned => 'info',
    };
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('trades.index') }}" wire:navigate class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-muted transition-colors hover:text-ink">
            <x-ui.icon name="chevron-left" class="size-3.5" />
            All trades
        </a>

        <div class="flex items-center gap-2">
            <x-ui.button :href="route('trades.edit', $trade)" variant="secondary" size="sm" icon="pencil">Edit plan</x-ui.button>
            <button
                type="button"
                wire:click="deleteTrade"
                wire:confirm="Delete this trade? It will be soft-deleted and can be recovered from the database."
                title="Delete trade"
                class="inline-flex h-8 cursor-pointer items-center gap-2 border border-transparent px-2 text-[11px] font-semibold text-muted transition-colors hover:text-negative"
            >
                <x-ui.icon name="trash" class="size-3.5" />
                Delete
            </button>
        </div>
    </div>

    @if (session('status'))
        <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
    @endif

    <header class="flex flex-col gap-5 border border-line bg-surface p-5 sm:p-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <x-ui.badge :variant="$trade->direction === App\Enums\Direction::Buy ? 'positive' : 'negative'">{{ $trade->direction->label() }}</x-ui.badge>
                <x-ui.badge :variant="$statusVariant">{{ $trade->status->label() }}</x-ui.badge>
                <x-ui.badge variant="neutral">{{ $trade->order_type->label() }}</x-ui.badge>
                <span class="text-[10px] uppercase tracking-[0.14em] text-muted">{{ $trade->account->name }} · {{ $trade->account->client_id }}</span>
            </div>
            <h1 class="text-[32px] font-semibold leading-none tracking-[-0.05em] text-ink sm:text-[42px]">{{ $trade->symbol->name }}</h1>
            <p class="mt-2 text-sm text-muted">{{ $trade->symbol->display_name ?: $trade->symbol->type->label() }} · {{ $trade->lot_size_prettified }} lots</p>
        </div>

        <div class="grid grid-cols-2 gap-x-8 gap-y-3 sm:grid-cols-5 lg:text-right">
            <div>
                <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">Net P&amp;L</p>
                <p class="tabular mt-1 text-2xl font-semibold {{ $pnlTone }}">{{ $trade->net_pnl_prettified ?? '—' }}</p>
                <p class="text-[10px] text-muted">{{ $trade->account->currency }}</p>
            </div>
            <div>
                <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">R multiple</p>
                <p class="tabular mt-1 text-2xl font-semibold {{ $r !== null && greaterThan($r, 0) ? 'text-positive' : ($r !== null && lessThan($r, 0) ? 'text-negative' : 'text-muted') }}">
                    {{ $r !== null ? (greaterThan($r, 0) ? '+' : '').$trade->r_multiple_prettified.'R' : '—' }}
                </p>
            </div>
            <div>
                <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">Risk</p>
                <p class="tabular mt-1 text-2xl font-semibold text-ink">{{ $trade->risk_percent_prettified }}</p>
                <p class="text-[10px] text-muted">{{ $trade->risk_amount_prettified ?? '—' }} {{ $trade->account->currency }}</p>
            </div>
            <div>
                <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">P&amp;L %</p>
                <p class="tabular mt-1 text-2xl font-semibold {{ $trade->pnl_percent !== null && greaterThan($trade->pnl_percent, 0) ? 'text-positive' : ($trade->pnl_percent !== null && lessThan($trade->pnl_percent, 0) ? 'text-negative' : 'text-muted') }}">
                    {{ $trade->pnl_percent !== null ? (greaterThan($trade->pnl_percent, 0) ? '+' : '').$trade->pnl_percent_prettified : '—' }}
                </p>
                <p class="text-[10px] text-muted">on entry balance</p>
            </div>
            <div>
                <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">Held</p>
                <p class="mt-1 text-2xl font-semibold text-ink">{{ $holdDuration ?? '—' }}</p>
                <p class="text-[10px] text-muted">{{ $trade->status->isOpen() ? 'Still open' : 'Entry to exit' }}</p>
            </div>
        </div>
    </header>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <x-ui.card title="Position plan" description="The original plan is preserved even after the stop or target moves.">
                <dl class="grid gap-x-8 sm:grid-cols-2">
                    @foreach ([
                        ['Entry', $trade->entry_price_prettified],
                        ['Initial stop', $trade->initial_stop_loss_prettified ?? '—'],
                        ['Current stop', $trade->current_stop_loss_prettified ?? '—'],
                        ['Initial target', $trade->initial_take_profit_prettified ?? '—'],
                        ['Current target', $trade->current_take_profit_prettified ?? '—'],
                        ['Planned R:R', $trade->planned_rr_prettified === null ? '—' : $trade->planned_rr_prettified.'R'],
                        ['Entry time', null],
                        ['Exit time', null],
                    ] as [$label, $value])
                        <div class="flex items-center justify-between gap-4 border-b border-line py-3 text-[12px] last:border-0">
                            <dt class="text-muted">{{ $label }}</dt>
                            <dd class="tabular text-right font-medium text-ink">
                                @if ($label === 'Entry time')
                                    <x-ui.time :value="$trade->opened_at" />
                                @elseif ($label === 'Exit time')
                                    <x-ui.time :value="$trade->closed_at" />
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-2">
                    <div class="flex items-center justify-between gap-3 text-[11px]">
                        <span class="text-muted">Commission</span>
                        <span class="tabular text-muted">{{ $trade->commission_prettified }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-[11px]">
                        <span class="text-muted">Swap</span>
                        <span class="tabular text-muted">{{ $trade->swap_prettified }}</span>
                    </div>
                    @if (notEqual($trade->conversion_rate, '1'))
                        <div class="flex items-center justify-between gap-3 text-[11px]">
                            <span class="text-muted">Conversion rate</span>
                            <span class="tabular text-muted">{{ $trade->conversion_rate_prettified }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-3 text-[11px]">
                        <span class="text-muted">Risk-free at</span>
                        <x-ui.time :value="$trade->became_risk_free_at" />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Result" description="What the market actually paid, including costs.">
                <div class="grid gap-6 sm:grid-cols-2">
                    <dl class="space-y-2.5 text-[12px]">
                        @foreach ([
                            ['Gross P&L', $trade->gross_pnl_prettified ?? '—'],
                            ['Commission', $trade->commission_prettified],
                            ['Swap', $trade->swap_prettified],
                            ['Average exit', $trade->average_exit_price_prettified ?? '—'],
                            ['Exited lots', $trade->exited_lots_prettified],
                        ] as [$label, $value])
                            <div class="flex items-center justify-between gap-4 border-b border-line pb-2 last:border-0">
                                <dt class="text-muted">{{ $label }}</dt>
                                <dd class="tabular text-ink">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <dl class="space-y-2.5 text-[12px]">
                        @foreach ([
                            ['MAE', $trade->mae_price_prettified ?? '—', $maeR],
                            ['MFE', $trade->mfe_price_prettified ?? '—', $mfeR],
                        ] as [$label, $value, $rValue])
                            <div class="flex items-center justify-between gap-4 border-b border-line pb-2">
                                <dt class="text-muted">{{ $label }}</dt>
                                <dd class="tabular text-ink">{{ $value }} @if ($rValue)<span class="text-muted">· {{ $rValue }}R</span>@endif</dd>
                            </div>
                        @endforeach
                        <div class="flex items-center justify-between gap-4 border-b border-line pb-2">
                            <dt class="text-muted">Net result</dt>
                            <dd class="tabular font-semibold {{ $pnlTone }}">{{ $trade->net_pnl_prettified ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-muted">R multiple</dt>
                            <dd class="tabular font-semibold {{ $r !== null && greaterThan($r, 0) ? 'text-positive' : ($r !== null && lessThan($r, 0) ? 'text-negative' : 'text-muted') }}">{{ $r !== null ? $trade->r_multiple_prettified.'R' : '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </x-ui.card>

            <x-ui.card title="Timeline" description="The plan, every management decision and every exit.">
                <ol class="relative space-y-0 border-l border-line pl-6">
                    @forelse ($timeline as $event)
                        @php
                            $eventIcon = match ($event->type) {
                                'entry' => 'target',
                                'exit' => 'arrow-down-right',
                                'risk_free' => 'shield',
                                'order_closed' => 'x',
                                default => 'pencil',
                            };
                            $isExit = $event->type === 'exit';
                            $isRiskFree = $event->type === 'risk_free' || $event->type === 'order_closed';
                        @endphp
                        <li class="relative pb-6 last:pb-0">
                            <span class="absolute -left-[31px] flex size-5 items-center justify-center border {{ $isRiskFree ? 'border-positive/50 bg-positive/10 text-positive' : ($isExit ? 'border-brand/40 bg-brand/10 text-brand' : 'border-line bg-surface text-muted') }}">
                                <x-ui.icon :name="$eventIcon" class="size-3" />
                            </span>
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <p class="text-[12px] font-semibold text-ink">{{ $event->title }}</p>
                                <x-ui.time :value="$event->occurredAt" />
                            </div>
                            @if ($event->detail)
                                <p class="mt-1 text-[11px] text-muted">{{ $event->detail }}</p>
                            @endif
                            @if ($event->price)
                                <p class="tabular mt-1 text-[11px] text-muted">Price {{ numberFormat($event->price) }}</p>
                            @endif
                            @if ($event->note)
                                <p class="mt-2 border-l border-line pl-3 text-[11px] leading-5 text-muted">{{ $event->note }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-[12px] text-muted">No events yet.</li>
                    @endforelse
                </ol>
            </x-ui.card>
        </div>

        <aside class="space-y-5">
            @if ($trade->isOpen())
                <section class="border border-brand/30 bg-brand/5">
                    <div class="border-b border-brand/20 px-5 py-4">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand">Live management</p>
                        <p class="mt-1 text-[11px] text-muted">{{ numberFormat($trade->remainingLots()) }} lots remain</p>
                    </div>

                    <div class="p-4">
                        @if ($activeAction === null)
                            <div class="grid grid-cols-2 gap-2">
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('reduce')" icon="arrow-down-right">Reduce</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('close')" icon="target">Close</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('stop')" icon="shield">Move stop</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="openAction('target')" icon="target">Move target</x-ui.button>
                            </div>

                            @unless ($trade->became_risk_free_at)
                                <button type="button" wire:click="prepareRiskFree" class="mt-3 flex w-full items-center justify-center gap-2 border border-positive/30 bg-positive/5 px-3 py-2 text-[11px] font-semibold text-positive transition-colors hover:bg-positive/10">
                                    <x-ui.icon name="shield" class="size-3.5" />
                                    Make position risk-free
                                </button>
                            @endunless
                        @else
                            <form wire:submit="{{ in_array($activeAction, ['reduce', 'close'], true) ? 'recordExit' : ($activeAction === 'stop' ? 'moveStop' : 'moveTarget') }}" class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-brand">
                                        {{ match ($activeAction) { 'reduce' => 'Reduce position', 'close' => 'Close position', 'stop' => 'Move stop loss', 'target' => 'Move take profit' } }}
                                    </p>
                                    <button type="button" wire:click="cancelAction" class="p-1 text-muted hover:text-ink" aria-label="Cancel" title="Cancel">
                                        <x-ui.icon name="x" class="size-4" />
                                    </button>
                                </div>

                                @if (in_array($activeAction, ['reduce', 'close'], true))
                                    <x-ui.input name="exit_price" label="Exit price" wire:model="exit_price" inputmode="decimal" placeholder="0.00" required />
                                    <x-ui.input
                                        name="exit_lots"
                                        label="Lots"
                                        wire:model="exit_lots"
                                        inputmode="decimal"
                                        :required="$activeAction === 'reduce'"
                                        :readonly="$activeAction === 'close'"
                                    />
                                    <x-ui.input name="exit_at_local" label="Exit time" type="datetime-local" wire:model="exit_at_local" required />
                                    <x-ui.input name="exit_note" label="Note" wire:model="exit_note" placeholder="Optional" optional />
                                @else
                                    <x-ui.input name="level_price" label="New price" wire:model="level_price" inputmode="decimal" placeholder="0.00" required />
                                    <x-ui.input name="level_at_local" label="Changed at" type="datetime-local" wire:model="level_at_local" required />
                                    <x-ui.input name="level_note" label="Note" wire:model="level_note" placeholder="Why the change?" optional />
                                @endif

                                @error('exit_price') <p class="text-[11px] text-negative">{{ $message }}</p> @enderror
                                @error('level_price') <p class="text-[11px] text-negative">{{ $message }}</p> @enderror

                                <x-ui.button type="submit" class="w-full" size="sm">
                                    {{ match ($activeAction) { 'reduce' => 'Record partial exit', 'close' => 'Close position', 'stop' => 'Move stop', 'target' => 'Move target' } }}
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            <x-ui.card title="Notes" description="Why you entered, what you saw, what happened.">
                @if ($trade->notes)
                    <p class="whitespace-pre-line text-[12px] leading-6 text-muted">{{ $trade->notes }}</p>
                @else
                    <p class="text-[12px] text-muted">No notes yet. <a href="{{ route('trades.edit', $trade) }}" class="text-brand underline decoration-brand/40 underline-offset-2">Add the story.</a></p>
                @endif
            </x-ui.card>

            <x-ui.card title="Emotions" description="Structured state before entry and after close.">
                @php
                    $beforeEmotions = $trade->emotions->filter(static fn ($emotion): bool => $emotion->phase() === 'before');
                    $afterEmotions = $trade->emotions->filter(static fn ($emotion): bool => $emotion->phase() === 'after');
                @endphp

                <div class="space-y-4">
                    @foreach ([
                        ['Before entry', $beforeEmotions],
                        ['After close', $afterEmotions],
                    ] as [$label, $group])
                        <div>
                            <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">{{ $label }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @forelse ($group as $emotion)
                                    <span class="inline-flex items-center gap-1.5 border border-line bg-canvas px-2 py-1 text-[10px] text-muted">
                                        @if ($emotion->emoji)
                                            <span class="text-[13px] leading-none">{{ $emotion->emoji }}</span>
                                        @else
                                            <span class="size-1.5" style="background: {{ $emotion->color ?? '#8c8c96' }}"></span>
                                        @endif
                                        {{ ucfirst($emotion->name) }}
                                    </span>
                                @empty
                                    <span class="text-[11px] text-muted">Not recorded.</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Tags" description="The qualitative labels attached to this decision.">
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($trade->tags as $tag)
                        <a href="{{ route('tags.index') }}" wire:navigate class="border border-brand/25 bg-brand/5 px-2 py-1 text-[11px] text-brand hover:border-brand/50">{{ $tag->name }}</a>
                    @empty
                        <p class="text-[12px] text-muted">No tags yet.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <livewire:trades.attachments :trade="$trade" />
        </aside>
    </div>
</div>
