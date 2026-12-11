<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AdjustmentType;
use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeOutcome;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use App\Events\TradeClosed;
use App\Support\Timezone\HasLocalizedTimestamps;
use Carbon\CarbonImmutable;
use Database\Factories\TradeFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $account_id
 * @property int $symbol_id
 * @property int|null $import_batch_id
 * @property Direction $direction
 * @property OrderType $order_type
 * @property TradeStatus $status
 * @property CarbonImmutable|null $opened_at
 * @property CarbonImmutable|null $closed_at
 * @property Decimal $entry_price
 * @property Decimal|null $initial_stop_loss
 * @property Decimal|null $initial_take_profit
 * @property Decimal|null $current_stop_loss
 * @property Decimal|null $current_take_profit
 * @property Decimal $lot_size
 * @property Decimal|null $risk_amount
 * @property Decimal|null $risk_percent
 * @property Decimal|null $balance_at_entry
 * @property Decimal|null $pnl_percent
 * @property Decimal|null $planned_rr
 * @property Decimal $conversion_rate
 * @property Decimal $commission
 * @property Decimal $swap
 * @property Decimal|null $gross_pnl
 * @property Decimal|null $net_pnl
 * @property Decimal|null $r_multiple
 * @property Decimal|null $average_exit_price
 * @property Decimal $exited_lots
 * @property Decimal|null $mae_price
 * @property Decimal|null $mfe_price
 * @property CarbonImmutable|null $became_risk_free_at
 * @property string|null $notes
 * @property TradeSource $source
 * @property string|null $external_id
 * @property-read string|null $opened_at_local
 * @property-read string|null $opened_at_tz
 * @property-read string|null $closed_at_local
 * @property-read string|null $closed_at_tz
 * @property-read int $stop_adjustments_count
 * @property-read int $exits_count
 */
#[Guarded('id')]
final class Trade extends Model
{
    /** @use HasFactory<TradeFactory> */
    use HasFactory, HasLocalizedTimestamps, SoftDeletes;

