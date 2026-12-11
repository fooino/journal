<?php

namespace App\Models;

use Fooino\Core\Facades\Math;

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
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Prettified Values
    |--------------------------------------------------------------------------
    */
    protected function getGrossPnlPrettifiedAttribute(): string|null
    {
        return $this->gross_pnl === null ? null : numberFormat(number: $this->gross_pnl);
    }

    protected function getNetPnlPrettifiedAttribute(): string|null
    {
        return $this->net_pnl === null ? null : numberFormat(number: $this->net_pnl);
    }

    protected function getRMultiplePrettifiedAttribute(): string|null
    {
        return $this->r_multiple === null ? null : numberFormat(number: $this->r_multiple);
    }

    protected function getAverageExitPricePrettifiedAttribute(): string|null
    {
        return $this->average_exit_price === null ? null : numberFormat(number: $this->average_exit_price);
    }

    protected function getExitedLotsPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->exited_lots);
    }

    protected function getMaePricePrettifiedAttribute(): string|null
    {
        return $this->mae_price === null ? null : numberFormat(number: $this->mae_price);
    }

    protected function getMfePricePrettifiedAttribute(): string|null
    {
        return $this->mfe_price === null ? null : numberFormat(number: $this->mfe_price);
    }

    protected function getEntryPricePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->entry_price);
    }

    protected function getInitialStopLossPrettifiedAttribute(): string|null
    {
        return $this->initial_stop_loss === null ? null : numberFormat(number: $this->initial_stop_loss);
    }

    protected function getInitialTakeProfitPrettifiedAttribute(): string|null
    {
        return $this->initial_take_profit === null ? null : numberFormat(number: $this->initial_take_profit);
    }

    protected function getCurrentStopLossPrettifiedAttribute(): string|null
    {
        return $this->current_stop_loss === null ? null : numberFormat(number: $this->current_stop_loss);
    }

    protected function getCurrentTakeProfitPrettifiedAttribute(): string|null
    {
        return $this->current_take_profit === null ? null : numberFormat(number: $this->current_take_profit);
    }

    protected function getLotSizePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->lot_size);
    }

    protected function getRiskAmountPrettifiedAttribute(): string|null
    {
        return $this->risk_amount === null ? null : numberFormat(number: $this->risk_amount);
    }

    protected function getRiskPercentPrettifiedAttribute(): string
    {
        return $this->risk_percent === null ? '—' : numberFormat(number: $this->risk_percent) . '%';
    }

    protected function getBalanceAtEntryPrettifiedAttribute(): string|null
    {
        return $this->balance_at_entry === null ? null : numberFormat(number: $this->balance_at_entry);
    }

    protected function getPnlPercentPrettifiedAttribute(): string
    {
        return $this->pnl_percent === null ? '—' : numberFormat(number: $this->pnl_percent) . '%';
    }

    protected function getPlannedRrPrettifiedAttribute(): string|null
    {
        return $this->planned_rr === null ? null : numberFormat(number: $this->planned_rr);
    }

    protected function getConversionRatePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->conversion_rate);
    }

    protected function getCommissionPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->commission);
    }

    protected function getSwapPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->swap);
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
            $query->where(column: $query->qualifyColumn(column: 'account_id'), value: $accountId);
        }
    }

    #[Scope]
    public function ForSymbol(Builder $query, int|null $symbolId): void
    {
        if ($symbolId !== null) {
            $query->where(column: $query->qualifyColumn(column: 'symbol_id'), value: $symbolId);
        }
    }

    #[Scope]
    public function WithStatus(Builder $query, TradeStatus|string|null $status): void
    {
        if ($status !== null) {
            $query->where(column: $query->qualifyColumn(column: 'status'), value: $status instanceof TradeStatus ? $status->value : $status);
        }
    }

    #[Scope]
    public function WithDirection(Builder $query, Direction|string|null $direction): void
    {
        if ($direction !== null) {
            $query->where(column: $query->qualifyColumn(column: 'direction'), value: $direction instanceof Direction ? $direction->value : $direction);
        }
    }

    #[Scope]
    public function OpenedBetween(Builder $query, CarbonImmutable|null $from, CarbonImmutable|null $to): void
    {
        if ($from !== null) {
            $query->where(column: $query->qualifyColumn(column: 'opened_at'), operator: '>=', value: $from);
        }

        if ($to !== null) {
            $query->where(column: $query->qualifyColumn(column: 'opened_at'), operator: '<', value: $to);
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
            $query->where(column: $query->qualifyColumn(column: 'notes'), operator: 'like', value: '%' . $search . '%')
                ->orWhereHas(relation: 'symbol', callback: fn(Builder $symbolQuery) => $symbolQuery->where(column: $symbolQuery->qualifyColumn(column: 'name'), operator: 'like', value: '%' . $search . '%'))
                ->orWhereHas(relation: 'account', callback: fn(Builder $accountQuery) => $accountQuery
                    ->where(column: $accountQuery->qualifyColumn(column: 'name'), operator: 'like', value: '%' . $search . '%')
                    ->orWhere(column: $accountQuery->qualifyColumn(column: 'client_id'), operator: 'like', value: '%' . $search . '%'))
                ->orWhereHas(relation: 'tags', callback: fn(Builder $tagQuery) => $tagQuery->where(column: $tagQuery->qualifyColumn(column: 'name'), operator: 'like', value: '%' . $search . '%'));
        });
    }

    #[Scope]
    public function OrderedByOpened(Builder $query): void
    {
        $query->orderByDesc(column: $query->qualifyColumn(column: 'opened_at'))->orderByDesc(column: $query->qualifyColumn(column: 'id'));
    }

    #[Scope]
    public function open(Builder $query): void
    {
        $query->where(column: $this->qualifyColumn(column: 'status'), value: TradeStatus::Open->value);
    }

    #[Scope]
    public function closed(Builder $query): void
    {
        $query->where(column: $this->qualifyColumn(column: 'status'), value: TradeStatus::Closed->value);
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
        return $this->hasMany(related: TradeExit::class)->orderBy(column: (new TradeExit)->qualifyColumn(column: 'exited_at'));
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(related: TradeAdjustment::class)->orderBy(column: (new TradeAdjustment)->qualifyColumn(column: 'occurred_at'));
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
        return $this->emotions()->wherePivot(column: 'phase', value: 'before');
    }

    public function emotionsAfter(): BelongsToMany
    {
        return $this->emotions()->wherePivot(column: 'phase', value: 'after');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(related: TradeAttachment::class)->orderBy(column: (new TradeAttachment)->qualifyColumn(column: 'sort_order'))->orderBy(column: (new TradeAttachment)->qualifyColumn(column: 'id'));
    }

    public function stopLossAdjustments(): HasMany
    {
        return $this->adjustments()->stopLoss();
    }

    public function takeProfitAdjustments(): HasMany
    {
        return $this->adjustments()->takeProfit();
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function remainingLots(): string
    {
        $remaining = subtract($this->lot_size, $this->exited_lots);

        return Math::lessThan($remaining, 0) ? '0' : $remaining;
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

        return TradeOutcome::fromNetResult(comparison: match (true) {
            Math::greaterThan($this->net_pnl, 0) => 1,
            Math::lessThan($this->net_pnl, 0)    => -1,
            default                              => 0,
        });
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
