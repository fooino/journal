<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('economic_events', function (Blueprint $table): void {
            $table->id();

            $table->string(column: 'source', length: 30);
            $table->string(column: 'external_id', length: 64);
            $table->string(column: 'title', length: 255);
            $table->string(column: 'currency', length: 10);
            $table->string(column: 'impact', length: 10)->default('high');
            $table->dateTime(column: 'scheduled_at');

            $table->string(column: 'actual', length: 64)->nullable();
            $table->string(column: 'forecast', length: 64)->nullable();
            $table->string(column: 'previous', length: 64)->nullable();
            $table->string(column: 'unit', length: 30)->nullable();
            $table->json(column: 'raw')->nullable();

            $table->timestamps();

            $table->unique(columns: ['source', 'external_id']);
            $table->index(columns: 'scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('economic_events');
    }
};
