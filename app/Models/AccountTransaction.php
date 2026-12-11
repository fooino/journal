<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Enums\AccountTransactionType;
use Illuminate\Database\Eloquent\Attributes\Guarded;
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
            'amount'      => AsDecimal::class,
            'occurred_at' => 'datetime',
        ];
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
}
