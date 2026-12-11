<?php

namespace App\Livewire\Trades;

use App\Actions\Trades\CreateTradeAction;
use App\Actions\Trades\StoreTradeAttachmentsAction;
use App\Actions\Trades\UpdateTradeAction;
use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Exceptions\InvalidTradePlanException;
use App\Domain\Services\TradePlanningService;
use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Emotion;
use App\Models\Symbol;
use App\Models\Tag;
use App\Models\Trade;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\LocalDateTime;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

final class Form extends Component
{
    use WithFileUploads;

    #[Locked]
    public int|null $tradeId = null;

    public int|null $account_id = null;

    public int|null $symbol_id = null;

    public string $direction = 'buy';

    public string $order_type = 'market';

    public string $status = 'open';

    public string $opened_at_local = '';

    public string|null $entry_price = null;

    public string|null $initial_stop_loss = null;

    public string|null $initial_take_profit = null;

    public string|null $lot_size = '0.01';

    public string|null $conversion_rate = '1';

    public string|null $commission = '0';

    public string|null $swap = '0';

    public string|null $mae_price = null;

    public string|null $mfe_price = null;

    public string|null $notes = null;

    public string $tag_search = '';

    /** @var array<int, int> */
    public array $tag_ids = [];

    /** @var array<int, int> */
    public array $emotion_ids_before = [];

    /** @var array<int, int> */
    public array $emotion_ids_after = [];

    /** @var array<int, array{id: int, name: string, emoji: string|null, color: string|null}> */
    public array $emotions = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $screenshots = [];

    public string $exit_at_local = '';

    public string|null $exit_price = null;

    public string|null $exit_lots = null;

    public string|null $exit_note = null;

    /**
     * @var array<int, array{id: int, name: string, currency: string, balance: string, balance_display: string}>
     */
    public array $accounts = [];

    /**
     * @var array<int, array{id: int, name: string, display_name: string, contract_size: string, quote_currency: string}>
     */
    public array $symbols = [];

    /**
     * Load the form, either blank or from an existing trade.
     */
    public function mount(Trade|null $trade = null): void
    {
        $this->loadLibraries();
        $this->emotions = $this->loadEmotions();

        if ($trade !== null) {
            $this->tradeId = $trade->id;
            $this->account_id = $trade->account_id;
            $this->symbol_id = $trade->symbol_id;
            $this->direction = $trade->direction->value;
            $this->order_type = $trade->order_type->value;
            $this->status = $trade->status->value;
            $this->opened_at_local = $trade->opened_at === null
                ? app(LocalDateTime::class)->nowForInput()
                : app(LocalDateTime::class)->toInput(value: $trade->opened_at);
            $this->entry_price = $trade->entry_price;
            $this->initial_stop_loss = nullIfBlank(value: $trade->initial_stop_loss);
            $this->initial_take_profit = nullIfBlank(value: $trade->initial_take_profit);
            $this->lot_size = $trade->lot_size;
            $this->conversion_rate = $trade->conversion_rate;
            $this->commission = $trade->commission;
            $this->swap = $trade->swap;
            $this->mae_price = nullIfBlank(value: $trade->mae_price);
            $this->mfe_price = nullIfBlank(value: $trade->mfe_price);
            $this->notes = nullIfBlank(value: $trade->notes);
            $this->tag_ids = $trade->tags()->pluck('tags.id')->map(static fn($id): int => (int) $id)->all();

            $trade->load(relations: 'emotions');
            $this->emotion_ids_before = $trade->emotions
                ->filter(static fn(Emotion $emotion): bool => $emotion->phase() === 'before')
                ->pluck('id')
                ->map(static fn($id): int => (int) $id)
                ->values()
                ->all();
            $this->emotion_ids_after = $trade->emotions
                ->filter(static fn(Emotion $emotion): bool => $emotion->phase() === 'after')
                ->pluck('id')
                ->map(static fn($id): int => (int) $id)
                ->values()
                ->all();

            return;
        }

        $this->account_id = app(SelectedAccount::class)->id() ?? ($this->accounts[0]['id'] ?? null);
        $this->symbol_id = $this->symbols[0]['id'] ?? null;
        $this->opened_at_local = app(LocalDateTime::class)->nowForInput();
        $this->exit_at_local = app(LocalDateTime::class)->nowForInput();

        if ($this->symbol_id !== null) {
            $this->lot_size = '0.01';
        }
    }

