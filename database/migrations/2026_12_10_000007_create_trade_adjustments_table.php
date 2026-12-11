<?php

declare(strict_types=1);

use App\Enums\AdjustmentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Trade;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_adjustments', function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(model: Trade::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->enum(column: 'type', allowed: AdjustmentType::cases())->default(AdjustmentType::StopLossMoved->value);
            $table->dateTime(column: 'occurred_at');
            $table->amount(column: 'from_price')->nullable();
            $table->amount(column: 'to_price');
            $table->text(column: 'note')->nullable();

            $table->timestamps();

            $table->index(columns: ['trade_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_adjustments');
    }
};
