<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Emotion;
use App\Models\Trade;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_emotions', function (Blueprint $table): void {
            $table->foreignIdFor(model: Trade::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->foreignIdFor(model: Emotion::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->string(column: 'phase', length: 10);

            $table->timestamps();

            $table->primary(columns: ['trade_id', 'emotion_id', 'phase']);
            $table->index(columns: ['phase', 'emotion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_emotions');
    }
};
