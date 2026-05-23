<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrar_document_types', function (Blueprint $table): void {
            $table->boolean('used_for_enrollment')->default(false)->after('is_active');
            $table->enum('applicant_type', ['all', 'new_applicant', 'transferee'])->default('all')->after('used_for_enrollment');
        });
    }

    public function down(): void
    {
        Schema::table('registrar_document_types', function (Blueprint $table): void {
            $table->dropColumn(['used_for_enrollment', 'applicant_type']);
        });
    }
};
