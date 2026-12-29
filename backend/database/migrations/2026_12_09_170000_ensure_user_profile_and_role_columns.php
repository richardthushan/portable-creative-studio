<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add only user columns missing from an existing database.
     */
    public function up(): void
    {
        $missing = array_values(array_filter(
            ['role', 'address', 'phone'],
            fn (string $column) => ! Schema::hasColumn('users', $column),
        ));

        if ($missing === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($missing): void {
            foreach ($missing as $column) {
                match ($column) {
                    'role' => $table->string('role')->default('user'),
                    'address' => $table->text('address')->nullable(),
                    'phone' => $table->string('phone', 40)->nullable(),
                };
            }
        });
    }

    /**
     * Keep customer data intact when rolling back this schema-reconciliation migration.
     */
    public function down(): void
    {
        // Intentionally additive and non-destructive.
    }
};
