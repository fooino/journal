<?php

declare(strict_types=1);

use App\Enums\SymbolType;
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
        Schema::create('symbols', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('priority')->default(0);
            $table->string('name', 40)->unique();
            $table->string('display_name', 80)->nullable();
            $table->string('type', 20)->default(SymbolType::Other->value);
            $table->string('base_currency', 10);
            $table->string('quote_currency', 10);
            $table->decimal('contract_size', 40, 10)->default(1);
            $table->decimal('point_size', 40, 10)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('priority');
            $table->index(['is_active', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('symbols');
    }
};
