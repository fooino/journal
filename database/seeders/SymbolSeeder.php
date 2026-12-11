<?php

namespace Database\Seeders;

use App\Enums\SymbolType;
use App\Models\Symbol;
use Illuminate\Database\Seeder;

final class SymbolSeeder extends Seeder
{
    /**
     * Seed the instruments Taursa understands out of the box.
     */
    public function run(): void
    {
        $symbols = [
            [
                'name'           => 'XAUUSD',
                'icon'           => 'xauusd',
                'display_name'   => 'Gold / US Dollar',
                'type'           => SymbolType::Metal,
                'base_currency'  => 'XAU',
                'quote_currency' => 'USD',
                'contract_size'  => '100.0000000000',
                'point_size'     => '0.0100000000',
            ],
            [
                'name'           => 'XAGUSD',
                'icon'           => 'xagusd',
                'display_name'   => 'Silver / US Dollar',
                'type'           => SymbolType::Metal,
                'base_currency'  => 'XAG',
                'quote_currency' => 'USD',
                'contract_size'  => '5000.0000000000',
                'point_size'     => '0.0001000000',
            ],
            [
                'name'           => 'EURUSD',
                'icon'           => 'eurusd',
                'display_name'   => 'Euro / US Dollar',
                'type'           => SymbolType::Forex,
                'base_currency'  => 'EUR',
                'quote_currency' => 'USD',
                'contract_size'  => '100000.0000000000',
                'point_size'     => '0.0000100000',
            ],
            [
                'name'           => 'GBPUSD',
                'icon'           => 'gbpusd',
                'display_name'   => 'British Pound / US Dollar',
                'type'           => SymbolType::Forex,
                'base_currency'  => 'GBP',
                'quote_currency' => 'USD',
                'contract_size'  => '100000.0000000000',
                'point_size'     => '0.0000100000',
            ],
            [
                'name'           => 'USDJPY',
                'icon'           => 'usdjpy',
                'display_name'   => 'US Dollar / Japanese Yen',
                'type'           => SymbolType::Forex,
                'base_currency'  => 'USD',
                'quote_currency' => 'JPY',
                'contract_size'  => '100000.0000000000',
                'point_size'     => '0.0010000000',
            ],
            [
                'name'           => 'GBPJPY',
                'icon'           => 'gbpjpy',
                'display_name'   => 'British Pound / Japanese Yen',
                'type'           => SymbolType::Forex,
                'base_currency'  => 'GBP',
                'quote_currency' => 'JPY',
                'contract_size'  => '100000.0000000000',
                'point_size'     => '0.0010000000',
            ],
            [
                'name'           => 'BTCUSD',
                'icon'           => 'btcusd',
                'display_name'   => 'Bitcoin / US Dollar',
                'type'           => SymbolType::Crypto,
                'base_currency'  => 'BTC',
                'quote_currency' => 'USD',
                'contract_size'  => '1.0000000000',
                'point_size'     => '0.0010000000',
            ],
            [
                'name'           => 'ETHUSD',
                'icon'           => 'ethusd',
                'display_name'   => 'Ethereum / US Dollar',
                'type'           => SymbolType::Crypto,
                'base_currency'  => 'ETH',
                'quote_currency' => 'USD',
                'contract_size'  => '1.0000000000',
                'point_size'     => '0.0010000000',
            ],
            [
                'name'           => 'DJIUSD',
                'display_name'   => 'Dow Jones 30',
                'type'           => SymbolType::Index,
                'base_currency'  => 'DIJ',
                'quote_currency' => 'USD',
                'contract_size'  => '10.000000000',
                'point_size'     => '0.0100000000',
            ],
            [
                'name'           => 'NDXUSD',
                'display_name'   => 'Nasdaq 100',
                'type'           => SymbolType::Index,
                'base_currency'  => 'NDX',
                'quote_currency' => 'USD',
                'contract_size'  => '10.000000000',
                'point_size'     => '0.0100000000',
            ],
        ];

        foreach ($symbols as $symbol) {
            Symbol::query()->updateOrCreate(
                attributes: ['name' => $symbol['name']],
                values: $symbol
            );
        }
    }
}
