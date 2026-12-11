<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Domain\ValueObjects\Decimal;
use App\Enums\SymbolType;
use App\Models\Concerns\HasPriority;
use Database\Factories\SymbolFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property int $priority
 * @property string|null $display_name
 * @property SymbolType $type
 * @property string $base_currency
 * @property string $quote_currency
 * @property Decimal $contract_size
 * @property Decimal|null $point_size
 * @property string|null $logo_path
 * @property bool $is_active
 */
#[Guarded('id')]
final class Symbol extends Model
{
    /** @use HasFactory<SymbolFactory> */
    use HasFactory, HasPriority, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type'          => SymbolType::class,
            'priority'      => 'integer',
            'contract_size' => AsDecimal::class,
            'point_size'    => AsDecimal::class,
            'is_active'     => 'boolean',
        ];
    }

    /**
     * Trades placed on this symbol.
     *
     * @return HasMany<Trade, $this>
     */
    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }

    /**
     * Return the display label, falling back to the broker symbol name.
     */
    public function label(): string
    {
        return $this->display_name ?: $this->name;
    }

    /**
     * Return the public URL of the optional symbol logo.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path === null ? null : Storage::disk(name: 'public')->url(path: $this->logo_path);
    }
}
