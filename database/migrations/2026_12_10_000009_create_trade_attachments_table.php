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
        Schema::create('trade_attachments', function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(model: Trade::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->string(column: 'disk', length: 20)->default('local');
            $table->string(column: 'path', length: 255);
            $table->string(column: 'original_name', length: 255);
            $table->string(column: 'mime_type', length: 100);
            $table->unsignedBigInteger(column: 'size');
            $table->string(column: 'caption', length: 255)->nullable();
            $table->unsignedSmallInteger(column: 'sort_order')->default(0);

            $table->timestamps();

            $table->index(columns: ['trade_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_attachments');
    }
};
