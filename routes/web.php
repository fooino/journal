<?php

declare(strict_types=1);

use App\Http\Controllers\AccountSelectionController;
use App\Http\Controllers\TradeAttachmentController;
use App\Livewire\Accounts\Balance as AccountBalance;
use App\Livewire\Accounts\Form as AccountForm;
use App\Livewire\Accounts\Index as AccountsIndex;
use App\Livewire\Analytics\Index as AnalyticsIndex;
use App\Livewire\Analytics\Timeline as AnalyticsTimeline;
use App\Livewire\Calendar;
use App\Livewire\Dashboard;
use App\Livewire\Imports\Create as ImportCreate;
use App\Livewire\Symbols\Index as SymbolsIndex;
use App\Livewire\Tags\Index as TagsIndex;
use App\Livewire\Trash\Index as TrashIndex;
use App\Livewire\Trades\Form as TradeForm;
use App\Livewire\Trades\Index as TradesIndex;
use App\Livewire\Trades\Show as TradeShow;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function (): void {
    Route::post('account/select', AccountSelectionController::class)->name('accounts.select');
    Route::get('accounts/create', AccountForm::class)->name('accounts.create');
    Route::get('accounts/{account}/edit', AccountForm::class)->name('accounts.edit');
    Route::get('accounts/{account}/balance', AccountBalance::class)->name('accounts.balance');
    Route::get('dashboard', Dashboard::class)->name('dashboard');
    Route::get('calendar', Calendar::class)->name('calendar.index');
    Route::get('accounts', AccountsIndex::class)->name('accounts.index');
    Route::get('analytics', AnalyticsIndex::class)->name('analytics.index');
    Route::get('analytics/timeline', AnalyticsTimeline::class)->name('analytics.timeline');
    Route::get('imports', ImportCreate::class)->name('imports.create');
    Route::get('symbols', SymbolsIndex::class)->name('symbols.index');
    Route::get('tags', TagsIndex::class)->name('tags.index');
    Route::get('trash', TrashIndex::class)->name('trash.index');

    Route::get('trades', TradesIndex::class)->name('trades.index');
    Route::get('trades/create', TradeForm::class)->name('trades.create');
    Route::get('trades/{trade}/edit', TradeForm::class)->name('trades.edit');
    Route::get('trades/{trade}', TradeShow::class)->name('trades.show');
    Route::get('attachments/{attachment}', TradeAttachmentController::class)->name('attachments.show');
});
