<?php

namespace App\Livewire\Trades;

use App\Actions\Trades\DeleteTradeAction;
use App\Actions\Trades\MoveStopLossAction;
use App\Actions\Trades\MoveTakeProfitAction;
use App\Actions\Trades\RecordTradeExitAction;
use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Services\ExcursionCalculator;
use App\Models\Trade;
use App\Services\Trades\TradeTimeline;
use App\Support\Timezone\LocalDateTime;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use InvalidArgumentException;
use Throwable;

final class Show extends Component
{
    #[Locked]
    public int $tradeId;

    public string|null $activeAction = null;

    public string $exit_price = '';

    public string $exit_lots = '';

    public string $exit_at_local = '';

    public string $exit_note = '';

    public string $level_price = '';

    public string $level_at_local = '';

    public string $level_note = '';

    /**
     * Bind the page to a trade.
     */
    public function mount(Trade $trade): void
    {
        $this->tradeId = $trade->id;
    }

    /**
     * Open one of the position management forms.
     */
    public function openAction(string $action): void
    {
        $trade = $this->trade();

        if (!$trade->isOpen()) {
            return;
        }

        $this->activeAction = $action;
        $this->resetValidation();
        $this->exit_price = '';
        $this->exit_at_local = app(LocalDateTime::class)->nowForInput();
        $this->exit_note = '';
        $this->level_note = '';
        $this->level_at_local = app(LocalDateTime::class)->nowForInput();

        if (in_array($action, ['reduce', 'close'], true)) {
            $this->exit_lots = $trade->remainingLots();
        }

        if ($action === 'stop') {
            $this->level_price = $trade->current_stop_loss ?? '';
        }

        if ($action === 'target') {
            $this->level_price = $trade->current_take_profit ?? '';
        }
    }

    /**
     * Close the management panel.
     */
    public function cancelAction(): void
    {
        $this->activeAction = null;
        $this->resetValidation();
    }

    /**
     * Prefill a stop-loss move to the entry price (risk-free).
     */
    public function prepareRiskFree(): void
    {
        $trade = $this->trade();
        $this->openAction(action: 'stop');
        $this->level_price = $trade->entry_price;
        $this->level_note = 'Risk free';
    }

    /**
     * Add a partial or full exit.
     */
    public function recordExit(): void
    {
        $trade = $this->trade();

        try {
            $price = $this->normalizeNumber($this->exit_price);
            $lots = $this->activeAction === 'close'
                ? $trade->remainingLots()
                : $this->normalizeNumber($this->exit_lots);
            $exitedAt = app(LocalDateTime::class)->toUtc(value: $this->exit_at_local);
        } catch (Throwable) {
            $this->addError(name: 'exit_price', message: 'Enter a valid exit price, lot size and time.');

            return;
        }

        try {
            app(RecordTradeExitAction::class)->execute(
                trade: $trade,
                input: new TradeExitInput(
                    exitedAt: $exitedAt,
                    price: $price,
                    lotSize: $lots,
                    note: $this->exit_note !== '' ? trim($this->exit_note) : null,
                ),
            );
        } catch (InvalidTradeException $exception) {
            $this->addError(name: 'exit_price', message: $exception->getMessage());

            return;
        }

        $this->activeAction = null;
        $this->dispatch('notify', message: 'Exit recorded.', variant: 'success');
    }

    /**
     * Move the active stop loss.
     */
    public function moveStop(): void
    {
        try {
            $price = $this->normalizeNumber($this->level_price);
            $occurredAt = app(LocalDateTime::class)->toUtc(value: $this->level_at_local);
        } catch (Throwable) {
            $this->addError(name: 'level_price', message: 'Enter a valid price and time.');

            return;
        }

        try {
            app(MoveStopLossAction::class)->execute(
                trade: $this->trade(),
                occurredAt: $occurredAt,
                price: $price,
                note: $this->level_note !== '' ? trim($this->level_note) : null,
            );
        } catch (InvalidTradeException $exception) {
            $this->addError(name: 'level_price', message: $exception->getMessage());

            return;
        }

        $this->activeAction = null;
        $this->dispatch('notify', message: 'Stop loss updated.', variant: 'success');
    }

    /**
     * Move the active take profit.
     */
    public function moveTarget(): void
    {
        try {
            $price = $this->normalizeNumber($this->level_price);
            $occurredAt = app(LocalDateTime::class)->toUtc(value: $this->level_at_local);
        } catch (Throwable) {
            $this->addError(name: 'level_price', message: 'Enter a valid price and time.');

            return;
        }

        try {
            app(MoveTakeProfitAction::class)->execute(
                trade: $this->trade(),
                occurredAt: $occurredAt,
                price: $price,
                note: $this->level_note !== '' ? trim($this->level_note) : null,
            );
        } catch (InvalidTradeException $exception) {
            $this->addError(name: 'level_price', message: $exception->getMessage());

            return;
        }

        $this->activeAction = null;
        $this->dispatch('notify', message: 'Take profit updated.', variant: 'success');
    }

    /**
     * Soft-delete the trade.
     */
    public function deleteTrade(): void
    {
        app(DeleteTradeAction::class)->execute(trade: $this->trade());

        session()->flash('status', 'Trade deleted.');

        $this->redirectRoute(name: 'trades.index', navigate: true);
    }

    /**
     * Render the full trade record.
     */
    public function render(): View
    {
        $trade = $this->trade();
        $symbol = $trade->symbol;
        $maeR = $this->excursionR(price: $trade->mae_price, trade: $trade);
        $mfeR = $this->excursionR(price: $trade->mfe_price, trade: $trade);

        return view(view: 'livewire.trades.show', data: [
            'trade'        => $trade,
            'timeline'     => app(TradeTimeline::class)->build(trade: $trade),
            'holdDuration' => app(TradeTimeline::class)->holdDuration(trade: $trade),
            'maeR'         => $maeR,
            'mfeR'         => $mfeR,
        ])->title($symbol === null ? 'Trade' : $symbol->name . ' · Trade');
    }

    /**
     * Load the trade with every relation needed by the page.
     */
    private function trade(): Trade
    {
        return Trade::query()
            ->with(relations: ['account', 'symbol', 'exits', 'adjustments', 'tags', 'emotions', 'attachments'])
            ->findOrFail($this->tradeId);
    }

    /**
     * Normalize a numeric form input to a plain decimal string.
     */
    private function normalizeNumber(string $value): string
    {
        $sanitized = sanitizeNumber(value: $value);

        if (!is_string($sanitized) && !is_int($sanitized) && !is_float($sanitized)) {
            throw new InvalidArgumentException(message: 'The value is not a number.');
        }

        return trimTrailingZeros($sanitized);
    }

    /**
     * Express an excursion price as a signed R value.
     */
    private function excursionR(string|null $price, Trade $trade): string|null
    {
        if ($price === null || $trade->initial_stop_loss === null) {
            return null;
        }

        try {
            return number_format((float) app(ExcursionCalculator::class)->calculate(
                direction: $trade->direction,
                entryPrice: $trade->entry_price,
                initialStopLoss: $trade->initial_stop_loss,
                price: $price,
            ), 2);
        } catch (Throwable) {
            return null;
        }
    }
}
