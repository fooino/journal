<?php

namespace App\Actions\Trades;

use Fooino\Core\Facades\Math;

use App\Domain\Exceptions\InvalidTradeException;
use App\Enums\AdjustmentType;
use App\Enums\Direction;
use App\Enums\TradeStatus;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class MoveStopLossAction
{
    /**
     * Record a stop-loss change and detect the risk-free moment.
     */
    public function execute(Trade $trade, CarbonImmutable $occurredAt, string $price, string|null $note = null): Trade
    {
        if (!Math::greaterThan($price, 0)) {
            throw InvalidTradeException::field(field: 'stop_loss', message: 'Stop loss must be greater than zero.');
        }

        return DB::transaction(function () use ($trade, $occurredAt, $price, $note): Trade {
            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);

            if ($locked->status !== TradeStatus::Open) {
                throw InvalidTradeException::field(field: 'status', message: 'The stop loss of a closed trade can not be moved.');
            }

            $from = $locked->current_stop_loss;

            $locked->adjustments()->create([
                'type'        => AdjustmentType::StopLossMoved,
                'occurred_at' => $occurredAt,
                'from_price'  => $from,
                'to_price'    => $price,
                'note'        => $note,
            ]);

            $attributes = ['current_stop_loss' => $price];

            $isRiskFree = $locked->direction === Direction::Buy
                ? Math::greaterThanOrEqual($price, $locked->entry_price)
                : Math::lessThanOrEqual($price, $locked->entry_price);

            if ($isRiskFree && $locked->became_risk_free_at === null) {
                $attributes['became_risk_free_at'] = $occurredAt;
            }

            $locked->forceFill($attributes)->save();

            return $locked->refresh()->load(relations: ['adjustments', 'exits', 'tags', 'attachments']);
        }, attempts: 3);
    }
}
