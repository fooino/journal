<div class="space-y-6">
    <x-ui.page-header
        title="Accounts"
        eyebrow="Library"
        description="Every trade belongs to one account. Drag rows or use the arrows to set the order. New accounts start at the top."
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
        <section class="border border-line bg-surface">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line text-[9px] uppercase tracking-[0.14em] text-muted">
                            <th class="w-8 px-3 py-3"></th>
                            <th class="px-3 py-3 font-medium">Account</th>
                            <th class="px-3 py-3 font-medium">Client ID</th>
                            <th class="px-3 py-3 font-medium">Type</th>
                            <th class="px-3 py-3 text-right font-medium">Balance</th>
                            <th class="px-3 py-3 text-right font-medium">Current</th>
                            <th class="px-3 py-3 text-right font-medium">Rules</th>
                            <th class="px-3 py-3 text-right font-medium">Trades</th>
                            <th class="px-4 py-3 text-right font-medium">Order</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line" x-data="{ dragging: null }">
                        @foreach ($accounts as $index => $account)
                            <tr
                                wire:key="account-{{ $account->id }}"
                                class="group text-[12px] transition-colors hover:bg-raised/60"
                                draggable="true"
                                @dragstart="dragging = {{ $account->id }}"
                                @dragend="dragging = null"
                                @dragover.prevent
                                @drop.prevent="if (dragging && dragging !== {{ $account->id }}) $wire.moveBefore(dragging, {{ $account->id }})"
                            >
                                <td class="cursor-grab px-3 py-3 text-muted active:cursor-grabbing" title="Drag to reorder">
                                    <x-ui.icon name="grip-vertical" class="size-4" />
                                </td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-ink">{{ $account->name }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">{{ $account->firm_name ?: 'No firm' }}</p>
                                </td>
                                <td class="tabular px-3 py-3 text-muted">{{ $account->client_id }}</td>
                                <td class="px-3 py-3">
                                    <x-ui.badge :variant="$account->type->isProp() ? 'brand' : 'neutral'">{{ $account->type->label() }}</x-ui.badge>
                                </td>
                                <td class="tabular px-3 py-3 text-right text-ink">USD {{ number_format((float) $account->balance, 2) }}</td>
                                <td class="tabular px-3 py-3 text-right font-medium text-brand">USD {{ number_format((float) $account->current_balance, 2) }}</td>
                                <td class="px-3 py-3 text-right text-[10px] text-muted">
                                    @if ($account->max_drawdown_percent !== null || $account->daily_max_drawdown_percent !== null || $account->target_percent !== null)
                                        <span class="text-negative">{{ $account->max_drawdown_percent !== null ? number_format((float) $account->max_drawdown_percent, 1) : '—' }}%</span>
                                        <span class="mx-1 text-muted">/</span>
                                        <span class="text-warning">{{ $account->daily_max_drawdown_percent !== null ? number_format((float) $account->daily_max_drawdown_percent, 1) : '—' }}%</span>
                                        <span class="mx-1 text-muted">/</span>
                                        <span class="text-positive">{{ $account->target_percent !== null ? number_format((float) $account->target_percent, 1) : '—' }}%</span>
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>
                                <td class="tabular px-3 py-3 text-right text-muted">{{ $account->trades_count }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="moveUp({{ $account->id }})" @disabled($index === 0) class="p-1.5 text-muted hover:text-ink disabled:cursor-not-allowed disabled:opacity-25" aria-label="Move up">
                                            <x-ui.icon name="chevron-up" class="size-4" />
                                        </button>
                                        <button type="button" wire:click="moveDown({{ $account->id }})" @disabled($index === $accounts->count() - 1) class="p-1.5 text-muted hover:text-ink disabled:cursor-not-allowed disabled:opacity-25" aria-label="Move down">
                                            <x-ui.icon name="chevron-down" class="size-4" />
                                        </button>
                                        <a href="{{ route('accounts.balance', $account) }}" wire:navigate class="p-1.5 text-muted hover:text-ink" aria-label="Balance">
                                            <x-ui.icon name="wallet" class="size-4" />
                                        </a>
                                        <a href="{{ route('accounts.edit', $account) }}" wire:navigate class="p-1.5 text-muted hover:text-ink" aria-label="Edit account">
                                            <x-ui.icon name="pencil" class="size-4" />
                                        </a>
                                        <button type="button" wire:click="requestDelete({{ $account->id }})" class="p-1.5 text-muted hover:text-negative" aria-label="Delete account">
                                            <x-ui.icon name="trash" class="size-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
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
