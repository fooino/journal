<?php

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
    Route::get('dashboard', Dashboard::class)->name('dashboard');
    Route::get('calendar', Calendar::class)->name('calendar.index');
    Route::get('imports', ImportCreate::class)->name('imports.create');
    Route::get('symbols', SymbolsIndex::class)->name('symbols.index');
    Route::get('tags', TagsIndex::class)->name('tags.index');
    Route::get('trash', TrashIndex::class)->name('trash.index');

    Route::prefix('accounts')->name('accounts.')->group(function (): void {
        Route::get('/', AccountsIndex::class)->name('index');
        Route::get('create', AccountForm::class)->name('create');
        Route::get('{account}/edit', AccountForm::class)->name('edit');
        Route::get('{account}/balance', AccountBalance::class)->name('balance');
        Route::post('select', AccountSelectionController::class)->name('select');
    });

    Route::prefix('analytics')->name('analytics.')->group(function (): void {
        Route::get('/', AnalyticsIndex::class)->name('index');
        Route::get('timeline', AnalyticsTimeline::class)->name('timeline');
    });

    Route::prefix('trades')->name('trades.')->group(function (): void {
        Route::get('/', TradesIndex::class)->name('index');
        Route::get('create', TradeForm::class)->name('create');
        Route::get('{trade}/edit', TradeForm::class)->name('edit');
        Route::get('{trade}', TradeShow::class)->name('show');
    });

    Route::prefix('attachments')->name('attachments.')->group(function (): void {
        Route::get('{attachment}', TradeAttachmentController::class)->name('show');
    });
});
