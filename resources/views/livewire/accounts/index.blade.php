<div class="space-y-6">
    <x-ui.page-header
        title="Accounts"
        eyebrow="Library"
        description="Every trade belongs to one account. Select the working account under the Taursa logo; its current balance is maintained from closed trades."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('trash.index')" icon="trash">Trash</x-ui.button>
            <x-ui.button :href="route('accounts.create')" icon="plus">Add account</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($accounts->isEmpty())
        <x-ui.empty-state icon="wallet" title="No accounts yet" description="Add the account you trade. A prop demo account is a good place to test the drawdown guardrails.">
            <x-slot:action>
                <x-ui.button :href="route('accounts.create')" icon="plus">Add your first account</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($accounts as $account)
                <article class="group border border-line bg-surface p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <x-ui.badge :variant="$account->type->isProp() ? 'brand' : 'neutral'">{{ $account->type->label() }}</x-ui.badge>
                                @if ($account->priority > 0)
                                    <span class="text-[9px] uppercase tracking-[0.12em] text-muted">Priority {{ $account->priority }}</span>
                                @endif
                            </div>
                            <h2 class="truncate text-base font-semibold tracking-[-0.02em] text-ink">{{ $account->name }}</h2>
                            <p class="mt-1 text-[11px] text-muted">Client ID <span class="tabular text-ink">{{ $account->client_id }}</span></p>
                            <p class="truncate text-[11px] text-muted">{{ $account->firm_name ?: 'No firm specified' }}</p>
                        </div>

                        <div class="flex items-center gap-1">
                            <a href="{{ route('accounts.edit', $account) }}" wire:navigate class="p-2 text-muted transition-colors hover:text-ink" aria-label="Edit account">
                                <x-ui.icon name="pencil" class="size-4" />
                            </a>
                            <button type="button" wire:click="requestDelete({{ $account->id }})" class="p-2 text-muted transition-colors hover:text-negative" aria-label="Delete account">
                                <x-ui.icon name="trash" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 border-t border-line pt-4">
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">Initial balance</dt>
                            <dd class="tabular mt-1 text-sm font-medium text-ink">USD {{ $account->balance->format(precision: 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">Current balance</dt>
                            <dd class="tabular mt-1 text-sm font-medium text-brand">USD {{ $account->current_balance->format(precision: 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">Trades</dt>
                            <dd class="tabular mt-1 text-sm text-muted">{{ $account->trades_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-muted">Client ID</dt>
                            <dd class="tabular mt-1 text-sm text-muted">{{ $account->client_id }}</dd>
                        </div>
                    </dl>

                    @if ($account->max_drawdown_percent !== null || $account->daily_max_drawdown_percent !== null || $account->target_percent !== null)
                        <div class="mt-4 border-t border-line pt-4">
                            <div class="grid grid-cols-3 gap-2 text-[10px]">
                                <div>
                                    <p class="text-muted">Max DD</p>
                                    <p class="tabular mt-0.5 text-negative">{{ $account->max_drawdown_percent?->format(precision: 2) ?? '—' }}%</p>
                                    <p class="tabular text-[9px] text-muted">USD {{ $account->max_drawdown_amount?->format(precision: 2) ?? '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-muted">Daily DD</p>
                                    <p class="tabular mt-0.5 text-warning">{{ $account->daily_max_drawdown_percent?->format(precision: 2) ?? '—' }}%</p>
                                    <p class="tabular text-[9px] text-muted">USD {{ $account->daily_max_drawdown_amount?->format(precision: 2) ?? '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-muted">Target</p>
                                    <p class="tabular mt-0.5 text-positive">{{ $account->target_percent?->format(precision: 2) ?? '—' }}%</p>
                                    <p class="tabular text-[9px] text-muted">USD {{ $account->target_amount?->format(precision: 2) ?? '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif

    @if ($deletingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <button type="button" class="absolute inset-0 cursor-default bg-black/75 backdrop-blur-sm" wire:click="cancelDelete" aria-label="Cancel"></button>
            <div class="relative w-full max-w-md border border-line bg-surface p-6 shadow-2xl">
                <div class="flex size-10 items-center justify-center border border-negative/30 bg-negative/10 text-negative">
                    <x-ui.icon name="trash" class="size-5" />
                </div>
                <h2 class="mt-4 text-lg font-semibold tracking-[-0.02em] text-ink">Move “{{ $deletingName }}” to trash?</h2>
                <p class="mt-2 text-[12px] leading-5 text-muted">The account will be hidden from the app. Its trades stay intact and you can restore it from Trash.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.button type="button" variant="ghost" wire:click="cancelDelete">Cancel</x-ui.button>
                    <button type="button" wire:click="deleteAccount" class="inline-flex h-10 items-center gap-2 border border-negative bg-negative px-4 text-[11px] font-bold uppercase tracking-[0.1em] text-white transition-colors hover:bg-negative/80">
                        Delete account
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
