<?php

namespace App\Models;

use App\Enums\AccountTransactionType;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded('id')]
final class AccountTransaction extends Model
{
    use SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'type'        => AccountTransactionType::class,
            'occurred_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function deposits(Builder $query): void
    {
        $query->where(column: $query->qualifyColumn(column: 'type'), value: AccountTransactionType::Deposit->value);
    }

    #[Scope]
    public function withdrawals(Builder $query): void
    {
        $query->where(column: $query->qualifyColumn(column: 'type'), value: AccountTransactionType::Withdrawal->value);
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function account(): BelongsTo
    {
        return $this->belongsTo(related: Account::class);
    }

    protected function getAmountPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->amount);
    }
}
