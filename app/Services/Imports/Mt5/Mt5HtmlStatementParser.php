<?php

declare(strict_types=1);

namespace App\Services\Imports\Mt5;

use App\Domain\Contracts\StatementParser;
use App\Domain\Data\Import\ParsedOrder;
use App\Domain\Data\Import\ParsedPosition;
use App\Domain\Data\Import\ParsedStatement;
use App\Domain\Data\Import\StatementHeader;
use App\Domain\Exceptions\InvalidStatementException;
use App\Domain\ValueObjects\Decimal;
use App\Enums\Direction;
use App\Enums\OrderType;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

final readonly class Mt5HtmlStatementParser implements StatementParser
{
    private const string DATE_PATTERN = '/^\d{4}\.\d{2}\.\d{2} \d{2}:\d{2}:\d{2}$/';

    /**
     * Parse the MT5 HTML report into positions and orders.
     */
    public function parse(string $contents): ParsedStatement
    {
        $html = $this->toUtf8(contents: $contents);

        if (trim($html) === '') {
            throw new InvalidStatementException(message: 'The statement file is empty.');
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(use_errors: true);
        $loaded = $dom->loadHTML(
            source: '<?xml encoding="UTF-8">' . $html,
            options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();
        libxml_use_internal_errors(use_errors: $previous);

        if (!$loaded) {
            throw new InvalidStatementException(message: 'The statement HTML could not be parsed.');
        }

        $xpath = new DOMXPath(document: $dom);
        $rows = $xpath->query(expression: '//tr');

        if ($rows === false) {
            throw new InvalidStatementException(message: 'The statement does not contain a trade history table.');
        }

        $rowList = [];

        foreach ($rows as $row) {
            if ($row instanceof DOMElement) {
                $rowList[] = $row;
            }
        }

        $header = $this->parseHeader(rows: $rowList);
        [$positions, $orders] = $this->parseSections(rows: $rowList);

        return new ParsedStatement(header: $header, positions: $positions, orders: $orders);
    }

    /**
     * Read the broker/account header block above the tables.
     *
     * @param  list<DOMElement>  $rows
     */
    private function parseHeader(array $rows): StatementHeader
    {
        $values = [];

        foreach ($rows as $row) {
            $cells = $this->visibleCells(row: $row);

            if ($cells === []) {
                continue;
            }

            if (count($cells) === 1 && strtolower($cells[0]) === 'positions') {
                break;
            }

            if (count($cells) < 2) {
                continue;
            }

            $label = strtolower(rtrim(trim($cells[0]), ':'));

            if (in_array($label, ['name', 'account', 'company', 'date'], true)) {
                $values[$label] = trim($cells[1]);
            }
        }

        $accountRaw = $values['account'] ?? '';

        if ($accountRaw === '') {
            throw new InvalidStatementException(message: 'The statement header does not contain an account. Is this an MT5 trade history report?');
        }

        $accountNumber = '0';
        $currency = 'USD';
        $server = '';
        $accountType = 'demo';

        if (preg_match('/^(\d+)\s*\(([A-Z]{3}),\s*([^,]+),\s*(demo|real)(?:,\s*([^)]+))?\)/i', $accountRaw, $matches) === 1) {
            $accountNumber = $matches[1];
            $currency = strtoupper($matches[2]);
            $server = trim($matches[3]);
            $accountType = strtolower($matches[4]);
        } elseif (preg_match('/^(\d+)/', $accountRaw, $matches) === 1) {
            $accountNumber = $matches[1];
        }

        return new StatementHeader(
            accountHolder: $values['name'] ?? '',
            accountNumber: $accountNumber,
            company: $values['company'] ?? '',
            currency: $currency,
            server: $server,
            accountType: $accountType,
            generatedAtLocal: $values['date'] ?? '',
        );
    }

    /**
     * Walk the table rows and parse the Positions and Orders sections.
     *
     * @param  list<DOMElement>  $rows
     * @return array{0: list<ParsedPosition>, 1: list<ParsedOrder>}
     */
    private function parseSections(array $rows): array
    {
        $section = null;
        $indexes = [];
        $positions = [];
        $orders = [];

        foreach ($rows as $row) {
            $cells = $this->visibleCells(row: $row);

            if ($cells === []) {
                continue;
            }

            if (count($cells) === 1) {
                $heading = strtolower(trim($cells[0]));

                if (in_array($heading, ['positions', 'orders', 'deals', 'summary', 'working orders'], true)) {
                    $section = $heading;
                    $indexes = [];

                    continue;
                }
            }

            if ($section === 'positions') {
                if ($indexes === [] && $this->looksLikePositionsHeader(cells: $cells)) {
                    $indexes = $this->headerIndexes(cells: $cells);

                    continue;
                }

                if ($indexes === [] || !$this->isDataRow(cells: $cells)) {
                    continue;
                }

                $position = $this->parsePosition(cells: $cells, indexes: $indexes);

                if ($position !== null) {
                    $positions[] = $position;
                }

                continue;
            }

            if ($section === 'orders') {
                if ($indexes === [] && $this->looksLikeOrdersHeader(cells: $cells)) {
                    $indexes = $this->headerIndexes(cells: $cells);

                    continue;
                }

                if ($indexes === [] || !$this->isDataRow(cells: $cells)) {
                    continue;
                }

                $order = $this->parseOrder(cells: $cells, indexes: $indexes);

                if ($order !== null) {
                    $orders[] = $order;
                }
            }
        }

        return [$positions, $orders];
    }

    /**
     * Parse one position row using its header indexes.
     *
     * @param  list<string>  $cells
     * @param  array<string, list<int>>  $indexes
     */
    private function parsePosition(array $cells, array $indexes): ?ParsedPosition
    {
        $positionIndex = $this->index(indexes: $indexes, key: 'position');
        $symbolIndex = $this->index(indexes: $indexes, key: 'symbol');
        $typeIndex = $this->index(indexes: $indexes, key: 'type');
        $volumeIndex = $this->index(indexes: $indexes, key: 'volume');
        $openTimeIndex = $this->index(indexes: $indexes, key: 'time', occurrence: 0);
        $closeTimeIndex = $this->index(indexes: $indexes, key: 'time', occurrence: 1);
        $entryPriceIndex = $this->index(indexes: $indexes, key: 'price', occurrence: 0);
        $exitPriceIndex = $this->index(indexes: $indexes, key: 'price', occurrence: 1);
        $stopLossIndex = $this->index(indexes: $indexes, key: 's/l');
        $takeProfitIndex = $this->index(indexes: $indexes, key: 't/p');
        $commissionIndex = $this->index(indexes: $indexes, key: 'commission');
        $swapIndex = $this->index(indexes: $indexes, key: 'swap');
        $profitIndex = $this->index(indexes: $indexes, key: 'profit');

        if ($positionIndex === null || $symbolIndex === null || $typeIndex === null || $volumeIndex === null
            || $openTimeIndex === null || $closeTimeIndex === null || $entryPriceIndex === null || $exitPriceIndex === null) {
            throw new InvalidStatementException(message: 'The MT5 positions table has an unsupported column layout.');
        }

        $ticket = $this->cell(cells: $cells, index: $positionIndex);
        $symbol = $this->cell(cells: $cells, index: $symbolIndex);
        $direction = match (strtolower($this->cell(cells: $cells, index: $typeIndex))) {
            'buy'   => Direction::Buy,
            'sell'  => Direction::Sell,
            default => null,
        };
        $volume = $this->decimal(value: $this->cell(cells: $cells, index: $volumeIndex));
        $entryPrice = $this->decimal(value: $this->cell(cells: $cells, index: $entryPriceIndex));
        $exitPrice = $this->decimal(value: $this->cell(cells: $cells, index: $exitPriceIndex));
        $openedAt = $this->cell(cells: $cells, index: $openTimeIndex);
        $closedAt = $this->cell(cells: $cells, index: $closeTimeIndex);

        if (!ctype_digit($ticket) || $symbol === '' || $direction === null || $volume === null || $entryPrice === null || $exitPrice === null
            || preg_match(self::DATE_PATTERN, $openedAt) !== 1 || preg_match(self::DATE_PATTERN, $closedAt) !== 1) {
            return null;
        }

        return new ParsedPosition(
            ticket: $ticket,
            symbol: $symbol,
            direction: $direction,
            volume: $volume,
            entryPrice: $entryPrice,
            exitPrice: $exitPrice,
            stopLoss: $stopLossIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $stopLossIndex)),
            takeProfit: $takeProfitIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $takeProfitIndex)),
            commission: ($commissionIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $commissionIndex))) ?? Decimal::zero(),
            swap: ($swapIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $swapIndex))) ?? Decimal::zero(),
            profit: ($profitIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $profitIndex))) ?? Decimal::zero(),
            openedAtLocal: $openedAt,
            closedAtLocal: $closedAt,
        );
    }

    /**
     * Parse one order row using its header indexes.
     *
     * @param  list<string>  $cells
     * @param  array<string, list<int>>  $indexes
     */
    private function parseOrder(array $cells, array $indexes): ?ParsedOrder
    {
        $orderIndex = $this->index(indexes: $indexes, key: 'order');
        $symbolIndex = $this->index(indexes: $indexes, key: 'symbol');
        $typeIndex = $this->index(indexes: $indexes, key: 'type');
        $volumeIndex = $this->index(indexes: $indexes, key: 'volume');
        $stateIndex = $this->index(indexes: $indexes, key: 'state');
        $openTimeIndex = $this->index(indexes: $indexes, key: 'open_time') ?? $this->index(indexes: $indexes, key: 'time', occurrence: 0);
        $changedTimeIndex = $this->index(indexes: $indexes, key: 'time', occurrence: $this->index(indexes: $indexes, key: 'open_time') === null ? 1 : 0);
        $priceIndex = $this->index(indexes: $indexes, key: 'price');
        $stopLossIndex = $this->index(indexes: $indexes, key: 's/l');
        $takeProfitIndex = $this->index(indexes: $indexes, key: 't/p');
        $commentIndex = $this->index(indexes: $indexes, key: 'comment');

        if ($orderIndex === null || $symbolIndex === null || $typeIndex === null || $volumeIndex === null || $stateIndex === null || $openTimeIndex === null) {
            throw new InvalidStatementException(message: 'The MT5 orders table has an unsupported column layout.');
        }

        $ticket = $this->cell(cells: $cells, index: $orderIndex);
        $symbol = $this->cell(cells: $cells, index: $symbolIndex);
        $type = strtolower($this->cell(cells: $cells, index: $typeIndex));
        $volume = $this->parseVolume(value: $this->cell(cells: $cells, index: $volumeIndex));
        $openedAt = $this->cell(cells: $cells, index: $openTimeIndex);

        $direction = str_starts_with($type, 'sell') ? Direction::Sell : (str_starts_with($type, 'buy') ? Direction::Buy : null);
        $orderType = match (true) {
            str_contains($type, 'stop limit') => OrderType::StopLimit,
            str_contains($type, 'limit')      => OrderType::Limit,
            str_contains($type, 'stop')       => OrderType::Stop,
            default                           => OrderType::Market,
        };

        if (!ctype_digit($ticket) || $symbol === '' || $direction === null || $volume === null || preg_match(self::DATE_PATTERN, $openedAt) !== 1) {
            return null;
        }

        $changedAt = $changedTimeIndex === null ? null : $this->cell(cells: $cells, index: $changedTimeIndex);

        return new ParsedOrder(
            ticket: $ticket,
            symbol: $symbol,
            direction: $direction,
            orderType: $orderType,
            state: strtolower($this->cell(cells: $cells, index: $stateIndex)),
            volume: $volume,
            price: $priceIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $priceIndex)),
            stopLoss: $stopLossIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $stopLossIndex)),
            takeProfit: $takeProfitIndex === null ? null : $this->decimal(value: $this->cell(cells: $cells, index: $takeProfitIndex)),
            openedAtLocal: $openedAt,
            changedAtLocal: $changedAt !== null && $changedAt !== '' ? $changedAt : null,
            comment: $commentIndex === null ? null : ($this->cell(cells: $cells, index: $commentIndex) ?: null),
        );
    }

    /**
     * Determine whether a row is the Positions header.
     *
     * @param  list<string>  $cells
     */
    private function looksLikePositionsHeader(array $cells): bool
    {
        $normalized = array_map(fn(string $cell): string => $this->normalizeHeader(cell: $cell), $cells);

        return in_array('position', $normalized, true)
            && in_array('symbol', $normalized, true)
            && in_array('volume', $normalized, true)
            && in_array('profit', $normalized, true);
    }

    /**
     * Determine whether a row is the Orders header.
     *
     * @param  list<string>  $cells
     */
    private function looksLikeOrdersHeader(array $cells): bool
    {
        $normalized = array_map(fn(string $cell): string => $this->normalizeHeader(cell: $cell), $cells);

        return in_array('order', $normalized, true)
            && in_array('state', $normalized, true)
            && in_array('volume', $normalized, true);
    }

    /**
     * Build normalized header => positions map, preserving duplicate labels.
     *
     * @param  list<string>  $cells
     * @return array<string, list<int>>
     */
    private function headerIndexes(array $cells): array
    {
        $indexes = [];

        foreach ($cells as $index => $cell) {
            $indexes[$this->normalizeHeader(cell: $cell)][] = $index;
        }

        return $indexes;
    }

    /**
     * Resolve an index for a normalized header label.
     *
     * @param  array<string, list<int>>  $indexes
     */
    private function index(array $indexes, string $key, int $occurrence = 0): ?int
    {
        return $indexes[$key][$occurrence] ?? null;
    }

    /**
     * Whether the first cell is a timestamp, which distinguishes data from layout rows.
     *
     * @param  list<string>  $cells
     */
    private function isDataRow(array $cells): bool
    {
        return $cells !== [] && preg_match(self::DATE_PATTERN, $cells[0]) === 1;
    }

    /**
     * Read visible (non-hidden) direct cells from a table row.
     *
     * @return list<string>
     */
    private function visibleCells(DOMElement $row): array
    {
        $cells = [];

        foreach ($row->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            if (!in_array(strtolower($child->tagName), ['td', 'th'], true)) {
                continue;
            }

            if (str_contains(strtolower($child->getAttribute('class')), 'hidden')) {
                continue;
            }

            $cells[] = $this->text(node: $child);
        }

        return $cells;
    }

    /**
     * Normalize cell text, entities and non-breaking spaces.
     */
    private function text(DOMNode $node): string
    {
        $text = html_entity_decode($node->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\xc2\xa0", "\u{00A0}"], ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Normalize a table header to a stable key.
     */
    private function normalizeHeader(string $cell): string
    {
        $key = strtolower(trim($cell));
        $key = str_replace([' / ', '/ ', ' /'], '/', $key);

        return (string) preg_replace('/\s+/', '_', $key);
    }

    /**
     * Return a cell value or an empty string.
     *
     * @param  list<string>  $cells
     */
    private function cell(array $cells, int $index): string
    {
        return $cells[$index] ?? '';
    }

    /**
     * Parse a decimal from an optional cell value.
     */
    private function decimal(string $value): ?Decimal
    {
        $value = trim($value);

        if ($value === '' || $value === '-') {
            return null;
        }

        try {
            return Decimal::from(value: $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Extract the first volume from a value like "0.08 / 0.08".
     */
    private function parseVolume(string $value): ?Decimal
    {
        $parts = preg_split('/\s+/', trim($value));

        return is_array($parts) && isset($parts[0]) ? $this->decimal(value: $parts[0]) : null;
    }

    /**
     * Normalize UTF-16/Windows-1252 statement files into UTF-8.
     */
    private function toUtf8(string $contents): string
    {
        if (str_starts_with($contents, "\xFF\xFE")) {
            return (string) mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16LE');
        }

        if (str_starts_with($contents, "\xFE\xFF")) {
            return (string) mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16BE');
        }

        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            return substr($contents, 3);
        }

        $sample = substr($contents, 0, 512);

        if (substr_count($sample, "\x00") > 64) {
            return (string) mb_convert_encoding($contents, 'UTF-8', 'UTF-16LE');
        }

        if (!mb_check_encoding($contents, 'UTF-8')) {
            return (string) mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        return $contents;
    }
}
