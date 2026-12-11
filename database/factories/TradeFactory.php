<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trade>
 */
final class TradeFactory extends Factory
{
    protected $model = Trade::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id'          => Account::factory(),
            'symbol_id'           => Symbol::factory(),
            'direction'           => Direction::Buy,
            'order_type'          => OrderType::Market,
            'status'              => TradeStatus::Open,
            'opened_at'           => now()->subHours(value: 2),
            'closed_at'           => null,
            'entry_price'         => '4020.0000000000',
            'initial_stop_loss'   => '4010.0000000000',
            'initial_take_profit' => '4040.0000000000',
            'current_stop_loss'   => '4010.0000000000',
            'current_take_profit' => '4040.0000000000',
            'lot_size'            => '0.0500000000',
            'risk_amount'         => '50.0000000000',
            'risk_percent'        => '0.50000',
            'planned_rr'          => '2.0000000000',
            'conversion_rate'     => '1.0000000000',
            'commission'          => '0.0000000000',
            'swap'                => '0.0000000000',
            'gross_pnl'           => null,
            'net_pnl'             => null,
            'r_multiple'          => null,
            'average_exit_price'  => null,
            'exited_lots'         => '0.0000000000',
            'mae_price'           => null,
            'mfe_price'           => null,
            'became_risk_free_at' => null,
            'notes'               => null,
            'source'              => TradeSource::Manual,
            'external_id'         => null,
        ];
    }

    /**
     * Configure a closed winning long trade.
     */
    public function closedWin(): static
    {
        return $this->state(fn(): array => [
            'status'             => TradeStatus::Closed,
            'closed_at'          => now()->subHour(),
            'gross_pnl'          => '100.0000000000',
            'net_pnl'            => '99.0000000000',
            'r_multiple'         => '1.9800000000',
            'average_exit_price' => '4040.0000000000',
            'exited_lots'        => '0.0500000000',
        ]);
    }

    /**
     * Configure a closed losing short trade.
     */
    public function closedLoss(): static
    {
        return $this->state(fn(): array => [
            'direction'          => Direction::Sell,
            'status'             => TradeStatus::Closed,
            'closed_at'          => now()->subHour(),
            'gross_pnl'          => '-50.0000000000',
            'net_pnl'            => '-51.0000000000',
            'r_multiple'         => '-1.0200000000',
            'average_exit_price' => '4010.0000000000',
            'exited_lots'        => '0.0500000000',
        ]);
    }
}
