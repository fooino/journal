<?php

use App\Enums\SymbolType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'symbols', callback: function (Blueprint $table): void {

            $table->id();

            $table->string(column: 'name', length: 40)->unique();
            $table->string(column: 'icon', length: 40)->nullable();
            $table->string(column: 'display_name', length: 80)->nullable();
            $table->enum(column: 'type', allowed: SymbolType::cases())->default(SymbolType::Other->value);

            $table->string(column: 'base_currency', length: 10);
            $table->string(column: 'quote_currency', length: 10);

            $table->amount(column: 'contract_size');
            $table->amount(column: 'point_size');

            $table->string(column: 'logo_path', length: 255)->nullable();
            $table->boolean(column: 'is_active')->default(value: true);

            $table->unsignedBigInteger(column: 'priority')->default(value: 0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: 'priority');
            $table->index(columns: ['is_active', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('symbols');
    }
};
