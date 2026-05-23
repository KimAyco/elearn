<?php

namespace Tests\Feature;

use App\Models\CashierCatalogItem;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CashierOtherTransactionCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // This feature depends on MySQL enum/alter migrations; skip on SQLite to match existing suite behavior.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            $this->markTestSkipped('Cashier other-transaction billing flow requires MySQL (enum/modify migrations).');
        }
    }

    public function test_cashier_other_transaction_requires_catalog_item_and_creates_billing(): void
    {
        $this->seed(RbacSeeder::class);

        $school = School::query()->create([
            'school_code' => 'CASH-U',
            'name' => 'Cashier University',
            'short_description' => 'Cashier tests',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $cashier = User::query()->create([
            'full_name' => 'Finance Cashier',
            'email' => 'cashier@example.com',
            'password_hash' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $financeRoleId = (int) Role::query()->where('code', 'finance_staff')->value('id');
        UserRole::query()->create([
            'user_id' => $cashier->id,
            'school_id' => $school->id,
            'role_id' => $financeRoleId,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $item = CashierCatalogItem::query()->create([
            'school_id' => $school->id,
            'name' => 'Gym rental',
            'description' => 'Court A (per hour)',
            'amount' => 500.00,
            'status' => 'active',
            'sort_order' => 0,
            'created_by_user_id' => $cashier->id,
            'updated_by_user_id' => $cashier->id,
        ]);

        $this->withSession([
            'user_id' => (int) $cashier->id,
            'active_school_id' => (int) $school->id,
        ]);

        $resp = $this->post('/tenant/cashier/other-transactions', [
            'cashier_tab' => 'other',
            'catalog_item_id' => (int) $item->id,
            'payer_name' => 'External Payer',
            'payment_type' => 'cash',
            'reference_no' => 'OR-123',
        ]);

        $resp->assertStatus(302);

        $this->assertDatabaseHas('billing', [
            'school_id' => (int) $school->id,
            'student_user_id' => null,
            'charge_type' => 'other_transaction',
            'description' => 'Gym rental',
            'payment_status' => 'verified',
        ]);

        $billingId = (int) \DB::table('billing')
            ->where('school_id', (int) $school->id)
            ->whereNull('student_user_id')
            ->where('charge_type', 'other_transaction')
            ->orderByDesc('id')
            ->value('id');

        $this->assertDatabaseHas('cashier_payments', [
            'school_id' => (int) $school->id,
            'student_user_id' => null,
            'billing_id' => $billingId,
            'description' => 'Gym rental',
            'amount' => 500.00,
            'reference_no' => 'OR-123',
            'status' => 'completed',
        ]);
    }
}

