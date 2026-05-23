<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'payment_method')) {
                $table->string('payment_method', 40)->nullable()->after('reference_no');
            }
            if (! Schema::hasColumn('payments', 'pay_from')) {
                $table->string('pay_from', 120)->nullable()->after('payment_method');
            }
            if (! Schema::hasColumn('payments', 'manual_receipt_path')) {
                $table->string('manual_receipt_path')->nullable()->after('pay_from');
            }
            if (! Schema::hasColumn('payments', 'force_cashier_review')) {
                $table->boolean('force_cashier_review')->default(false)->after('manual_receipt_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (Schema::hasColumn('payments', 'force_cashier_review')) {
                $table->dropColumn('force_cashier_review');
            }
            if (Schema::hasColumn('payments', 'manual_receipt_path')) {
                $table->dropColumn('manual_receipt_path');
            }
            if (Schema::hasColumn('payments', 'pay_from')) {
                $table->dropColumn('pay_from');
            }
            if (Schema::hasColumn('payments', 'payment_method')) {
                $table->dropColumn('payment_method');
            }
        });
    }
};
