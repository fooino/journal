<?php

declare(strict_types=1);

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Account;
use App\Models\ImportBatch;
use App\Models\Symbol;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(model: Account::class)->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignIdFor(model: Symbol::class)->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignIdFor(model: ImportBatch::class)->nullable()->constrained()->nullOnDelete()->restrictOnUpdate();

            $table->enum(column: 'direction', allowed: Direction::cases())->default(Direction::Buy->value);
            $table->enum(column: 'order_type', allowed: OrderType::cases())->default(OrderType::Market->value);
            $table->enum(column: 'status', allowed: TradeStatus::cases())->default(TradeStatus::Open->value);

            $table->dateTime(column: 'opened_at')->nullable();
            $table->dateTime(column: 'closed_at')->nullable();

            $table->amount(column: 'entry_price');
            $table->amount(column: 'initial_stop_loss')->nullable();
            $table->amount(column: 'initial_take_profit')->nullable();
            $table->amount(column: 'current_stop_loss')->nullable();
            $table->amount(column: 'current_take_profit')->nullable();
            $table->amount(column: 'lot_size');
            $table->amount(column: 'risk_amount')->nullable();
            $table->percent(column: 'risk_percent')->nullable();
            $table->amount(column: 'balance_at_entry')->nullable();
            $table->percent(column: 'pnl_percent')->nullable();
            $table->amount(column: 'planned_rr')->nullable();
            $table->amount(column: 'conversion_rate')->default(1);

            $table->amount(column: 'commission')->default(0);
            $table->amount(column: 'swap')->default(0);
            $table->amount(column: 'gross_pnl')->nullable();
            $table->amount(column: 'net_pnl')->nullable();
            $table->amount(column: 'r_multiple')->nullable();
            $table->amount(column: 'average_exit_price')->nullable();
            $table->amount(column: 'exited_lots')->default(0);

            $table->amount(column: 'mae_price')->nullable();
            $table->amount(column: 'mfe_price')->nullable();
            $table->dateTime(column: 'became_risk_free_at')->nullable();

            $table->text(column: 'notes')->nullable();
            $table->enum(column: 'source', allowed: TradeSource::cases())->default(TradeSource::Manual->value);
            $table->string(column: 'external_id', length: 64)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: ['account_id', 'status']);
            $table->index(columns: ['symbol_id', 'status']);
            $table->index(columns: 'opened_at');
            $table->index(columns: 'closed_at');
            $table->unique(columns: ['source', 'external_id'], name: 'trades_source_external_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trades');
    }
};
