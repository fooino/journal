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
        Schema::create('economic_events', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 30);
            $table->string('external_id', 64);
            $table->string('title', 255);
            $table->string('currency', 10);
            $table->string('impact', 10)->default('high');
            $table->dateTime('scheduled_at');
            $table->string('actual', 64)->nullable();
            $table->string('forecast', 64)->nullable();
            $table->string('previous', 64)->nullable();
            $table->string('unit', 30)->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index('scheduled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('economic_events');
    }
};
