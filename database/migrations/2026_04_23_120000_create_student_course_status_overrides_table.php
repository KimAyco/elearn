<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_course_status_overrides', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('student_user_id');
            $table->unsignedBigInteger('subject_id');
            $table->string('status', 24);
            $table->unsignedBigInteger('set_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'student_user_id', 'subject_id'], 'scso_unique_student_subject');
            $table->index(['school_id', 'student_user_id']);
            $table->index(['school_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_course_status_overrides');
    }
};
