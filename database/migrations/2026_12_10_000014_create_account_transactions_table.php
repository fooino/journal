<?php

declare(strict_types=1);

use App\Enums\AccountTransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Account;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_transactions', function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(model: Account::class)->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $table->enum(column: 'type', allowed: AccountTransactionType::cases());
            $table->amount(column: 'amount');
            $table->dateTime(column: 'occurred_at');
            $table->text(column: 'note')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: ['account_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_transactions');
    }
};
