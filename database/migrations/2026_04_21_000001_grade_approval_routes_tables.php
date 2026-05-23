<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_grade_workflow_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->string('mode', 32)->default('standard'); // standard | custom_chain
            $table->string('after_chain', 32)->default('require_dean'); // require_dean | skip_dean_to_registrar
            $table->timestamps();

            $table->unique(['school_id', 'subject_id']);
        });

        Schema::create('subject_grade_approval_chain_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('teacher_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('step_order');
            $table->foreignId('approver_user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            // MySQL max identifier length is 64; Laravel's default name for this index is too long.
            $table->index(['school_id', 'subject_id', 'teacher_user_id', 'step_order'], 'sgacs_sch_subj_tchr_step');
        });

        Schema::table('grades', function (Blueprint $table) {
            if (! Schema::hasColumn('grades', 'midterm_grade')) {
                $table->decimal('midterm_grade', 8, 2)->nullable()->after('grade_value');
            }
            if (! Schema::hasColumn('grades', 'finals_grade')) {
                $table->decimal('finals_grade', 8, 2)->nullable()->after('midterm_grade');
            }
            if (! Schema::hasColumn('grades', 'current_chain_step')) {
                $table->unsignedSmallInteger('current_chain_step')->nullable()->after('status');
            }
            if (! Schema::hasColumn('grades', 'pending_approver_user_id')) {
                $table->foreignId('pending_approver_user_id')->nullable()->after('current_chain_step')->constrained('users')->nullOnDelete();
            }
        });

        $this->extendGradeStatusEnum();
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            if (Schema::hasColumn('grades', 'pending_approver_user_id')) {
                $table->dropForeign(['pending_approver_user_id']);
                $table->dropColumn('pending_approver_user_id');
            }
            if (Schema::hasColumn('grades', 'current_chain_step')) {
                $table->dropColumn('current_chain_step');
            }
        });

        Schema::dropIfExists('subject_grade_approval_chain_steps');
        Schema::dropIfExists('subject_grade_workflow_settings');
    }

    private function extendGradeStatusEnum(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $cases = [
            'draft',
            'submitted',
            'dean_approved',
            'dean_rejected',
            'registrar_finalized',
            'released',
            'pending_custom_approval',
            'chain_rejected',
        ];

        $enumList = implode("','", $cases);
        DB::statement("ALTER TABLE grades MODIFY COLUMN status ENUM('{$enumList}') NOT NULL DEFAULT 'draft'");
    }
};
