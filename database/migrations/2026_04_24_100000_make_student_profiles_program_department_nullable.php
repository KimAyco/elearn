<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('student_profiles')) {
            return;
        }

        // Database may only have KEY names like student_profiles_program_id_foreign (indexes),
        // not actual FOREIGN KEY constraints — altering columns to NULL still works.
        DB::statement('ALTER TABLE student_profiles MODIFY program_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE student_profiles MODIFY department_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('student_profiles')) {
            return;
        }

        if (DB::table('student_profiles')->whereNull('program_id')->orWhereNull('department_id')->exists()) {
            throw new RuntimeException('Cannot revert: student_profiles contains null program_id or department_id.');
        }

        DB::statement('ALTER TABLE student_profiles MODIFY program_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE student_profiles MODIFY department_id BIGINT UNSIGNED NOT NULL');
    }
};
