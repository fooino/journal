<?php

declare(strict_types=1);

namespace App\Actions\Trades;

use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidTradeException;
use App\Enums\TradeStatus;
use App\Models\Trade;
use Illuminate\Support\Facades\DB;

final readonly class RecordTradeExitAction
{
    public function __construct(private RecalculateTradeResultAction $recalculateTradeResult) {}

    /**
     * Add a full or partial exit to an open position.
     */
    public function execute(Trade $trade, TradeExitInput $input): Trade
    {
        if (!$input->price->isPositive() || !$input->lotSize->isPositive()) {
            throw InvalidTradeException::field(field: 'exit_price', message: 'Exit price and lot must be greater than zero.');
        }

        return DB::transaction(function () use ($trade, $input): Trade {
            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);

            if ($locked->status !== TradeStatus::Open) {
                throw InvalidTradeException::field(field: 'status', message: 'Only an open position can be reduced or closed.');
            }

            if ($locked->opened_at !== null && $input->exitedAt->lessThan($locked->opened_at)) {
                throw InvalidTradeException::field(field: 'exited_at', message: 'The exit time can not be before the entry time.');
            }

            $remaining = $locked->lot_size->subtract($locked->exited_lots);

            if (!$input->lotSize->lessThanOrEqual($remaining)) {
                throw InvalidTradeException::field(field: 'lot_size', message: 'The exit lot can not exceed the remaining position.');
            }

            $locked->exits()->create([
                'exited_at' => $input->exitedAt,
                'price'     => $input->price,
                'lot_size'  => $input->lotSize,
                'note'      => $input->note,
            ]);

            return $this->recalculateTradeResult->execute(trade: $locked);
        }, attempts: 3);
    }
}
