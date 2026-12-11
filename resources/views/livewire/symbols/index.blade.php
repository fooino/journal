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

    <section class="border border-line bg-surface">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-line text-[9px] uppercase tracking-[0.14em] text-muted">
                        <th class="w-8 px-3 py-3"></th>
                        <th class="px-3 py-3 font-medium">Symbol</th>
                        <th class="px-3 py-3 font-medium">Type</th>
                        <th class="px-3 py-3 text-right font-medium">Contract</th>
                        <th class="px-3 py-3 text-right font-medium">Point</th>
                        <th class="px-3 py-3 text-right font-medium">Trades</th>
                        <th class="px-3 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Order</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line" x-data="{ dragging: null }">
                    @foreach ($symbols as $index => $symbol)
                        <tr
                            wire:key="symbol-{{ $symbol->id }}"
                            class="group text-[12px] transition-colors hover:bg-raised/60"
                            draggable="true"
                            @dragstart="dragging = {{ $symbol->id }}"
                            @dragend="dragging = null"
                            @dragover.prevent
                            @drop.prevent="if (dragging && dragging !== {{ $symbol->id }}) $wire.moveBefore(dragging, {{ $symbol->id }})"
                        >
                            <td class="cursor-grab px-3 py-3 text-muted active:cursor-grabbing" title="Drag to reorder">
                                <x-ui.icon name="grip-vertical" class="size-4" />
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if ($symbol->imageUrl())
                                        <img src="{{ $symbol->imageUrl() }}" alt="" class="size-7 border border-line bg-canvas object-contain p-0.5" loading="lazy" />
                                    @else
                                        <span class="flex size-7 items-center justify-center border border-brand/25 bg-brand/10 text-[9px] font-bold text-brand">{{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr($symbol->name, 0, 2)) }}</span>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-ink">{{ $symbol->name }}</p>
                                        <p class="text-[10px] text-muted">{{ $symbol->display_name ?: $symbol->type->label() }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3"><x-ui.badge variant="neutral">{{ $symbol->type->label() }}</x-ui.badge></td>
                            <td class="tabular px-3 py-3 text-right text-ink">{{ $symbol->contract_size_prettified }}</td>
                            <td class="tabular px-3 py-3 text-right text-muted">{{ $symbol->point_size_prettified }}</td>
                            <td class="tabular px-3 py-3 text-right text-muted">{{ numberFormat($symbol->trades_count) }}</td>
                            <td class="px-3 py-3">
                                <x-ui.badge :variant="$symbol->is_active ? 'positive' : 'negative'">{{ $symbol->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="moveUp({{ $symbol->id }})" @disabled($index === 0) class="cursor-pointer p-1.5 text-muted hover:text-ink disabled:cursor-not-allowed disabled:opacity-25" aria-label="Move up" title="Move up">
                                        <x-ui.icon name="chevron-up" class="size-4" />
                                    </button>
                                    <button type="button" wire:click="moveDown({{ $symbol->id }})" @disabled($index === $symbols->count() - 1) class="cursor-pointer p-1.5 text-muted hover:text-ink disabled:cursor-not-allowed disabled:opacity-25" aria-label="Move down" title="Move down">
                                        <x-ui.icon name="chevron-down" class="size-4" />
                                    </button>
                                    <button type="button" wire:click="edit({{ $symbol->id }})" class="cursor-pointer p-1.5 text-muted hover:text-ink" aria-label="Edit symbol" title="Edit symbol">
                                        <x-ui.icon name="pencil" class="size-4" />
                                    </button>
                                    <button type="button" wire:click="toggleActive({{ $symbol->id }})" class="cursor-pointer p-1.5 text-muted hover:text-ink" aria-label="Toggle symbol" title="{{ $symbol->is_active ? 'Deactivate symbol' : 'Activate symbol' }}">
                                        <x-ui.icon :name="$symbol->is_active ? 'x' : 'check'" class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center">
            <button type="button" class="absolute inset-0 cursor-default bg-black/75 backdrop-blur-sm" wire:click="cancel" aria-label="Close form"></button>

            <form wire:submit="save" class="relative max-h-[92vh] w-full max-w-2xl overflow-y-auto border border-line bg-surface p-6 shadow-2xl sm:p-7">
                <div class="mb-6 flex items-start justify-between gap-4 border-b border-line pb-5">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand">{{ $editingId ? 'Edit symbol' : 'New symbol' }}</p>
                        <h2 class="mt-1 text-xl font-semibold tracking-[-0.03em] text-ink">Instrument specification</h2>
                    </div>
                    <button type="button" wire:click="cancel" class="cursor-pointer p-2 text-muted hover:text-ink" aria-label="Close" title="Close">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="name" label="Broker symbol" wire:model="name" placeholder="XAUUSD" class="uppercase" required />
                    <x-ui.input name="displayName" label="Display name" wire:model="displayName" placeholder="Gold / US Dollar" optional />

                    <x-ui.select name="type" label="Type" wire:model="type">
                        @foreach ($symbolTypes as $symbolType)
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
                        hint="Required display precision."
                        required
                    />

                    <x-ui.input name="icon" label="Icon key" wire:model="icon" placeholder="xauusd" hint="Optional financial-flag-icons key, e.g. eurusd, btcusd, xauusd." optional />

                    <div class="space-y-1.5">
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
