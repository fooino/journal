<?php

declare(strict_types=1);

use App\Livewire\Imports\Create as ImportCreate;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('the import page renders', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/imports')
        ->assertOk()
        ->assertSee('Import statement')
        ->assertSee('HTML statement only');
});

test('a statement can be previewed and imported through the livewire form', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    Symbol::factory()->gold()->create();
    Symbol::factory()->forex('EURUSD')->create();

    $file = UploadedFile::fake()->createWithContent('statement.html', (string) file_get_contents(base_path('tests/Fixtures/mt5/statement.html')));

    Livewire::test(ImportCreate::class)
        ->set('account_id', (string) $account->id)
        ->set('statement_timezone', 'Asia/Tehran')
        ->set('statement', $file)
        ->call('analyze')
        ->assertHasNoErrors()
        ->assertSet('stage', 'preview')
        ->assertSee('Preview ready')
        ->call('import')
        ->assertHasNoErrors()
        ->assertSet('stage', 'result');

    expect(Trade::query()->count())->toBe(3);
});
