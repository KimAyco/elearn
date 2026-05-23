<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('programs') && ! Schema::hasColumn('programs', 'curriculum_year_count')) {
            Schema::table('programs', function (Blueprint $table): void {
                $table->unsignedTinyInteger('curriculum_year_count')
                    ->default(4)
                    ->after('degree_level');
            });
        }

        if (Schema::hasTable('program_prospectuses') && ! Schema::hasColumn('program_prospectuses', 'year_count')) {
            Schema::table('program_prospectuses', function (Blueprint $table): void {
                $table->unsignedTinyInteger('year_count')
                    ->default(4)
                    ->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('program_prospectuses') && Schema::hasColumn('program_prospectuses', 'year_count')) {
            Schema::table('program_prospectuses', function (Blueprint $table): void {
                $table->dropColumn('year_count');
            });
        }

        if (Schema::hasTable('programs') && Schema::hasColumn('programs', 'curriculum_year_count')) {
            Schema::table('programs', function (Blueprint $table): void {
                $table->dropColumn('curriculum_year_count');
            });
        }
    }
};
