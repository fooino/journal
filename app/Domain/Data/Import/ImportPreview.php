<?php

declare(strict_types=1);

namespace App\Domain\Data\Import;

use Carbon\CarbonImmutable;

/**
 * Safe, display-oriented summary of a statement before committing it.
 */
final readonly class ImportPreview
{
    /**
     * @param  list<string>  $warnings
     * @param  list<string>  $unresolvedSymbols
     */
    public function __construct(
        public StatementHeader $header,
        public int $positionCount,
        public int $orderCount,
        public int $importablePositions,
        public int $importableOrders,
        public int $duplicateCount,
        public array $unresolvedSymbols,
        public array $warnings,
        public ?CarbonImmutable $firstOpenedAtUtc,
        public ?CarbonImmutable $lastClosedAtUtc,
        public int $accountId,
        public string $statementTimezone,
        public bool $includeCancelledOrders,
    ) {}

    /**
     * Flatten the preview for Livewire's public state.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'account_holder'           => $this->header->accountHolder,
            'account_number'           => $this->header->accountNumber,
            'company'                  => $this->header->company,
            'currency'                 => $this->header->currency,
            'server'                   => $this->header->server,
            'account_type'             => $this->header->accountType,
            'generated_at_local'       => $this->header->generatedAtLocal,
            'position_count'           => $this->positionCount,
            'order_count'              => $this->orderCount,
            'importable_positions'     => $this->importablePositions,
            'importable_orders'        => $this->importableOrders,
            'duplicate_count'          => $this->duplicateCount,
            'unresolved_symbols'       => $this->unresolvedSymbols,
            'warnings'                 => $this->warnings,
            'first_opened_at_utc'      => $this->firstOpenedAtUtc?->format('Y-m-d H:i:s') . ' UTC',
            'last_closed_at_utc'       => $this->lastClosedAtUtc?->format('Y-m-d H:i:s') . ' UTC',
            'account_id'               => $this->accountId,
            'statement_timezone'       => $this->statementTimezone,
            'include_cancelled_orders' => $this->includeCancelledOrders,
        ];
    }
}
