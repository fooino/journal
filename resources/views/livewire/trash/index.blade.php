<div class="space-y-6">
    <x-ui.page-header title="Trash" eyebrow="Data" description="Deleted records stay here until you restore them. Nothing is permanently removed from this screen.">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('accounts.index')" icon="arrow-left">Back to accounts</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="border border-line bg-surface p-4">
        <div class="max-w-xs">
            <x-ui.select name="type" label="Show deleted" wire:model.live="type">
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-ui.select>
        </div>
    </section>

    <section class="border border-line bg-surface">
        @if ($items->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm font-medium text-ink">Nothing here.</p>
                <p class="mt-1 text-[11px] text-muted">Deleted {{ strtolower($types[$type] ?? 'records') }} will appear here.</p>
            </div>
        @else
            <div class="divide-y divide-line">
                @foreach ($items as $item)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="min-w-0">
                            @if ($type === 'trades')
                                <p class="text-sm font-medium text-ink">{{ $item->symbol?->name ?? 'Trade' }} <span class="text-muted">#{{ $item->id }}</span></p>
                                <p class="mt-1 text-[11px] text-muted">{{ $item->account?->name ?? 'Deleted account' }} · {{ $item->deleted_at?->format('M j, Y H:i') }}</p>
                            @elseif ($type === 'accounts')
                                <p class="text-sm font-medium text-ink">{{ $item->name }}</p>
                                <p class="mt-1 text-[11px] text-muted">Client ID {{ $item->client_id }} · {{ $item->deleted_at?->format('M j, Y H:i') }}</p>
                            @else
                                <p class="text-sm font-medium text-ink">{{ $item->name }}</p>
                                <p class="mt-1 text-[11px] text-muted">{{ $item->deleted_at?->format('M j, Y H:i') }}</p>
                            @endif
                        </div>
                        <button type="button" wire:click="restore({{ $item->id }})" class="inline-flex h-9 items-center gap-2 border border-positive/40 bg-positive/10 px-3 text-[11px] font-semibold text-positive hover:bg-positive/15">
                            <x-ui.icon name="rotate-ccw" class="size-4" />
                            Restore
                        </button>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-line p-4">{{ $items->links() }}</div>
        @endif
    </section>
</div>
