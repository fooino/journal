<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emotions', function (Blueprint $table): void {
            $table->id();

            $table->string(column: 'name', length: 60)->unique();
            $table->string(column: 'emoji', length: 32)->nullable();
            $table->string(column: 'color', length: 7)->nullable();
            $table->boolean(column: 'is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emotions');
    }
};
