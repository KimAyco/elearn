<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_groups', function (Blueprint $table): void {
            if (! Schema::hasColumn('billing_groups', 'semester_id')) {
                $table->foreignId('semester_id')
                    ->nullable()
                    ->after('school_id')
                    ->constrained('semesters')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('billing_groups', 'scope_type')) {
                $table->string('scope_type', 20)->default('all')->after('year_level');
            }
            if (! Schema::hasColumn('billing_groups', 'applicant_type_scope')) {
                $table->string('applicant_type_scope', 20)->default('all')->after('scope_type');
            }
            if (! Schema::hasColumn('billing_groups', 'billing_frequency')) {
                $table->string('billing_frequency', 20)->default('yearly')->after('applicant_type_scope');
            }
        });

        Schema::table('billing_groups', function (Blueprint $table): void {
            if (Schema::hasColumn('billing_groups', 'semester_id')) {
                $table->index(['school_id', 'semester_id', 'status'], 'billing_groups_school_semester_status_idx');
            }
        });

        if (Schema::hasColumn('billing_groups', 'scope_type')) {
            DB::table('billing_groups')
                ->whereNotNull('program_id')
                ->update(['scope_type' => 'program']);
        }
    }

    public function down(): void
    {
        Schema::table('billing_groups', function (Blueprint $table): void {
            if (Schema::hasColumn('billing_groups', 'semester_id')) {
                $table->dropIndex('billing_groups_school_semester_status_idx');
            }
        });

        Schema::table('billing_groups', function (Blueprint $table): void {
            if (Schema::hasColumn('billing_groups', 'semester_id')) {
                $table->dropConstrainedForeignId('semester_id');
            }
            foreach (['billing_frequency', 'applicant_type_scope', 'scope_type'] as $col) {
                if (Schema::hasColumn('billing_groups', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
