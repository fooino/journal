<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountTransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $account_id
 * @property AccountTransactionType $type
 * @property Decimal $amount
 * @property CarbonImmutable $occurred_at
 * @property string|null $note
 */
#[Guarded('id')]
final class AccountTransaction extends Model
{
    use SoftDeletes;

    protected $casts = [
        'type'        => AccountTransactionType::class,
        'amount'      => AsDecimal::class,
        'occurred_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(related: Account::class);
    }
}
