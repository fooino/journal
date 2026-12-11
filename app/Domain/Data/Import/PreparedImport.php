<?php

namespace App\Domain\Data\Import;

use Carbon\CarbonImmutable;

/**
 * Internal prepared import used by preview and commit.
 */
final readonly class PreparedImport
{
    /**
     * @param  list<PreparedTrade>  $trades
     * @param  list<string>  $warnings
     * @param  list<string>  $unresolvedSymbols
     * @param  list<ParsedPosition>  $positions
     * @param  list<ParsedOrder>  $orders
     */
    public function __construct(
        public StatementHeader $header,
        public array $trades,
        public array $warnings,
        public array $unresolvedSymbols,
        public array $positions,
        public array $orders,
        public CarbonImmutable|null $firstOpenedAtUtc,
        public CarbonImmutable|null $lastClosedAtUtc,
    ) {}
}
