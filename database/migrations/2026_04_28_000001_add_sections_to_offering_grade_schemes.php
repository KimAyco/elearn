<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_offering_grade_scheme_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_scheme_id')->constrained('subject_offering_grade_schemes')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('label', 120);
            $table->decimal('weight_percent', 6, 2);
            $table->timestamps();

            $table->index(['grade_scheme_id', 'sort_order'], 'sogss_scheme_sort');
        });

        Schema::table('subject_offering_grade_scheme_items', function (Blueprint $table) {
            $table->foreignId('section_id')
                ->nullable()
                ->after('grade_scheme_id')
                ->constrained('subject_offering_grade_scheme_sections')
                ->cascadeOnDelete();
        });

        // Backfill: one section per existing scheme, all items attached.
        $schemeIds = DB::table('subject_offering_grade_schemes')->pluck('id');
        foreach ($schemeIds as $schemeId) {
            $schemeId = (int) $schemeId;
            $sid = DB::table('subject_offering_grade_scheme_sections')->insertGetId([
                'grade_scheme_id' => $schemeId,
                'sort_order' => 1,
                'label' => 'Grade components',
                'weight_percent' => '100.00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('subject_offering_grade_scheme_items')
                ->where('grade_scheme_id', $schemeId)
                ->update(['section_id' => $sid]);
        }
    }

    public function down(): void
    {
        Schema::table('subject_offering_grade_scheme_items', function (Blueprint $table) {
            $table->dropForeign(['section_id']);
            $table->dropColumn('section_id');
        });

        Schema::dropIfExists('subject_offering_grade_scheme_sections');
    }
};
