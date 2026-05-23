<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_attendance_entries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('attendance_session_id');
            $table->unsignedBigInteger('student_user_id');
            $table->dateTime('marked_at');
            $table->enum('source', ['student_button', 'teacher_override'])->default('student_button');
            $table->timestamps();

            $table->unique(['attendance_session_id', 'student_user_id'], 'lms_att_entries_unique_student');
            $table->index(['student_user_id', 'marked_at'], 'lms_att_entries_student_marked_idx');

            $table->foreign('attendance_session_id')
                ->references('id')
                ->on('lms_attendance_sessions')
                ->onDelete('cascade');
            $table->foreign('student_user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_attendance_entries');
    }
};
