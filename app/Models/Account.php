<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountType;
use App\Enums\TradeStatus;
use App\Models\Concerns\HasPriority;
use Carbon\CarbonImmutable;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $firm_name
 * @property string $client_id
 * @property AccountType $type
 * @property Decimal $balance
 * @property Decimal $current_balance
 * @property int $priority
 * @property Decimal|null $daily_max_drawdown_percent
 * @property Decimal|null $daily_max_drawdown_amount
 * @property Decimal|null $daily_start_balance
 * @property Decimal|null $max_drawdown_percent
 * @property Decimal|null $max_drawdown_amount
 * @property Decimal|null $target_percent
 * @property Decimal|null $target_amount
 * @property CarbonImmutable|null $drawdowns_calculated_on
 * @property-read string $currency
 */
#[Guarded('id')]
final class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory, HasPriority, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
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

    /**
     * All brokers use USD in this workspace.
     *
     * @return Attribute<string, never>
     */
    protected function currency(): Attribute
    {
        return Attribute::get(static fn(): string => 'USD');
    }

    /**
     * All trades opened on this account.
     *
     * @return HasMany<Trade, $this>
     */
    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }

    /**
     * Closed trades that contribute to the current balance.
     *
     * @return HasMany<Trade, $this>
     */
    /**
     * Deposits and withdrawals recorded against this account.
     *
     * @return HasMany<AccountTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(related: AccountTransaction::class);
    }

    public function closedTrades(): HasMany
    {
        return $this->hasMany(related: Trade::class)->where('status', TradeStatus::Closed->value);
    }

    public function label(): string
    {
        return ($this->client_id ?? '') === '' ? $this->name : $this->name . ' · ' . $this->client_id;
    }

    public function maxDrawdownFloor(): ?Decimal
    {
        if ($this->max_drawdown_amount === null) {
            return null;
        }

        return $this->balance->subtract($this->max_drawdown_amount);
    }

    public function dailyDrawdownFloor(): ?Decimal
    {
        if ($this->daily_start_balance === null || $this->daily_max_drawdown_amount === null) {
            return null;
        }

        return $this->daily_start_balance->subtract($this->daily_max_drawdown_amount);
    }

    public function targetLevel(): ?Decimal
    {
        if ($this->target_amount === null) {
            return null;
        }

        return $this->balance->add($this->target_amount);
    }
}
