<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('billing_rules', 'applicant_type_scope')) {
            Schema::table('billing_rules', function (Blueprint $table): void {
                $table->enum('applicant_type_scope', ['all', 'regular', 'transferee'])
                    ->default('all')
                    ->after('billing_category_id');
                $table->index(
                    ['school_id', 'semester_id', 'status', 'applicant_type_scope'],
                    'billing_rules_applicant_scope_idx'
                );
            });
        }

        DB::table('billing_rules')
            ->whereNull('applicant_type_scope')
            ->update(['applicant_type_scope' => 'all']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('billing_rules', 'applicant_type_scope')) {
            Schema::table('billing_rules', function (Blueprint $table): void {
                $table->dropIndex('billing_rules_applicant_scope_idx');
                $table->dropColumn('applicant_type_scope');
            });
        }
    }
};
