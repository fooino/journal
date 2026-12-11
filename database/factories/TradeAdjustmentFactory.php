<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AdjustmentType;
use App\Models\Trade;
use App\Models\TradeAdjustment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradeAdjustment>
 */
final class TradeAdjustmentFactory extends Factory
{
    protected $model = TradeAdjustment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trade_id'    => Trade::factory(),
            'type'        => AdjustmentType::StopLossMoved,
            'occurred_at' => now()->subMinutes(value: 30),
            'from_price'  => '4030.0000000000',
            'to_price'    => '4020.0000000000',
            'note'        => null,
        ];
    }
}
