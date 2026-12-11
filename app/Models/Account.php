<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Concerns\HasPriority;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded('id')]
final class Account extends Model
{
    use HasFactory,
        HasPriority,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(related: AccountTransaction::class);
    }

    public function closedTrades(): HasMany
    {
        return $this->trades()->closed();
    }

    public function openTrades(): HasMany
    {
        return $this->trades()->open();
    }

    public function deposits(): HasMany
    {
        return $this->transactions()->deposits();
    }

    public function withdrawals(): HasMany
    {
        return $this->transactions()->withdrawals();
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'type' => AccountType::class
        ];
    }

    protected function getCurrencyAttribute(): string
    {
        return 'USD';
    }

    protected function getLabelAttribute(): string
    {
        return $this->client_id . ' - ' . $this->name;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function maxDrawdownFloor(): string|null
    {
        if ($this->max_drawdown_amount === null) {
            return null;
        }

        return trimTrailingZeros(subtract($this->balance, $this->max_drawdown_amount));
    }

    public function dailyDrawdownFloor(): string|null
    {
        if ($this->daily_start_balance === null || $this->daily_max_drawdown_amount === null) {
            return null;
        }

        return trimTrailingZeros(subtract($this->daily_start_balance, $this->daily_max_drawdown_amount));
    }

    public function targetLevel(): string|null
    {
        if ($this->target_amount === null) {
            return null;
        }

        return trimTrailingZeros(sum($this->balance, $this->target_amount));
    }
}
