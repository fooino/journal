<?php

namespace App\Services\Imports\Mt5;

use Fooino\Core\Facades\Math;

use App\Actions\Trades\CreateTradeAction;
use App\Domain\Contracts\StatementParser;
use App\Domain\Data\Import\ImportPreview;
use App\Domain\Data\Import\ImportResult;
use App\Domain\Data\Import\ParsedOrder;
use App\Domain\Data\Import\ParsedPosition;
use App\Domain\Data\Import\PreparedImport;
use App\Domain\Data\Import\PreparedTrade;
use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidStatementException;
use App\Enums\ImportStatus;
use App\Enums\OrderType;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\ImportBatch;
use App\Models\Symbol;
use App\Models\Trade;
use Carbon\CarbonImmutable;
use Fooino\Core\Facades\Date as FooinoDate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final readonly class Mt5StatementImporter
{
    public function __construct(
        private StatementParser $parser,
        private CreateTradeAction $createTradeAction,
    ) {}

    /**
     * Parse and map a statement without writing anything.
     */
    public function analyze(
        string $contents,
        int $accountId,
        string $statementTimezone,
        bool $includeCancelledOrders,
    ): ImportPreview {
        $prepared = $this->prepare(
            contents: $contents,
            accountId: $accountId,
            statementTimezone: $statementTimezone,
            includeCancelledOrders: $includeCancelledOrders,
        );

        $duplicates = count(array_filter($prepared->trades, static fn(PreparedTrade $trade): bool => $trade->duplicate));
        $importablePositions = count(array_filter(
            array: $prepared->trades,
            callback: static fn(PreparedTrade $trade): bool => !$trade->duplicate && !$trade->isOrder,
        ));
        $importableOrders = count(array_filter(
            array: $prepared->trades,
            callback: static fn(PreparedTrade $trade): bool => !$trade->duplicate && $trade->isOrder,
        ));

        return new ImportPreview(
            header: $prepared->header,
            positionCount: count($prepared->positions),
            orderCount: count($prepared->orders),
            importablePositions: $importablePositions,
            importableOrders: $importableOrders,
            duplicateCount: $duplicates,
            unresolvedSymbols: $prepared->unresolvedSymbols,
            warnings: $prepared->warnings,
            firstOpenedAtUtc: $prepared->firstOpenedAtUtc,
            lastClosedAtUtc: $prepared->lastClosedAtUtc,
            accountId: $accountId,
            statementTimezone: $statementTimezone,
            includeCancelledOrders: $includeCancelledOrders,
        );
    }

    /**
     * Commit the import in a single transaction, skipping existing and unresolved rows.
     */
    public function import(
        string $contents,
        int $accountId,
        string $statementTimezone,
        bool $includeCancelledOrders,
        string $originalFilename,
    ): ImportResult {
        $prepared = $this->prepare(
            contents: $contents,
            accountId: $accountId,
            statementTimezone: $statementTimezone,
            includeCancelledOrders: $includeCancelledOrders,
        );

        return DB::transaction(function () use ($prepared, $accountId, $statementTimezone, $originalFilename): ImportResult {
            $batch = ImportBatch::query()->create([
                'account_id'         => $accountId,
                'source'             => TradeSource::Mt5Html,
                'original_filename'  => Str::limit($originalFilename, 250, ''),
                'status'             => ImportStatus::Pending,
                'statement_timezone' => $statementTimezone,
                'statement_from'     => $prepared->firstOpenedAtUtc,
                'statement_to'       => $prepared->lastClosedAtUtc,
                'meta'               => [
                    'account_holder'     => $prepared->header->accountHolder,
                    'account_number'     => $prepared->header->accountNumber,
                    'company'            => $prepared->header->company,
                    'currency'           => $prepared->header->currency,
                    'server'             => $prepared->header->server,
                    'account_type'       => $prepared->header->accountType,
                    'generated_at_local' => $prepared->header->generatedAtLocal,
                    'warnings'           => $prepared->warnings,
                ],
            ]);

            $imported = 0;
            $duplicates = 0;
            $skippedUnresolved = 0;
            $skippedInvalid = 0;
            $warnings = $prepared->warnings;

            foreach ($prepared->trades as $preparedTrade) {
                if ($preparedTrade->duplicate) {
                    $duplicates++;

                    continue;
                }

                try {
                    $trade = $this->createTradeAction->execute(
                        data: $preparedTrade->data,
                        exit: $preparedTrade->exit,
                    );

                    $attributes = ['import_batch_id' => $batch->id];

                    if ($preparedTrade->currentStopLoss !== null) {
                        $attributes['current_stop_loss'] = $preparedTrade->currentStopLoss;
                    }

                    if ($preparedTrade->currentTakeProfit !== null) {
                        $attributes['current_take_profit'] = $preparedTrade->currentTakeProfit;
                    }

                    if ($preparedTrade->isOrder && $preparedTrade->closedAt !== null) {
                        $attributes['closed_at'] = $preparedTrade->closedAt;
                    }

                    $trade->forceFill($attributes)->save();
                    $imported++;
                } catch (Throwable $exception) {
                    $skippedInvalid++;
                    $warnings[] = sprintf('Skipped %s: %s', $preparedTrade->externalId, $exception->getMessage());
                }
            }

            $skippedUnresolved = count($prepared->unresolvedSymbols);

            $batch->update([
                'status'         => ImportStatus::Completed,
                'imported_count' => $imported,
                'updated_count'  => 0,
                'skipped_count'  => $duplicates + $skippedUnresolved + $skippedInvalid,
                'meta'           => [
                    ...($batch->meta ?? []),
                    'warnings'        => $warnings,
                    'skipped_invalid' => $skippedInvalid,
                ],
            ]);

            return new ImportResult(
                batchId: $batch->id,
                imported: $imported,
                duplicates: $duplicates,
                skippedUnresolved: $skippedUnresolved,
                skippedInvalid: $skippedInvalid,
                warnings: $warnings,
            );
        }, attempts: 3);
    }

    /**
     * Parse, resolve and map all rows once.
     */
    private function prepare(
        string $contents,
        int $accountId,
        string $statementTimezone,
        bool $includeCancelledOrders,
    ): PreparedImport {
        if (!FooinoDate::validateTimezone(timezone: $statementTimezone)) {
            throw new InvalidStatementException(message: 'Choose a valid statement timezone.');
        }

        $account = Account::query()->find($accountId);

        if ($account === null) {
            throw new InvalidStatementException(message: 'Choose an existing account to import into.');
        }

        $statement = $this->parser->parse(contents: $contents);
        $symbols = $this->symbolMap();
        $ordersByTicket = [];

        foreach ($statement->orders as $order) {
            $ordersByTicket[$order->ticket] ??= $order;
        }

        $trades = [];
        $warnings = [];
        $unresolved = [];

        foreach ($statement->positions as $position) {
            $symbol = $symbols[$this->normalizeSymbol(name: $position->symbol)] ?? null;

            if ($symbol === null) {
                $unresolved[] = $position->symbol;

                continue;
            }

            $trade = $this->preparePosition(
                position: $position,
                entryOrder: $ordersByTicket[$position->ticket] ?? null,
                account: $account,
                symbol: $symbol,
                timezone: $statementTimezone,
                warnings: $warnings,
            );

            if ($trade !== null) {
                $trades[] = $trade;
            }
        }

        if ($includeCancelledOrders) {
            foreach ($statement->orders as $order) {
                if ($order->state === 'filled') {
                    continue;
                }

                if (!in_array($order->state, ['canceled', 'cancelled', 'expired', 'rejected'], true)) {
                    continue;
                }

                $symbol = $symbols[$this->normalizeSymbol(name: $order->symbol)] ?? null;

                if ($symbol === null) {
                    $unresolved[] = $order->symbol;

                    continue;
                }

                $trade = $this->prepareOrder(
                    order: $order,
                    account: $account,
                    symbol: $symbol,
                    timezone: $statementTimezone,
                    warnings: $warnings,
                );

                if ($trade !== null) {
                    $trades[] = $trade;
                }
            }
        }

        $duplicateIds = Trade::query()
            ->where(column: (new Trade)->qualifyColumn(column: 'source'), value: TradeSource::Mt5Html->value)
            ->whereIn(column: (new Trade)->qualifyColumn(column: 'external_id'), values: array_map(static fn(PreparedTrade $trade): string => $trade->externalId, $trades))
            ->pluck((new Trade)->qualifyColumn(column: 'external_id'))
            ->all();

        $trades = array_map(
            callback: static fn(PreparedTrade $trade): PreparedTrade => new PreparedTrade(
                data: $trade->data,
                exit: $trade->exit,
                closedAt: $trade->closedAt,
                currentStopLoss: $trade->currentStopLoss,
                currentTakeProfit: $trade->currentTakeProfit,
                externalId: $trade->externalId,
                isOrder: $trade->isOrder,
                duplicate: in_array($trade->externalId, $duplicateIds, true),
            ),
            array: $trades,
        );

        $firstOpenedAt = null;
        $lastClosedAt = null;

        foreach ($trades as $trade) {
            $openedAt = $trade->data->openedAt;

            if ($openedAt !== null && ($firstOpenedAt === null || $openedAt->lessThan($firstOpenedAt))) {
                $firstOpenedAt = $openedAt;
            }

            $closedAt = $trade->closedAt ?? $trade->exit?->exitedAt;

            if ($closedAt !== null && ($lastClosedAt === null || $closedAt->greaterThan($lastClosedAt))) {
                $lastClosedAt = $closedAt;
            }
        }

        if ($statement->header->currency !== $account->currency) {
            $warnings[] = sprintf(
                'The statement currency is %s but the account currency is %s. Conversion is assumed to be 1.',
                $statement->header->currency,
                $account->currency,
            );
        }

        return new PreparedImport(
            header: $statement->header,
            trades: $trades,
            warnings: array_values(array_unique($warnings)),
            unresolvedSymbols: array_values(array_unique($unresolved)),
            positions: $statement->positions,
            orders: $statement->orders,
            firstOpenedAtUtc: $firstOpenedAt,
            lastClosedAtUtc: $lastClosedAt,
        );
    }

    /**
     * Map a closed position to a full trade with its final exit.
     *
     * @param  list<string>  $warnings
     */
    private function preparePosition(
        ParsedPosition $position,
        ParsedOrder|null $entryOrder,
        Account $account,
        Symbol $symbol,
        string $timezone,
        array &$warnings,
    ): PreparedTrade|null {
        $openedAt = $this->toUtc(local: $position->openedAtLocal, timezone: $timezone);
        $closedAt = $this->toUtc(local: $position->closedAtLocal, timezone: $timezone);

        if ($openedAt === null || $closedAt === null) {
            $warnings[] = sprintf('Skipped position %s because its timestamps could not be parsed.', $position->ticket);

            return null;
        }

        $initialStopLoss = $entryOrder === null ? $position->stopLoss : ($entryOrder->stopLoss ?? $position->stopLoss);
        $initialTakeProfit = $entryOrder === null ? $position->takeProfit : ($entryOrder->takeProfit ?? $position->takeProfit);

        if ($symbol->quote_currency !== $account->currency) {
            $warnings[] = sprintf(
                'Position %s trades %s while the account uses %s. Conversion is assumed to be 1.',
                $position->ticket,
                $symbol->quote_currency,
                $account->currency,
            );
        }

        return new PreparedTrade(
            data: new TradeData(
                accountId: $account->id,
                symbolId: $symbol->id,
                direction: $position->direction,
                orderType: $entryOrder === null ? OrderType::Market : $entryOrder->orderType,
                status: TradeStatus::Closed,
                openedAt: $openedAt,
                entryPrice: $position->entryPrice,
                initialStopLoss: $initialStopLoss,
                initialTakeProfit: $initialTakeProfit,
                lotSize: $position->volume,
                conversionRate: '1',
                commission: Math::lessThan($position->commission, 0) ? multiply($position->commission, '-1') : $position->commission,
                swap: $position->swap,
                maePrice: null,
                mfePrice: null,
                notes: null,
                tagIds: [],
                source: TradeSource::Mt5Html,
                externalId: 'position:' . $position->ticket,
            ),
            exit: new TradeExitInput(
                exitedAt: $closedAt,
                price: $position->exitPrice,
                lotSize: $position->volume,
                note: null,
            ),
            closedAt: $closedAt,
            currentStopLoss: $position->stopLoss,
            currentTakeProfit: $position->takeProfit,
            externalId: 'position:' . $position->ticket,
            isOrder: false,
            duplicate: false,
        );
    }

    /**
     * Map a canceled or expired order to an unfilled trade entry.
     *
     * @param  list<string>  $warnings
     */
    private function prepareOrder(
        ParsedOrder $order,
        Account $account,
        Symbol $symbol,
        string $timezone,
        array &$warnings,
    ): PreparedTrade|null {
        $openedAt = $this->toUtc(local: $order->openedAtLocal, timezone: $timezone);

        if ($openedAt === null) {
            $warnings[] = sprintf('Skipped order %s because its open time could not be parsed.', $order->ticket);

            return null;
        }

        if ($order->price === null) {
            $warnings[] = sprintf('Skipped order %s because it has no planned price.', $order->ticket);

            return null;
        }

        $closedAt = $order->changedAtLocal === null
            ? null
            : $this->toUtc(local: $order->changedAtLocal, timezone: $timezone);

        $status = in_array($order->state, ['expired', 'rejected'], true)
            ? TradeStatus::NotFilled
            : TradeStatus::Cancelled;

        return new PreparedTrade(
            data: new TradeData(
                accountId: $account->id,
                symbolId: $symbol->id,
                direction: $order->direction,
                orderType: $order->orderType,
                status: $status,
                openedAt: $openedAt,
                entryPrice: $order->price,
                initialStopLoss: $order->stopLoss,
                initialTakeProfit: $order->takeProfit,
                lotSize: $order->volume,
                conversionRate: '1',
                commission: '0',
                swap: '0',
                maePrice: null,
                mfePrice: null,
                notes: null,
                tagIds: [],
                source: TradeSource::Mt5Html,
                externalId: 'order:' . $order->ticket,
            ),
            exit: null,
            closedAt: $closedAt,
            currentStopLoss: $order->stopLoss,
            currentTakeProfit: $order->takeProfit,
            externalId: 'order:' . $order->ticket,
            isOrder: true,
            duplicate: false,
        );
    }

    /**
     * Resolve broker symbols against the symbol library, ignoring suffixes.
     *
     * @return array<string, Symbol>
     */
    private function symbolMap(): array
    {
        $map = [];

        foreach (Symbol::query()->get() as $symbol) {
            $map[$this->normalizeSymbol(name: $symbol->name)] = $symbol;
        }

        return $map;
    }

    /**
     * Normalize a broker symbol by removing venue punctuation.
     */
    private function normalizeSymbol(string $name): string
    {
        return Str::upper((string) preg_replace('/[^A-Za-z0-9]/', '', $name));
    }

    /**
     * Convert a statement wall-clock timestamp into UTC.
     */
    private function toUtc(string $local, string $timezone): CarbonImmutable|null
    {
        try {
            $parsed = CarbonImmutable::createFromFormat('Y.m.d H:i:s', $local, $timezone);
        } catch (Throwable) {
            return null;
        }

        return $parsed instanceof CarbonImmutable ? $parsed->utc() : null;
    }
}
