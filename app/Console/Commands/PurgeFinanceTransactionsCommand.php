<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeFinanceTransactionsCommand extends Command
{
    protected $signature = 'finance:purge-transactions {--force : Skip confirmation}';

    protected $description = 'Delete all rows in payments and cashier_payments, and reset all billing payment/clearance fields to unpaid / not cleared.';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This deletes every payment and cashier transaction and resets all billing balances. Continue?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            DB::transaction(function (): void {
                if (Schema::hasTable('payments')) {
                    DB::table('payments')->delete();
                }
                if (Schema::hasTable('cashier_payments')) {
                    DB::table('cashier_payments')->delete();
                }

                if (Schema::hasTable('billing')) {
                    $updates = [
                        'amount_paid' => 0,
                        'payment_status' => 'unpaid',
                        'verified_at' => null,
                        'verified_by_finance_user_id' => null,
                        'clearance_status' => 'not_cleared',
                        'cleared_at' => null,
                        'cleared_by_finance_user_id' => null,
                    ];
                    if (Schema::hasColumn('billing', 'approved_by_registrar_user_id')) {
                        $updates['approved_by_registrar_user_id'] = null;
                    }
                    if (Schema::hasColumn('billing', 'approved_at')) {
                        $updates['approved_at'] = null;
                    }
                    DB::table('billing')->update($updates);
                }

                if (Schema::hasTable('billing_queue_items')) {
                    DB::table('billing_queue_items')->delete();
                }
            });
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        $payCount = Schema::hasTable('payments') ? (int) DB::table('payments')->count() : 0;
        $cpCount = Schema::hasTable('cashier_payments') ? (int) DB::table('cashier_payments')->count() : 0;
        $this->info("Purge finished. payments={$payCount}, cashier_payments={$cpCount} (should be 0). Billing rows reset to unpaid / not cleared.");

        return self::SUCCESS;
    }
}
