<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'official_receipt_no')) {
                $table->string('official_receipt_no', 32)->nullable()->after('reference_no');
                $table->index(['school_id', 'official_receipt_no'], 'payments_school_or_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (Schema::hasColumn('payments', 'official_receipt_no')) {
                $table->dropIndex('payments_school_or_idx');
                $table->dropColumn('official_receipt_no');
            }
        });
    }
};
