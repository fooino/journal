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
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('client_id', 40)->nullable()->unique();
            $table->unsignedInteger('priority')->default(0);
            $table->string('name', 120);
            $table->string('firm_name', 120)->nullable();
            $table->string('type', 20)->default(AccountType::Demo->value);
            $table->decimal('balance', 40, 10);
            $table->decimal('current_balance', 40, 10)->default(0);
            $table->decimal('daily_max_drawdown_percent', 10, 5)->nullable();
            $table->decimal('daily_max_drawdown_amount', 40, 10)->nullable();
            $table->decimal('daily_start_balance', 40, 10)->nullable();
            $table->decimal('max_drawdown_percent', 10, 5)->nullable();
            $table->decimal('max_drawdown_amount', 40, 10)->nullable();
            $table->decimal('target_percent', 10, 5)->nullable();
            $table->decimal('target_amount', 40, 10)->nullable();
            $table->date('drawdowns_calculated_on')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
