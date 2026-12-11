<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Trade;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_exits', function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(model: Trade::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->dateTime(column: 'exited_at');
            $table->amount(column: 'price');
            $table->amount(column: 'lot_size');
            $table->text(column: 'note')->nullable();

            $table->timestamps();

            $table->index(columns: ['trade_id', 'exited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_exits');
    }
};
