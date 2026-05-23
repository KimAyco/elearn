<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clearance_requirements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('code', 50)->comment('e.g., tuition_payment, library_clearance, laboratory_fee');
            $table->string('name', 255)->comment('Human-readable name');
            $table->text('description')->nullable();
            $table->enum('requirement_type', ['payment', 'document', 'approval', 'confirmation'])->default('approval');
            $table->string('responsible_office', 100)->nullable()->comment('e.g., Cashier, Library, Registrar');
            $table->boolean('blocks_exam')->default(false)->comment('If true, student cannot take exams without this');
            $table->boolean('blocks_laboratory')->default(false)->comment('If true, student cannot enter labs without this');
            $table->boolean('blocks_enrollment')->default(false)->comment('If true, student cannot enroll next term without this');
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
            $table->unique(['school_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clearance_requirements');
    }
};
