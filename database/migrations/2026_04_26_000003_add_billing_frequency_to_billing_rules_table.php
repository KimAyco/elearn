<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_rules', function (Blueprint $table): void {
            if (! Schema::hasColumn('billing_rules', 'billing_frequency')) {
                $table->enum('billing_frequency', ['once', 'yearly'])
                    ->default('yearly')
                    ->after('applicant_type_scope');
                $table->index(
                    ['school_id', 'semester_id', 'status', 'billing_frequency'],
                    'billing_rules_frequency_idx'
                );
            }
        });
    }

    public function down(): void
    {
        Schema::table('billing_rules', function (Blueprint $table): void {
            if (Schema::hasColumn('billing_rules', 'billing_frequency')) {
                $table->dropIndex('billing_rules_frequency_idx');
                $table->dropColumn('billing_frequency');
            }
        });
    }
};
