<?php

use App\Domain\Contracts\StatementParser;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use App\Services\Imports\Mt5\Mt5StatementImporter;

function mt5Fixture(): string
{
    return file_get_contents(base_path('tests/Fixtures/mt5/statement.html')) ?: '';
}

it('it parses positions and orders from an mt5 html statement', function (): void {
    $statement = app(StatementParser::class)->parse(contents: mt5Fixture());

    expect($statement->header->accountNumber)->toBe('111111')
        ->and($statement->header->accountHolder)->toBe('Test Trader')
        ->and($statement->header->currency)->toBe('USD')
        ->and($statement->header->accountType)->toBe('demo')
        ->and($statement->positions)->toHaveCount(2)
        ->and($statement->orders)->toHaveCount(3)
        ->and($statement->positions[0]->ticket)->toBe('1111')
        ->and($statement->positions[0]->symbol)->toBe('XAUUSD')
        ->and($statement->positions[0]->profit)->toBe('100');
});

it('it parses a utf-16 statement as well as utf-8', function (): void {
    $utf16 = mb_convert_encoding(mt5Fixture(), 'UTF-16LE', 'UTF-8');
    $statement = app(StatementParser::class)->parse(contents: "\xFF\xFE" . $utf16);

    expect($statement->positions)->toHaveCount(2)
        ->and($statement->orders)->toHaveCount(3);
});

it('it previews and imports a statement into a chosen account', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    Symbol::factory()->gold()->create();
    Symbol::factory()->forex('EURUSD')->create();

    $importer = app(Mt5StatementImporter::class);
    $contents = mt5Fixture();

    $preview = $importer->analyze(
        contents: $contents,
        accountId: $account->id,
        statementTimezone: 'Asia/Tehran',
        includeCancelledOrders: true,
    );

    expect($preview->positionCount)->toBe(2)
        ->and($preview->importablePositions)->toBe(2)
        ->and($preview->importableOrders)->toBe(1)
        ->and($preview->duplicateCount)->toBe(0)
        ->and($preview->unresolvedSymbols)->toBe([]);

    $result = $importer->import(
        contents: $contents,
        accountId: $account->id,
        statementTimezone: 'Asia/Tehran',
        includeCancelledOrders: true,
        originalFilename: 'statement.html',
    );

    expect($result->imported)->toBe(3)
        ->and($result->duplicates)->toBe(0)
        ->and(Trade::query()->count())->toBe(3);

    $gold = Trade::query()->where('external_id', 'position:1111')->firstOrFail();

    expect($gold->status)->toBe(TradeStatus::Closed)
        ->and(number((string) $gold->initial_stop_loss))->toBe('1990')
        ->and(number((string) $gold->current_stop_loss))->toBe('1995')
        ->and(number((string) $gold->net_pnl))->toBe('99')
        ->and(number(roundClose((string) $gold->r_multiple, 4)))->toBe('0.99')
        ->and($gold->opened_at?->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:37:06')
        ->and($gold->closed_at?->format('Y-m-d H:i:s'))->toBe('2026-11-29 12:37:06');

    $eur = Trade::query()->where('external_id', 'position:2222')->firstOrFail();
    expect(number((string) $eur->initial_stop_loss))->toBe('1.105')
        ->and(number((string) $eur->current_stop_loss))->toBe('1.102')
        ->and(number((string) $eur->net_pnl))->toBe('97');

    $cancelled = Trade::query()->where('external_id', 'order:3333')->firstOrFail();
    expect($cancelled->status)->toBe(TradeStatus::Cancelled)
        ->and($cancelled->closed_at?->format('Y-m-d H:i:s'))->toBe('2026-12-01 06:30:00')
        ->and(number((string) $cancelled->risk_percent))->toBe('0.5');
});

it('re-importing the same statement is idempotent', function (): void {
    $account = Account::factory()->create(['balance' => '10000']);
    Symbol::factory()->gold()->create();
    Symbol::factory()->forex('EURUSD')->create();

    $importer = app(Mt5StatementImporter::class);

    $importer->import(
        contents: mt5Fixture(),
        accountId: $account->id,
        statementTimezone: 'Asia/Tehran',
        includeCancelledOrders: true,
        originalFilename: 'statement.html',
    );

    $result = $importer->import(
        contents: mt5Fixture(),
        accountId: $account->id,
        statementTimezone: 'Asia/Tehran',
        includeCancelledOrders: true,
        originalFilename: 'statement.html',
    );

    expect($result->imported)->toBe(0)
        ->and($result->duplicates)->toBe(3)
        ->and(Trade::query()->count())->toBe(3);
});
