<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_offering_grade_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('subject_offering_id')->constrained('subject_offerings')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'subject_offering_id'], 'sogsch_sch_off_uq');
        });

        Schema::create('subject_offering_grade_scheme_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_scheme_id')->constrained('subject_offering_grade_schemes')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('label', 120);
            $table->string('kind', 32)->default('custom'); // quiz, activity, exam, midterm, finals, custom
            $table->decimal('weight_percent', 6, 2);
            $table->foreignId('lms_quiz_id')->nullable()->constrained('lms_quizzes')->nullOnDelete();
            $table->timestamps();

            $table->index(['grade_scheme_id', 'sort_order'], 'sogsi_scheme_sort');
        });

        Schema::create('grade_scheme_item_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
            $table->foreignId('scheme_item_id')->constrained('subject_offering_grade_scheme_items')->cascadeOnDelete();
            $table->decimal('score', 10, 2)->nullable();
            $table->decimal('max_score', 10, 2)->nullable();
            $table->string('source', 16)->default('manual'); // manual, lms
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['grade_id', 'scheme_item_id'], 'gsis_gr_it_uq');
            $table->index(['grade_id'], 'gsis_grade_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_scheme_item_scores');
        Schema::dropIfExists('subject_offering_grade_scheme_items');
        Schema::dropIfExists('subject_offering_grade_schemes');
    }
};
