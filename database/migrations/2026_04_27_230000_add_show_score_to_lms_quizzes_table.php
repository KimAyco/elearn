<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_quizzes', function (Blueprint $table): void {
            $table->boolean('show_score_to_students')
                ->default(true)
                ->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('lms_quizzes', function (Blueprint $table): void {
            $table->dropColumn('show_score_to_students');
        });
    }
};
