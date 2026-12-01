<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('invoice_id')->nullable()->after('synced_at');
            $table->timestamp('invoiced_at')->nullable()->after('invoice_id');

            $table->foreign('invoice_id')->references('id')->on('invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('website_orders', function (Blueprint $table): void {
            $table->dropForeign(['invoice_id']);
            $table->dropColumn(['invoice_id', 'invoiced_at']);
        });
    }
};