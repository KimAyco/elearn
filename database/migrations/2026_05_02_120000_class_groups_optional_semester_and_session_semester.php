<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('class_groups')) {
            return;
        }

        Schema::table('class_sessions', function (Blueprint $table): void {
            if (! Schema::hasColumn('class_sessions', 'semester_id')) {
                $table->foreignId('semester_id')->nullable()->after('school_id')->constrained('semesters')->restrictOnDelete();
                $table->index(['school_id', 'semester_id'], 'class_sessions_school_semester_idx');
            }
        });

        if (Schema::hasTable('class_sessions') && Schema::hasColumn('class_sessions', 'semester_id')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement(
                    'UPDATE class_sessions cs INNER JOIN class_groups cg ON cg.id = cs.class_group_id '
                    .'SET cs.semester_id = cg.semester_id WHERE cs.semester_id IS NULL AND cg.semester_id IS NOT NULL'
                );
            }
        }

        if (Schema::hasTable('class_groups')
            && Schema::hasColumn('class_groups', 'semester_id')
            && Schema::hasColumn('class_groups', 'program_id')
            && Schema::hasColumn('class_groups', 'year_level')
            && Schema::hasColumn('class_groups', 'name')) {
            try {
                Schema::table('class_groups', function (Blueprint $table): void {
                    $table->dropUnique('class_groups_unique');
                });
            } catch (\Throwable) {
            }
        }

        try {
            Schema::table('class_groups', function (Blueprint $table): void {
                $table->dropForeign(['semester_id']);
            });
        } catch (\Throwable) {
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE class_groups MODIFY semester_id BIGINT UNSIGNED NULL');
        }

        Schema::table('class_groups', function (Blueprint $table): void {
            if (Schema::hasColumn('class_groups', 'semester_id')) {
                $table->foreign('semester_id')->references('id')->on('semesters')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('class_sessions') && Schema::hasColumn('class_sessions', 'semester_id')) {
            try {
                Schema::table('class_sessions', function (Blueprint $table): void {
                    $table->dropForeign(['semester_id']);
                    $table->dropIndex('class_sessions_school_semester_idx');
                    $table->dropColumn('semester_id');
                });
            } catch (\Throwable) {
            }
        }

        // class_groups.semester_id nullability / dropped unique are intentionally not fully reversed here.
    }
};
