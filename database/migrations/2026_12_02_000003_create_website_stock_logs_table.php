<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_stock_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('invoice_number', 30)->nullable();
            $table->string('invoice_type', 30)->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 200);
            $table->unsignedBigInteger('website_id')->nullable()->index();
            $table->decimal('quantity', 15, 2)->default(0);
            $table->decimal('stock_before', 15, 2)->nullable();
            $table->decimal('stock_after', 15, 2)->nullable();
            $table->string('status', 20)->default('applied')->index();
            $table->text('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_stock_logs');
    }
};
