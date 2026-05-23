<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Other transactions are recorded as billings but may not be tied to a student or semester.
        // This migration is MySQL-focused; the project already skips some finance tests on SQLite.
        if (! Schema::hasTable('billing')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            // Allow null semester_id and student_user_id
            DB::statement('ALTER TABLE billing MODIFY semester_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE billing MODIFY student_user_id BIGINT UNSIGNED NULL');

            // Extend charge_type enum to include other_transaction (keep existing values).
            DB::statement("ALTER TABLE billing MODIFY charge_type ENUM('tuition','misc_fee','lab_fee','penalty','other','other_transaction') NOT NULL");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('billing')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            // Revert enum (drop other_transaction). Any rows using it must be migrated manually before rollback.
            DB::statement("ALTER TABLE billing MODIFY charge_type ENUM('tuition','misc_fee','lab_fee','penalty','other') NOT NULL");

            // Revert nullability (may fail if null rows exist)
            DB::statement('ALTER TABLE billing MODIFY student_user_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE billing MODIFY semester_id BIGINT UNSIGNED NOT NULL');
        }
    }
};

