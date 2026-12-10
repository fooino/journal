<?php

declare(strict_types=1);

namespace App\Domain\Data\Import;

/**
 * Broker and account metadata found at the top of a statement.
 */
final readonly class StatementHeader
{
    public function __construct(
        public string $accountHolder,
        public string $accountNumber,
        public string $company,
        public string $currency,
        public string $server,
        public string $accountType,
        public string $generatedAtLocal,
    ) {}
}
