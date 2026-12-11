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
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded('id')]
final class Trade extends Model
{
    use HasFactory,
        HasLocalizedTimestamps,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Model Events
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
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

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function ForAccount(Builder $query, int|null $accountId): void
    {
        if ($accountId !== null) {
            $query->where($query->qualifyColumn('account_id'), $accountId);
        }
    }

    #[Scope]
    public function ForSymbol(Builder $query, int|null $symbolId): void
    {
        if ($symbolId !== null) {
            $query->where($query->qualifyColumn('symbol_id'), $symbolId);
        }
    }

    #[Scope]
    public function WithStatus(Builder $query, TradeStatus|string|null $status): void
    {
        if ($status !== null) {
            $query->where($query->qualifyColumn('status'), $status instanceof TradeStatus ? $status->value : $status);
        }
    }

    #[Scope]
    public function WithDirection(Builder $query, Direction|string|null $direction): void
    {
        if ($direction !== null) {
            $query->where($query->qualifyColumn('direction'), $direction instanceof Direction ? $direction->value : $direction);
        }
    }

    #[Scope]
    public function OpenedBetween(Builder $query, CarbonImmutable|null $from, CarbonImmutable|null $to): void
    {
        if ($from !== null) {
            $query->where($query->qualifyColumn('opened_at'), '>=', $from);
        }

        if ($to !== null) {
            $query->where($query->qualifyColumn('opened_at'), '<', $to);
        }
    }

    #[Scope]
    public function Search(Builder $query, string $search): void
    {
        $search = trim($search);

        if ($search === '') {
            return;
        }

        $query->where(function (Builder $query) use ($search): void {
            $query->where($query->qualifyColumn('notes'), 'like', '%' . $search . '%')
                ->orWhereHas('symbol', fn(Builder $symbolQuery) => $symbolQuery->where($symbolQuery->qualifyColumn('name'), 'like', '%' . $search . '%'))
                ->orWhereHas('account', fn(Builder $accountQuery) => $accountQuery
                    ->where($accountQuery->qualifyColumn('name'), 'like', '%' . $search . '%')
                    ->orWhere($accountQuery->qualifyColumn('client_id'), 'like', '%' . $search . '%'))
                ->orWhereHas('tags', fn(Builder $tagQuery) => $tagQuery->where($tagQuery->qualifyColumn('name'), 'like', '%' . $search . '%'));
        });
    }

    #[Scope]
    public function OrderedByOpened(Builder $query): void
    {
        $query->orderByDesc($query->qualifyColumn('opened_at'))->orderByDesc($query->qualifyColumn('id'));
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

    public function symbol(): BelongsTo
    {
        return $this->belongsTo(related: Symbol::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(related: ImportBatch::class);
    }

    public function exits(): HasMany
    {
        return $this->hasMany(related: TradeExit::class)->orderBy((new TradeExit)->qualifyColumn('exited_at'));
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(related: TradeAdjustment::class)->orderBy((new TradeAdjustment)->qualifyColumn('occurred_at'));
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(related: Tag::class, table: 'trade_tag')->withTimestamps();
    }

    public function emotions(): BelongsToMany
    {
        return $this->belongsToMany(related: Emotion::class, table: 'trade_emotions')
            ->using(TradeEmotion::class)
            ->withPivot('phase')
            ->withTimestamps();
    }

    public function emotionsBefore(): BelongsToMany
    {
        return $this->emotions()->wherePivot('phase', 'before');
    }

    public function emotionsAfter(): BelongsToMany
    {
        return $this->emotions()->wherePivot('phase', 'after');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(related: TradeAttachment::class)->orderBy((new TradeAttachment)->qualifyColumn('sort_order'))->orderBy((new TradeAttachment)->qualifyColumn('id'));
    }

    public function stopLossAdjustments(): HasMany
    {
        return $this->adjustments()->where($this->adjustments()->qualifyColumn('type'), AdjustmentType::StopLossMoved->value);
    }

    public function takeProfitAdjustments(): HasMany
    {
        return $this->adjustments()->where($this->adjustments()->qualifyColumn('type'), AdjustmentType::TakeProfitMoved->value);
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function remainingLots(): Decimal
    {
        $remaining = $this->lot_size->subtract($this->exited_lots);

        return $remaining->isNegative() ? Decimal::zero() : $remaining;
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    public function outcome(): TradeOutcome|null
    {
        if ($this->net_pnl === null) {
            return null;
        }

        return TradeOutcome::fromNetResult(comparison: $this->net_pnl->compare(Decimal::zero()));
    }

    protected function openedAtLocal(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toLocalTime(value: $this->opened_at));
    }

    protected function openedAtTz(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toCalendarLocal(value: $this->opened_at));
    }

    protected function closedAtLocal(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toLocalTime(value: $this->closed_at));
    }

    protected function closedAtTz(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toCalendarLocal(value: $this->closed_at));
    }

    protected function becameRiskFreeAtLocal(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toLocalTime(value: $this->became_risk_free_at));
    }

    protected function openedAtIso(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toUtcIso(value: $this->opened_at));
    }

    protected function closedAtIso(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toUtcIso(value: $this->closed_at));
    }
}
