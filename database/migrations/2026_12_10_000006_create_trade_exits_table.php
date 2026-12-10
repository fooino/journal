<?php

declare(strict_types=1);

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
        Schema::create('trade_exits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
            $table->dateTime('exited_at');
            $table->decimal('price', 40, 10);
            $table->decimal('lot_size', 40, 10);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['trade_id', 'exited_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trade_exits');
    }
};
