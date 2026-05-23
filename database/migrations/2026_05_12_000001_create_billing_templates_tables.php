<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_billing_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('description', 500)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'name']);
        });

        Schema::create('school_billing_template_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('school_billing_templates')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('scope_type', 20)->default('all');
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('year_level', 40)->nullable();
            $table->string('applicant_type_scope', 20)->default('all');
            $table->string('billing_frequency', 20)->default('yearly');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['template_id', 'sort_order']);
        });

        Schema::create('school_billing_template_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_group_id')->constrained('school_billing_template_groups')->cascadeOnDelete();
            $table->string('charge_type', 40)->default('other');
            $table->foreignId('billing_category_id')->nullable()->constrained('billing_categories')->nullOnDelete();
            $table->string('description', 255);
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_required')->default(true);
            $table->string('status', 20)->default('active');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['template_group_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_billing_template_lines');
        Schema::dropIfExists('school_billing_template_groups');
        Schema::dropIfExists('school_billing_templates');
    }
};
