<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->string('client_id', 40)->nullable()->unique()->after('id');
            $table->unsignedInteger('priority')->default(0)->after('client_id');
            $table->decimal('current_balance', 40, 10)->default(0)->after('balance');
            $table->decimal('daily_max_drawdown_percent', 10, 5)->nullable()->after('current_balance');
            $table->decimal('daily_max_drawdown_amount', 40, 10)->nullable()->after('daily_max_drawdown_percent');
            $table->decimal('daily_start_balance', 40, 10)->nullable()->after('daily_max_drawdown_amount');
            $table->decimal('max_drawdown_percent', 10, 5)->nullable()->after('daily_start_balance');
            $table->decimal('max_drawdown_amount', 40, 10)->nullable()->after('max_drawdown_percent');
            $table->decimal('target_percent', 10, 5)->nullable()->after('max_drawdown_amount');
            $table->decimal('target_amount', 40, 10)->nullable()->after('target_percent');
            $table->date('drawdowns_calculated_on')->nullable()->after('target_amount');
            $table->index('priority');

            $table->dropColumn('currency');
        });

        DB::table('accounts')->update(['current_balance' => DB::raw('balance')]);

        Schema::table('symbols', function (Blueprint $table): void {
            $table->unsignedInteger('priority')->default(0)->after('id');
            $table->index('priority');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->char('currency', 3)->default('USD')->after('type');
            $table->dropColumn([
                'client_id',
                'priority',
                'current_balance',
                'daily_max_drawdown_percent',
                'daily_max_drawdown_amount',
                'daily_start_balance',
                'max_drawdown_percent',
                'max_drawdown_amount',
                'target_percent',
                'target_amount',
                'drawdowns_calculated_on',
            ]);
        });

        Schema::table('symbols', function (Blueprint $table): void {
            $table->dropColumn('priority');
        });
    }
};
