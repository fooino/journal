<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

use App\Domain\Data\Import\ParsedStatement;

interface StatementParser
{
    /**
     * Parse a raw statement into broker-neutral positions and orders.
     */
    public function parse(string $contents): ParsedStatement;
}
