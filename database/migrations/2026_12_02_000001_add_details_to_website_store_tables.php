<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_orders', function (Blueprint $table) {
            $table->text('billing_address')->nullable()->after('billing_city');
            $table->text('shipping_address')->nullable()->after('billing_address');
            $table->string('shipping_name', 150)->nullable()->after('shipping_address');
        });

        Schema::table('website_customers', function (Blueprint $table) {
            $table->text('address')->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('website_orders', function (Blueprint $table) {
            $table->dropColumn(['billing_address', 'shipping_address', 'shipping_name']);
        });

        Schema::table('website_customers', function (Blueprint $table) {
            $table->dropColumn('address');
        });
    }
};