<?php

declare(strict_types=1);

use App\Enums\AccountType;
use App\Livewire\Accounts\Form as AccountForm;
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

test('an account can be created from the separate form page', function (): void {
    Livewire::test(AccountForm::class)
        ->set('name', 'Main account')
        ->set('firmName', 'Combat Capital')
        ->set('clientId', '10001')
        ->set('type', 'real')
        ->set('balance', '10000.50')
        ->set('priority', '2')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('accounts.index'));

    $account = Account::query()->firstOrFail();

    expect($account->name)->toBe('Main account')
        ->and($account->client_id)->toBe('10001')
        ->and($account->balance->value())->toBe('10000.5')
        ->and($account->type)->toBe(AccountType::Real)
        ->and($account->priority)->toBe(2);
});

test('prop accounts require their drawdown rules', function (): void {
    Livewire::test(AccountForm::class)
        ->set('name', 'Prop account')
        ->set('clientId', '20002')
        ->set('type', 'prop_demo')
        ->set('balance', '5000')
        ->call('save')
        ->assertHasErrors(['maxDrawdownPercent', 'dailyMaxDrawdownPercent', 'targetPercent']);
});

test('an account can be moved to trash', function (): void {
    $account = Account::factory()->create();

    Livewire::test(AccountsIndex::class)
        ->call('requestDelete', $account->id)
        ->call('deleteAccount');

    expect(Account::query()->find($account->id))->toBeNull()
        ->and(Account::withTrashed()->find($account->id)?->trashed())->toBeTrue();
});
