<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropUnique(['school_id', 'code']);
        });

        Schema::table('subjects', function (Blueprint $table): void {
            $table->decimal('price_per_course_unit_override', 12, 4)->nullable()->after('units');
            $table->unique(['school_id', 'code', 'title']);
        });
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropUnique(['school_id', 'code', 'title']);
            $table->dropColumn('price_per_course_unit_override');
        });

        Schema::table('subjects', function (Blueprint $table): void {
            $table->unique(['school_id', 'code']);
        });
    }
};
