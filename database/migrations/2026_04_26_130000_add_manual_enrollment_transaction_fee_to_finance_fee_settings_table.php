<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_fee_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('finance_fee_settings', 'manual_enrollment_transaction_fee')) {
                $table->decimal('manual_enrollment_transaction_fee', 12, 2)->default(0)->after('price_per_course_unit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('finance_fee_settings', function (Blueprint $table): void {
            if (Schema::hasColumn('finance_fee_settings', 'manual_enrollment_transaction_fee')) {
                $table->dropColumn('manual_enrollment_transaction_fee');
            }
        });
    }
};
