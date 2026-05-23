<?php

namespace App\Services;

use App\Models\BillingGroup;
use App\Models\BillingGroupItem;
use App\Models\BillingRule;
use App\Models\SchoolBillingTemplate;
use App\Models\SchoolBillingTemplateGroup;
use App\Models\SchoolBillingTemplateLine;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;

/**
 * Handles all "copy billing setup" operations:
 *
 *  - copySemesterToSemester   – duplicate groups+rules from one term to another
 *  - snapshotSemesterToTemplate – save a semester's setup as a named reusable template
 *  - applyNamedTemplateToSemester – materialise a named template into a target semester
 *
 * Yearly fee rule-reuse:
 *   When the source and target semesters share the same academic_year_id, rules whose
 *   billing_frequency on the parent group is 'yearly' are NOT cloned; the target group
 *   item points at the original rule so the existing yearly-deduplication in
 *   BillingWorkflowService::shouldSkipYearlyBecauseAlreadyBilledInAcademicYear fires correctly.
 */
class BillingSetupReplicationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    // ──────────────────────────────────────────────────────────────────────────
    // Public API
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Duplicate all billing groups (and their rules) from $fromSemesterId into $toSemesterId.
     *
     * Returns the number of groups created.
     *
     * @param  bool  $replaceExisting  Delete existing non-legacy groups for $toSemesterId first.
     *                                 Refused if any existing groups already have student billing rows.
     */
    public function copySemesterToSemester(
        int $schoolId,
        int $fromSemesterId,
        int $toSemesterId,
        int $actorUserId,
        bool $replaceExisting = false,
    ): int {
        if ($fromSemesterId === $toSemesterId) {
            throw new \InvalidArgumentException('Source and target semesters must differ.');
        }

        $fromSem = Semester::query()->where('school_id', $schoolId)->whereKey($fromSemesterId)->firstOrFail();
        $toSem   = Semester::query()->where('school_id', $schoolId)->whereKey($toSemesterId)->firstOrFail();

        $sameAcademicYear = $fromSem->academic_year_id !== null
            && $fromSem->academic_year_id === $toSem->academic_year_id;

        $sourceGroups = BillingGroup::query()
            ->with(['items.billingRule'])
            ->where('school_id', $schoolId)
            ->where('semester_id', $fromSemesterId)
            ->orderBy('id')
            ->get();

        return DB::transaction(function () use (
            $schoolId, $fromSemesterId, $toSemesterId, $actorUserId, $replaceExisting, $sameAcademicYear, $sourceGroups
        ): int {
            if ($replaceExisting) {
                $this->deleteExistingTermGroups($schoolId, $toSemesterId);
            }

            $count = 0;
            foreach ($sourceGroups as $srcGroup) {
                $newGroup = BillingGroup::query()->create([
                    'school_id'            => $schoolId,
                    'semester_id'          => $toSemesterId,
                    'name'                 => $srcGroup->name,
                    'scope_type'           => $srcGroup->scope_type,
                    'program_id'           => $srcGroup->program_id,
                    'year_level'           => $srcGroup->year_level,
                    'applicant_type_scope' => $srcGroup->applicant_type_scope,
                    'billing_frequency'    => $srcGroup->billing_frequency,
                    'status'               => $srcGroup->status,
                    'created_by_user_id'   => $actorUserId,
                ]);

                $isYearlyGroup = (string) $srcGroup->billing_frequency === 'yearly';

                $sortOrder = 0;
                foreach ($srcGroup->items as $item) {
                    $rule = $item->billingRule;
                    if ($rule === null) {
                        continue;
                    }

                    // For yearly groups within the same academic year, reuse the rule id
                    // so the yearly-deduplication in BillingWorkflowService still works.
                    if ($isYearlyGroup && $sameAcademicYear) {
                        $targetRuleId = (int) $rule->id;
                    } else {
                        // Clone the rule scoped to the target semester so it's editable independently.
                        $cloned = BillingRule::query()->create([
                            'school_id'                    => $schoolId,
                            'semester_id'                  => $toSemesterId,
                            'charge_type'                  => $rule->charge_type,
                            'billing_category_id'          => $rule->billing_category_id,
                            'applicant_type_scope'         => $rule->applicant_type_scope ?? 'all',
                            'billing_frequency'            => $rule->billing_frequency ?? 'yearly',
                            'year_level'                   => $rule->year_level,
                            'program_id'                   => $rule->program_id,
                            'department_id'                => $rule->department_id,
                            'section_id'                   => $rule->section_id,
                            'scope_student_user_id'        => $rule->scope_student_user_id,
                            'description'                  => $rule->description,
                            'amount'                       => $rule->amount,
                            'is_required'                  => $rule->is_required,
                            'status'                       => $rule->status,
                            'created_by_finance_user_id'   => $actorUserId,
                        ]);
                        $targetRuleId = (int) $cloned->id;
                    }

                    BillingGroupItem::query()->create([
                        'billing_group_id' => (int) $newGroup->id,
                        'billing_rule_id'  => $targetRuleId,
                        'sort_order'       => $sortOrder++,
                    ]);
                }

                $count++;
            }

            $this->auditLogService->log(
                action: 'billing_setup.copied',
                entityType: 'semester',
                entityId: $toSemesterId,
                metadata: [
                    'from_semester_id'  => $fromSemesterId,
                    'groups_created'    => $count,
                    'replace_existing'  => $replaceExisting,
                    'same_academic_year' => $sameAcademicYear,
                ],
                schoolId: $schoolId,
                actorUserId: $actorUserId,
                actorRoleCode: 'finance_staff',
            );

            return $count;
        });
    }

    /**
     * Snapshot all billing groups for $semesterId into a named template.
     */
    public function snapshotSemesterToTemplate(
        int $schoolId,
        int $semesterId,
        string $templateName,
        ?string $description,
        int $actorUserId,
    ): SchoolBillingTemplate {
        $groups = BillingGroup::query()
            ->with(['items.billingRule'])
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->orderBy('id')
            ->get();

        return DB::transaction(function () use ($schoolId, $semesterId, $templateName, $description, $actorUserId, $groups): SchoolBillingTemplate {
            $template = SchoolBillingTemplate::query()->create([
                'school_id'          => $schoolId,
                'name'               => trim($templateName),
                'description'        => $description ? trim($description) : null,
                'created_by_user_id' => $actorUserId,
            ]);

            $groupSort = 0;
            foreach ($groups as $srcGroup) {
                $tplGroup = SchoolBillingTemplateGroup::query()->create([
                    'template_id'          => (int) $template->id,
                    'name'                 => $srcGroup->name,
                    'scope_type'           => $srcGroup->scope_type,
                    'program_id'           => $srcGroup->program_id,
                    'year_level'           => $srcGroup->year_level,
                    'applicant_type_scope' => $srcGroup->applicant_type_scope,
                    'billing_frequency'    => $srcGroup->billing_frequency,
                    'sort_order'           => $groupSort++,
                ]);

                $lineSort = 0;
                foreach ($srcGroup->items as $item) {
                    $rule = $item->billingRule;
                    if ($rule === null) {
                        continue;
                    }
                    SchoolBillingTemplateLine::query()->create([
                        'template_group_id'   => (int) $tplGroup->id,
                        'charge_type'         => $rule->charge_type,
                        'billing_category_id' => $rule->billing_category_id,
                        'description'         => $rule->description,
                        'amount'              => $rule->amount,
                        'is_required'         => $rule->is_required,
                        'status'              => $rule->status ?? 'active',
                        'sort_order'          => $lineSort++,
                    ]);
                }
            }

            $this->auditLogService->log(
                action: 'billing_template.created',
                entityType: 'school_billing_template',
                entityId: (int) $template->id,
                metadata: [
                    'source_semester_id' => $semesterId,
                    'group_count'        => $groups->count(),
                ],
                schoolId: $schoolId,
                actorUserId: $actorUserId,
                actorRoleCode: 'finance_staff',
            );

            return $template;
        });
    }

    /**
     * Materialise a named template into a target semester, creating fresh BillingRule and
     * BillingGroup rows. Yearly deduplication starts fresh from these new rule ids.
     *
     * @param  bool  $replaceExisting  Delete existing semester-scoped groups first (if safe).
     * @return int   Number of groups created.
     */
    public function applyNamedTemplateToSemester(
        int $schoolId,
        int $templateId,
        int $toSemesterId,
        int $actorUserId,
        bool $replaceExisting = false,
    ): int {
        $template = SchoolBillingTemplate::query()
            ->with(['groups.lines'])
            ->where('school_id', $schoolId)
            ->whereKey($templateId)
            ->firstOrFail();

        return DB::transaction(function () use ($schoolId, $toSemesterId, $actorUserId, $replaceExisting, $template, $templateId): int {
            if ($replaceExisting) {
                $this->deleteExistingTermGroups($schoolId, $toSemesterId);
            }

            $count = 0;
            foreach ($template->groups as $tplGroup) {
                $newGroup = BillingGroup::query()->create([
                    'school_id'            => $schoolId,
                    'semester_id'          => $toSemesterId,
                    'name'                 => $tplGroup->name,
                    'scope_type'           => $tplGroup->scope_type,
                    'program_id'           => $tplGroup->program_id,
                    'year_level'           => $tplGroup->year_level,
                    'applicant_type_scope' => $tplGroup->applicant_type_scope,
                    'billing_frequency'    => $tplGroup->billing_frequency,
                    'status'               => 'active',
                    'created_by_user_id'   => $actorUserId,
                ]);

                $sortOrder = 0;
                foreach ($tplGroup->lines as $line) {
                    $rule = BillingRule::query()->create([
                        'school_id'                  => $schoolId,
                        'semester_id'                => $toSemesterId,
                        'charge_type'                => $line->charge_type,
                        'billing_category_id'        => $line->billing_category_id,
                        'applicant_type_scope'       => 'all',
                        'billing_frequency'          => $tplGroup->billing_frequency,
                        'year_level'                 => null,
                        'program_id'                 => null,
                        'department_id'              => null,
                        'section_id'                 => null,
                        'scope_student_user_id'      => null,
                        'description'                => $line->description,
                        'amount'                     => $line->amount,
                        'is_required'                => $line->is_required,
                        'status'                     => $line->status,
                        'created_by_finance_user_id' => $actorUserId,
                    ]);

                    BillingGroupItem::query()->create([
                        'billing_group_id' => (int) $newGroup->id,
                        'billing_rule_id'  => (int) $rule->id,
                        'sort_order'       => $sortOrder++,
                    ]);
                }

                $count++;
            }

            $this->auditLogService->log(
                action: 'billing_template.applied',
                entityType: 'school_billing_template',
                entityId: $templateId,
                metadata: [
                    'to_semester_id' => $toSemesterId,
                    'groups_created' => $count,
                    'replace_existing' => $replaceExisting,
                ],
                schoolId: $schoolId,
                actorUserId: $actorUserId,
                actorRoleCode: 'finance_staff',
            );

            return $count;
        });
    }

    /**
     * Update a named template from an existing semester (replace all groups/lines).
     */
    public function updateTemplateFromSemester(
        int $schoolId,
        int $templateId,
        int $semesterId,
        int $actorUserId,
    ): SchoolBillingTemplate {
        $template = SchoolBillingTemplate::query()
            ->where('school_id', $schoolId)
            ->whereKey($templateId)
            ->firstOrFail();

        $groups = BillingGroup::query()
            ->with(['items.billingRule'])
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->orderBy('id')
            ->get();

        return DB::transaction(function () use ($template, $semesterId, $actorUserId, $groups): SchoolBillingTemplate {
            // Wipe existing template groups (lines cascade).
            SchoolBillingTemplateGroup::query()
                ->where('template_id', (int) $template->id)
                ->delete();

            $groupSort = 0;
            foreach ($groups as $srcGroup) {
                $tplGroup = SchoolBillingTemplateGroup::query()->create([
                    'template_id'          => (int) $template->id,
                    'name'                 => $srcGroup->name,
                    'scope_type'           => $srcGroup->scope_type,
                    'program_id'           => $srcGroup->program_id,
                    'year_level'           => $srcGroup->year_level,
                    'applicant_type_scope' => $srcGroup->applicant_type_scope,
                    'billing_frequency'    => $srcGroup->billing_frequency,
                    'sort_order'           => $groupSort++,
                ]);

                $lineSort = 0;
                foreach ($srcGroup->items as $item) {
                    $rule = $item->billingRule;
                    if ($rule === null) {
                        continue;
                    }
                    SchoolBillingTemplateLine::query()->create([
                        'template_group_id'   => (int) $tplGroup->id,
                        'charge_type'         => $rule->charge_type,
                        'billing_category_id' => $rule->billing_category_id,
                        'description'         => $rule->description,
                        'amount'              => $rule->amount,
                        'is_required'         => $rule->is_required,
                        'status'              => $rule->status ?? 'active',
                        'sort_order'          => $lineSort++,
                    ]);
                }
            }

            $this->auditLogService->log(
                action: 'billing_template.updated',
                entityType: 'school_billing_template',
                entityId: (int) $template->id,
                metadata: ['source_semester_id' => $semesterId],
                schoolId: (int) $template->school_id,
                actorUserId: $actorUserId,
                actorRoleCode: 'finance_staff',
            );

            return $template->fresh();
        });
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Delete BillingGroup rows (and their items/rules) for the given semester,
     * provided none of the scoped BillingRules have associated student billing rows.
     *
     * @throws \RuntimeException when rules have billing records that would leave orphans.
     */
    private function deleteExistingTermGroups(int $schoolId, int $semesterId): void
    {
        $existingGroups = BillingGroup::query()
            ->with(['items'])
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->get();

        if ($existingGroups->isEmpty()) {
            return;
        }

        $ruleIds = $existingGroups
            ->flatMap(fn (BillingGroup $g) => $g->items->pluck('billing_rule_id'))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // Safety: do not delete rules that are exclusively used by these groups and already
        // have student billing rows. We only check rules scoped to this semester (cloned rules).
        $semesterScopedRuleIds = BillingRule::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->whereIn('id', $ruleIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($semesterScopedRuleIds !== []) {
            $hasBillings = \App\Models\Billing::query()
                ->whereIn('billing_rule_id', $semesterScopedRuleIds)
                ->exists();

            if ($hasBillings) {
                throw new \RuntimeException(
                    'Cannot replace existing billing setup: some rules already have student billing records. '.
                    'Uncheck "Replace existing" and manually adjust groups instead.'
                );
            }

            BillingRule::query()
                ->where('school_id', $schoolId)
                ->where('semester_id', $semesterId)
                ->whereIn('id', $semesterScopedRuleIds)
                ->delete();
        }

        foreach ($existingGroups as $group) {
            $group->items()->delete();
            $group->delete();
        }
    }
}
