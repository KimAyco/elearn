<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('student_profiles', 'transferee_manual_enrollment_completed_at')) {
                $table->timestamp('transferee_manual_enrollment_completed_at')->nullable()->after('year_level');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('student_profiles', 'transferee_manual_enrollment_completed_at')) {
                $table->dropColumn('transferee_manual_enrollment_completed_at');
            }
        });
    }
};
