<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // A purchase invoice can be funded by an investor's capital deposit, so every
            // sold lot of that purchase can be traced back to the investor who paid for it.
            $table->foreignId('investor_id')->nullable()->after('customer_id')
                ->constrained('investors')->nullOnDelete();
            $table->foreignId('investor_capital_transaction_id')->nullable()->after('investor_id')
                ->constrained('investor_capital_transactions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('investor_capital_transaction_id');
            $table->dropConstrainedForeignId('investor_id');
        });
    }
};
