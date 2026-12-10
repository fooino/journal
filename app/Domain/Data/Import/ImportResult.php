<?php

declare(strict_types=1);

namespace App\Domain\Data\Import;

/**
 * Final counts from a committed import.
 */
final readonly class ImportResult
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        public int $batchId,
        public int $imported,
        public int $duplicates,
        public int $skippedUnresolved,
        public int $skippedInvalid,
        public array $warnings,
    ) {}
}
