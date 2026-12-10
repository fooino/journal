<div class="space-y-8">
    <x-ui.page-header
        title="Symbols"
        eyebrow="Library"
        description="Contract size is the bridge between price movement and money. Keep these specifications exact; every risk percentage and P&L depends on them."
    >
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Add symbol</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($symbols as $symbol)
            <article class="group border border-line bg-surface p-5 {{ $symbol->is_active ? '' : 'opacity-55' }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($symbol->logoUrl())
                            <img src="{{ $symbol->logoUrl() }}" alt="" class="size-10 border border-line bg-canvas object-contain p-1" loading="lazy" />
                        @else
                            <span class="flex size-10 items-center justify-center border border-brand/25 bg-brand/10 text-[11px] font-bold tracking-[0.04em] text-brand">
                                {{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr($symbol->name, 0, 2)) }}
                            </span>
                        @endif

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate text-base font-semibold tracking-[-0.02em] text-ink">{{ $symbol->name }}</h2>
                                @unless ($symbol->is_active)
                                    <x-ui.badge variant="muted">Inactive</x-ui.badge>
                                @endunless
                            </div>
                            <p class="mt-1 truncate text-[11px] text-faint">{{ $symbol->display_name ?: $symbol->type->label() }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="edit({{ $symbol->id }})" class="p-2 text-faint transition-colors hover:text-ink" aria-label="Edit symbol">
                            <x-ui.icon name="pencil" class="size-4" />
                        </button>
                        <button type="button" wire:click="toggleActive({{ $symbol->id }})" class="p-2 text-faint transition-colors hover:text-ink" aria-label="Toggle symbol">
                            <x-ui.icon :name="$symbol->is_active ? 'x' : 'check'" class="size-4" />
                        </button>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <x-ui.badge variant="neutral">{{ $symbol->type->label() }}</x-ui.badge>
                    <span class="text-[11px] text-faint">{{ $symbol->base_currency }} / {{ $symbol->quote_currency }}</span>
                </div>

                <dl class="mt-5 grid grid-cols-2 gap-4 border-t border-line pt-4">
                    <div>
                        <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-faint">Contract size</dt>
                        <dd class="tabular mt-1 text-sm text-ink">{{ $symbol->contract_size->formatTrimmed(precision: 4) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-faint">Point</dt>
                        <dd class="tabular mt-1 text-sm text-muted">{{ $symbol->point_size?->formatTrimmed(precision: 6) ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-semibold uppercase tracking-[0.14em] text-faint">Trades</dt>
                        <dd class="tabular mt-1 text-sm text-muted">{{ $symbol->trades_count }}<span class="ml-2 text-faint">P{{ $symbol->priority }}</span></dd>
                    </div>
                </dl>
            </article>
        @endforeach
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center">
            <button type="button" class="absolute inset-0 cursor-default bg-black/75 backdrop-blur-sm" wire:click="cancel" aria-label="Close form"></button>

            <form wire:submit="save" class="relative max-h-[92vh] w-full max-w-2xl overflow-y-auto border border-line bg-surface p-6 shadow-2xl sm:p-7">
                <div class="mb-6 flex items-start justify-between gap-4 border-b border-line pb-5">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand">{{ $editingId ? 'Edit symbol' : 'New symbol' }}</p>
                        <h2 class="mt-1 text-xl font-semibold tracking-[-0.03em] text-ink">Instrument specification</h2>
                    </div>
                    <button type="button" wire:click="cancel" class="p-2 text-faint hover:text-ink" aria-label="Close">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="name" label="Broker symbol" wire:model="name" placeholder="XAUUSD" class="uppercase" required />
                    <x-ui.input name="displayName" label="Display name" wire:model="displayName" placeholder="Gold / US Dollar" optional />

                    <x-ui.select name="type" label="Type" wire:model="type">
                        @foreach (App\Enums\SymbolType::cases() as $symbolType)
                            <option value="{{ $symbolType->value }}">{{ $symbolType->label() }}</option>
                        @endforeach
                    </x-ui.select>

                    <div class="space-y-1.5">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">Active</span>
                        <label class="flex h-10 cursor-pointer items-center justify-between border border-line bg-canvas px-3 text-sm text-ink">
                            <span class="text-[12px] text-muted">Available for new trades</span>
                            <input type="checkbox" wire:model="isActive" class="size-4 accent-brand" />
                        </label>
                    </div>

                    <x-ui.input name="baseCurrency" label="Base currency / asset" wire:model="baseCurrency" placeholder="XAU" required />
                    <x-ui.input name="quoteCurrency" label="Quote currency" wire:model="quoteCurrency" placeholder="USD" required />
                    <x-ui.input name="priority" label="Priority" wire:model="priority" inputmode="numeric" hint="Higher numbers sort first." required />

                    <x-ui.input
                        name="contractSize"
                        label="Contract size"
                        wire:model="contractSize"
                        inputmode="decimal"
                        hint="Units of base per 1.00 lot. Gold = 100, FX = 100000."
                        required
                    />
                    <x-ui.input
                        name="pointSize"
                        label="Point size"
                        wire:model="pointSize"
                        inputmode="decimal"
                        hint="Optional display precision."
                        optional
                    />

                    <div class="space-y-1.5 sm:col-span-2">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">Logo</span>
                        <div class="flex items-center gap-3">
                            @if ($logo)
                                <img src="{{ $logo->temporaryUrl() }}" alt="" class="size-12 border border-line object-contain p-1" />
                            @endif
                            <label class="flex h-10 cursor-pointer items-center gap-2 border border-line bg-canvas px-3 text-xs text-muted transition-colors hover:border-line-strong hover:text-ink">
                                <x-ui.icon name="image" class="size-4" />
                                Choose image
                                <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="sr-only" />
                            </label>
                            <span wire:loading wire:target="logo" class="text-[11px] text-brand">Uploading…</span>
                        </div>
                        @error('logo')
                            <p class="text-[11px] text-negative">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-7 flex items-center justify-end gap-2 border-t border-line pt-5">
                    <x-ui.button type="button" variant="ghost" wire:click="cancel">Cancel</x-ui.button>
                    <x-ui.button type="submit" icon="check">{{ $editingId ? 'Save changes' : 'Create symbol' }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif
</div>