    /**
     * Keep the account balance eventually consistent after a trade changes.
     */
    protected static function booted(): void
    {
        self::saved(function (Trade $trade): void {
            if ($trade->status === TradeStatus::Closed && ($trade->wasChanged('status') || $trade->wasChanged('net_pnl'))) {
                TradeClosed::dispatch($trade);
            }
        });

        self::deleted(function (Trade $trade): void {
            if ($trade->status === TradeStatus::Closed) {
                TradeClosed::dispatch($trade);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction'           => Direction::class,
            'order_type'          => OrderType::class,
            'status'              => TradeStatus::class,
            'source'              => TradeSource::class,
            'opened_at'           => 'datetime',
            'closed_at'           => 'datetime',
            'became_risk_free_at' => 'datetime',
            'entry_price'         => AsDecimal::class,
            'initial_stop_loss'   => AsDecimal::class,
            'initial_take_profit' => AsDecimal::class,
            'current_stop_loss'   => AsDecimal::class,
            'current_take_profit' => AsDecimal::class,
            'lot_size'            => AsDecimal::class,
            'risk_amount'         => AsDecimal::class,
            'risk_percent'        => AsDecimal::class . ':' . Decimal::PERCENT_SCALE,
            'balance_at_entry'    => AsDecimal::class,
            'pnl_percent'         => AsDecimal::class . ':' . Decimal::PERCENT_SCALE,
            'planned_rr'          => AsDecimal::class,
            'conversion_rate'     => AsDecimal::class,
            'commission'          => AsDecimal::class,
            'swap'                => AsDecimal::class,
            'gross_pnl'           => AsDecimal::class,
            'net_pnl'             => AsDecimal::class,
            'r_multiple'          => AsDecimal::class,
            'average_exit_price'  => AsDecimal::class,
            'exited_lots'         => AsDecimal::class,
            'mae_price'           => AsDecimal::class,
            'mfe_price'           => AsDecimal::class,
        ];
    }

    /**
     * Filter by account without a global scope.
     *
     * @param  Builder<Trade>  $query
     */
    public function scopeForAccount(Builder $query, ?int $accountId): void
    {
        if ($accountId !== null) {
            $query->where('account_id', $accountId);
        }
    }

    /**
     * @param  Builder<Trade>  $query
     */
    public function scopeForSymbol(Builder $query, ?int $symbolId): void
    {
        if ($symbolId !== null) {
            $query->where('symbol_id', $symbolId);
        }
    }

    /**
     * @param  Builder<Trade>  $query
     */
    public function scopeWithStatus(Builder $query, TradeStatus|string|null $status): void
    {
        if ($status !== null) {
            $query->where('status', $status instanceof TradeStatus ? $status->value : $status);
        }
    }

    /**
     * @param  Builder<Trade>  $query
     */
    public function scopeWithDirection(Builder $query, Direction|string|null $direction): void
    {
        if ($direction !== null) {
            $query->where('direction', $direction instanceof Direction ? $direction->value : $direction);
        }
    }

    /**
     * @param  Builder<Trade>  $query
     */
    public function scopeOpenedBetween(Builder $query, ?CarbonImmutable $from, ?CarbonImmutable $to): void
    {
        if ($from !== null) {
            $query->where('opened_at', '>=', $from);
        }

        if ($to !== null) {
            $query->where('opened_at', '<', $to);
        }
    }

    /**
     * Search notes, symbols, tags, accounts and account client IDs.
     *
     * @param  Builder<Trade>  $query
     */
    public function scopeSearch(Builder $query, string $search): void
    {
        $search = trim($search);

        if ($search === '') {
            return;
        }

        $query->where(function (Builder $query) use ($search): void {
            $query->where('notes', 'like', '%' . $search . '%')
                ->orWhereHas('symbol', fn(Builder $symbolQuery) => $symbolQuery->where('name', 'like', '%' . $search . '%'))
                ->orWhereHas('account', fn(Builder $accountQuery) => $accountQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('client_id', 'like', '%' . $search . '%'))
                ->orWhereHas('tags', fn(Builder $tagQuery) => $tagQuery->where('name', 'like', '%' . $search . '%'));
        });
    }

    /**
     * @param  Builder<Trade>  $query
     */
    public function scopeOrderedByOpened(Builder $query): void
    {
        $query->orderByDesc('opened_at')->orderByDesc('id');
    }

    /**
     * The account that owns this trade.
     *
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(related: Account::class);
    }

    /**
     * The traded instrument.
     *
     * @return BelongsTo<Symbol, $this>
     */
    public function symbol(): BelongsTo
    {
        return $this->belongsTo(related: Symbol::class);
    }

    /**
     * The import batch that created this trade, when applicable.
     *
     * @return BelongsTo<ImportBatch, $this>
     */
    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(related: ImportBatch::class);
    }

    /**
     * Full and partial exits, in chronological order.
     *
     * @return HasMany<TradeExit, $this>
     */
    public function exits(): HasMany
    {
        return $this->hasMany(related: TradeExit::class)->orderBy('exited_at');
    }

    /**
     * Stop loss and take profit changes, in chronological order.
     *
     * @return HasMany<TradeAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(related: TradeAdjustment::class)->orderBy('occurred_at');
    }

    /**
     * Tags attached to the trade.
     *
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(related: Tag::class, table: 'trade_tag')->withTimestamps();
    }

    /**
     * Emotions attached to the trade, with their before/after phase.
     *
     * @return BelongsToMany<Emotion, $this, TradeEmotion>
     */
    public function emotions(): BelongsToMany
    {
        return $this->belongsToMany(related: Emotion::class, table: 'trade_emotions')
            ->using(TradeEmotion::class)
            ->withPivot('phase')
            ->withTimestamps();
    }

    /**
     * Emotions recorded before the position was opened.
     *
     * @return BelongsToMany<Emotion, $this, TradeEmotion>
     */
    public function emotionsBefore(): BelongsToMany
    {
        return $this->emotions()->wherePivot('phase', 'before');
    }

    /**
     * Emotions recorded after the position was closed.
     *
     * @return BelongsToMany<Emotion, $this, TradeEmotion>
     */
    public function emotionsAfter(): BelongsToMany
    {
        return $this->emotions()->wherePivot('phase', 'after');
    }

    /**
     * Screenshots attached to the position.
     *
     * @return HasMany<TradeAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(related: TradeAttachment::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Stop loss changes recorded during the life of the position.
     *
     * @return HasMany<TradeAdjustment, $this>
     */
    public function stopLossAdjustments(): HasMany
    {
        return $this->adjustments()->where('type', AdjustmentType::StopLossMoved->value);
    }

    /**
     * Take profit changes recorded during the life of the position.
     *
     * @return HasMany<TradeAdjustment, $this>
     */
    public function takeProfitAdjustments(): HasMany
    {
        return $this->adjustments()->where('type', AdjustmentType::TakeProfitMoved->value);
    }

    /**
     * Lots that have not been closed yet.
     */
    public function remainingLots(): Decimal
    {
        $remaining = $this->lot_size->subtract($this->exited_lots);

        return $remaining->isNegative() ? Decimal::zero() : $remaining;
    }

    /**
     * Determine whether the trade still has an open position.
     */
    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    /**
     * Determine whether the trade has a final result.
     */
    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    /**
     * Return the realized outcome, or null when the trade has no result yet.
     */
    public function outcome(): ?TradeOutcome
    {
        if ($this->net_pnl === null) {
            return null;
        }

        return TradeOutcome::fromNetResult(comparison: $this->net_pnl->compare(Decimal::zero()));
    }

    /**
     * Local Gregorian opening timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function openedAtLocal(): Attribute
    {
        return Attribute::get(fn(): ?string => $this->toLocalTime(value: $this->opened_at));
    }

    /**
     * Local calendar-aware (Jalali for Iran) opening timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function openedAtTz(): Attribute
    {
        return Attribute::get(fn(): ?string => $this->toCalendarLocal(value: $this->opened_at));
    }

    /**
     * Local Gregorian closing timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function closedAtLocal(): Attribute
    {
        return Attribute::get(fn(): ?string => $this->toLocalTime(value: $this->closed_at));
    }

    /**
     * Local calendar-aware closing timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function closedAtTz(): Attribute
    {
        return Attribute::get(fn(): ?string => $this->toCalendarLocal(value: $this->closed_at));
    }

    /**
     * Local Gregorian risk-free timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function becameRiskFreeAtLocal(): Attribute
    {
        return Attribute::get(fn(): ?string => $this->toLocalTime(value: $this->became_risk_free_at));
    }

    /**
     * UTC ISO opening timestamp used by browser-side formatting.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function openedAtIso(): Attribute
    {
        return Attribute::get(fn(): ?string => $this->toUtcIso(value: $this->opened_at));
    }

    /**
     * UTC ISO closing timestamp used by browser-side formatting.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function closedAtIso(): Attribute
    {
        return Attribute::get(fn(): ?string => $this->toUtcIso(value: $this->closed_at));
    }
}
