<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidDecimalException;
use Fooino\Core\Facades\Math;
use JsonSerializable;
use RoundingMode;
use Stringable;

/**
 * Immutable arbitrary-precision decimal number backed by bcmath.
 *
 * Output is never silently truncated during arithmetic: the underlying math
 * facade calculates at scale 12. Storage and display rounding are explicit.
 */
final readonly class Decimal implements JsonSerializable, Stringable
{
    public const int STORAGE_SCALE = 10;

    public const int PERCENT_SCALE = 5;

    private const string NUMERIC_PATTERN = '/^[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?$/';

    private const string GROUPED_PATTERN = '/^[+-]?\d{1,3}(?:,\d{3})+(?:\.\d+)?(?:[eE][+-]?\d+)?$/';

    private function __construct(private string $value) {}

    /**
     * Create a decimal from a database value, an integer or a numeric string.
     */
    public static function from(string|int|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        $normalized = is_int($value) ? (string) $value : trim($value);

        if (str_contains($normalized, ',') && preg_match(self::GROUPED_PATTERN, $normalized) !== 1) {
            throw new InvalidDecimalException(message: sprintf('The value [%s] has malformed thousands separators.', $normalized));
        }

        $normalized = removeComma(value: $normalized);

        if (! is_string($normalized)) {
            throw new InvalidDecimalException(message: 'The value is not a scalar decimal number.');
        }

        $normalized = removeWhitespace(value: $normalized);

        if (! is_string($normalized)) {
            throw new InvalidDecimalException(message: 'The value is not a scalar decimal number.');
        }

        if ($normalized === '' || preg_match(self::NUMERIC_PATTERN, $normalized) !== 1) {
            throw new InvalidDecimalException(message: sprintf('The value [%s] is not a valid decimal number.', $normalized));
        }

        $sign = str_starts_with($normalized, '-') ? '-' : '';
        $unsigned = str_starts_with($normalized, '-') || str_starts_with($normalized, '+')
            ? substr($normalized, 1)
            : $normalized;
        $unsigned = preg_replace('/^\./', replacement: '0.', subject: $unsigned) ?? $unsigned;
        $unsigned = preg_replace('/\.(?=[eE]|$)/', replacement: '', subject: $unsigned) ?? $unsigned;
        $normalized = $sign.$unsigned;

        try {
            $expanded = Math::convertScientificNumber(number: $normalized);
        } catch (\Throwable) {
            throw new InvalidDecimalException(message: sprintf('The value [%s] is not a finite decimal number.', $normalized));
        }

        if (! is_string($expanded)) {
            throw new InvalidDecimalException(message: sprintf('The value [%s] is not a scalar decimal number.', $normalized));
        }

        $trimmed = Math::trimTrailingZeros(number: $expanded);

        return new self(self::normalizeZero($trimmed));
    }

    /**
     * Create the additive identity.
     */
    public static function zero(): self
    {
        return new self('0');
    }

    /**
     * Create a decimal and return null for blank database values.
     */
    public static function fromNullable(string|int|null $value): ?self
    {
        return $value === null || $value === '' ? null : self::from($value);
    }

    /**
     * Add one or more decimals to this value.
     */
    public function add(self ...$addends): self
    {
        if ($addends === []) {
            return $this;
        }

        $operands = [$this->value, ...array_map(static fn (self $decimal): string => $decimal->value, $addends)];

        return self::fromMathResult(Math::sum($operands));
    }

    /**
     * Subtract one or more decimals from this value in order.
     */
    public function subtract(self ...$subtrahends): self
    {
        if ($subtrahends === []) {
            return $this;
        }

        $operands = [$this->value, ...array_map(static fn (self $decimal): string => $decimal->value, $subtrahends)];

        return self::fromMathResult(Math::subtract($operands));
    }

    /**
     * Multiply this value by one or more decimals.
     */
    public function multiply(self ...$factors): self
    {
        if ($factors === []) {
            return $this;
        }

        $operands = [$this->value, ...array_map(static fn (self $decimal): string => $decimal->value, $factors)];

        return self::fromMathResult(Math::multiply($operands));
    }

    /**
     * Divide this value by another decimal.
     */
    public function divide(self $divisor): self
    {
        if ($divisor->isZero()) {
            throw new InvalidDecimalException(message: 'Division by zero is not allowed.');
        }

        return self::fromMathResult(Math::divide([$this->value, $divisor->value]));
    }

    /**
     * Return the absolute value.
     */
    public function absolute(): self
    {
        return $this->isNegative() ? $this->negated() : $this;
    }

    /**
     * Return the value with its sign flipped.
     */
    public function negated(): self
    {
        return self::fromMathResult(Math::multiply([$this->value, '-1']));
    }

    /**
     * Determine whether the number is exactly zero.
     */
    public function isZero(): bool
    {
        return Math::equal(num1: $this->value, num2: '0');
    }

    /**
     * Determine whether the number is greater than zero.
     */
    public function isPositive(): bool
    {
        return Math::greaterThan(num1: $this->value, num2: '0');
    }

    /**
     * Determine whether the number is less than zero.
     */
    public function isNegative(): bool
    {
        return Math::lessThan(num1: $this->value, num2: '0');
    }

    /**
     * Return the square root of a non-negative decimal.
     */
    public function squareRoot(): self
    {
        if ($this->isNegative()) {
            throw new InvalidDecimalException(message: 'The square root of a negative decimal is not real.');
        }

        return self::fromMathResult(Math::sqrt($this->value));
    }

    /**
     * Compare this value with another, returning -1, 0 or 1.
     */
    public function compare(self $other): int
    {
        if (Math::greaterThan(num1: $this->value, num2: $other->value)) {
            return 1;
        }

        if (Math::lessThan(num1: $this->value, num2: $other->value)) {
            return -1;
        }

        return 0;
    }

    /**
     * Determine whether two decimals have the same numeric value.
     */
    public function equals(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    /**
     * Determine whether this value is greater than the other.
     */
    public function greaterThan(self $other): bool
    {
        return $this->compare($other) > 0;
    }

    /**
     * Determine whether this value is greater than or equal to the other.
     */
    public function greaterThanOrEqual(self $other): bool
    {
        return $this->compare($other) >= 0;
    }

    /**
     * Determine whether this value is less than the other.
     */
    public function lessThan(self $other): bool
    {
        return $this->compare($other) < 0;
    }

    /**
     * Determine whether this value is less than or equal to the other.
     */
    public function lessThanOrEqual(self $other): bool
    {
        return $this->compare($other) <= 0;
    }

    /**
     * Round the value to a number of fractional digits.
     */
    public function roundTo(int $precision = self::STORAGE_SCALE, RoundingMode $mode = RoundingMode::HalfAwayFromZero): self
    {
        return self::fromMathResult(Math::roundClose(number: $this->value, precision: $precision, mode: $mode));
    }

    /**
     * Render the value as a fixed-scale string ready for a DECIMAL column.
     */
    public function toStorage(int $scale = self::STORAGE_SCALE): string
    {
        $rounded = $this->roundTo(precision: $scale);
        $value = $rounded->value();

        if (! is_numeric($value)) {
            throw new InvalidDecimalException(message: 'The rounded value is not numeric.');
        }

        return self::normalizeZero(bcadd($value, '0', $scale));
    }

    /**
     * Render the value for human display with optional thousands separators.
     */
    public function format(int $precision = 2, bool $thousandsSeparator = true): string
    {
        $rounded = $this->roundTo(precision: $precision);
        $value = $rounded->value();

        if (! is_numeric($value)) {
            throw new InvalidDecimalException(message: 'The rounded value is not numeric.');
        }

        $padded = bcadd($value, '0', $precision);
        $unsigned = ltrim($padded, '-');
        $parts = explode('.', $unsigned, 2);
        $integer = ltrim($parts[0], '0');

        if ($integer === '') {
            $integer = '0';
        }

        if ($thousandsSeparator) {
            $integer = strrev(implode(',', str_split(strrev($integer), 3)));
        }

        $fraction = $precision > 0 ? '.'.($parts[1] ?? str_repeat('0', $precision)) : '';
        $sign = $rounded->isNegative() ? '-' : '';

        return $sign.$integer.$fraction;
    }

    /**
     * Render the value without insignificant trailing zeros.
     */
    public function formatTrimmed(int $precision = 2, bool $thousandsSeparator = true): string
    {
        $formatted = $this->format(precision: $precision, thousandsSeparator: $thousandsSeparator);

        if (! str_contains($formatted, '.')) {
            return $formatted;
        }

        return rtrim(rtrim($formatted, '0'), '.');
    }

    /**
     * Convert to a float for charting and display layers only.
     */
    public function toFloat(): float
    {
        return (float) $this->value;
    }

    /**
     * Return the unrounded numeric string.
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Serialize to a numeric string for JSON consumers.
     */
    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /**
     * Serialize to a numeric string for string interpolation.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Convert a math facade result into a decimal, rejecting array results.
     *
     * @param  string|array<int|string, mixed>  $result
     */
    private static function fromMathResult(string|array $result): self
    {
        if (! is_string($result)) {
            throw new InvalidDecimalException(message: 'The math operation did not return a scalar decimal number.');
        }

        return self::from($result);
    }

    /**
     * Normalize negative zero so equality and storage remain predictable.
     */
    private static function normalizeZero(string $value): string
    {
        return preg_match('/^-0(?:\.0+)?$/', $value) === 1 ? '0' : $value;
    }
}
