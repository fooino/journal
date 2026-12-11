<?php

declare(strict_types=1);

use App\Enums\AccountType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'accounts', callback: function (Blueprint $table): void {

            $table->id();

            $table->string(column: 'client_id')->unique();
            $table->string(column: 'name');
            $table->string(column: 'firm_name')->nullable();

            $table->enum(column: 'type', allowed: AccountType::cases())->default(AccountType::Demo->value);

            $table->amount(column: 'balance');
            $table->amount(column: 'current_balance')->default(0);

            $table->percent(column: 'max_drawdown_percent')->nullable();
            $table->amount(column: 'max_drawdown_amount')->nullable();

            $table->percent(column: 'daily_max_drawdown_percent')->nullable();
            $table->amount(column: 'daily_max_drawdown_amount')->nullable();

            $table->percent(column: 'target_percent')->nullable();
            $table->amount(column: 'target_amount')->nullable();

            $table->amount(column: 'daily_start_balance')->nullable();
            $table->date(column: 'drawdowns_calculated_on')->nullable();

            $table->unsignedBigInteger(column: 'priority')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: 'name');
            $table->index(columns: 'priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
