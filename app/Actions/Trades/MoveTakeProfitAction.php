<?php

namespace App\Actions\Trades;

use Fooino\Core\Facades\Math;

use App\Domain\Exceptions\InvalidTradeException;
use App\Enums\AdjustmentType;
use App\Enums\TradeStatus;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class MoveTakeProfitAction
{
    /**
     * Record a take-profit change while the position is open.
     */
    public function execute(Trade $trade, CarbonImmutable $occurredAt, string $price, string|null $note = null): Trade
    {
        if (!Math::greaterThan($price, 0)) {
            throw InvalidTradeException::field(field: 'take_profit', message: 'Take profit must be greater than zero.');
        }

        return DB::transaction(function () use ($trade, $occurredAt, $price, $note): Trade {
            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);

            if ($locked->status !== TradeStatus::Open) {
                throw InvalidTradeException::field(field: 'status', message: 'The take profit of a closed trade can not be moved.');
            }

            $locked->adjustments()->create([
                'type'        => AdjustmentType::TakeProfitMoved,
                'occurred_at' => $occurredAt,
                'from_price'  => $locked->current_take_profit,
                'to_price'    => $price,
                'note'        => $note,
            ]);

            $locked->forceFill(['current_take_profit' => $price])->save();

            return $locked->refresh()->load(relations: ['adjustments', 'exits', 'tags', 'attachments']);
        }, attempts: 3);
    }
}
