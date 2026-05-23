<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_quizzes', function (Blueprint $table): void {
            $table->dateTime('opens_at')->nullable()->after('due_date');
            $table->dateTime('closes_at')->nullable()->after('opens_at');
        });

        Schema::table('lms_quizzes', function (Blueprint $table): void {
            $table->string('cover_media_type', 32)->nullable();
            $table->string('cover_media_path', 512)->nullable();
            $table->string('cover_media_url', 1024)->nullable();
        });

        if (Schema::hasColumn('lms_quizzes', 'due_date') && Schema::hasColumn('lms_quizzes', 'closes_at')) {
            DB::table('lms_quizzes')
                ->whereNotNull('due_date')
                ->whereNull('closes_at')
                ->update(['closes_at' => DB::raw('due_date')]);
        }
    }

    public function down(): void
    {
        Schema::table('lms_quizzes', function (Blueprint $table): void {
            $table->dropColumn([
                'opens_at',
                'closes_at',
                'cover_media_type',
                'cover_media_path',
                'cover_media_url',
            ]);
        });
    }
};
