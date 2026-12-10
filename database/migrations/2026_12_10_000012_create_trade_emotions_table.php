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
        Schema::create('trade_emotions', function (Blueprint $table): void {
            $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
            $table->foreignId('emotion_id')->constrained('emotions')->cascadeOnDelete();
            $table->string('phase', 10);
            $table->timestamps();

            $table->primary(['trade_id', 'emotion_id', 'phase']);
            $table->index(['phase', 'emotion_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trade_emotions');
    }
};
