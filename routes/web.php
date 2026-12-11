<?php

use App\Http\Controllers\AccountSelectionController;
use App\Http\Controllers\TradeAttachmentController;
use Illuminate\Support\Facades\Route;

Route::redirect(uri: '/', destination: '/dashboard')->name(name: 'home');

Route::middleware(['auth'])->group(function (): void {

    Route::get(uri: 'dashboard', action: App\Livewire\Dashboard::class)->name(name: 'dashboard');

    Route::get(uri: 'calendar', action: App\Livewire\Calendar::class)->name(name: 'calendar.index');

    Route::get(uri: 'imports', action: App\Livewire\Imports\Create::class)->name(name: 'imports.create');

    Route::get(uri: 'symbols', action: App\Livewire\Symbols\Index::class)->name(name: 'symbols.index');

    Route::get(uri: 'tags', action: App\Livewire\Tags\Index::class)->name(name: 'tags.index');

    Route::get(uri: 'trash', action: App\Livewire\Trash\Index::class)->name(name: 'trash.index');

    Route::prefix('accounts')->name('accounts.')->group(function (): void {

        Route::get(uri: '/', action: App\Livewire\Accounts\Index::class)->name(name: 'index');

        Route::get(uri: 'create', action: App\Livewire\Accounts\Form::class)->name(name: 'create');
        Route::get(uri: '{account}/edit', action: App\Livewire\Accounts\Form::class)->name(name: 'edit');

        Route::get(uri: '{account}/balance', action: App\Livewire\Accounts\Balance::class)->name(name: 'balance');

        Route::post(uri: 'select', action: AccountSelectionController::class)->name(name: 'select');
    });

    Route::prefix('analytics')->name('analytics.')->group(function (): void {
        Route::get(uri: '/', action: App\Livewire\Analytics\Index::class)->name(name: 'index');
        Route::get(uri: 'timeline', action: App\Livewire\Analytics\Timeline::class)->name(name: 'timeline');
    });

    Route::prefix('trades')->name('trades.')->group(function (): void {
        Route::get(uri: '/', action: App\Livewire\Trades\Index::class)->name(name: 'index');
        Route::get(uri: 'create', action: App\Livewire\Trades\Form::class)->name(name: 'create');
        Route::get(uri: '{trade}/edit', action: App\Livewire\Trades\Form::class)->name(name: 'edit');
        Route::get(uri: '{trade}', action: App\Livewire\Trades\Show::class)->name(name: 'show');
    });

    Route::prefix('attachments')->name('attachments.')->group(function (): void {
        Route::get(uri: '{attachment}', action: TradeAttachmentController::class)->name(name: 'show');
    });
});