    /**
     * Save the trade plan and, on creation, its optional full exit.
     */
    public function save(): void
    {
        $validated = $this->doValidation();

        try {
            $openedAt = app(LocalDateTime::class)->toUtc(value: $validated['opened_at_local']);
        } catch (Throwable) {
            $this->addError(name: 'opened_at_local', message: 'Enter a valid entry date and time.');

            return;
        }

        $exit = null;

        if ($this->requiresExit()) {
            try {
                $exit = new TradeExitInput(
                    exitedAt: app(LocalDateTime::class)->toUtc(value: $validated['exit_at_local'] !== '' ? $validated['exit_at_local'] : $validated['opened_at_local']),
                    price: $validated['exit_price'],
                    lotSize: $validated['exit_lots'] === null ? $validated['lot_size'] : $validated['exit_lots'],
                    note: $validated['exit_note'],
                );
            } catch (Throwable) {
                $this->addError(name: 'exit_at_local', message: 'Enter a valid exit date and time.');

                return;
            }
        }

        $data = new TradeData(
            accountId: (int) $this->account_id,
            symbolId: (int) $this->symbol_id,
            direction: Direction::from($validated['direction']),
            orderType: OrderType::from($validated['order_type']),
            status: TradeStatus::from($validated['status']),
            openedAt: $openedAt,
            entryPrice: $validated['entry_price'],
            initialStopLoss: $validated['initial_stop_loss'],
            initialTakeProfit: $validated['initial_take_profit'],
            lotSize: $validated['lot_size'],
            conversionRate: $validated['conversion_rate'],
            commission: $validated['commission'],
            swap: $validated['swap'],
            maePrice: $validated['mae_price'],
            mfePrice: $validated['mfe_price'],
            notes: $validated['notes'],
            tagIds: array_values(array_map(static fn($id): int => (int) $id, $this->tag_ids)),
            emotionIdsBefore: array_values(array_map(static fn($id): int => (int) $id, $this->emotion_ids_before)),
            emotionIdsAfter: array_values(array_map(static fn($id): int => (int) $id, $this->emotion_ids_after)),
        );

        try {
            if ($this->tradeId !== null) {
                $trade = Trade::query()->findOrFail($this->tradeId);
                $trade = app(UpdateTradeAction::class)->execute(trade: $trade, data: $data);
            } else {
                $trade = app(CreateTradeAction::class)->execute(data: $data, exit: $exit);
            }
        } catch (InvalidTradePlanException $exception) {
            $this->addError(name: $exception->field, message: $exception->getMessage());

            return;
        } catch (InvalidTradeException $exception) {
            $this->addError(name: 'form', message: $exception->getMessage());

            return;
        } catch (ModelNotFoundException) {
            $this->addError(name: 'form', message: 'The selected account or symbol no longer exists.');

            return;
        }

        if ($this->screenshots !== []) {
            try {
                app(StoreTradeAttachmentsAction::class)->execute(trade: $trade, files: array_values($this->screenshots));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        session()->flash('status', $this->tradeId === null ? 'Trade logged.' : 'Trade updated.');

        $this->redirectRoute(name: 'trades.show', parameters: ['trade' => $trade], navigate: true);
    }

    /**
     * Add the typed tag to the selection, creating it when it does not exist.
     */
    public function addTagFromSearch(): void
    {
        $name = trim($this->tag_search);

        if ($name === '') {
            return;
        }

        $name = Str::limit($name, 60, '');

        $tag = Tag::query()->firstOrCreate(['name' => $name]);

        if (!in_array($tag->id, $this->tag_ids, true)) {
            $this->tag_ids[] = $tag->id;
        }

        $this->tag_search = '';
    }

    /**
     * Toggle an existing tag in the selection.
     */
    public function toggleTag(int $tagId): void
    {
        if (in_array($tagId, $this->tag_ids, true)) {
            $this->tag_ids = array_values(array_filter(
                array: $this->tag_ids,
                callback: static fn(int $id): bool => $id !== $tagId,
            ));

            return;
        }

        $this->tag_ids[] = $tagId;
    }

    /**
     * Toggle an emotion chosen from the emoji picker.
     */
    public function toggleEmotionByEmoji(string $emoji, string $phase): void
    {
        $normalizedEmoji = str_replace(search: "\u{FE0F}", replace: '', subject: $emoji);

        $emotion = Emotion::query()
            ->where(column: (new Emotion)->qualifyColumn(column: 'is_active'), value: true)
            ->get()
            ->first(static fn(Emotion $candidate): bool => str_replace(
                search: "\u{FE0F}",
                replace: '',
                subject: (string) $candidate->emoji,
            ) === $normalizedEmoji);

        if ($emotion === null) {
            $this->dispatch(event: 'notify', message: 'That emoji is not in your emotion library.', variant: 'warning');

            return;
        }

        $this->toggleEmotion(phase: $phase, emotionId: $emotion->id);
    }

    /**
     * Toggle an emotion for the before or after phase.
     */
    public function toggleEmotion(string $phase, int $emotionId): void
    {
        $property = $phase === 'after' ? 'emotion_ids_after' : 'emotion_ids_before';

        if (in_array($emotionId, $this->{$property}, true)) {
            $this->{$property} = array_values(array_filter(
                array: $this->{$property},
                callback: static fn(int $id): bool => $id !== $emotionId,
            ));

            return;
        }

        $this->{$property}[] = $emotionId;
    }

    /**
     * Remove a tag from the current selection.
     */
    public function removeTag(int $tagId): void
    {
        $this->tag_ids = array_values(array_filter(
            array: $this->tag_ids,
            callback: static fn(int $id): bool => $id !== $tagId,
        ));
    }

    /**
     * Remove a not-yet-saved screenshot from the queue.
     */
    public function removeScreenshot(int $index): void
    {
        unset($this->screenshots[$index]);
        $this->screenshots = array_values($this->screenshots);
    }

    /**
     * Show tags matching the current search.
     *
     * @return Collection<int, Tag>
     */
    #[Computed]
    public function tagSuggestions(): Collection
    {
        $search = trim($this->tag_search);

        return Tag::query()
            ->when($search !== '', fn($query) => $query->where(column: $query->qualifyColumn(column: 'name'), operator: 'like', value: '%' . $search . '%'))
            ->orderBy(column: (new Tag)->qualifyColumn(column: 'name'))
            ->limit(8)
            ->get();
    }

    /**
     * Selected tags in display order.
     *
     * @return Collection<int, Tag>
     */
    #[Computed]
    public function selectedTags(): Collection
    {
        return Tag::query()->whereIn(column: (new Tag)->qualifyColumn(column: 'id'), values: $this->tag_ids)->orderBy(column: (new Tag)->qualifyColumn(column: 'name'))->get();
    }

    /**
     * Render the trade form with live risk preview.
     */
    public function render(): View
    {
        $account = collect($this->accounts)->firstWhere('id', $this->account_id);
        $symbol = collect($this->symbols)->firstWhere('id', $this->symbol_id);
        $preview = $this->preview();

        return view(view: 'livewire.trades.form', data: [
            'account'            => $account,
            'symbol'             => $symbol,
            'riskAmount'         => $preview['risk_amount'],
            'riskPercent'        => $preview['risk_percent'],
            'plannedRr'          => $preview['planned_rr'],
            'conversionRequired' => $account !== null && $symbol !== null && $account['currency'] !== $symbol['quote_currency'],
        ])->title($this->tradeId === null ? 'New trade' : 'Edit trade');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->normalizeInputs();

        $requiresStop = in_array($this->status, [TradeStatus::Open->value, TradeStatus::Closed->value], true);
        $requiresExit = $this->requiresExit();

        return $this->validate([
            'account_id' => [
                'required',
                'integer',
                Rule::exists(table: 'accounts', column: 'id'),
            ],
            'symbol_id' => [
                'required',
                'integer',
                Rule::exists(table: 'symbols', column: 'id'),
            ],
            'direction' => [
                'required',
                Rule::enum(Direction::class),
            ],
            'order_type' => [
                'required',
                Rule::enum(OrderType::class),
            ],
            'status' => [
                'required',
                Rule::enum(TradeStatus::class),
            ],
            'opened_at_local' => [
                'required',
                'string',
                'max:19',
            ],
            'entry_price' => [
                'required',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'initial_stop_loss' => [
                Rule::requiredIf($requiresStop),
                'nullable',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'initial_take_profit' => [
                'nullable',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'lot_size' => [
                'required',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'conversion_rate' => [
                'required',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'commission' => [
                'required',
                'numeric',
                'decimal:0,10',
                'min:0',
            ],
            'swap' => [
                'required',
                'numeric',
                'decimal:0,10',
            ],
            'mae_price' => [
                'nullable',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'mfe_price' => [
                'nullable',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:20000',
            ],
            'tag_ids' => [
                'array',
            ],
            'tag_ids.*' => [
                'integer',
                Rule::exists(table: 'tags', column: 'id'),
            ],
            'emotion_ids_before' => [
                'array',
            ],
            'emotion_ids_before.*' => [
                'integer',
                Rule::exists(table: 'emotions', column: 'id'),
            ],
            'emotion_ids_after' => [
                'array',
            ],
            'emotion_ids_after.*' => [
                'integer',
                Rule::exists(table: 'emotions', column: 'id'),
            ],
            'screenshots' => [
                'array',
                'max:8',
            ],
            'screenshots.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
            'exit_at_local' => [
                Rule::requiredIf($requiresExit),
                'nullable',
                'string',
                'max:19',
            ],
            'exit_price' => [
                Rule::requiredIf($requiresExit),
                'nullable',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'exit_lots' => [
                'nullable',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'exit_note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);
    }

    /**
     * @return array{risk_amount: string|null, risk_percent: string|null, planned_rr: string|null}
     */
    private function preview(): array
    {
        $empty = ['risk_amount' => null, 'risk_percent' => null, 'planned_rr' => null];

        $account = collect($this->accounts)->firstWhere('id', $this->account_id);
        $symbol = collect($this->symbols)->firstWhere('id', $this->symbol_id);

        if ($account === null || $symbol === null || $this->blank($this->entry_price) || $this->blank($this->initial_stop_loss) || $this->blank($this->lot_size) || $this->blank($this->conversion_rate)) {
            return $empty;
        }

        try {
            $metrics = app(TradePlanningService::class)->calculate(
                accountBalance: $account['balance'],
                contractSize: $symbol['contract_size'],
                conversionRate: (string) $this->conversion_rate,
                entryPrice: (string) $this->entry_price,
                initialStopLoss: (string) $this->initial_stop_loss,
                initialTakeProfit: $this->initial_take_profit,
                lotSize: (string) $this->lot_size,
            );
        } catch (Throwable) {
            return $empty;
        }

        return [
            'risk_amount'  => $this->format($metrics->risk?->riskAmount),
            'risk_percent' => $this->format($metrics->risk?->riskPercent),
            'planned_rr'   => $this->format($metrics->plannedRewardRisk),
        ];
    }

    /**
     * Whether the form is creating a closed trade that needs its first exit.
     */
    private function requiresExit(): bool
    {
        return $this->tradeId === null && $this->status === TradeStatus::Closed->value;
    }

    /**
     * Normalize blank form values before validation.
     */
    private function normalizeInputs(): void
    {
        foreach ([
            'entry_price', 'initial_stop_loss', 'initial_take_profit', 'lot_size', 'conversion_rate',
            'commission', 'swap', 'mae_price', 'mfe_price', 'exit_price', 'exit_lots',
        ] as $field) {
            $this->{$field} = sanitizeNumber(value: nullIfBlank(value: $this->{$field}));
        }

        $this->notes = $this->notes === null ? null : nullIfBlank(value: $this->notes);
        $this->exit_note = $this->exit_note === null ? null : nullIfBlank(value: $this->exit_note);
    }

    /**
     * Determine whether a string is blank.
     */
    private function blank(string|null $value): bool
    {
        return $value === null || trim($value) === '';
    }

    /**
     * Format a numeric string with two decimals for the live preview.
     */
    private function format(string|null $value): string|null
    {
        return $value === null ? null : numberFormat($value);
    }

    /**
     * Load the active emotion vocabulary.
     *
     * @return array<int, array{id: int, name: string, emoji: string|null, color: string|null}>
     */
    private function loadEmotions(): array
    {
        return Emotion::query()
            ->where(column: (new Emotion)->qualifyColumn(column: 'is_active'), value: true)
            ->get()
            ->map(static fn(Emotion $emotion): array => [
                'id'    => $emotion->id,
                'name'  => $emotion->name,
                'emoji' => $emotion->emoji,
                'color' => $emotion->color,
            ])
            ->values()
            ->all();
    }

    /**
     * Load the account and symbol selectors.
     */
    private function loadLibraries(): void
    {
        $this->accounts = Account::query()
            ->orderedByPriority()
            ->get()
            ->map(static fn(Account $account): array => [
                'id'              => $account->id,
                'name'            => $account->label,
                'currency'        => $account->currency,
                'balance'         => $account->balance,
                'balance_display' => $account->balance_prettified,
            ])
            ->values()
            ->all();

        $this->symbols = Symbol::query()
            ->active()
            ->orderedByPriority()
            ->get()
            ->map(static fn(Symbol $symbol): array => [
                'id'             => $symbol->id,
                'name'           => $symbol->name,
                'display_name'   => $symbol->label,
                'contract_size'  => $symbol->contract_size,
                'quote_currency' => $symbol->quote_currency,
            ])
            ->values()
            ->all();
    }
}
