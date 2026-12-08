<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profit_settlement_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fiscal_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profit_settlement_id')->constrained()->cascadeOnDelete();
            $table->string('party', 20);
            $table->foreignId('investor_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 18, 2);
            $table->string('reference', 100);
            $table->dateTime('paid_at');
            $table->string('source_account_name', 150);
            $table->string('source_account_number', 60);
            $table->string('destination_account_name', 150);
            $table->string('destination_account_number', 60);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['profit_settlement_id', 'party']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profit_settlement_payments');
    }
};
