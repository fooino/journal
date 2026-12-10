<div class="space-y-7">
    <x-ui.page-header
        title="Import statement"
        eyebrow="Data in"
        description="Upload the MT5 HTML trade history report. The journal reconstructs closed positions from the Positions table and uses Orders for the original stop and target."
    >
        <x-slot:actions>
            <x-ui.button :href="route('trades.index')" variant="ghost" icon="trades">Trades</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($accounts->isEmpty())
        <x-ui.alert variant="warning">
            Add an account first — the importer always writes into an existing account.
            <a href="{{ route('accounts.index') }}" wire:navigate class="underline decoration-brand/40 underline-offset-2">Open accounts</a>.
        </x-ui.alert>
    @endif

    @if ($errors->has('statement'))
        <x-ui.alert variant="danger">{{ $errors->first('statement') }}</x-ui.alert>
    @endif

    @if ($stage === 'upload')
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
            <form wire:submit="analyze" class="border border-line bg-surface">
                <div class="border-b border-line px-5 py-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Input</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">HTML statement only</h2>
                    <p class="mt-1 text-[11px] leading-5 text-faint">No CSV, Excel or live broker connection. This keeps the import predictable.</p>
                </div>

                <div class="space-y-5 p-5">
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-3 border border-dashed border-line bg-canvas px-6 py-10 text-center transition-colors hover:border-brand/50">
                        <span class="flex size-11 items-center justify-center border border-brand/30 bg-brand/10 text-brand">
                            <x-ui.icon name="upload" class="size-5" />
                        </span>
                        <span class="text-sm font-medium text-ink">{{ $statement ? $statement->getClientOriginalName() : 'Choose the MT5 HTML report' }}</span>
                        <span class="text-[10px] text-faint">History → right-click → Report → HTML · max 10 MB</span>
                        <input type="file" wire:model="statement" accept=".html,.htm,text/html" class="sr-only" />
                    </label>

                    <div wire:loading wire:target="statement" class="text-center text-[11px] text-brand">Uploading statement…</div>
                    @error('statement') <p class="text-[11px] text-negative">{{ $message }}</p> @enderror

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select name="account_id" label="Import into account" wire:model="account_id" required>
                            <option value="">Choose account</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }} · {{ $account->currency }}</option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.select name="statement_timezone" label="Statement timezone" wire:model="statement_timezone" hint="MT5 timestamps are broker server time, not your browser time." required>
                            @foreach ($timezones as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 border border-line bg-canvas p-4">
                        <input type="checkbox" wire:model="includeCancelledOrders" class="mt-0.5 size-4 accent-brand" />
                        <span>
                            <span class="block text-[12px] font-medium text-ink">Import canceled and unfilled orders</span>
                            <span class="mt-0.5 block text-[10px] leading-4 text-faint">They are stored without a result, so you can still review order discipline.</span>
                        </span>
                    </label>

                    <div class="flex items-center justify-end border-t border-line pt-5">
                        <x-ui.button type="submit" icon="search" :disabled="$accounts->isEmpty()">Analyze statement</x-ui.button>
                    </div>
                </div>
            </form>

            <aside class="space-y-5">
                <x-ui.card title="How the mapping works" description="A closed position is reconstructed consistently.">
                    <ol class="space-y-3 text-[11px] leading-5 text-muted">
                        <li><span class="text-brand">01</span> Closed trades come from the Positions block.</li>
                        <li><span class="text-brand">02</span> The original stop and target come from the matching entry order.</li>
                        <li><span class="text-brand">03</span> The final stop and target come from the position row.</li>
                        <li><span class="text-brand">04</span> Commission, swap and broker profit are preserved.</li>
                        <li><span class="text-brand">05</span> Every row is idempotent through its MT5 ticket.</li>
                    </ol>
                </x-ui.card>

                <x-ui.card title="Timezone check" description="Broker server time is not always UTC.">
                    <p class="text-[11px] leading-5 text-muted">
                        Check your broker's server timezone before importing. The preview shows the converted UTC range so you can verify it.
                    </p>
                </x-ui.card>
            </aside>
        </div>
    @elseif ($stage === 'preview' && $preview !== null)
        <div class="space-y-5">
            <section class="border border-brand/30 bg-brand/5 p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand">Preview ready</p>
                        <h2 class="mt-1 text-lg font-semibold tracking-[-0.03em] text-ink">{{ $preview['company'] }}</h2>
                        <p class="mt-1 text-[11px] text-muted">Account {{ $preview['account_number'] }} · {{ $preview['server'] }} · {{ ucfirst($preview['account_type']) }} · {{ $preview['currency'] }}</p>
                    </div>
                    <div class="text-right text-[10px] uppercase tracking-[0.12em] text-faint">
                        <p>{{ $preview['account_holder'] }}</p>
                        <p class="mt-1">Generated {{ $preview['generated_at_local'] }}</p>
                    </div>
                </div>
            </section>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat label="Positions" :value="$preview['position_count']" hint="Closed positions in file" icon="trades" />
                <x-ui.stat label="Orders" :value="$preview['order_count']" hint="Filled + unfilled" icon="layers" />
                <x-ui.stat label="Importable" :value="$preview['importable_positions'] + $preview['importable_orders']" hint="New trades after dedupe" icon="check" tone="brand" />
                <x-ui.stat label="Duplicates" :value="$preview['duplicate_count']" hint="Already journaled" icon="shield" />
            </div>

            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
                <x-ui.card title="What will be written" description="Only new rows are inserted; existing tickets are skipped.">
                    <dl class="divide-y divide-line text-[11px]">
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-faint">Closed positions</dt>
                            <dd class="tabular text-ink">{{ $preview['importable_positions'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-faint">Canceled / unfilled orders</dt>
                            <dd class="tabular text-ink">{{ $includeCancelledOrders ? $preview['importable_orders'] : 0 }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-faint">Already imported</dt>
                            <dd class="tabular text-muted">{{ $preview['duplicate_count'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-faint">Statement timezone</dt>
                            <dd class="text-ink">{{ $preview['statement_timezone'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-faint">Converted range</dt>
                            <dd class="tabular text-right text-ink">{{ $preview['first_opened_at_utc'] }}<br><span class="text-faint">→</span> {{ $preview['last_closed_at_utc'] }}</dd>
                        </div>
                    </dl>

                    @if ($preview['unresolved_symbols'] !== [])
                        <div class="mt-4 border border-warning/25 bg-warning/5 p-3">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-warning">Unresolved symbols</p>
                            <p class="mt-1 text-[11px] text-muted">{{ implode(', ', $preview['unresolved_symbols']) }} — add them in Symbols, then import again.</p>
                        </div>
                    @endif

                    @if ($preview['warnings'] !== [])
                        <ul class="mt-4 space-y-1.5 text-[10px] leading-4 text-faint">
                            @foreach ($preview['warnings'] as $warning)
                                <li>· {{ $warning }}</li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                <div class="space-y-5">
                    <x-ui.card title="Confirm" description="The import is idempotent and safe to repeat.">
                        <p class="text-[11px] leading-5 text-muted">
                            Trades will be linked to the {{ $accounts->firstWhere('id', (int) $preview['account_id'])?->name ?? 'selected' }} account and can be reviewed immediately.
                        </p>
                        <div class="mt-5 flex flex-col gap-2">
                            <x-ui.button type="button" wire:click="import" class="w-full" icon="check">Import {{ $preview['importable_positions'] + ($includeCancelledOrders ? $preview['importable_orders'] : 0) }} rows</x-ui.button>
                            <x-ui.button type="button" wire:click="backToUpload" variant="ghost" size="sm">Change file or settings</x-ui.button>
                        </div>
                    </x-ui.card>
                </div>
            </div>
        </div>
    @elseif ($stage === 'result' && $result !== null)
        <div class="space-y-5">
            <x-ui.alert variant="success">
                Import complete. {{ $result['imported'] }} trades were written to the journal.
            </x-ui.alert>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat label="Imported" :value="$result['imported']" hint="New trades" icon="check" tone="positive" />
                <x-ui.stat label="Duplicates" :value="$result['duplicates']" hint="Skipped safely" icon="shield" />
                <x-ui.stat label="Unresolved" :value="$result['skipped_unresolved']" hint="Symbol missing" icon="alert-triangle" />
                <x-ui.stat label="Invalid" :value="$result['skipped_invalid']" hint="Skipped rows" icon="alert-triangle" />
            </div>

            @if ($result['warnings'] !== [])
                <x-ui.card title="Warnings" description="Review these rows; the rest were imported.">
                    <ul class="space-y-2 text-[11px] leading-5 text-muted">
                        @foreach ($result['warnings'] as $warning)
                            <li>· {{ $warning }}</li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('trades.index')" icon="trades">Review trades</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="importAnother" icon="upload">Import another statement</x-ui.button>
            </div>
        </div>
    @endif
</div>
