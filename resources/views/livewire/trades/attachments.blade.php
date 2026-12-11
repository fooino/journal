@php
    $shotCount = $attachments->count();
@endphp

<section class="border border-line bg-surface">
    <header class="flex items-center justify-between gap-4 border-b border-line px-5 py-4">
        <div>
            <h2 class="text-[13px] font-semibold tracking-[-0.01em] text-ink">Screenshots</h2>
            <p class="mt-1 text-[11px] text-muted">{{ $shotCount }} attached · multiple charts allowed</p>
        </div>
        <x-ui.icon name="camera" class="size-4 text-muted" />
    </header>

    <div class="p-5">
        @if ($shotCount > 0)
            <div class="grid grid-cols-2 gap-2">
                @foreach ($attachments as $attachment)
                    <div class="group relative aspect-[4/3] overflow-hidden border border-line bg-canvas" wire:key="attachment-{{ $attachment->id }}">
                        <a href="{{ $attachment->url() }}" target="_blank" rel="noreferrer" class="block size-full">
                            <img src="{{ $attachment->url() }}" alt="{{ $attachment->original_name }}" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.02]" />
                        </a>
                        <button
                            type="button"
                            wire:click="delete({{ $attachment->id }})"
                            wire:confirm="Remove this screenshot?"
                            class="absolute right-1.5 top-1.5 flex size-6 cursor-pointer items-center justify-center bg-black/75 text-white opacity-0 transition-opacity group-hover:opacity-100"
                            aria-label="Delete screenshot" title="Delete screenshot"
                        >
                            <x-ui.icon name="trash" class="size-3" />
                        </button>
                    </div>
                @endforeach
            </div>
        @else
            <p class="border border-dashed border-line bg-canvas px-4 py-6 text-center text-[11px] text-muted">No chart screenshots yet.</p>
        @endif

        <div class="mt-4">
            <label class="flex cursor-pointer items-center justify-center gap-2 border border-line bg-canvas px-3 py-2.5 text-[11px] text-muted transition-colors hover:border-brand/50 hover:text-ink">
                <x-ui.icon name="upload" class="size-3.5" />
                Add screenshots
                <input type="file" wire:model="screenshots" accept="image/png,image/jpeg,image/webp" multiple class="sr-only" />
            </label>

            <div wire:loading wire:target="screenshots" class="mt-2 text-[11px] text-brand">Uploading…</div>

            @if ($screenshots !== [])
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach ($screenshots as $index => $screenshot)
                        <img src="{{ $screenshot->temporaryUrl() }}" alt="" class="aspect-square border border-line object-cover" wire:key="pending-{{ $index }}" />
                    @endforeach
                </div>
                <x-ui.button type="button" wire:click="add" class="mt-2 w-full" size="sm" icon="check">Attach screenshots</x-ui.button>
            @endif

            @error('screenshots.*')
                <p class="mt-2 text-[11px] text-negative">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>
