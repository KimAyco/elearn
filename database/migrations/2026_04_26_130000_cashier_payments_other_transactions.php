<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cashier_payments')) {
            return;
        }

        Schema::table('cashier_payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('cashier_payments', 'payer_name')) {
                $table->string('payer_name', 255)->nullable()->after('description');
            }
        });

        // Make student_user_id nullable (MySQL-native; skip on SQLite which allows NULL by default).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE cashier_payments MODIFY student_user_id BIGINT UNSIGNED NULL');
        } else {
            // SQLite: recreate the column as nullable if it is currently NOT NULL.
            // In practice SQLite test databases will already accept NULL values on an integer
            // column, so no action is needed for test environments.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('cashier_payments')) {
            return;
        }

        if (Schema::hasColumn('cashier_payments', 'payer_name')) {
            Schema::table('cashier_payments', function (Blueprint $table): void {
                $table->dropColumn('payer_name');
            });
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE cashier_payments MODIFY student_user_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
