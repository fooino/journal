<?php

declare(strict_types=1);

use App\Enums\SymbolType;
use App\Livewire\Symbols\Index as SymbolsIndex;
use App\Models\Symbol;
use App\Models\User;
use Livewire\Livewire;

test('symbols page renders for the authenticated user', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/symbols')
        ->assertOk()
        ->assertSee('Symbols')
        ->assertSee('Add symbol');
});

test('a symbol can be created with a contract size', function (): void {
    Livewire::test(SymbolsIndex::class)
        ->call('create')
        ->set('name', 'xauusd')
        ->set('displayName', 'Gold')
        ->set('type', 'metal')
        ->set('baseCurrency', 'xau')
        ->set('quoteCurrency', 'usd')
        ->set('contractSize', '100')
        ->set('pointSize', '0.01')
        ->call('save')
        ->assertHasNoErrors();

    $symbol = Symbol::query()->firstOrFail();

    expect($symbol->name)->toBe('XAUUSD')
        ->and($symbol->contract_size->value())->toBe('100')
        ->and($symbol->type)->toBe(SymbolType::Metal);
});

test('symbol names are unique', function (): void {
    Symbol::factory()->create(['name' => 'EURUSD']);

    Livewire::test(SymbolsIndex::class)
        ->call('create')
        ->set('name', 'EURUSD')
        ->set('baseCurrency', 'EUR')
        ->set('quoteCurrency', 'USD')
        ->set('contractSize', '100000')
        ->call('save')
        ->assertHasErrors('name');
});
