<?php

use App\Enums\AccountType;
use App\Livewire\Accounts\Form as AccountForm;
use App\Livewire\Accounts\Index as AccountsIndex;
use App\Models\Account;
use App\Models\User;
use Livewire\Livewire;

it('accounts page renders for the authenticated user', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/accounts')
        ->assertOk()
        ->assertSee('Accounts')
        ->assertSee('Add account');
});

it('guests can not open the accounts page', function (): void {
    $this->get('/accounts')->assertRedirect('/login');
});

it('an account can be created from the separate form page', function (): void {
    Livewire::test(AccountForm::class)
        ->set('name', 'Main account')
        ->set('firmName', 'Combat Capital')
        ->set('clientId', '10001')
        ->set('type', 'real')
        ->set('balance', '10000.50')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('accounts.index'));

    $account = Account::query()->firstOrFail();

    expect($account->name)->toBe('Main account')
        ->and($account->client_id)->toBe('10001')
        ->and(number($account->balance))->toBe('10000.5')
        ->and($account->type)->toBe(AccountType::Real)
        ->and($account->priority)->toBeGreaterThan(0)
        ->and((int) session('taursa.selected_account_id'))->toBe($account->id);
});

it('prop accounts require their drawdown rules', function (): void {
    Livewire::test(AccountForm::class)
        ->set('name', 'Prop account')
        ->set('clientId', '20002')
        ->set('type', 'prop_demo')
        ->set('balance', '5000')
        ->call('save')
        ->assertHasErrors(['maxDrawdownPercent', 'dailyMaxDrawdownPercent', 'targetPercent']);
});

it('an account can be moved to trash', function (): void {
    $account = Account::factory()->create();

    Livewire::test(AccountsIndex::class)
        ->call('requestDelete', $account->id)
        ->call('deleteAccount');

    expect(Account::query()->find($account->id))->toBeNull()
        ->and(Account::withTrashed()->find($account->id)?->trashed())->toBeTrue();
});

it('moves an account up and dispatches the order toast', function (): void {
    $top = Account::factory()->create(['name' => 'Top account', 'priority' => 200]);
    $bottom = Account::factory()->create(['name' => 'Bottom account', 'priority' => 100]);

    Livewire::test(AccountsIndex::class)
        ->call('moveUp', $bottom->id)
        ->assertDispatched('notify');

    expect($bottom->fresh()->priority)->toBe(200)
        ->and($top->fresh()->priority)->toBe(100);
});
