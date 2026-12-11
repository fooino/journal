<div class="space-y-6">
    <x-ui.page-header
        :title="$accountId ? 'Edit account' : 'New account'"
        eyebrow="Accounts"
        description="Identity, reference balance and prop rules. The current balance is maintained from closed trades."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('accounts.index')" icon="arrow-left">Back to accounts</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
    @endif

    <form wire:submit="save" class="space-y-5">
        <section class="border border-line bg-surface p-5 sm:p-6">
            <div class="mb-5 border-b border-line pb-4">
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Identity</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Account details</h2>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <x-ui.input name="name" label="Account name" wire:model="name" placeholder="FTMO Challenge" required />
                <x-ui.select name="firmName" label="Firm / broker" wire:model="firmName" hint="Choose an existing firm or type a new one.">
                    <option value="">No firm</option>
                    @foreach ($firmNames as $firmName)
                        <option value="{{ $firmName }}" @selected($firmName === $this->firmName)>{{ $firmName }}</option>
                    @endforeach
                    @if ($this->firmName !== '' && ! in_array($this->firmName, $firmNames, true))
                        <option value="{{ $this->firmName }}" selected>{{ $this->firmName }}</option>
                    @endif
                </x-ui.select>
                <x-ui.input name="clientId" label="Client ID" wire:model="clientId" placeholder="12345678" hint="Unique MetaTrader login number." required />
                <x-ui.select name="type" label="Type" wire:model.live="type" required>
                    @foreach (App\Enums\AccountType::cases() as $accountType)
                        <option value="{{ $accountType->value }}">{{ $accountType->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="balance" label="Initial balance" wire:model="balance" inputmode="decimal" hint="USD. Drawdown percentages use this balance." required />
                <x-ui.input name="priority" label="Priority" wire:model="priority" inputmode="numeric" hint="Higher numbers sort first." required />
            </div>
        </section>

        <section class="border border-brand/25 bg-brand/5 p-5 sm:p-6">
                <div class="mb-5 border-b border-brand/20 pb-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Risk rules</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Drawdown and target limits</h2>
                    <p class="mt-1 text-[11px] text-muted">Required for prop accounts; optional for demo/real. Maximum drawdown uses the initial balance. The daily limit uses the balance at 00:00 UTC.</p>
                </div>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <x-ui.input name="maxDrawdownPercent" label="Max drawdown %" wire:model="maxDrawdownPercent" inputmode="decimal" hint="Example: 6 for a 6% account failure limit." :required="$isProp" />
                    <x-ui.input name="dailyMaxDrawdownPercent" label="Daily max drawdown %" wire:model="dailyMaxDrawdownPercent" inputmode="decimal" hint="Example: 3 for a 3% daily loss limit." :required="$isProp" />
                    <x-ui.input name="targetPercent" label="Target %" wire:model="targetPercent" inputmode="decimal" hint="Profit target as a percentage of the initial balance." :required="$requiresTarget" />
                </div>
            </section>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-5">
            <x-ui.button variant="ghost" :href="route('accounts.index')">Cancel</x-ui.button>
            <x-ui.button type="submit" icon="check">{{ $accountId ? 'Save changes' : 'Create account' }}</x-ui.button>
        </div>
    </form>
</div>
