<?php

declare(strict_types=1);

use App\Enums\AccountType;
use App\Livewire\Accounts\Index as AccountsIndex;
use App\Models\Account;
use App\Models\User;
use Livewire\Livewire;

test('accounts page renders for the authenticated user', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/accounts')
        ->assertOk()
        ->assertSee('Accounts')
        ->assertSee('Add account');
});

test('guests can not open the accounts page', function (): void {
    $this->get('/accounts')->assertRedirect('/login');
});

test('an account can be created', function (): void {
    Livewire::test(AccountsIndex::class)
        ->call('create')
        ->set('name', 'Main account')
        ->set('firmName', 'Combat Capital')
        ->set('type', 'real')
        ->set('currency', 'usd')
        ->set('balance', '10,000.50')
        ->call('save')
        ->assertHasNoErrors();

    $account = Account::query()->firstOrFail();

    expect($account->name)->toBe('Main account')
        ->and($account->currency)->toBe('USD')
        ->and($account->balance->value())->toBe('10000.5')
        ->and($account->type)->toBe(AccountType::Real);
});

test('an account can be edited and archived', function (): void {
    $account = Account::factory()->create(['name' => 'Old name']);

    Livewire::test(AccountsIndex::class)
        ->call('edit', $account->id)
        ->set('name', 'New name')
        ->call('save')
        ->assertHasNoErrors();

    expect($account->fresh()->name)->toBe('New name');

    Livewire::test(AccountsIndex::class)
        ->call('toggleArchived', $account->id);

    expect($account->fresh()->is_archived)->toBeTrue();
});

test('account balance must be positive', function (): void {
    Livewire::test(AccountsIndex::class)
        ->call('create')
        ->set('name', 'Bad account')
        ->set('balance', '0')
        ->call('save')
        ->assertHasErrors('balance');
});
