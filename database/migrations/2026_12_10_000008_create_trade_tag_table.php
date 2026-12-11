<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Tag;
use App\Models\Trade;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_tag', function (Blueprint $table): void {
            $table->foreignIdFor(model: Trade::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->foreignIdFor(model: Tag::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();

            $table->timestamps();

            $table->primary(columns: ['trade_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_tag');
    }
};
