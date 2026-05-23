<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subject_grade_workflow_settings', function (Blueprint $table): void {
            $table->string('dean_approval_mode', 32)
                ->default('one_dean')
                ->after('after_chain'); // one_dean | multiple_deans
        });

        Schema::create('grade_dean_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('grade_id')->constrained('grades')->onDelete('cascade');
            $table->foreignId('dean_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('decision', 16)->default('approved'); // approved | rejected
            $table->string('remarks', 255)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['grade_id', 'dean_user_id'], 'grade_dean_approvals_grade_dean_unique');
            $table->index(['school_id', 'grade_id'], 'grade_dean_approvals_school_grade_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_dean_approvals');

        Schema::table('subject_grade_workflow_settings', function (Blueprint $table): void {
            $table->dropColumn('dean_approval_mode');
        });
    }
};
