<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('finance_settings', 'manual_payment_channels')) {
                $table->json('manual_payment_channels')->nullable()->after('manual_payment_destination_instructions');
            }
        });
    }

    public function down(): void
    {
        Schema::table('finance_settings', function (Blueprint $table): void {
            if (Schema::hasColumn('finance_settings', 'manual_payment_channels')) {
                $table->dropColumn('manual_payment_channels');
            }
        });
    }
};

