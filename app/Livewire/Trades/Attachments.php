<?php

namespace App\Livewire\Trades;

use App\Actions\Trades\DeleteTradeAttachmentAction;
use App\Actions\Trades\StoreTradeAttachmentsAction;
use App\Models\Trade;
use App\Models\TradeAttachment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

final class Attachments extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $tradeId;

    /** @var list<TemporaryUploadedFile> */
    public array $screenshots = [];

    /**
     * Bind the gallery to a trade.
     */
    public function mount(Trade $trade): void
    {
        $this->tradeId = $trade->id;
    }

    /**
     * Store additional chart screenshots.
     */
    public function add(): void
    {
        $this->doValidation();

        $trade = Trade::query()->findOrFail($this->tradeId);

        app(StoreTradeAttachmentsAction::class)->execute(trade: $trade, files: $this->screenshots);

        $this->screenshots = [];
        $this->dispatch('notify', message: 'Screenshots attached.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        return $this->validate([
            'screenshots' => [
                'array',
                'max:8',
            ],
            'screenshots.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ]);
    }

    /**
     * Remove one screenshot.
     */
    public function delete(int $attachmentId): void
    {
        $attachment = TradeAttachment::query()
            ->where(column: (new TradeAttachment)->qualifyColumn(column: 'trade_id'), value: $this->tradeId)
            ->findOrFail($attachmentId);

        app(DeleteTradeAttachmentAction::class)->execute(attachment: $attachment);
        $this->dispatch('notify', message: 'Screenshot removed.', variant: 'success');
    }

    /**
     * Render the gallery and uploader.
     */
    public function render(): View
    {
        return view(view: 'livewire.trades.attachments', data: [
            'attachments' => TradeAttachment::query()
                ->where(column: (new TradeAttachment)->qualifyColumn(column: 'trade_id'), value: $this->tradeId)
                ->orderBy(column: (new TradeAttachment)->qualifyColumn(column: 'sort_order'))
                ->orderBy(column: (new TradeAttachment)->qualifyColumn(column: 'id'))
                ->get(),
        ]);
    }
}
