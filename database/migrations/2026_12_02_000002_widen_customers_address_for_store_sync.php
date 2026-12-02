<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Website billing addresses are free-form and often longer than 100
     * characters, so importing them into customers.address failed with
     * "Data too long for column 'address'".
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->text('address')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('address', 100)->nullable()->default('')->change();
        });
    }
};
