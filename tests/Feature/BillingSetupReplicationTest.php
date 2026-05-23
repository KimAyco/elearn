<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\BillingCategory;
use App\Models\BillingGroup;
use App\Models\BillingGroupItem;
use App\Models\BillingRule;
use App\Models\School;
use App\Models\SchoolBillingTemplate;
use App\Models\Semester;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BillingSetupReplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingSetupReplicationTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private AcademicYear $academicYear;
    private Semester $sem1;
    private Semester $sem2;
    private AcademicYear $academicYear2;
    private Semester $sem3;
    private BillingCategory $category;
    private BillingSetupReplicationService $service;
    private int $financeUserId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::query()->create([
            'school_code'          => 'BILL-TEST',
            'name'                 => 'Billing Test University',
            'short_description'    => 'test',
            'status'               => 'active',
            'subscription_state'   => 'active',
        ]);

        $this->academicYear = AcademicYear::query()->create([
            'school_id'  => $this->school->id,
            'name'       => '2025-2026',
            'start_date' => '2025-06-01',
            'end_date'   => '2026-05-31',
            'status'     => 'active',
        ]);

        $this->sem1 = Semester::query()->create([
            'school_id'        => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'term_code'        => '1ST',
            'name'             => '1st Semester 2025-2026',
            'start_date'       => '2025-06-01',
            'end_date'         => '2025-10-31',
            'status'           => 'in_progress',
        ]);

        $this->sem2 = Semester::query()->create([
            'school_id'        => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'term_code'        => '2ND',
            'name'             => '2nd Semester 2025-2026',
            'start_date'       => '2025-11-01',
            'end_date'         => '2026-03-31',
            'status'           => 'planned',
        ]);

        $this->academicYear2 = AcademicYear::query()->create([
            'school_id'  => $this->school->id,
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-05-31',
            'status'     => 'planned',
        ]);

        $this->sem3 = Semester::query()->create([
            'school_id'        => $this->school->id,
            'academic_year_id' => $this->academicYear2->id,
            'term_code'        => '1ST',
            'name'             => '1st Semester 2026-2027',
            'start_date'       => '2026-06-01',
            'end_date'         => '2026-10-31',
            'status'           => 'planned',
        ]);

        $this->category = BillingCategory::query()->create([
            'school_id' => $this->school->id,
            'name'      => 'Miscellaneous',
            'status'    => 'active',
        ]);

        $financeUser = User::query()->create([
            'full_name'     => 'Finance Staff',
            'email'         => 'finance@billing.test',
            'password_hash' => bcrypt('password'),
            'status'        => 'active',
        ]);
        $this->financeUserId = (int) $financeUser->id;

        $this->service = new BillingSetupReplicationService(
            new AuditLogService,
        );
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Helper: create a billing group with rules attached
    // ──────────────────────────────────────────────────────────────────────────

    private function makeGroupWithRules(
        int $semesterId,
        string $name,
        string $frequency,
        array $descriptions,
    ): BillingGroup {
        $group = BillingGroup::query()->create([
            'school_id'            => $this->school->id,
            'semester_id'          => $semesterId,
            'name'                 => $name,
            'scope_type'           => 'all',
            'applicant_type_scope' => 'all',
            'billing_frequency'    => $frequency,
            'status'               => 'active',
        ]);

        foreach ($descriptions as $i => $desc) {
            $rule = BillingRule::query()->create([
                'school_id'                  => $this->school->id,
                'semester_id'                => $semesterId ?: null,
                'charge_type'                => 'misc_fee',
                'billing_category_id'        => $this->category->id,
                'applicant_type_scope'       => 'all',
                'billing_frequency'          => $frequency,
                'description'                => $desc,
                'amount'                     => 100 * ($i + 1),
                'is_required'                => true,
                'status'                     => 'active',
                'created_by_finance_user_id' => $this->financeUserId,
            ]);

            BillingGroupItem::query()->create([
                'billing_group_id' => $group->id,
                'billing_rule_id'  => $rule->id,
                'sort_order'       => $i,
            ]);
        }

        return $group->load('items');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Test 1: copy same-AY yearly group reuses billing_rule_id on target term
    // ──────────────────────────────────────────────────────────────────────────

    public function test_copy_same_academic_year_yearly_group_reuses_rule_ids(): void
    {
        $group = $this->makeGroupWithRules(
            semesterId: (int) $this->sem1->id,
            name: 'All-student yearly fees',
            frequency: 'yearly',
            descriptions: ['Library fee', 'Computer lab fee'],
        );

        $originalRuleIds = BillingGroupItem::query()
            ->where('billing_group_id', $group->id)
            ->pluck('billing_rule_id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $created = $this->service->copySemesterToSemester(
            schoolId: (int) $this->school->id,
            fromSemesterId: (int) $this->sem1->id,
            toSemesterId: (int) $this->sem2->id,
            actorUserId: $this->financeUserId,
        );

        $this->assertSame(1, $created);

        $newGroup = BillingGroup::query()
            ->where('school_id', $this->school->id)
            ->where('semester_id', $this->sem2->id)
            ->first();

        $this->assertNotNull($newGroup, 'No group created in target semester.');

        $newRuleIds = BillingGroupItem::query()
            ->where('billing_group_id', $newGroup->id)
            ->pluck('billing_rule_id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        // For yearly groups in the SAME academic year the rule ids must be identical (no clone).
        $this->assertSame($originalRuleIds, $newRuleIds, 'Yearly rules should be reused within the same academic year.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Test 2: copy to a different academic year clones all rules
    // ──────────────────────────────────────────────────────────────────────────

    public function test_copy_different_academic_year_clones_all_rules(): void
    {
        $group = $this->makeGroupWithRules(
            semesterId: (int) $this->sem1->id,
            name: 'All-student yearly fees',
            frequency: 'yearly',
            descriptions: ['Library fee'],
        );

        $originalRuleId = (int) BillingGroupItem::query()
            ->where('billing_group_id', $group->id)
            ->value('billing_rule_id');

        $this->service->copySemesterToSemester(
            schoolId: (int) $this->school->id,
            fromSemesterId: (int) $this->sem1->id,
            toSemesterId: (int) $this->sem3->id,  // different AY
            actorUserId: $this->financeUserId,
        );

        $newGroup = BillingGroup::query()
            ->where('school_id', $this->school->id)
            ->where('semester_id', $this->sem3->id)
            ->first();

        $newRuleId = (int) BillingGroupItem::query()
            ->where('billing_group_id', $newGroup->id)
            ->value('billing_rule_id');

        $this->assertNotSame($originalRuleId, $newRuleId, 'Rules should be cloned (new IDs) across academic years.');

        // The cloned rule should have the same description.
        $newRule = BillingRule::query()->findOrFail($newRuleId);
        $this->assertSame('Library fee', $newRule->description);
        $this->assertSame((int) $this->sem3->id, (int) $newRule->semester_id);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Test 3: apply named template creates expected group and rule counts
    // ──────────────────────────────────────────────────────────────────────────

    public function test_apply_named_template_creates_expected_groups_and_rules(): void
    {
        // Build a semester with two groups.
        $this->makeGroupWithRules((int) $this->sem1->id, 'Group A', 'yearly', ['Fee A1', 'Fee A2']);
        $this->makeGroupWithRules((int) $this->sem1->id, 'Group B', 'once', ['Fee B1']);

        // Snapshot it.
        $template = $this->service->snapshotSemesterToTemplate(
            schoolId: (int) $this->school->id,
            semesterId: (int) $this->sem1->id,
            templateName: 'My Template',
            description: null,
            actorUserId: $this->financeUserId,
        );

        $this->assertDatabaseHas('school_billing_templates', ['name' => 'My Template']);
        $this->assertSame(2, $template->groups()->count());
        $this->assertSame(3, $template->groups()->with('lines')->get()->sum(fn ($g) => $g->lines->count()));

        // Apply to sem3.
        $created = $this->service->applyNamedTemplateToSemester(
            schoolId: (int) $this->school->id,
            templateId: (int) $template->id,
            toSemesterId: (int) $this->sem3->id,
            actorUserId: $this->financeUserId,
        );

        $this->assertSame(2, $created);

        // Two groups should exist under sem3.
        $sem3Groups = BillingGroup::query()
            ->where('school_id', $this->school->id)
            ->where('semester_id', $this->sem3->id)
            ->get();

        $this->assertCount(2, $sem3Groups);

        // Total billing rules for sem3 = 3 new ones (all cloned).
        $sem3GroupIds = $sem3Groups->pluck('id')->all();
        $sem3RuleCount = BillingGroupItem::query()
            ->whereIn('billing_group_id', $sem3GroupIds)
            ->count();

        $this->assertSame(3, $sem3RuleCount);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Test 4: billing group query scoping — groups for semester A do not appear
    //         in a semester B context, and billingPage's group filter behaves correctly.
    // ──────────────────────────────────────────────────────────────────────────

    public function test_billing_groups_are_scoped_to_their_semester(): void
    {
        // Groups for two different semesters.
        $this->makeGroupWithRules((int) $this->sem1->id, 'Sem1 group', 'yearly', ['Sem1 fee']);
        $this->makeGroupWithRules((int) $this->sem2->id, 'Sem2 group', 'yearly', ['Sem2 fee']);

        // Legacy null-semester group (created without semester).
        BillingGroup::query()->create([
            'school_id'            => $this->school->id,
            'semester_id'          => null,
            'name'                 => 'Legacy group',
            'scope_type'           => 'all',
            'applicant_type_scope' => 'all',
            'billing_frequency'    => 'yearly',
            'status'               => 'active',
        ]);

        // Simulate billingPage filter: groups for sem1 include sem1-scoped + null-semester (legacy).
        $sem1Groups = BillingGroup::query()
            ->where('school_id', $this->school->id)
            ->where(function ($q): void {
                $q->where('semester_id', $this->sem1->id)
                  ->orWhereNull('semester_id');
            })
            ->get();

        $sem1Names = $sem1Groups->pluck('name')->all();

        $this->assertContains('Sem1 group', $sem1Names, 'Sem1-scoped group should appear in sem1 context.');
        $this->assertContains('Legacy group', $sem1Names, 'Legacy null-semester group should appear in any semester context.');
        $this->assertNotContains('Sem2 group', $sem1Names, 'Sem2 group should not appear in sem1 context.');

        // Same for sem2.
        $sem2Groups = BillingGroup::query()
            ->where('school_id', $this->school->id)
            ->where(function ($q): void {
                $q->where('semester_id', $this->sem2->id)
                  ->orWhereNull('semester_id');
            })
            ->get();

        $sem2Names = $sem2Groups->pluck('name')->all();

        $this->assertContains('Sem2 group', $sem2Names);
        $this->assertContains('Legacy group', $sem2Names);
        $this->assertNotContains('Sem1 group', $sem2Names, 'Sem1 group should not appear in sem2 context.');
    }
}
