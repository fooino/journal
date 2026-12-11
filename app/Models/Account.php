<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Enums\AccountType;
use App\Enums\TradeStatus;
use App\Domain\ValueObjects\Decimal;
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
        return $this->hasMany(related: Trade::class)->where((new Trade)->qualifyColumn('status'), TradeStatus::Closed->value);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'type'                       => AccountType::class,
            'balance'                    => AsDecimal::class,
            'current_balance'            => AsDecimal::class,
            'priority'                   => 'integer',
            'daily_max_drawdown_percent' => AsDecimal::class . ':' . Decimal::PERCENT_SCALE,
            'daily_max_drawdown_amount'  => AsDecimal::class,
            'daily_start_balance'        => AsDecimal::class,
            'max_drawdown_percent'       => AsDecimal::class . ':' . Decimal::PERCENT_SCALE,
            'max_drawdown_amount'        => AsDecimal::class,
            'target_percent'             => AsDecimal::class . ':' . Decimal::PERCENT_SCALE,
            'target_amount'              => AsDecimal::class,
            'drawdowns_calculated_on'    => 'date',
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
    public function maxDrawdownFloor(): Decimal|null
    {
        if ($this->max_drawdown_amount === null) {
            return null;
        }

        return $this->balance->subtract($this->max_drawdown_amount);
    }

    public function dailyDrawdownFloor(): Decimal|null
    {
        if ($this->daily_start_balance === null || $this->daily_max_drawdown_amount === null) {
            return null;
        }

        return $this->daily_start_balance->subtract($this->daily_max_drawdown_amount);
    }

    public function targetLevel(): Decimal|null
    {
        if ($this->target_amount === null) {
            return null;
        }

        return $this->balance->add($this->target_amount);
    }
}
