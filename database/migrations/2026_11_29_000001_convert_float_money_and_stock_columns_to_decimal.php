<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money and stock quantities were created as FLOAT/DOUBLE columns, which store
 * binary approximations (599.99399999999997 instead of 599.99). They are converted
 * to the same DECIMAL precision the rest of the books already use.
 */
return new class extends Migration
{
    /**
     * Column name => [precision, scale, nullable, default]
     *
     * @var array<string, array<string, array{0: int, 1: int, 2: bool, 3: int|float|null}>>
     */
    private function columns(): array
    {
        return [
            'cheques' => [
                'amount' => [18, 2, false, null],
            ],
            'transactions2' => [
                'addition' => [18, 2, false, 0],
                'subtraction' => [18, 2, false, 0],
                'tax' => [18, 2, false, 0],
                'payable_amount' => [18, 2, false, 0],
                'cash_payment' => [18, 2, false, 0],
            ],
            'products' => [
                'quantity' => [18, 2, false, 0],
                'quantity_warning' => [18, 2, true, null],
                'website_stock' => [18, 2, true, null],
            ],
        ];
    }

    public function up(): void
    {
        $this->convertToDecimal();
    }

    public function down(): void
    {
        foreach ($this->columns() as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($columns, $tableName): void {
                foreach ($columns as $column => [, , $nullable]) {
                    if (! Schema::hasColumn($tableName, $column)) {
                        continue;
                    }

                    $definition = $table->float($column);

                    if ($nullable) {
                        $definition->nullable();
                    }

                    $definition->change();
                }
            });
        }
    }

    private function convertToDecimal(): void
    {
        foreach ($this->columns() as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($columns, $tableName): void {
                foreach ($columns as $column => [$precision, $scale, $nullable, $default]) {
                    if (! Schema::hasColumn($tableName, $column)) {
                        continue;
                    }

                    $definition = $table->decimal($column, $precision, $scale);

                    if ($nullable) {
                        $definition->nullable();
                    } elseif ($default !== null) {
                        $definition->default($default);
                    }

                    $definition->change();
                }
            });
        }
    }
};
