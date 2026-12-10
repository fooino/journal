<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountType;
use App\Enums\TradeStatus;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $firm_name
 * @property AccountType $type
 * @property string $currency
 * @property Decimal $balance
 * @property bool $is_archived
 * @property-read Decimal $current_balance
 */
#[Fillable(['name', 'firm_name', 'type', 'currency', 'balance', 'is_archived'])]
final class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'balance' => AsDecimal::class,
            'is_archived' => 'boolean',
        ];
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
    public function closedTrades(): HasMany
    {
        return $this->hasMany(related: Trade::class)->where('status', TradeStatus::Closed->value);
    }

    /**
     * The reference balance plus every realized result on this account.
     */
    /**
     * @return Attribute<Decimal, never>
     */
    protected function currentBalance(): Attribute
    {
        return Attribute::get(function (): Decimal {
            $realized = $this->closedTrades()->sum('net_pnl');

            return $this->balance->add(Decimal::from((string) $realized));
        });
    }
}
