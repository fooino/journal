<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SymbolType;
use App\Models\Symbol;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Symbol>
 */
final class SymbolFactory extends Factory
{
    protected $model = Symbol::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'SYM' . fake()->unique()->numberBetween(int1: 1000, int2: 999999);

        return [
            'name'           => $name,
            'display_name'   => strtoupper($name),
            'type'           => SymbolType::Forex,
            'base_currency'  => 'EUR',
            'quote_currency' => 'USD',
            'contract_size'  => '100000.0000000000',
            'point_size'     => '0.0000100000',
            'logo_path'      => null,
            'is_active'      => true,
        ];
    }

    /**
     * Configure a 100-ounce gold symbol.
     */
    public function gold(): static
    {
        return $this->state(fn(): array => [
            'name'           => 'XAUUSD',
            'display_name'   => 'Gold',
            'type'           => SymbolType::Metal,
            'base_currency'  => 'XAU',
            'quote_currency' => 'USD',
            'contract_size'  => '100.0000000000',
            'point_size'     => '0.0100000000',
        ]);
    }

    /**
     * Configure a standard forex pair.
     */
    public function forex(string $name = 'EURUSD'): static
    {
        return $this->state(fn(): array => [
            'name'           => $name,
            'display_name'   => strtoupper($name),
            'type'           => SymbolType::Forex,
            'base_currency'  => substr($name, 0, 3),
            'quote_currency' => substr($name, 3, 3),
            'contract_size'  => '100000.0000000000',
            'point_size'     => '0.0000100000',
        ]);
    }
}
