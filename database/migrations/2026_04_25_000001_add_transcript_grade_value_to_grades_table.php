<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table): void {
            if (! Schema::hasColumn('grades', 'transcript_grade_value')) {
                $table->string('transcript_grade_value', 32)->nullable()->after('grade_value');
            }
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table): void {
            if (Schema::hasColumn('grades', 'transcript_grade_value')) {
                $table->dropColumn('transcript_grade_value');
            }
        });
    }
};
