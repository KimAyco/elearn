<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_clearances', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('student_user_id')->comment('User with student role');
            $table->unsignedBigInteger('clearance_requirement_id');
            $table->unsignedBigInteger('semester_id')->nullable()->comment('Optional: clearance for specific semester');
            $table->enum('status', ['pending', 'cleared', 'conditional', 'denied'])->default('pending');
            $table->text('notes')->nullable()->comment('Staff notes about this clearance item');
            $table->unsignedBigInteger('cleared_by_user_id')->nullable()->comment('Staff who marked as cleared');
            $table->timestamp('cleared_at')->nullable();
            $table->json('metadata')->nullable()->comment('Additional data like payment_id, document_id, etc.');
            $table->timestamps();

            $table->index(['school_id', 'student_user_id', 'status']);
            $table->index(['school_id', 'clearance_requirement_id']);
            $table->index(['student_user_id', 'semester_id']);
            $table->unique(['student_user_id', 'clearance_requirement_id', 'semester_id'], 'unique_student_requirement_semester');

            $table->foreign('clearance_requirement_id')
                ->references('id')
                ->on('clearance_requirements')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_clearances');
    }
};
