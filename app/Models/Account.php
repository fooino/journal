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

    protected function getDailyMaxDrawdownPercentPrettifiedAttribute(): string
    {
        return $this->daily_max_drawdown_percent === null ? '—' : numberFormat(number: $this->daily_max_drawdown_percent) . '%';
    }

    protected function getDailyMaxDrawdownAmountPrettifiedAttribute(): string|null
    {
        return $this->daily_max_drawdown_amount === null ? null : numberFormat(number: $this->daily_max_drawdown_amount);
    }

    protected function getDailyStartBalancePrettifiedAttribute(): string|null
    {
        return $this->daily_start_balance === null ? null : numberFormat(number: $this->daily_start_balance);
    }

    protected function getMaxDrawdownPercentPrettifiedAttribute(): string
    {
        return $this->max_drawdown_percent === null ? '—' : numberFormat(number: $this->max_drawdown_percent) . '%';
    }

    protected function getMaxDrawdownAmountPrettifiedAttribute(): string|null
    {
        return $this->max_drawdown_amount === null ? null : numberFormat(number: $this->max_drawdown_amount);
    }

    protected function getTargetPercentPrettifiedAttribute(): string
    {
        return $this->target_percent === null ? '—' : numberFormat(number: $this->target_percent) . '%';
    }

    protected function getTargetAmountPrettifiedAttribute(): string|null
    {
        return $this->target_amount === null ? null : numberFormat(number: $this->target_amount);
    }

    protected function getBalancePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->balance);
    }

    protected function getCurrentBalancePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->current_balance);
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

        return subtract($this->balance, $this->max_drawdown_amount);
    }

    public function dailyDrawdownFloor(): string|null
    {
        if ($this->daily_start_balance === null || $this->daily_max_drawdown_amount === null) {
            return null;
        }

        return subtract($this->daily_start_balance, $this->daily_max_drawdown_amount);
    }

    public function targetLevel(): string|null
    {
        if ($this->target_amount === null) {
            return null;
        }

        return sum($this->balance, $this->target_amount);
    }
}
