<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            // Optional manual lot selection on a sale line. When empty, lots are consumed FIFO.
            $table->foreignId('purchase_invoice_item_id')->nullable()->after('invoice_id')
                ->constrained('invoice_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_invoice_item_id');
        });
    }
};
