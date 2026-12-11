<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\User;

test('guests are redirected to the login page', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Add your first trading account');
});

test('the home page redirects to the dashboard', function (): void {
    $this->get('/')->assertRedirect('/dashboard');
});

test('the dashboard renders analytics when closed trades exist', function (): void {
    $user = User::factory()->create();
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();

    Trade::factory()->closedWin()->create([
        'account_id' => $account->id,
        'symbol_id'  => $symbol->id,
        'net_pnl'    => '100',
        'r_multiple' => '2',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Net P&amp;L', false)
        ->assertSee('Equity curve')
        ->assertSee('Management snapshot');
});
