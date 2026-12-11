<?php

declare(strict_types=1);

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('symbol_id')->constrained('symbols')->restrictOnDelete();
            $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->nullOnDelete();

            $table->string('direction', 10)->default(Direction::Buy->value);
            $table->string('order_type', 20)->default(OrderType::Market->value);
            $table->string('status', 20)->default(TradeStatus::Open->value);

            $table->dateTime('opened_at')->nullable();
            $table->dateTime('closed_at')->nullable();

            $table->decimal('entry_price', 40, 10);
            $table->decimal('initial_stop_loss', 40, 10)->nullable();
            $table->decimal('initial_take_profit', 40, 10)->nullable();
            $table->decimal('current_stop_loss', 40, 10)->nullable();
            $table->decimal('current_take_profit', 40, 10)->nullable();
            $table->decimal('lot_size', 40, 10);
            $table->decimal('risk_amount', 40, 10)->nullable();
            $table->decimal('risk_percent', 10, 5)->nullable();
            $table->decimal('balance_at_entry', 40, 10)->nullable();
            $table->decimal('pnl_percent', 10, 5)->nullable();
            $table->decimal('planned_rr', 40, 10)->nullable();
            $table->decimal('conversion_rate', 40, 10)->default(1);

            $table->decimal('commission', 40, 10)->default(0);
            $table->decimal('swap', 40, 10)->default(0);
            $table->decimal('gross_pnl', 40, 10)->nullable();
            $table->decimal('net_pnl', 40, 10)->nullable();
            $table->decimal('r_multiple', 40, 10)->nullable();
            $table->decimal('average_exit_price', 40, 10)->nullable();
            $table->decimal('exited_lots', 40, 10)->default(0);

            $table->decimal('mae_price', 40, 10)->nullable();
            $table->decimal('mfe_price', 40, 10)->nullable();
            $table->dateTime('became_risk_free_at')->nullable();

            $table->text('notes')->nullable();
            $table->string('source', 20)->default(TradeSource::Manual->value);
            $table->string('external_id', 64)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['account_id', 'status']);
            $table->index(['symbol_id', 'status']);
            $table->index('opened_at');
            $table->index('closed_at');
            $table->unique(['source', 'external_id'], 'trades_source_external_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trades');
    }
};
