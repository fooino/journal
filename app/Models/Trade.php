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
use App\Support\Timezone\HasLocalizedTimestamps;
use Carbon\CarbonImmutable;
use Database\Factories\TradeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
#[Fillable([
    'account_id',
    'symbol_id',
    'import_batch_id',
    'direction',
    'order_type',
    'status',
    'opened_at',
    'closed_at',
    'entry_price',
    'initial_stop_loss',
    'initial_take_profit',
    'current_stop_loss',
    'current_take_profit',
    'lot_size',
    'risk_amount',
    'risk_percent',
    'planned_rr',
    'conversion_rate',
    'commission',
    'swap',
    'gross_pnl',
    'net_pnl',
    'r_multiple',
    'average_exit_price',
    'exited_lots',
    'mae_price',
    'mfe_price',
    'became_risk_free_at',
    'notes',
    'source',
    'external_id',
])]
final class Trade extends Model
{
    /** @use HasFactory<TradeFactory> */
    use HasFactory, HasLocalizedTimestamps, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => Direction::class,
            'order_type' => OrderType::class,
            'status' => TradeStatus::class,
            'source' => TradeSource::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'became_risk_free_at' => 'datetime',
            'entry_price' => AsDecimal::class,
            'initial_stop_loss' => AsDecimal::class,
            'initial_take_profit' => AsDecimal::class,
            'current_stop_loss' => AsDecimal::class,
            'current_take_profit' => AsDecimal::class,
            'lot_size' => AsDecimal::class,
            'risk_amount' => AsDecimal::class,
            'risk_percent' => AsDecimal::class.':'.Decimal::PERCENT_SCALE,
            'planned_rr' => AsDecimal::class,
            'conversion_rate' => AsDecimal::class,
            'commission' => AsDecimal::class,
            'swap' => AsDecimal::class,
            'gross_pnl' => AsDecimal::class,
            'net_pnl' => AsDecimal::class,
            'r_multiple' => AsDecimal::class,
            'average_exit_price' => AsDecimal::class,
            'exited_lots' => AsDecimal::class,
            'mae_price' => AsDecimal::class,
            'mfe_price' => AsDecimal::class,
        ];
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
        return Attribute::get(fn (): ?string => $this->toLocalTime(value: $this->opened_at));
    }

    /**
     * Local calendar-aware (Jalali for Iran) opening timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function openedAtTz(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toCalendarLocal(value: $this->opened_at));
    }

    /**
     * Local Gregorian closing timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function closedAtLocal(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toLocalTime(value: $this->closed_at));
    }

    /**
     * Local calendar-aware closing timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function closedAtTz(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toCalendarLocal(value: $this->closed_at));
    }

    /**
     * Local Gregorian risk-free timestamp.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function becameRiskFreeAtLocal(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toLocalTime(value: $this->became_risk_free_at));
    }

    /**
     * UTC ISO opening timestamp used by browser-side formatting.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function openedAtIso(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toUtcIso(value: $this->opened_at));
    }

    /**
     * UTC ISO closing timestamp used by browser-side formatting.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function closedAtIso(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toUtcIso(value: $this->closed_at));
    }
}
