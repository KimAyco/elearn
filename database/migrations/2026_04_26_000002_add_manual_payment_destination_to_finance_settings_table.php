<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('finance_settings', 'manual_payment_destination_name')) {
                $table->string('manual_payment_destination_name', 120)->nullable()->after('auto_approve_payments');
            }
            if (! Schema::hasColumn('finance_settings', 'manual_payment_destination_account_name')) {
                $table->string('manual_payment_destination_account_name', 120)->nullable()->after('manual_payment_destination_name');
            }
            if (! Schema::hasColumn('finance_settings', 'manual_payment_destination_account_number')) {
                $table->string('manual_payment_destination_account_number', 120)->nullable()->after('manual_payment_destination_account_name');
            }
            if (! Schema::hasColumn('finance_settings', 'manual_payment_destination_instructions')) {
                $table->string('manual_payment_destination_instructions', 255)->nullable()->after('manual_payment_destination_account_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('finance_settings', function (Blueprint $table): void {
            $dropColumns = [];
            foreach ([
                'manual_payment_destination_name',
                'manual_payment_destination_account_name',
                'manual_payment_destination_account_number',
                'manual_payment_destination_instructions',
            ] as $column) {
                if (Schema::hasColumn('finance_settings', $column)) {
                    $dropColumns[] = $column;
                }
            }
            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
