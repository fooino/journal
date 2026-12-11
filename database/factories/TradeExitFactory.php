<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Trade;
use App\Models\TradeExit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradeExit>
 */
final class TradeExitFactory extends Factory
{
    protected $model = TradeExit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trade_id'  => Trade::factory(),
            'exited_at' => now()->subHour(),
            'price'     => '4040.0000000000',
            'lot_size'  => '0.0500000000',
            'note'      => null,
        ];
    }
}
