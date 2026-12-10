<div class="space-y-8">
    <x-ui.page-header
        title="Accounts"
        eyebrow="Library"
        description="Every trade belongs to an account. The reference balance is the basis for risk percentages; the current balance follows realized results."
    >
        <x-slot:actions>
            <button type="button" wire:click="toggleArchived" class="inline-flex h-10 items-center gap-2 border border-line px-3 text-xs font-semibold text-muted transition-colors hover:border-line-strong hover:text-ink">
                <x-ui.icon :name="$showArchived ? 'x' : 'database'" class="size-4" />
                {{ $showArchived ? 'Hide archived' : 'Show archived' }}
            </button>
            <x-ui.button wire:click="create" icon="plus">Add account</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($accounts->isEmpty())
        <x-ui.empty-state
            icon="wallet"
            title="No accounts yet"
            description="Add the account you trade. A demo account is fine to start."
        >
            <x-slot:action>
                <x-ui.button wire:click="create" icon="plus">Add your first account</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($accounts as $account)
                <article class="group border border-line bg-surface p-5 {{ $account->is_archived ? 'opacity-55' : '' }}">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <x-ui.badge :variant="$account->type === App\Enums\AccountType::Real ? 'brand' : 'neutral'">
                                    {{ $account->type->label() }}
                                </x-ui.badge>
                                @if ($account->is_archived)
                                    <x-ui.badge variant="muted">Archived</x-ui.badge>
                                @endif
                            </div>
                            <h2 class="truncate text-base font-semibold tracking-[-0.02em] text-ink">{{ $account->name }}</h2>
                            <p class="mt-1 truncate text-[11px] text-faint">{{ $account->firm_name ?: 'No firm specified' }}</p>
                        </div>

                        <div class="flex items-center gap-1">
                            <button type="button" wire:click="edit({{ $account->id }})" class="p-2 text-faint transition-colors hover:text-ink" aria-label="Edit account">
                                <x-ui.icon name="pencil" class="size-4" />
                            </button>
                            <button type="button" wire:click="toggleArchived({{ $account->id }})" class="p-2 text-faint transition-colors hover:text-ink" aria-label="Archive account">
                                <x-ui.icon :name="$account->is_archived ? 'check' : 'trash'" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-line pt-4">
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-faint">Risk balance</dt>
                            <dd class="tabular mt-1 text-sm font-medium text-ink">{{ $account->currency }} {{ $account->balance->format(precision: 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-faint">Current balance</dt>
                            <dd class="tabular mt-1 text-sm font-medium text-brand">{{ $account->currency }} {{ $account->current_balance->format(precision: 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-faint">Trades</dt>
                            <dd class="tabular mt-1 text-sm text-muted">{{ $account->trades_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-faint">Currency</dt>
                            <dd class="mt-1 text-sm text-muted">{{ $account->currency }}</dd>
                        </div>
                    </dl>
                </article>
            @endforeach
        </div>
    @endif

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center">
            <button type="button" class="absolute inset-0 cursor-default bg-black/75 backdrop-blur-sm" wire:click="cancel" aria-label="Close form"></button>

            <form wire:submit="save" class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto border border-line bg-surface p-6 shadow-2xl sm:p-7">
                <div class="mb-6 flex items-start justify-between gap-4 border-b border-line pb-5">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand">{{ $editingId ? 'Edit account' : 'New account' }}</p>
                        <h2 class="mt-1 text-xl font-semibold tracking-[-0.03em] text-ink">Account details</h2>
                    </div>
                    <button type="button" wire:click="cancel" class="p-2 text-faint hover:text-ink" aria-label="Close">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="name" label="Name" wire:model="name" placeholder="Main account" class="sm:col-span-2" required />
                    <x-ui.input name="firmName" label="Firm" wire:model="firmName" placeholder="Broker / prop firm" optional class="sm:col-span-2" />
                    <x-ui.select name="type" label="Type" wire:model="type">
                        @foreach (App\Enums\AccountType::cases() as $accountType)
                            <option value="{{ $accountType->value }}">{{ $accountType->label() }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input name="currency" label="Currency" wire:model="currency" maxlength="3" placeholder="USD" required />
                    <x-ui.input name="balance" label="Reference balance" wire:model="balance" inputmode="decimal" hint="Risk percentages are calculated from this balance." class="sm:col-span-2" required />
                </div>

                <div class="mt-7 flex items-center justify-end gap-2 border-t border-line pt-5">
                    <x-ui.button type="button" variant="ghost" wire:click="cancel">Cancel</x-ui.button>
                    <x-ui.button type="submit" icon="check">{{ $editingId ? 'Save changes' : 'Create account' }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif
</div>
