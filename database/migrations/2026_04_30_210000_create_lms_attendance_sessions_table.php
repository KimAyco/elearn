<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_group_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('opened_by_user_id');
            $table->unsignedBigInteger('meeting_id')->nullable();
            $table->unsignedInteger('duration_minutes');
            $table->dateTime('opened_at');
            $table->dateTime('effective_close_at');
            $table->dateTime('closed_at')->nullable();
            $table->enum('status', ['open', 'closed', 'auto_closed'])->default('open');
            $table->timestamps();

            $table->index(['school_id', 'class_group_id', 'subject_id'], 'lms_att_sess_scope_idx');
            $table->index(['school_id', 'class_group_id', 'subject_id', 'status'], 'lms_att_sess_scope_status_idx');

            $table->foreign('class_group_id')->references('id')->on('class_groups')->onDelete('cascade');
            $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
            $table->foreign('meeting_id')->references('id')->on('lms_classroom_meetings')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_attendance_sessions');
    }
};
