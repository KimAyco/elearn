<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('student_profiles', 'transferee_manual_enrollment_completed_at')) {
                $table->timestamp('transferee_manual_enrollment_completed_at')->nullable()->after('year_level');
            }
        });

        if (! Schema::hasTable('billing_queue_items')) {
            Schema::create('billing_queue_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('student_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
                $table->string('source', 48)->default('transferee_credit_processing');
                $table->decimal('amount', 12, 2);
                $table->string('description', 255);
                $table->string('status', 24)->default('pending');
                $table->foreignId('billing_id')->nullable()->constrained('billing')->nullOnDelete();
                $table->foreignId('prepared_by_registrar_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['school_id', 'status'], 'billing_queue_school_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_queue_items');

        Schema::table('student_profiles', function (Blueprint $table): void {
            if (Schema::hasColumn('student_profiles', 'transferee_manual_enrollment_completed_at')) {
                $table->dropColumn('transferee_manual_enrollment_completed_at');
            }
        });
    }
};
