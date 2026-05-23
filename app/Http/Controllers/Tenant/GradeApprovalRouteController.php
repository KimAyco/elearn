<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\SubjectGradeApprovalChainStep;
use App\Models\SubjectGradeWorkflowSetting;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GradeApprovalRouteController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $subjects = Subject::query()
            ->where('school_id', $schoolId)
            ->orderBy('code')
            ->get();

        $approverUserIds = $this->gradeChainStaffUserIds($schoolId);
        $teacherUserIds = $this->gradeChainTeacherUserIds($schoolId);

        $approverUsers = User::query()
            ->whereIn('id', $approverUserIds)
            ->orderBy('full_name')
            ->limit(500)
            ->get();

        $teacherUsers = User::query()
            ->whereIn('id', $teacherUserIds)
            ->orderBy('full_name')
            ->limit(500)
            ->get();

        $settings = SubjectGradeWorkflowSetting::query()
            ->where('school_id', $schoolId)
            ->get()
            ->keyBy('subject_id');

        $stepsBySubject = SubjectGradeApprovalChainStep::query()
            ->where('school_id', $schoolId)
            ->orderBy('subject_id')
            ->orderBy('teacher_user_id')
            ->orderBy('step_order')
            ->get()
            ->groupBy('subject_id');

        return view('tenant.admin-grade-approval-routes', [
            'subjects' => $subjects,
            'approverUsers' => $approverUsers,
            'teacherUsers' => $teacherUsers,
            'settings' => $settings,
            'stepsBySubject' => $stepsBySubject,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'mode' => ['required', 'in:standard,custom_chain'],
            'after_chain' => ['required', 'in:require_dean,skip_dean_to_registrar'],
            'dean_approval_mode' => ['required', 'in:one_dean,multiple_deans'],
            'steps' => ['nullable', 'array'],
            'steps.*.approver_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'steps.*.teacher_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if ($payload['mode'] === 'custom_chain') {
            $approverIds = $this->gradeChainStaffUserIds($schoolId)->all();
            $teacherIds = $this->gradeChainTeacherUserIds($schoolId)->all();
            $request->validate([
                'steps' => ['required', 'array', 'min:1'],
                'steps.*.approver_user_id' => ['required', 'integer', 'exists:users,id', Rule::in($approverIds)],
                'steps.*.teacher_user_id' => ['nullable', 'integer', 'exists:users,id', Rule::in($teacherIds)],
            ]);
        }

        $subject = Subject::query()
            ->where('id', (int) $payload['subject_id'])
            ->where('school_id', $schoolId)
            ->first();

        if ($subject === null) {
            return back()->withErrors(['subject' => 'Subject not found in this school.']);
        }

        $stepsInput = array_values(array_filter(
            $payload['steps'] ?? [],
            static fn ($row) => isset($row['approver_user_id']) && (int) $row['approver_user_id'] > 0
        ));

        DB::transaction(function () use ($schoolId, $subject, $payload, $stepsInput): void {
            SubjectGradeWorkflowSetting::query()->updateOrCreate(
                [
                    'school_id' => $schoolId,
                    'subject_id' => (int) $subject->id,
                ],
                [
                    'mode' => $payload['mode'],
                    'after_chain' => $payload['after_chain'],
                    'dean_approval_mode' => $payload['dean_approval_mode'],
                ],
            );

            SubjectGradeApprovalChainStep::query()
                ->where('school_id', $schoolId)
                ->where('subject_id', (int) $subject->id)
                ->delete();

            if ($payload['mode'] !== 'custom_chain' || $stepsInput === []) {
                return;
            }

            $currentTeacherKey = '__init__';
            $stepOrderInGroup = 0;
            foreach ($stepsInput as $row) {
                $tid = isset($row['teacher_user_id']) && $row['teacher_user_id'] !== null && $row['teacher_user_id'] !== ''
                    ? (int) $row['teacher_user_id']
                    : null;
                $groupKey = $tid === null ? 'null' : (string) $tid;
                if ($groupKey !== $currentTeacherKey) {
                    $currentTeacherKey = $groupKey;
                    $stepOrderInGroup = 1;
                } else {
                    $stepOrderInGroup++;
                }

                SubjectGradeApprovalChainStep::query()->create([
                    'school_id' => $schoolId,
                    'subject_id' => (int) $subject->id,
                    'teacher_user_id' => $tid,
                    'step_order' => $stepOrderInGroup,
                    'approver_user_id' => (int) $row['approver_user_id'],
                ]);
            }
        });

        return back()->with('status', 'Grade approval settings saved.');
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $q = trim((string) $request->query('q', ''));

        $staffIds = $this->gradeChainStaffUserIds($schoolId);

        $query = User::query()
            ->whereIn('id', $staffIds);

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('full_name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }

        $users = $query->orderBy('full_name')->limit(25)->get(['id', 'full_name', 'email']);

        return response()->json(['data' => $users]);
    }

    /**
     * Users who may appear as chain approvers: at least one active school role other than student.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function gradeChainStaffUserIds(int $schoolId): \Illuminate\Support\Collection
    {
        return UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', '!=', 'student')
            ->distinct()
            ->pluck('user_roles.user_id');
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function gradeChainTeacherUserIds(int $schoolId): \Illuminate\Support\Collection
    {
        return UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'teacher')
            ->distinct()
            ->pluck('user_roles.user_id');
    }
}
