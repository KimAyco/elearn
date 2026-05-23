<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('billing_rules')) {
            return;
        }

        DB::statement('ALTER TABLE billing_rules MODIFY semester_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('billing_rules')) {
            return;
        }

        if (DB::table('billing_rules')->whereNull('semester_id')->exists()) {
            throw new RuntimeException('Cannot revert: billing_rules contains null semester_id.');
        }

        DB::statement('ALTER TABLE billing_rules MODIFY semester_id BIGINT UNSIGNED NOT NULL');
    }
};
