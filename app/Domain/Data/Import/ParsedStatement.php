<?php

declare(strict_types=1);

namespace App\Domain\Data\Import;

/**
 * Structured representation of an MT5 HTML statement.
 */
final readonly class ParsedStatement
{
    /**
     * @param  list<ParsedPosition>  $positions
     * @param  list<ParsedOrder>  $orders
     */
    public function __construct(
        public StatementHeader $header,
        public array $positions,
        public array $orders,
    ) {}
}
