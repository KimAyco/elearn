<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Program;
use App\Models\ProgramCurriculumItem;
use App\Models\ProgramProspectus;
use App\Models\ProgramProspectusItem;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentCourseStatusOverride;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\SubjectOffering;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EnrollmentWorkflowService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly BillingWorkflowService $billingWorkflowService,
    ) {}

    public function selectOffering(
        int $schoolId,
        int $studentUserId,
        int $semesterId,
        int $subjectOfferingId,
        int $sectionId,
    ): Enrollment {
        /** @var Enrollment $enrollment */
        $enrollment = DB::transaction(function () use ($schoolId, $studentUserId, $semesterId, $subjectOfferingId, $sectionId): Enrollment {
            $offering = SubjectOffering::query()
                ->with('subject:id,units')
                ->where('id', $subjectOfferingId)
                ->where('school_id', $schoolId)
                ->where('semester_id', $semesterId)
                ->whereIn('status', ['open', 'draft'])
                ->first();

            if ($offering === null) {
                throw new \RuntimeException('Subject offering was not found for this school and semester.');
            }

            $section = Section::query()
                ->where('id', $sectionId)
                ->where('school_id', $schoolId)
                ->where('subject_offering_id', $offering->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($section === null) {
                throw new \RuntimeException('Section is not available for enrollment.');
            }

            $profile = StudentProfile::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $studentUserId)
                ->first();
            $ctxProgramId = $profile !== null ? (int) ($profile->program_id ?? 0) : 0;
            $ctxYearLevel = $profile !== null ? (int) ($profile->year_level ?? 0) : 0;
            $this->verifyPrerequisitesMet(
                $schoolId,
                $studentUserId,
                (int) $offering->subject_id,
                $ctxProgramId > 0 ? $ctxProgramId : null,
                $ctxYearLevel > 0 ? $ctxYearLevel : null,
                $semesterId,
            );
            $this->assertSubjectNotAlreadyCompleted($schoolId, $studentUserId, (int) $offering->subject_id);
            $this->assertSectionCapacity($section);
            $this->assertNoScheduleConflict($schoolId, $studentUserId, $semesterId, $sectionId);
            $this->assertMaxLoad($schoolId, $studentUserId, $semesterId, (float) $offering->subject->units);

            $enrollment = Enrollment::query()->firstOrNew([
                'school_id' => $schoolId,
                'semester_id' => $semesterId,
                'student_user_id' => $studentUserId,
                'subject_offering_id' => $offering->id,
            ]);

            $enrollment->section_id = $sectionId;
            $enrollment->status = 'billing_pending';
            $enrollment->validation_remarks = null;
            $enrollment->save();

            $generatedBilling = $this->billingWorkflowService->generateForEnrollment($enrollment);

            $this->auditLogService->log(
                action: 'enrollment.selected',
                entityType: 'enrollment',
                entityId: (int) $enrollment->id,
                newValues: [
                    'status' => 'billing_pending',
                    'section_id' => $sectionId,
                    'billing_generated_count' => $generatedBilling->count(),
                ],
                schoolId: $schoolId,
                actorUserId: $studentUserId,
                actorRoleCode: 'student',
            );

            return $enrollment->fresh();
        });

        return $enrollment;
    }

    public function confirmByRegistrar(Enrollment $enrollment, int $registrarUserId): Enrollment
    {
        /** @var Enrollment $updated */
        $updated = DB::transaction(function () use ($enrollment, $registrarUserId): Enrollment {
            $enrollment = Enrollment::query()
                ->lockForUpdate()
                ->findOrFail($enrollment->id);

            if (! in_array($enrollment->status, ['payment_verified', 'billing_pending'], true)) {
                throw new \RuntimeException('Enrollment is not in a confirmable status.');
            }

            $allClear = $this->billingWorkflowService->allBillingsClearedForSemester(
                (int) $enrollment->school_id,
                (int) $enrollment->student_user_id,
                (int) $enrollment->semester_id,
            );

            if (! $allClear) {
                throw new \RuntimeException('Cannot confirm enrollment until billing is verified and cleared.');
            }

            $enrollment->status = 'registrar_confirmed';
            $enrollment->confirmed_by_registrar_user_id = $registrarUserId;
            $enrollment->confirmed_at = now();
            $enrollment->save();

            $enrollment->status = 'enrolled';
            $enrollment->enrolled_at = now();
            $enrollment->save();

            // Registrar confirmation activates the student's account.
            User::query()
                ->where('id', (int) $enrollment->student_user_id)
                ->where('status', 'disabled')
                ->update(['status' => 'active']);

            $this->auditLogService->log(
                action: 'enrollment.confirmed',
                entityType: 'enrollment',
                entityId: (int) $enrollment->id,
                newValues: ['status' => 'enrolled'],
                schoolId: (int) $enrollment->school_id,
                actorUserId: $registrarUserId,
                actorRoleCode: 'registrar_staff',
            );

            return $enrollment->fresh();
        });

        return $updated;
    }

    /**
     * Public hook for batch enrollment (student plan / transferee add) which bypasses {@see selectOffering}.
     *
     * @param  ?int  $forProgramId  When set with year and semester, prerequisites are not enforced between subjects listed in the same curriculum term (co-enrollment).
     */
    public function assertPrerequisitesMetForSubject(
        int $schoolId,
        int $studentUserId,
        int $subjectId,
        ?int $forProgramId = null,
        ?int $forYearLevel = null,
        ?int $forEnrollmentSemesterId = null,
    ): void {
        $this->verifyPrerequisitesMet(
            $schoolId,
            $studentUserId,
            $subjectId,
            $forProgramId,
            $forYearLevel,
            $forEnrollmentSemesterId,
        );
    }

    /**
     * Whether the student already has institutional credit for this subject (passing grade at dean-approved
     * or later workflow step, or registrar manual "Passed" / completed override). Failed override allows re-enrollment.
     */
    public function subjectAlreadyCompleted(int $schoolId, int $studentUserId, int $subjectId): bool
    {
        if ($subjectId <= 0 || $studentUserId <= 0) {
            return false;
        }

        if (Schema::hasTable('student_course_status_overrides')) {
            $overrideStatus = StudentCourseStatusOverride::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentUserId)
                ->where('subject_id', $subjectId)
                ->value('status');
            $overrideStatus = $overrideStatus !== null ? strtolower(trim((string) $overrideStatus)) : '';
            if (in_array($overrideStatus, ['completed', 'passed'], true)) {
                return true;
            }
            if ($overrideStatus === 'failed') {
                return false;
            }
        }

        return $this->hasPassingInstitutionalCreditForSubject($schoolId, $studentUserId, $subjectId);
    }

    public function assertSubjectNotAlreadyCompleted(int $schoolId, int $studentUserId, int $subjectId): void
    {
        if (! $this->subjectAlreadyCompleted($schoolId, $studentUserId, $subjectId)) {
            return;
        }

        $code = (string) (Subject::query()
            ->where('school_id', $schoolId)
            ->whereKey($subjectId)
            ->value('code') ?? ('#'.$subjectId));

        throw new \RuntimeException(
            'You already completed '.$code.' with a passing grade. You cannot enroll in this subject again.'
        );
    }

    private function verifyPrerequisitesMet(
        int $schoolId,
        int $studentUserId,
        int $subjectId,
        ?int $forProgramId = null,
        ?int $forYearLevel = null,
        ?int $forEnrollmentSemesterId = null,
    ): void {
        $requiredSubjectIds = DB::table('subject_prerequisites')
            ->where('school_id', $schoolId)
            ->where('subject_id', $subjectId)
            ->pluck('prerequisite_subject_id')
            ->map(fn ($value) => (int) $value)
            ->unique()
            ->values()
            ->all();

        if ($requiredSubjectIds === []) {
            $requiredSubjectIds = $this->inferSequentialPrerequisiteSubjectIds($schoolId, $subjectId);
        }

        if ($requiredSubjectIds === []) {
            return;
        }

        $cohortSubjectIds = [];
        if ($forProgramId !== null && $forProgramId > 0
            && $forYearLevel !== null && $forYearLevel > 0
            && $forEnrollmentSemesterId !== null && $forEnrollmentSemesterId > 0) {
            $cohortSubjectIds = $this->subjectIdsInSameCurriculumTerm(
                $schoolId,
                $forProgramId,
                $forYearLevel,
                $forEnrollmentSemesterId,
            );
        }

        $idToCode = Subject::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $requiredSubjectIds)
            ->pluck('code', 'id');

        foreach ($requiredSubjectIds as $prereqSubjectId) {
            if ($cohortSubjectIds !== []
                && in_array($subjectId, $cohortSubjectIds, true)
                && in_array($prereqSubjectId, $cohortSubjectIds, true)) {
                continue;
            }
            if (Schema::hasTable('student_course_status_overrides')) {
                $overrideStatus = StudentCourseStatusOverride::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $studentUserId)
                    ->where('subject_id', $prereqSubjectId)
                    ->value('status');
                $overrideStatus = $overrideStatus !== null ? strtolower(trim((string) $overrideStatus)) : '';
                if ($overrideStatus === 'failed') {
                    $code = (string) ($idToCode[$prereqSubjectId] ?? ('#'.$prereqSubjectId));
                    throw new \RuntimeException(
                        'Prerequisite not satisfied: '.$code.' is marked failed — complete or pass it before enrolling in this subject.'
                    );
                }
                if (in_array($overrideStatus, ['completed', 'passed'], true)) {
                    continue;
                }
            }

            if (! $this->hasPassingInstitutionalCreditForSubject($schoolId, $studentUserId, $prereqSubjectId)) {
                $code = (string) ($idToCode[$prereqSubjectId] ?? ('#'.$prereqSubjectId));
                throw new \RuntimeException(
                    'Prerequisite not satisfied: '.$code.' must have a passing grade that is dean-approved, registrar-finalized, or released before you can enroll in this subject.'
                );
            }
        }
    }

    /**
     * Passing institutional credit for a subject: grade rows in {@see Grade::STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT}
     * whose grade_value is not in the explicit-fail list (null / empty also counts as "not failed", matching
     * the same logic PortalController uses to build $passedSubjectIds for the profile curriculum view).
     * For TRC sections a non-empty passing transcript_grade_value is also accepted.
     */
    private function hasPassingInstitutionalCreditForSubject(int $schoolId, int $studentUserId, int $subjectId): bool
    {
        // Same explicit-fail tokens the profile page uses; null/empty → not explicitly failed → counts as pass.
        $explicitFailTokens = ['5.0', '5.00', 'F', 'INC', 'DRP', 'W', 'NG'];

        $rows = DB::table('grades')
            ->join('subject_offerings', 'subject_offerings.id', '=', 'grades.subject_offering_id')
            ->leftJoin('sections', 'sections.id', '=', 'grades.section_id')
            ->where('grades.school_id', $schoolId)
            ->where('grades.student_user_id', $studentUserId)
            ->whereIn('grades.status', Grade::STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT)
            ->where('subject_offerings.subject_id', $subjectId)
            ->orderByDesc('grades.id')
            ->select([
                'grades.grade_value',
                'grades.transcript_grade_value',
                'sections.identifier as section_identifier',
            ])
            ->get();

        foreach ($rows as $row) {
            $identifier = strtoupper(trim((string) ($row->section_identifier ?? '')));
            $isTrc = str_starts_with($identifier, 'TRC-');

            // TRC section: a non-empty passing transcript grade satisfies the prerequisite.
            if ($isTrc) {
                $tgv = trim((string) ($row->transcript_grade_value ?? ''));
                if ($tgv !== '' && $this->isPassingReleasedGradeValue($tgv)) {
                    return true;
                }
            }

            // Regular grade_value check: not in the explicit-fail list (null / empty treated as not-failed,
            // consistent with how the profile curriculum view marks a course "Passed").
            $gv = strtoupper(trim((string) ($row->grade_value ?? '')));
            if (! in_array($gv, $explicitFailTokens, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Subject ids in the active program prospectus/curriculum for this year level that belong to the same
     * term slot as the enrollment semester (so students may take them together without a prior passing grade).
     *
     * @return list<int>
     */
    private function subjectIdsInSameCurriculumTerm(
        int $schoolId,
        int $programId,
        int $yearLevel,
        int $enrollmentSemesterId,
    ): array {
        $enrollmentSem = Semester::query()
            ->where('school_id', $schoolId)
            ->whereKey($enrollmentSemesterId)
            ->first();
        if ($enrollmentSem === null) {
            return [];
        }

        $termSemesterIds = Semester::idsForSameTermSlot($schoolId, $enrollmentSemesterId);
        $targetTerm = $this->normalizeTermCodeForPrereq((string) ($enrollmentSem->term_code ?? '1ST'));

        $prospectus = ProgramProspectus::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $rawItems = collect();
        if ($prospectus !== null) {
            $rawItems = ProgramProspectusItem::query()
                ->with(['semester'])
                ->where('program_prospectus_id', (int) $prospectus->id)
                ->where('status', 'active')
                ->where('year_level', $yearLevel)
                ->get();
        }

        if ($rawItems->isEmpty()) {
            $rawItems = ProgramCurriculumItem::query()
                ->with(['semester'])
                ->where('school_id', $schoolId)
                ->where('program_id', $programId)
                ->where('status', 'active')
                ->where('year_level', $yearLevel)
                ->get();
        }

        $ids = [];
        foreach ($rawItems as $item) {
            $itemSemesterId = (int) ($item->semester_id ?? 0);
            if ($itemSemesterId > 0 && in_array($itemSemesterId, $termSemesterIds, true)) {
                $ids[] = (int) ($item->subject_id ?? 0);

                continue;
            }
            $linked = $item->semester;
            if ($linked !== null) {
                $itemTermRaw = strtoupper(trim((string) ($linked->term_code ?? '')));
                if ($itemTermRaw !== '' && $this->normalizeTermCodeForPrereq($itemTermRaw) === $targetTerm) {
                    $ids[] = (int) ($item->subject_id ?? 0);
                }
            }
        }

        return array_values(array_unique(array_filter($ids, fn (int $id): bool => $id > 0)));
    }

    private function normalizeTermCodeForPrereq(string $raw): string
    {
        $t = strtoupper(trim($raw));
        $allowed = ['1ST', '2ND', '3RD', '4TH', 'SUMMER'];

        return in_array($t, $allowed, true) ? $t : '1ST';
    }

    /**
     * When {@code subject_prerequisites} has no rows, infer a single prior course from the subject code:
     * e.g. NSTP2 → NSTP1, PE102 → PE101, ENG102 → ENG101 (same letter prefix, numeric suffix minus one).
     *
     * @return list<int>
     */
    private function inferSequentialPrerequisiteSubjectIds(int $schoolId, int $subjectId): array
    {
        $subject = Subject::query()
            ->where('school_id', $schoolId)
            ->whereKey($subjectId)
            ->first(['id', 'code']);
        if ($subject === null) {
            return [];
        }
        $code = trim((string) $subject->code);
        if ($code === '' || ! preg_match('/^([A-Za-z]+)(\d+)$/', $code, $matches)) {
            return [];
        }
        $letters = $matches[1];
        $n = (int) $matches[2];
        if ($n <= 1) {
            return [];
        }
        $prevCode = $letters.($n - 1);
        $prevId = Subject::query()
            ->where('school_id', $schoolId)
            ->whereRaw('UPPER(code) = ?', [strtoupper($prevCode)])
            ->value('id');
        if ($prevId === null || (int) $prevId === $subjectId) {
            return [];
        }

        return [(int) $prevId];
    }

    /**
     * Aligns with student-facing grade rules (numeric 5.0 scale, letter fails, PASSED, etc.).
     */
    private function isPassingReleasedGradeValue(mixed $gradeValue): bool
    {
        if ($gradeValue === null) {
            return false;
        }
        $raw = trim((string) $gradeValue);
        if ($raw === '') {
            return false;
        }
        $u = strtoupper($raw);
        if (in_array($u, ['PASSED', 'PASS', 'P'], true)) {
            return true;
        }
        $failedTokens = ['5.0', '5.00', '5', 'F', 'FAILED', 'INC', 'DRP', 'W', 'NG', 'DROP', 'DROPPED'];
        if (in_array($u, $failedTokens, true)) {
            return false;
        }
        if (preg_match('/^-?\d+(\.\d+)?$/', $raw)) {
            $n = (float) $raw;

            return $n > 0 && $n < 5.0 - 0.00001;
        }

        return ! in_array($u, ['F', 'FAILED', 'INC', 'DRP', 'W', 'NG'], true);
    }

    private function assertSectionCapacity(Section $section): void
    {
        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];

        $occupied = Enrollment::query()
            ->where('section_id', $section->id)
            ->whereIn('status', $activeStatuses)
            ->lockForUpdate()
            ->count();

        if ($occupied >= $section->max_capacity) {
            throw new \RuntimeException('Section capacity has been reached.');
        }
    }

    private function assertNoScheduleConflict(int $schoolId, int $studentUserId, int $semesterId, int $sectionId): void
    {
        $hasConflict = DB::table('section_schedules as new_sched')
            ->join('section_schedules as existing_sched', function ($join): void {
                $join->on('existing_sched.day_of_week', '=', 'new_sched.day_of_week')
                    ->whereRaw('existing_sched.start_time < new_sched.end_time')
                    ->whereRaw('existing_sched.end_time > new_sched.start_time');
            })
            ->join('enrollments', 'enrollments.section_id', '=', 'existing_sched.section_id')
            ->where('new_sched.section_id', $sectionId)
            ->where('new_sched.school_id', $schoolId)
            ->where('enrollments.school_id', $schoolId)
            ->where('enrollments.student_user_id', $studentUserId)
            ->where('enrollments.semester_id', $semesterId)
            ->whereIn('enrollments.status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
            ->where('enrollments.section_id', '!=', $sectionId)
            ->exists();

        if ($hasConflict) {
            throw new \RuntimeException('Schedule conflict detected.');
        }
    }

    private function assertMaxLoad(int $schoolId, int $studentUserId, int $semesterId, float $newSubjectUnits): void
    {
        $profile = StudentProfile::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $studentUserId)
            ->first();

        if ($profile === null) {
            throw new \RuntimeException('Student profile not found for max load validation.');
        }

        $program = Program::query()
            ->where('id', $profile->program_id)
            ->where('school_id', $schoolId)
            ->first();

        if ($program === null) {
            throw new \RuntimeException('Program not found for max load validation.');
        }

        $currentUnits = (float) DB::table('enrollments')
            ->join('subject_offerings', 'subject_offerings.id', '=', 'enrollments.subject_offering_id')
            ->join('subjects', 'subjects.id', '=', 'subject_offerings.subject_id')
            ->where('enrollments.school_id', $schoolId)
            ->where('enrollments.student_user_id', $studentUserId)
            ->where('enrollments.semester_id', $semesterId)
            ->whereIn('enrollments.status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
            ->sum('subjects.units');

        if (($currentUnits + $newSubjectUnits) > (float) $program->max_units_per_semester) {
            throw new \RuntimeException('Maximum semester load exceeded.');
        }
    }
}
