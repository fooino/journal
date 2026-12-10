<?php

declare(strict_types=1);

namespace App\Casts;

use App\Domain\ValueObjects\Decimal;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Convert a database DECIMAL value into a Decimal value object and back.
 *
 * @implements CastsAttributes<Decimal, Decimal|string|int|float>
 */
final class AsDecimal implements CastsAttributes
{
    public function __construct(private readonly int $scale = Decimal::STORAGE_SCALE) {}

    /**
     * Hydrate a precise decimal from the raw database string.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Decimal
    {
        return $value === null ? null : Decimal::from(value: (string) $value);
    }

    /**
     * Persist a decimal with the cast's fixed scale.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Decimal) {
            return $value->toStorage(scale: $this->scale);
        }

        if (is_string($value)) {
            return Decimal::from(value: $value)->toStorage(scale: $this->scale);
        }

        if (is_int($value)) {
            return Decimal::from(value: $value)->toStorage(scale: $this->scale);
        }

        throw new InvalidArgumentException(message: sprintf('Attribute [%s] must be a Decimal, string or integer; floats are not precise enough.', $key));
    }
}
