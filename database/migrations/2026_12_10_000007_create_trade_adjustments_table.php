<?php

declare(strict_types=1);

use App\Enums\AdjustmentType;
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
        Schema::create('trade_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
            $table->string('type', 30)->default(AdjustmentType::StopLossMoved->value);
            $table->dateTime('occurred_at');
            $table->decimal('from_price', 40, 10)->nullable();
            $table->decimal('to_price', 40, 10);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['trade_id', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trade_adjustments');
    }
};
