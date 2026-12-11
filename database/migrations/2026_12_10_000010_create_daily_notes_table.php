<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_notes', function (Blueprint $table): void {
            $table->id();

            $table->date(column: 'note_date')->unique();
            $table->text(column: 'pre_session_notes')->nullable();
            $table->text(column: 'post_session_notes')->nullable();
            $table->text(column: 'market_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_notes');
    }
};
