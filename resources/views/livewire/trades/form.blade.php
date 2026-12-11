<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $tradeId ? route('trades.show', $tradeId) : route('trades.index') }}" wire:navigate class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-muted transition-colors hover:text-ink">
            <x-ui.icon name="chevron-left" class="size-3.5" />
            {{ $tradeId ? 'Back to trade' : 'All trades' }}
        </a>

        <div class="flex items-center gap-2">
            <x-ui.button href="{{ $tradeId ? route('trades.show', $tradeId) : route('trades.index') }}" variant="ghost" size="sm">Cancel</x-ui.button>
            <x-ui.button type="submit" form="trade-form" size="sm" icon="check">{{ $tradeId ? 'Save changes' : 'Log trade' }}</x-ui.button>
        </div>
    </div>

    <x-ui.page-header
        :title="$tradeId ? 'Edit trade' : 'New trade'"
        eyebrow="Taursa"
        :description="$tradeId ? 'Correct the plan, notes or review. Management events live on the trade page.' : 'Record the plan first. The management timeline and result are what make the data useful later.'"
    />

    @if ($errors->has('form'))
        <x-ui.alert variant="danger">{{ $errors->first('form') }}</x-ui.alert>
    @endif

    @if ($accounts === [] || $symbols === [])
        <x-ui.alert variant="warning">
            Add an account and at least one symbol before logging a trade.
        </x-ui.alert>
    @endif

    <form id="trade-form" wire:submit="save" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <x-ui.card title="Execution context" description="Where and how the position was opened.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="account_id" label="Account" wire:model.live="account_id" required>
                        <option value="">Choose account</option>
                        @foreach ($accounts as $accountOption)
                            <option value="{{ $accountOption['id'] }}">{{ $accountOption['name'] }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="symbol_id" label="Symbol" wire:model.live="symbol_id" required>
                        <option value="">Choose symbol</option>
                        @foreach ($symbols as $symbolOption)
                            <option value="{{ $symbolOption['id'] }}">{{ $symbolOption['name'] }} — {{ $symbolOption['display_name'] }}</option>
                        @endforeach
                    </x-ui.select>

                    <div class="space-y-1.5">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">Direction</span>
                        <div class="grid grid-cols-2 gap-1 border border-line bg-canvas p-1">
                            <button
                                type="button"
                                wire:click="$set('direction', 'buy')"
                                class="h-8 text-[11px] font-bold uppercase tracking-[0.14em] transition-colors {{ $direction === 'buy' ? 'bg-positive text-black' : 'text-muted hover:text-ink' }}"
                            >
                                Buy / long
                            </button>
                            <button
                                type="button"
                                wire:click="$set('direction', 'sell')"
                                class="h-8 text-[11px] font-bold uppercase tracking-[0.14em] transition-colors {{ $direction === 'sell' ? 'bg-negative text-black' : 'text-muted hover:text-ink' }}"
                            >
                                Sell / short
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.select name="order_type" label="Order type" wire:model="order_type">
                            @foreach (App\Enums\OrderType::cases() as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.select name="status" label="State" wire:model.live="status">
                            @foreach (App\Enums\TradeStatus::cases() as $tradeStatus)
                                <option value="{{ $tradeStatus->value }}">{{ $tradeStatus->label() }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <x-ui.input name="opened_at_local" label="Entry time" type="datetime-local" wire:model="opened_at_local" hint="Shown in your browser timezone; stored in UTC." />
                    <div class="flex items-end">
                        @if ($account && $symbol)
                            <div class="w-full border border-line bg-canvas px-3 py-2.5">
                                <p class="text-[9px] uppercase tracking-[0.14em] text-muted">Reference</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $account['currency'] }} {{ $account['balance_display'] }} · {{ $symbol['name'] }} contract {{ $symbol['contract_size'] }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Initial plan" description="The numbers you had before the market started moving.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input
                        name="entry_price"
                        label="Entry price"
                        wire:model.live.debounce.400ms="entry_price"
                        inputmode="decimal"
                        placeholder="0.00"
                        required
                    />
                    <x-ui.input
                        name="initial_stop_loss"
                        label="Initial stop loss"
                        wire:model.live.debounce.400ms="initial_stop_loss"
                        inputmode="decimal"
                        placeholder="0.00"
                        :optional="! in_array($status, ['open', 'closed'], true)"
                        :required="in_array($status, ['open', 'closed'], true)"
                    />
                    <x-ui.input
                        name="initial_take_profit"
                        label="Initial take profit"
                        wire:model.live.debounce.400ms="initial_take_profit"
                        inputmode="decimal"
                        placeholder="Optional"
                        optional
                    />
                    <x-ui.input
                        name="lot_size"
                        label="Lot size"
                        wire:model.live.debounce.400ms="lot_size"
                        inputmode="decimal"
                        placeholder="0.01"
                        required
                    />

                    @if ($conversionRequired)
                        <x-ui.input
                            name="conversion_rate"
                            label="Quote → account rate"
                            wire:model.live.debounce.400ms="conversion_rate"
                            inputmode="decimal"
                            hint="1 unit of {{ $symbol['quote_currency'] ?? 'quote' }} in {{ $account['currency'] ?? 'account' }} currency."
                            required
                        />
                    @endif

                    <x-ui.input name="commission" label="Commission cost" wire:model="commission" inputmode="decimal" hint="Positive cost, e.g. 2.50." required />
                    <x-ui.input name="swap" label="Swap" wire:model="swap" inputmode="decimal" hint="Signed: positive credit, negative charge." required />
                </div>

                @if ($status === 'closed' && $tradeId === null)
                    <div class="mt-5 border-t border-line pt-5">
                        <div class="mb-4">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-brand">First and final exit</p>
                            <p class="mt-1 text-[11px] leading-5 text-muted">Backfilling a completed trade? Enter the exit here. Partial exits can be added from the trade page.</p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input name="exit_at_local" label="Exit time" type="datetime-local" wire:model="exit_at_local" required />
                            <x-ui.input name="exit_price" label="Exit price" wire:model="exit_price" inputmode="decimal" placeholder="0.00" required />
                            <x-ui.input name="exit_lots" label="Exit lots" wire:model="exit_lots" inputmode="decimal" hint="Leave empty to exit the full position." optional />
                            <x-ui.input name="exit_note" label="Exit note" wire:model="exit_note" placeholder="What ended the trade?" optional />
                        </div>
                    </div>
                @elseif ($tradeId !== null && $status === 'closed')
                    <div class="mt-5 border-t border-line pt-5 text-[11px] leading-5 text-muted">
                        Exits and management events are preserved on the
                        <a href="{{ route('trades.show', $tradeId) }}" class="text-brand underline decoration-brand/40 underline-offset-2">trade timeline</a>.
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Excursion and review" description="Optional chart extremes and the qualitative story.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="mae_price" label="MAE price" wire:model="mae_price" inputmode="decimal" hint="Worst adverse price reached." optional />
                    <x-ui.input name="mfe_price" label="MFE price" wire:model="mfe_price" inputmode="decimal" hint="Best favorable price reached." optional />
                </div>

                <div class="mt-4">
                    <x-ui.textarea name="notes" label="Why did you enter? What happened?" wire:model="notes" rows="5" placeholder="Setup, context, emotion, execution quality, what happened during the trade…" />
                </div>
            </x-ui.card>

            <div class="flex items-center justify-between border-t border-line pt-5">
                <a href="{{ $tradeId ? route('trades.show', $tradeId) : route('trades.index') }}" wire:navigate class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted hover:text-ink">Cancel</a>
                <x-ui.button type="submit" icon="check">{{ $tradeId ? 'Save changes' : 'Log trade' }}</x-ui.button>
            </div>
        </div>

        <aside class="space-y-5">
            <section class="border border-brand/25 bg-brand/5">
                <div class="border-b border-brand/20 px-5 py-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-brand">Risk preview</p>
                </div>
                <dl class="space-y-4 p-5">
                    <div class="flex items-end justify-between gap-3 border-b border-brand/15 pb-3">
                        <dt class="text-[11px] text-muted">Risk amount</dt>
                        <dd class="tabular text-lg font-semibold text-ink">{{ $riskAmount ? $account['currency'].' '.$riskAmount : '—' }}</dd>
                    </div>
                    <div class="flex items-end justify-between gap-3 border-b border-brand/15 pb-3">
                        <dt class="text-[11px] text-muted">Risk percent</dt>
                        <dd class="tabular text-lg font-semibold text-brand">{{ $riskPercent ? $riskPercent.'%' : '—' }}</dd>
                    </div>
                    <div class="flex items-end justify-between gap-3">
                        <dt class="text-[11px] text-muted">Planned R:R</dt>
                        <dd class="tabular text-lg font-semibold text-ink">{{ $plannedRr ? $plannedRr.'R' : '—' }}</dd>
                    </div>
                </dl>
                <p class="border-t border-brand/15 px-5 py-3 text-[10px] leading-4 text-muted">Risk uses the reference account balance, not the current balance.</p>
            </section>

            <x-ui.card title="Tags" description="Search or create — Enter saves a new tag.">
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($this->selectedTags as $selectedTag)
                        <button type="button" wire:click="removeTag({{ $selectedTag->id }})" class="group inline-flex items-center gap-1.5 border border-brand/30 bg-brand/10 px-2 py-1 text-[11px] text-brand">
                            {{ $selectedTag->name }}
                            <x-ui.icon name="x" class="size-3 text-brand/60 group-hover:text-brand" />
                        </button>
                    @endforeach
                </div>

                <div class="mt-3 flex gap-1">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="tag_search" wire:dirty.class="field-dirty"
                        wire:keydown.enter.prevent="addTagFromSearch"
                        placeholder="Find or create tag…"
                        class="h-9 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink placeholder:text-muted focus:border-brand/60 focus:outline-none focus:ring-1 focus:ring-brand/20"
                    />
                    <button type="button" wire:click="addTagFromSearch" class="flex size-9 items-center justify-center border border-line text-muted hover:border-brand/50 hover:text-brand" aria-label="Add tag" title="Add tag">
                        <x-ui.icon name="plus" class="size-4" />
                    </button>
                </div>

                @if (trim($tag_search) !== '')
                    <div class="mt-2 border border-line bg-canvas">
                        @forelse ($this->tagSuggestions as $suggestion)
                            <button type="button" wire:click="toggleTag({{ $suggestion->id }})" class="flex w-full items-center justify-between border-b border-line px-3 py-2 text-left text-[11px] text-muted last:border-0 hover:bg-raised hover:text-ink">
                                <span>{{ $suggestion->name }}</span>
                                <span class="text-muted">{{ in_array($suggestion->id, $tag_ids, true) ? 'Selected' : 'Add' }}</span>
                            </button>
                        @empty
                            <p class="px-3 py-2 text-[11px] text-muted">No match. Press Enter to create “{{ $tag_search }}”.</p>
                        @endforelse
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Emotional state" description="Select all that apply, before the entry and after the close.">
                @php
                    $emotionGroups = [
                        'before' => ['label' => 'Before entry', 'ids' => $emotion_ids_before],
                        'after' => ['label' => 'After close', 'ids' => $emotion_ids_after],
                    ];
                @endphp

                <div class="space-y-5">
                    @foreach ($emotionGroups as $phase => $group)
                        <div x-data="{ emojiPicker: false }">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-muted">{{ $group['label'] }}</p>
                                <div class="flex items-center gap-2">
                                    <span class="text-[9px] text-muted">{{ count($group['ids']) }} selected</span>
                                    <button
                                        type="button"
                                        @click="emojiPicker = !emojiPicker"
                                        class="cursor-pointer border border-line bg-canvas px-2 py-1 text-[11px] text-muted transition-colors hover:border-brand/50 hover:text-brand"
                                        aria-label="Open emoji picker for {{ $group['label'] }}"
                                        title="Open emoji picker"
                                    >
                                        😀
                                    </button>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($emotions as $emotion)
                                    @php($selected = in_array($emotion['id'], $group['ids'], true))
                                    <button
                                        type="button"
                                        wire:click="toggleEmotion('{{ $phase }}', {{ $emotion['id'] }})"
                                        class="inline-flex items-center gap-1.5 border px-2 py-1 text-[10px] transition-colors {{ $selected ? 'bg-raised text-ink' : 'border-line bg-canvas text-muted hover:border-line-strong hover:text-ink' }}"
                                        style="{{ $selected && $emotion['color'] ? 'border-color:'.$emotion['color'] : '' }}"
                                    >
                                        @if ($emotion['emoji'])
                                            <span class="text-[13px] leading-none">{{ $emotion['emoji'] }}</span>
                                        @else
                                            <span class="size-1.5" style="background: {{ $emotion['color'] ?? '#8c8c96' }}"></span>
                                        @endif
                                        {{ ucfirst($emotion['name']) }}
                                    </button>
                                @endforeach
                            </div>
                            <div x-show="emojiPicker" x-cloak class="mt-2 border border-line bg-canvas p-2">
                                <emoji-picker
                                    class="dark"
                                    wire:ignore
                                    x-on:emoji-click="emojiPicker = false; $wire.toggleEmotionByEmoji($event.detail.unicode, '{{ $phase }}')"
                                ></emoji-picker>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Screenshots" description="Multiple chart images per position.">
                <label class="flex cursor-pointer flex-col items-center justify-center gap-2 border border-dashed border-line bg-canvas px-4 py-6 text-center transition-colors hover:border-brand/50">
                    <x-ui.icon name="camera" class="size-5 text-muted" />
                    <span class="text-[11px] text-muted">Choose chart screenshots</span>
                    <span class="text-[10px] text-muted">JPG, PNG or WEBP · max 10 MB each · 8 files</span>
                    <input type="file" wire:model="screenshots" accept="image/png,image/jpeg,image/webp" multiple class="sr-only" />
                </label>

                <div wire:loading wire:target="screenshots" class="mt-2 text-[11px] text-brand">Uploading…</div>

                @error('screenshots.*')
                    <p class="mt-2 text-[11px] text-negative">{{ $message }}</p>
                @enderror

                @if ($screenshots !== [])
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @foreach ($screenshots as $index => $screenshot)
                            <div class="group relative aspect-square overflow-hidden border border-line bg-canvas" wire:key="shot-{{ $index }}">
                                <img src="{{ $screenshot->temporaryUrl() }}" alt="" class="size-full object-cover" />
                                <button type="button" wire:click="removeScreenshot({{ $index }})" class="absolute right-1 top-1 flex size-5 items-center justify-center bg-black/70 text-white opacity-0 transition-opacity group-hover:opacity-100" aria-label="Remove screenshot" title="Remove screenshot">
                                    <x-ui.icon name="x" class="size-3" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </aside>
    </form>
</div>
