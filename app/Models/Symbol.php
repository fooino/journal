<?php

namespace App\Models;

use App\Enums\SymbolType;
use App\Models\Concerns\HasPriority;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Guarded('id')]
final class Symbol extends Model
{
    use HasFactory,
        HasPriority,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'type'      => SymbolType::class,
            'priority'  => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function active(Builder $query): void
    {
        $query->where(column: $query->qualifyColumn(column: 'is_active'), value: true);
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }

    protected function getLabelAttribute(): string
    {
        return $this->display_name ?: $this->name;
    }

    protected function getContractSizePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->contract_size);
    }

    protected function getPointSizePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->point_size);
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function logoUrl(): string|null
    {
        return $this->logo_path === null ? null : Storage::disk(name: 'public')->url(path: $this->logo_path);
    }

    public function iconUrl(): string|null
    {
        if ($this->icon === null) {
            return null;
        }

        $path = public_path(path: 'symbol-icons/' . $this->icon . '.svg');

        return is_file(filename: $path) ? asset(path: 'symbol-icons/' . $this->icon . '.svg') : null;
    }

    public function imageUrl(): string|null
    {
        return $this->logoUrl() ?? $this->iconUrl();
    }
}
