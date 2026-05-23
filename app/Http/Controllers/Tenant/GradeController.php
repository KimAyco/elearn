<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\SubjectOfferingGradeSchemeItem;
use App\Services\GradeWorkflowService;
use App\Services\LmsGradeComponentSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function __construct(
        private readonly GradeWorkflowService $gradeWorkflowService,
        private readonly LmsGradeComponentSyncService $lmsGradeComponentSyncService,
    ) {}

    public function upsertDraft(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'grade_value' => ['nullable', 'string', 'max:10'],
            'midterm_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'finals_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'submitted_remarks' => ['nullable', 'string', 'max:255'],
            'component_scores' => ['nullable', 'array'],
        ]);

        $componentScores = null;
        if (! empty($payload['component_scores']) && is_array($payload['component_scores'])) {
            $componentScores = [];
            foreach ($payload['component_scores'] as $itemId => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $componentScores[(int) $itemId] = [
                    'score' => array_key_exists('score', $row) && $row['score'] !== '' && $row['score'] !== null
                        ? (float) $row['score']
                        : null,
                    'max_score' => array_key_exists('max_score', $row) && $row['max_score'] !== '' && $row['max_score'] !== null
                        ? (float) $row['max_score']
                        : null,
                ];
            }
        }

        try {
            $grade = $this->gradeWorkflowService->upsertDraft(
                schoolId: (int) $request->attributes->get('active_school_id'),
                enrollmentId: (int) $payload['enrollment_id'],
                teacherUserId: (int) $request->attributes->get('actor_user_id'),
                gradeValue: $payload['grade_value'] ?? null,
                midtermGrade: isset($payload['midterm_grade']) ? (float) $payload['midterm_grade'] : null,
                finalsGrade: isset($payload['finals_grade']) ? (float) $payload['finals_grade'] : null,
                submittedRemarks: $payload['submitted_remarks'] ?? null,
                componentScores: $componentScores,
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $grade->load(['schemeItemScores']);

        return response()->json([
            'message' => 'Saved.',
            'data' => $grade,
        ]);
    }

    /**
     * Ensures a grade row exists for the enrollment, then pulls the LMS score for the scheme item.
     * Teachers do not need to save manually before using Sync LMS.
     */
    public function syncSchemeItemForEnrollment(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'scheme_item_id' => ['required', 'integer'],
        ]);

        $enrollment = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('id', (int) $payload['enrollment_id'])
            ->first();

        if ($enrollment === null) {
            return response()->json(['message' => 'Enrollment not found.'], 404);
        }

        $schemeItem = SubjectOfferingGradeSchemeItem::query()
            ->where('id', (int) $payload['scheme_item_id'])
            ->whereHas('scheme', function ($q) use ($schoolId): void {
                $q->where('school_id', $schoolId);
            })
            ->with(['scheme'])
            ->first();

        if ($schemeItem === null || $schemeItem->scheme === null) {
            return response()->json(['message' => 'Grade component not found.'], 404);
        }

        if ((int) $enrollment->subject_offering_id !== (int) $schemeItem->scheme->subject_offering_id) {
            return response()->json(['message' => 'This component does not apply to this student’s enrollment.'], 422);
        }

        try {
            $grade = $this->gradeWorkflowService->upsertDraft(
                schoolId: $schoolId,
                enrollmentId: (int) $enrollment->id,
                teacherUserId: (int) $request->attributes->get('actor_user_id'),
                gradeValue: null,
                midtermGrade: null,
                finalsGrade: null,
                submittedRemarks: null,
                componentScores: null,
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        try {
            $this->lmsGradeComponentSyncService->syncItem($grade, (int) $schemeItem->id);
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $grade = Grade::query()->with(['schemeItemScores'])->findOrFail((int) $grade->id);

        return response()->json([
            'message' => 'LMS score synced.',
            'data' => $grade,
        ]);
    }

    public function syncSchemeItem(Request $request, Grade $grade, SubjectOfferingGradeSchemeItem $schemeItem): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $grade->school_id !== $schoolId) {
            return response()->json(['message' => 'Grade does not belong to active tenant.'], 404);
        }

        $schemeItem->loadMissing('scheme');
        if ($schemeItem->scheme === null
            || (int) $schemeItem->scheme->school_id !== $schoolId
            || (int) $schemeItem->scheme->subject_offering_id !== (int) $grade->subject_offering_id) {
            return response()->json(['message' => 'This component does not belong to this grade offering.'], 422);
        }

        try {
            $this->lmsGradeComponentSyncService->syncItem($grade, (int) $schemeItem->id);
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $grade = Grade::query()->with(['schemeItemScores'])->findOrFail((int) $grade->id);

        return response()->json([
            'message' => 'LMS score synced.',
            'data' => $grade,
        ]);
    }

    public function submit(Request $request, Grade $grade): JsonResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return response()->json(['message' => 'Grade does not belong to active tenant.'], 404);
        }

        $payload = $request->validate([
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $updated = $this->gradeWorkflowService->submitByTeacher(
                grade: $grade,
                teacherUserId: (int) $request->attributes->get('actor_user_id'),
                remarks: $payload['remarks'] ?? null,
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Grade submitted for dean review.',
            'data' => $updated,
        ]);
    }

    public function deanDecision(Request $request, Grade $grade): JsonResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return response()->json(['message' => 'Grade does not belong to active tenant.'], 404);
        }

        $payload = $request->validate([
            'approved' => ['required', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $updated = $this->gradeWorkflowService->deanDecision(
                grade: $grade,
                deanUserId: (int) $request->attributes->get('actor_user_id'),
                approved: (bool) $payload['approved'],
                remarks: $payload['remarks'] ?? null,
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Dean decision saved.',
            'data' => $updated,
        ]);
    }

    public function returnToDraft(Request $request, Grade $grade): JsonResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return response()->json(['message' => 'Grade does not belong to active tenant.'], 404);
        }

        $payload = $request->validate([
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $updated = $this->gradeWorkflowService->returnToDraft(
                grade: $grade,
                teacherUserId: (int) $request->attributes->get('actor_user_id'),
                remarks: $payload['remarks'] ?? null,
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Grade moved back to draft.',
            'data' => $updated,
        ]);
    }

    public function finalize(Request $request, Grade $grade): JsonResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return response()->json(['message' => 'Grade does not belong to active tenant.'], 404);
        }

        try {
            $updated = $this->gradeWorkflowService->finalizeByRegistrar(
                grade: $grade,
                registrarUserId: (int) $request->attributes->get('actor_user_id'),
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Grade finalized by registrar.',
            'data' => $updated,
        ]);
    }

    public function release(Request $request, Grade $grade): JsonResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return response()->json(['message' => 'Grade does not belong to active tenant.'], 404);
        }

        try {
            $updated = $this->gradeWorkflowService->releaseByRegistrar(
                grade: $grade,
                registrarUserId: (int) $request->attributes->get('actor_user_id'),
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Grade released to student.',
            'data' => $updated,
        ]);
    }

    public function myReleasedGrades(Request $request): JsonResponse
    {
        $rows = $this->gradeWorkflowService->releasedGradesForStudent(
            schoolId: (int) $request->attributes->get('active_school_id'),
            studentUserId: (int) $request->attributes->get('actor_user_id'),
        );

        return response()->json([
            'data' => $rows,
        ]);
    }
}
