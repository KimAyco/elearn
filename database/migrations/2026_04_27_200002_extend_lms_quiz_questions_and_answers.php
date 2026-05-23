<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_quiz_questions', function (Blueprint $table): void {
            $table->json('settings')->nullable()->after('question_text');
            $table->string('teacher_attachment_path', 512)->nullable()->after('settings');
            $table->string('media_type', 32)->nullable()->after('teacher_attachment_path');
            $table->string('media_path', 512)->nullable();
            $table->string('media_url', 1024)->nullable();
        });

        Schema::table('lms_quiz_answers', function (Blueprint $table): void {
            $table->json('response_payload')->nullable()->after('essay_answer');
            $table->string('student_attachment_path', 512)->nullable()->after('response_payload');
        });
    }

    public function down(): void
    {
        Schema::table('lms_quiz_questions', function (Blueprint $table): void {
            $table->dropColumn([
                'settings',
                'teacher_attachment_path',
                'media_type',
                'media_path',
                'media_url',
            ]);
        });

        Schema::table('lms_quiz_answers', function (Blueprint $table): void {
            $table->dropColumn(['response_payload', 'student_attachment_path']);
        });
    }
};
