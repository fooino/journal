<?php

declare(strict_types=1);

use App\Livewire\Journal\Calendar;
use App\Models\Account;
use App\Models\DailyJournal;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\User;
use Livewire\Livewire;

test('the calendar renders and saves a daily journal', function (): void {
    $user = User::factory()->create();
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();

    Trade::factory()->closedWin()->create([
        'account_id' => $account->id,
        'symbol_id' => $symbol->id,
        'opened_at' => '2026-12-02 08:00:00',
        'closed_at' => '2026-12-02 10:00:00',
        'net_pnl' => '100',
        'r_multiple' => '2',
    ]);

    $this->actingAs($user)
        ->get('/calendar')
        ->assertOk()
        ->assertSee('Calendar')
        ->assertSee('December 2026')
        ->assertSee('100.00')
        ->assertSee('2.00R');

    Livewire::test(Calendar::class)
        ->set('month', '2026-12')
        ->call('selectDay', '2026-12-02')
        ->assertSet('selectedDate', '2026-12-02')
        ->set('preSessionNotes', 'Watch the London open.')
        ->set('postSessionNotes', 'One clean A+ trade.')
        ->call('saveJournal')
        ->assertHasNoErrors();

    $journal = DailyJournal::query()->firstOrFail();

    expect($journal->journal_date->toDateString())->toBe('2026-12-02')
        ->and($journal->pre_session_notes)->toBe('Watch the London open.')
        ->and($journal->post_session_notes)->toBe('One clean A+ trade.');
});
