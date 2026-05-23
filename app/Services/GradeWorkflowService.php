<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GradeDeanApproval;
use App\Models\StudentProfile;
use App\Models\SubjectGradeApprovalChainStep;
use App\Models\SubjectGradeWorkflowSetting;
use App\Models\SubjectOffering;
use App\Models\UserRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GradeWorkflowService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly GradeSchemeService $gradeSchemeService,
    ) {}

    public function subjectIdFromGrade(Grade $grade): int
    {
        $grade->loadMissing('offering');

        return (int) ($grade->offering?->subject_id ?? 0);
    }

    /**
     * @return Collection<int, SubjectGradeApprovalChainStep>
     */
    public function chainStepsForTeacher(int $schoolId, int $subjectId, int $teacherUserId): Collection
    {
        $specific = SubjectGradeApprovalChainStep::query()
            ->where('school_id', $schoolId)
            ->where('subject_id', $subjectId)
            ->where('teacher_user_id', $teacherUserId)
            ->orderBy('step_order')
            ->get();
        if ($specific->isNotEmpty()) {
            return $specific;
        }

        return SubjectGradeApprovalChainStep::query()
            ->where('school_id', $schoolId)
            ->where('subject_id', $subjectId)
            ->whereNull('teacher_user_id')
            ->orderBy('step_order')
            ->get();
    }

    public function workflowSettingForSubject(int $schoolId, int $subjectId): ?SubjectGradeWorkflowSetting
    {
        return SubjectGradeWorkflowSetting::query()
            ->where('school_id', $schoolId)
            ->where('subject_id', $subjectId)
            ->first();
    }

    public function submitDraft(
        int $schoolId,
        int $subjectId,
        int $studentUserId,
        int $teacherUserId,
        ?float $prelimGrade,
        ?float $midtermGrade,
        ?float $finalsGrade,
    ): Grade {
        unset($prelimGrade);

        $enrollment = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereHas('offering', function ($q) use ($subjectId): void {
                $q->where('subject_id', $subjectId);
            })
            ->orderByDesc('id')
            ->first();

        if ($enrollment === null) {
            throw new \RuntimeException('No enrollment found for this student in the selected subject.');
        }

        return $this->upsertDraft(
            schoolId: $schoolId,
            enrollmentId: (int) $enrollment->id,
            teacherUserId: $teacherUserId,
            gradeValue: null,
            midtermGrade: $midtermGrade,
            finalsGrade: $finalsGrade,
            submittedRemarks: null,
        );
    }

    public function submitForDeanApproval(Grade $grade): Grade
    {
        $grade = $grade->fresh();
        if ($grade === null) {
            throw new \RuntimeException('Grade not found.');
        }

        return $this->submitByTeacher($grade, (int) $grade->teacher_user_id, null);
    }

    public function deanApprove(Grade $grade, int $deanUserId): Grade
    {
        return $this->deanDecision($grade, $deanUserId, true, null);
    }

    public function deanReject(Grade $grade, int $deanUserId, ?string $remarks): Grade
    {
        return $this->deanDecision($grade, $deanUserId, false, $remarks);
    }

    /**
     * @param  array<int, array{score?: float|null, max_score?: float|null}>|null  $componentScores
     */
    public function upsertDraft(
        int $schoolId,
        int $enrollmentId,
        int $teacherUserId,
        ?string $gradeValue,
        ?float $midtermGrade = null,
        ?float $finalsGrade = null,
        ?string $submittedRemarks = null,
        ?array $componentScores = null,
    ): Grade {
        /** @var Grade $grade */
        $grade = DB::transaction(function () use ($schoolId, $enrollmentId, $teacherUserId, $gradeValue, $midtermGrade, $finalsGrade, $submittedRemarks, $componentScores): Grade {
            $enrollment = Enrollment::query()
                ->where('id', $enrollmentId)
                ->where('school_id', $schoolId)
                ->first();

            if ($enrollment === null) {
                throw new \RuntimeException('Enrollment not found.');
            }

            $offering = SubjectOffering::query()
                ->where('id', $enrollment->subject_offering_id)
                ->where('school_id', $schoolId)
                ->first();

            if ($offering === null) {
                throw new \RuntimeException('Subject offering not found.');
            }

            $isAssignedViaOffering = (int) ($offering->assigned_teacher_user_id ?? 0) === $teacherUserId;
            $isAssignedViaClassSession = false;

            if (! $isAssignedViaOffering) {
                $sectionIdentifier = (string) (DB::table('sections')
                    ->where('id', (int) $enrollment->section_id)
                    ->where('school_id', $schoolId)
                    ->value('identifier') ?? '');

                $classGroupId = 0;
                if (preg_match('/^CG-(\d+)$/', $sectionIdentifier, $matches) === 1) {
                    $classGroupId = (int) ($matches[1] ?? 0);
                }

                if ($classGroupId > 0) {
                    $isAssignedViaClassSession = DB::table('class_sessions')
                        ->where('school_id', $schoolId)
                        ->where('teacher_user_id', $teacherUserId)
                        ->where('class_group_id', $classGroupId)
                        ->where('subject_id', (int) $offering->subject_id)
                        ->exists();
                }
            }

            if (! $isAssignedViaOffering && ! $isAssignedViaClassSession) {
                throw new \RuntimeException('Teacher is not assigned to this subject offering.');
            }

            $grade = Grade::query()->firstOrNew([
                'enrollment_id' => $enrollment->id,
            ]);

            if ($grade->exists && in_array($grade->status, ['registrar_finalized', 'released'], true)) {
                throw new \RuntimeException('Finalized grades are immutable.');
            }

            if ($grade->exists && ! in_array($grade->status, ['draft', 'dean_rejected', 'chain_rejected'], true)) {
                throw new \RuntimeException('Only draft, dean-rejected, or chain-rejected grades can be modified by teachers.');
            }

            $scheme = $this->gradeSchemeService->schemeForOffering($schoolId, (int) $enrollment->subject_offering_id);
            $useComponentScheme = $scheme !== null && $scheme->items->isNotEmpty();

            $grade->school_id = $schoolId;
            $grade->student_user_id = $enrollment->student_user_id;
            $grade->subject_offering_id = $enrollment->subject_offering_id;
            $grade->section_id = $enrollment->section_id;
            $grade->teacher_user_id = $teacherUserId;
            $grade->submitted_remarks = $submittedRemarks;
            $grade->status = 'draft';
            $grade->current_chain_step = null;
            $grade->pending_approver_user_id = null;

            if ($useComponentScheme) {
                $grade->midterm_grade = null;
                $grade->finals_grade = null;
                $grade->grade_value = $gradeValue;
            } else {
                $grade->midterm_grade = $midtermGrade;
                $grade->finals_grade = $finalsGrade;

                if ($midtermGrade !== null && $finalsGrade !== null) {
                    $overall = round(($midtermGrade + $finalsGrade) / 2, 2);
                    $grade->grade_value = number_format($overall, 2, '.', '');
                } else {
                    $grade->grade_value = $gradeValue;
                }
            }

            $grade->save();

            if ($useComponentScheme) {
                if (is_array($componentScores) && $componentScores !== []) {
                    $this->gradeSchemeService->upsertComponentScores($grade->fresh(), $componentScores);
                } else {
                    $g = Grade::query()->with('schemeItemScores')->find((int) $grade->id);
                    if ($g !== null && $g->schemeItemScores->isNotEmpty()) {
                        $this->gradeSchemeService->recomputeFinalGrade($g);
                    }
                }
            }

            $grade = $grade->fresh();

            $this->auditLogService->log(
                action: 'grade.draft_saved',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: [
                    'status' => 'draft',
                    'midterm_grade' => $grade->midterm_grade,
                    'finals_grade' => $grade->finals_grade,
                    'grade_value' => $grade->grade_value,
                ],
                schoolId: $schoolId,
                actorUserId: $teacherUserId,
                actorRoleCode: 'teacher',
            );

            return $grade;
        });

        return $grade;
    }

    public function submitByTeacher(Grade $grade, int $teacherUserId, ?string $remarks = null): Grade
    {
        /** @var Grade $updated */
        $updated = DB::transaction(function () use ($grade, $teacherUserId, $remarks): Grade {
            $grade = Grade::query()->lockForUpdate()->findOrFail($grade->id);

            if ((int) $grade->teacher_user_id !== $teacherUserId) {
                throw new \RuntimeException('Teacher can only submit their own grade entries.');
            }

            if ($grade->status !== 'draft') {
                throw new \RuntimeException('Only draft grades can be submitted.');
            }

            $this->gradeSchemeService->assertAllComponentsHaveScores($grade);

            $schoolId = (int) $grade->school_id;
            $subjectId = $this->subjectIdFromGrade($grade);
            if ($subjectId <= 0) {
                throw new \RuntimeException('Could not resolve subject for this grade.');
            }

            $setting = $this->workflowSettingForSubject($schoolId, $subjectId);
            $useChain = $setting !== null && $setting->mode === 'custom_chain';

            if ($useChain) {
                $steps = $this->chainStepsForTeacher($schoolId, $subjectId, $teacherUserId);
                if ($steps->isEmpty()) {
                    throw new \RuntimeException('Custom approval is enabled for this subject but no approval chain is configured. Ask a school admin to set up grade approval routes.');
                }

                $first = $steps->sortBy('step_order')->first();
                if ($first === null) {
                    throw new \RuntimeException('Invalid approval chain configuration.');
                }

                $grade->status = 'pending_custom_approval';
                $grade->current_chain_step = (int) $first->step_order;
                $grade->pending_approver_user_id = (int) $first->approver_user_id;
                $grade->submitted_remarks = $remarks;
                $grade->submitted_at = now();
                $grade->save();

                $this->auditLogService->log(
                    action: 'grade.pending_custom_approval',
                    entityType: 'grade',
                    entityId: (int) $grade->id,
                    newValues: [
                        'status' => 'pending_custom_approval',
                        'step' => $grade->current_chain_step,
                        'pending_approver_user_id' => $grade->pending_approver_user_id,
                    ],
                    schoolId: $schoolId,
                    actorUserId: $teacherUserId,
                    actorRoleCode: 'teacher',
                );

                return $grade->fresh();
            }

            $grade->status = 'submitted';
            $grade->submitted_remarks = $remarks;
            $grade->submitted_at = now();
            $grade->current_chain_step = null;
            $grade->pending_approver_user_id = null;
            $grade->save();
            GradeDeanApproval::query()
                ->where('school_id', $schoolId)
                ->where('grade_id', (int) $grade->id)
                ->delete();

            $this->auditLogService->log(
                action: 'grade.submitted',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: ['status' => 'submitted'],
                schoolId: $schoolId,
                actorUserId: $teacherUserId,
                actorRoleCode: 'teacher',
            );

            return $grade->fresh();
        });

        return $updated;
    }

    public function approveCustomChainStep(Grade $grade, int $approverUserId): Grade
    {
        /** @var Grade $updated */
        $updated = DB::transaction(function () use ($grade, $approverUserId): Grade {
            $grade = Grade::query()->lockForUpdate()->findOrFail($grade->id);

            if ($grade->status !== 'pending_custom_approval') {
                throw new \RuntimeException('This grade is not awaiting custom approval.');
            }

            if ((int) $grade->pending_approver_user_id !== $approverUserId) {
                throw new \RuntimeException('You are not the designated approver for this step.');
            }

            $schoolId = (int) $grade->school_id;
            $subjectId = $this->subjectIdFromGrade($grade);
            $teacherId = (int) $grade->teacher_user_id;
            $steps = $this->chainStepsForTeacher($schoolId, $subjectId, $teacherId)->sortBy('step_order')->values();
            $currentStep = (int) $grade->current_chain_step;

            $idx = $steps->search(fn ($s) => (int) $s->step_order === $currentStep);
            if ($idx === false) {
                throw new \RuntimeException('Approval chain step no longer matches configuration.');
            }

            $next = $steps->get($idx + 1);
            if ($next !== null) {
                $grade->current_chain_step = (int) $next->step_order;
                $grade->pending_approver_user_id = (int) $next->approver_user_id;
                $grade->save();

                $this->auditLogService->log(
                    action: 'grade.custom_chain_advanced',
                    entityType: 'grade',
                    entityId: (int) $grade->id,
                    newValues: [
                        'step' => $grade->current_chain_step,
                        'pending_approver_user_id' => $grade->pending_approver_user_id,
                    ],
                    schoolId: $schoolId,
                    actorUserId: $approverUserId,
                    actorRoleCode: 'approver',
                );

                return $grade->fresh();
            }

            $setting = $this->workflowSettingForSubject($schoolId, $subjectId);
            $after = $setting?->after_chain ?? 'require_dean';

            if ($after === 'skip_dean_to_registrar') {
                $grade->status = 'dean_approved';
            } else {
                $grade->status = 'submitted';
            }
            $grade->current_chain_step = null;
            $grade->pending_approver_user_id = null;
            if ($grade->submitted_at === null) {
                $grade->submitted_at = now();
            }
            $grade->save();

            $this->auditLogService->log(
                action: 'grade.custom_chain_completed',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: [
                    'status' => $grade->status,
                    'after_chain' => $after,
                ],
                schoolId: $schoolId,
                actorUserId: $approverUserId,
                actorRoleCode: 'approver',
            );

            return $grade->fresh();
        });

        return $updated;
    }

    public function rejectCustomChainStep(Grade $grade, int $approverUserId, ?string $remarks): Grade
    {
        /** @var Grade $updated */
        $updated = DB::transaction(function () use ($grade, $approverUserId, $remarks): Grade {
            $grade = Grade::query()->lockForUpdate()->findOrFail($grade->id);

            if ($grade->status !== 'pending_custom_approval') {
                throw new \RuntimeException('This grade is not awaiting custom approval.');
            }

            if ((int) $grade->pending_approver_user_id !== $approverUserId) {
                throw new \RuntimeException('You are not the designated approver for this step.');
            }

            $grade->status = 'chain_rejected';
            $grade->current_chain_step = null;
            $grade->pending_approver_user_id = null;
            $grade->submitted_remarks = $remarks ?? $grade->submitted_remarks;
            $grade->save();

            $this->auditLogService->log(
                action: 'grade.custom_chain_rejected',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: ['status' => 'chain_rejected'],
                schoolId: (int) $grade->school_id,
                actorUserId: $approverUserId,
                actorRoleCode: 'approver',
            );

            return $grade->fresh();
        });

        return $updated;
    }

    public function deanDecision(Grade $grade, int $deanUserId, bool $approved, ?string $remarks): Grade
    {
        /** @var Grade $updated */
        $updated = DB::transaction(function () use ($grade, $deanUserId, $approved, $remarks): Grade {
            $grade = Grade::query()->lockForUpdate()->findOrFail($grade->id);

            if ($grade->status !== 'submitted') {
                throw new \RuntimeException('Only submitted grades can be reviewed by the dean.');
            }

            $schoolId = (int) $grade->school_id;
            $departmentId = $this->resolveGradeDepartmentId($grade);
            $eligibleDeanIds = $departmentId > 0
                ? $this->eligibleDeanIdsForDepartment($schoolId, $departmentId)
                : $this->eligibleActiveDeanIds($schoolId);
            if (! in_array($deanUserId, $eligibleDeanIds, true)) {
                throw new \RuntimeException('Only eligible dean accounts can approve this grade.');
            }

            GradeDeanApproval::query()->updateOrCreate(
                [
                    'school_id' => $schoolId,
                    'grade_id' => (int) $grade->id,
                    'dean_user_id' => $deanUserId,
                ],
                [
                    'department_id' => $departmentId,
                    'decision' => $approved ? 'approved' : 'rejected',
                    'remarks' => $remarks,
                    'decided_at' => now(),
                ],
            );

            if (! $approved) {
                $grade->status = 'dean_rejected';
                $grade->dean_user_id = $deanUserId;
                $grade->dean_decision_remarks = $remarks;
                $grade->dean_decided_at = now();
                $grade->save();

                $this->auditLogService->log(
                    action: 'grade.dean_rejected',
                    entityType: 'grade',
                    entityId: (int) $grade->id,
                    newValues: [
                        'status' => $grade->status,
                        'remarks' => $remarks,
                        'department_id' => $departmentId,
                    ],
                    schoolId: $schoolId,
                    actorUserId: $deanUserId,
                    actorRoleCode: 'dean',
                );

                return $grade->fresh();
            }

            $deanApprovalMode = $this->deanApprovalModeForGrade($grade);
            $approvedCount = (int) GradeDeanApproval::query()
                ->where('school_id', $schoolId)
                ->where('grade_id', (int) $grade->id)
                ->where('decision', 'approved')
                ->distinct('dean_user_id')
                ->count('dean_user_id');

            $requiredApprovals = $deanApprovalMode === 'multiple_deans'
                ? max(count($eligibleDeanIds), 1)
                : 1;

            if ($approvedCount >= $requiredApprovals) {
                $grade->status = 'dean_approved';
                $grade->dean_user_id = $deanUserId;
                $grade->dean_decision_remarks = $remarks;
                $grade->dean_decided_at = now();
                $grade->save();

                $this->auditLogService->log(
                    action: 'grade.dean_approved',
                    entityType: 'grade',
                    entityId: (int) $grade->id,
                    newValues: [
                        'status' => $grade->status,
                        'remarks' => $remarks,
                        'department_id' => $departmentId,
                        'dean_approval_mode' => $deanApprovalMode,
                        'approved_count' => $approvedCount,
                        'required_approvals' => $requiredApprovals,
                    ],
                    schoolId: $schoolId,
                    actorUserId: $deanUserId,
                    actorRoleCode: 'dean',
                );

                return $grade->fresh();
            }

            // For multiple-deans mode, keep submitted until required approvals are met.
            $this->auditLogService->log(
                action: 'grade.dean_partial_approval',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: [
                    'status' => $grade->status,
                    'department_id' => $departmentId,
                    'dean_approval_mode' => $deanApprovalMode,
                    'approved_count' => $approvedCount,
                    'required_approvals' => $requiredApprovals,
                ],
                schoolId: $schoolId,
                actorUserId: $deanUserId,
                actorRoleCode: 'dean',
            );

            return $grade->fresh();
        });

        return $updated;
    }

    private function deanApprovalModeForGrade(Grade $grade): string
    {
        $grade->loadMissing('offering');
        $subjectId = (int) ($grade->offering?->subject_id ?? 0);
        if ($subjectId <= 0) {
            return 'one_dean';
        }

        $setting = $this->workflowSettingForSubject((int) $grade->school_id, $subjectId);
        $mode = (string) ($setting?->dean_approval_mode ?? 'one_dean');

        return in_array($mode, ['one_dean', 'multiple_deans'], true) ? $mode : 'one_dean';
    }

    private function resolveGradeDepartmentId(Grade $grade): int
    {
        $grade->loadMissing('offering.subject');
        $subjectDepartmentId = (int) ($grade->offering?->subject?->department_id ?? 0);
        if ($subjectDepartmentId > 0) {
            return $subjectDepartmentId;
        }

        $studentProfile = StudentProfile::query()
            ->with(['program:id,department_id'])
            ->where('school_id', (int) $grade->school_id)
            ->where('user_id', (int) $grade->student_user_id)
            ->first();

        $profileDepartmentId = (int) ($studentProfile?->department_id ?? 0);
        if ($profileDepartmentId > 0) {
            return $profileDepartmentId;
        }

        return (int) ($studentProfile?->program?->department_id ?? 0);
    }

    /**
     * @return array<int, int>
     */
    private function eligibleDeanIdsForDepartment(int $schoolId, int $departmentId): array
    {
        $departmentSpecificDeanIds = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.department_id', $departmentId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'dean')
            ->distinct()
            ->pluck('user_roles.user_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($departmentSpecificDeanIds !== []) {
            return $departmentSpecificDeanIds;
        }

        return $this->eligibleActiveDeanIds($schoolId);
    }

    /**
     * @return array<int, int>
     */
    private function eligibleActiveDeanIds(int $schoolId): array
    {
        // Fallback: if no department-specific dean is configured, allow active school-level deans.
        return UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'dean')
            ->distinct()
            ->pluck('user_roles.user_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();
    }

    public function returnToDraft(Grade $grade, int $teacherUserId, ?string $remarks = null): Grade
    {
        /** @var Grade $updated */
        $updated = DB::transaction(function () use ($grade, $teacherUserId, $remarks): Grade {
            $grade = Grade::query()->lockForUpdate()->findOrFail($grade->id);

            if ((int) $grade->teacher_user_id !== $teacherUserId) {
                throw new \RuntimeException('Only assigned teacher can revise rejected grades.');
            }

            if (! in_array($grade->status, ['dean_rejected', 'chain_rejected'], true)) {
                throw new \RuntimeException('Only rejected grades can return to draft.');
            }

            $grade->status = 'draft';
            $grade->submitted_remarks = $remarks;
            $grade->current_chain_step = null;
            $grade->pending_approver_user_id = null;
            $grade->save();

            $this->auditLogService->log(
                action: 'grade.returned_to_draft',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: ['status' => 'draft'],
                schoolId: (int) $grade->school_id,
                actorUserId: $teacherUserId,
                actorRoleCode: 'teacher',
            );

            return $grade->fresh();
        });

        return $updated;
    }

    public function finalizeByRegistrar(Grade $grade, int $registrarUserId): Grade
    {
        /** @var Grade $updated */
        $updated = DB::transaction(function () use ($grade, $registrarUserId): Grade {
            $grade = Grade::query()->lockForUpdate()->findOrFail($grade->id);

            if ((string) $grade->status === 'registrar_finalized') {
                throw new \RuntimeException('Grade is already finalized.');
            }

            if ((string) $grade->status !== 'dean_approved') {
                throw new \RuntimeException('Only dean-approved grades can be finalized by the registrar.');
            }

            $grade->status = 'registrar_finalized';
            $grade->registrar_user_id = $registrarUserId;
            $grade->finalized_at = now();
            $grade->save();

            $this->auditLogService->log(
                action: 'grade.registrar_finalized',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: ['status' => 'registrar_finalized'],
                schoolId: (int) $grade->school_id,
                actorUserId: $registrarUserId,
                actorRoleCode: 'registrar_staff',
            );

            return $grade->fresh();
        });

        return $updated;
    }

    public function releaseByRegistrar(Grade $grade, int $registrarUserId): Grade
    {
        /** @var Grade $updated */
        $updated = DB::transaction(function () use ($grade, $registrarUserId): Grade {
            $grade = Grade::query()->lockForUpdate()->findOrFail($grade->id);

            if (! in_array((string) $grade->status, ['dean_approved', 'registrar_finalized'], true)) {
                throw new \RuntimeException('Only dean-approved or registrar-finalized grades can be released.');
            }

            $grade->status = 'released';
            $grade->registrar_user_id = $registrarUserId;
            if ($grade->finalized_at === null) {
                $grade->finalized_at = now();
            }
            $grade->released_at = now();
            $grade->save();

            $this->auditLogService->log(
                action: 'grade.released',
                entityType: 'grade',
                entityId: (int) $grade->id,
                newValues: ['status' => 'released'],
                schoolId: (int) $grade->school_id,
                actorUserId: $registrarUserId,
                actorRoleCode: 'registrar_staff',
            );

            return $grade->fresh();
        });

        return $updated;
    }

    /**
     * @return Collection<int, Grade>
     */
    public function releasedGradesForStudent(int $schoolId, int $studentUserId): Collection
    {
        return Grade::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('status', 'released')
            ->whereHas('enrollment', function ($q): void {
                $q->where('status', 'enrolled');
            })
            ->orderByDesc('released_at')
            ->get();
    }
}
