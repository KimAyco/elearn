<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\FinanceFeeSetting;
use App\Models\Role;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function assignRole(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_code' => ['required', 'string', 'exists:roles,code'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $roleId = DB::table('roles')->where('code', $payload['role_code'])->value('id');

        $userRole = UserRole::query()->updateOrCreate(
            [
                'user_id' => (int) $payload['user_id'],
                'school_id' => $schoolId,
                'role_id' => (int) $roleId,
            ],
            [
                'is_active' => $payload['is_active'] ?? true,
                'assigned_by_user_id' => (int) $request->attributes->get('actor_user_id'),
                'assigned_at' => now(),
            ],
        );

        $this->auditLogService->log(
            action: 'school_admin.role_assigned',
            entityType: 'user_role',
            entityId: (int) $userRole->id,
            newValues: $userRole->toArray(),
            schoolId: $schoolId,
            actorUserId: (int) $request->attributes->get('actor_user_id'),
            actorRoleCode: 'school_admin',
        );

        return response()->json([
            'message' => 'Role assignment saved.',
            'data' => $userRole,
        ]);
    }

    /**
     * Assign (or remove) the dean for a department.
     *
     * POST body:
     *   user_id   – integer, required unless clearing. The user to assign as dean.
     *   clear     – if truthy, removes all active dean assignments for this department instead.
     */
    public function setDepartmentDean(Request $request, Department $department): RedirectResponse
    {
        $schoolId  = (int) $request->attributes->get('active_school_id');
        $actorId   = (int) $request->attributes->get('actor_user_id');

        if ((int) ($department->school_id ?? 0) !== $schoolId) {
            abort(404);
        }

        $clear = $request->boolean('clear');

        if ($clear) {
            // Deactivate every active dean role linked to this department
            UserRole::query()
                ->where('school_id', $schoolId)
                ->where('department_id', $department->id)
                ->whereHas('role', fn ($q) => $q->where('code', 'dean'))
                ->update(['is_active' => false]);

            return redirect()
                ->to(url('/tenant/admin?tab=structure'))
                ->with('status', 'Dean removed from ' . $department->name . '.');
        }

        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
        ]);

        $userId = (int) $payload['user_id'];

        // Verify the user belongs to this school
        $userBelongsToSchool = UserRole::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->exists();

        if (! $userBelongsToSchool) {
            // Allow assigning even if they have no current role (they will get dean role)
            $userExists = User::query()->whereKey($userId)->exists();
            if (! $userExists) {
                return back()->withErrors(['user_id' => 'User not found.'])->withInput();
            }
        }

        $deanRoleId = (int) DB::table('roles')->where('code', 'dean')->value('id');
        if ($deanRoleId <= 0) {
            return back()->withErrors(['user_id' => 'Dean role not configured.'])->withInput();
        }

        DB::transaction(function () use ($schoolId, $userId, $deanRoleId, $department, $actorId): void {
            // Deactivate other active dean assignments for this department
            UserRole::query()
                ->where('school_id', $schoolId)
                ->where('department_id', $department->id)
                ->where('role_id', $deanRoleId)
                ->where('user_id', '!=', $userId)
                ->update(['is_active' => false]);

            // Create or re-activate the dean role for the chosen user with this department
            UserRole::query()->updateOrCreate(
                [
                    'user_id'       => $userId,
                    'school_id'     => $schoolId,
                    'role_id'       => $deanRoleId,
                    'department_id' => $department->id,
                ],
                [
                    'is_active'          => true,
                    'assigned_by_user_id' => $actorId,
                    'assigned_at'        => now(),
                ],
            );
        });

        $deanName = (string) (User::query()->whereKey($userId)->value('full_name') ?? 'User');

        $this->auditLogService->log(
            action: 'school_admin.department_dean_assigned',
            entityType: 'department',
            entityId: (int) $department->id,
            newValues: ['department_id' => $department->id, 'dean_user_id' => $userId, 'dean_name' => $deanName],
            schoolId: $schoolId,
            actorUserId: $actorId,
            actorRoleCode: 'school_admin',
        );

        return redirect()
            ->to(url('/tenant/admin?tab=structure'))
            ->with('status', $deanName . ' assigned as dean of ' . $department->name . '.');
    }

    public function createSubject(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $request->merge([
            'title' => trim((string) $request->input('title', '')),
        ]);

        $payload = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('subjects', 'code')->where(
                    fn ($query) => $query->where('school_id', $schoolId)->where('title', (string) $request->input('title', ''))
                ),
            ],
            'title' => ['required', 'string', 'max:200'],
            'units' => ['required', 'numeric', 'min:0.1'],
            'price_per_subject' => ['nullable', 'numeric', 'min:0'],
            'price_per_course_unit_effective' => ['nullable', 'numeric', 'min:0'],
            'weekly_hours' => ['required', 'numeric', 'min:0.1'],
            'duration_weeks' => ['required', 'integer', 'min:1'],
            'status' => ['nullable', 'in:active,inactive'],
            'prerequisite_subject_ids' => ['nullable', 'array'],
            'prerequisite_subject_ids.*' => ['nullable', 'integer', 'distinct', 'exists:subjects,id'],
        ]);
        if (isset($payload['department_id'])) {
            $departmentBelongsToSchool = Department::query()
                ->where('school_id', $schoolId)
                ->whereKey((int) $payload['department_id'])
                ->exists();
            if (! $departmentBelongsToSchool) {
                throw ValidationException::withMessages([
                    'department_id' => 'Department must belong to your school.',
                ]);
            }
        }

        $prerequisiteSubjectIds = collect($payload['prerequisite_subject_ids'] ?? [])
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($prerequisiteSubjectIds->isNotEmpty()) {
            $ownedPrerequisiteIds = Subject::query()
                ->where('school_id', $schoolId)
                ->whereIn('id', $prerequisiteSubjectIds->all())
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (count($ownedPrerequisiteIds) !== $prerequisiteSubjectIds->count()) {
                throw ValidationException::withMessages([
                    'prerequisite_subject_ids' => 'Prerequisites must belong to your school.',
                ]);
            }
        }

        $financeRate = $this->resolveGeneralPricePerCourseUnit($schoolId);
        $unitOverride = $this->subjectUnitOverrideFromEffectiveInput(
            $payload['price_per_course_unit_effective'] ?? null,
            $financeRate
        );

        $subject = Subject::query()->create([
            'school_id' => $schoolId,
            'department_id' => $payload['department_id'] ?? null,
            'code' => $payload['code'],
            'title' => $payload['title'],
            'units' => $payload['units'],
            'price_per_course_unit_override' => $unitOverride,
            'price_per_subject' => $this->resolveSubjectPriceForSchool(
                schoolId: $schoolId,
                units: (float) $payload['units'],
                fallbackPrice: (float) ($payload['price_per_subject'] ?? 0),
                pricePerCourseUnitOverride: $unitOverride
            ),
            'weekly_hours' => $payload['weekly_hours'],
            'duration_weeks' => $payload['duration_weeks'],
            'status' => $payload['status'] ?? 'active',
        ]);

        $prerequisiteRows = $prerequisiteSubjectIds
            ->filter(fn ($id) => $id !== (int) $subject->id)
            ->map(fn ($prerequisiteSubjectId) => [
                'school_id' => $schoolId,
                'subject_id' => (int) $subject->id,
                'prerequisite_subject_id' => (int) $prerequisiteSubjectId,
            ])
            ->values()
            ->all();

        if ($prerequisiteRows !== []) {
            DB::table('subject_prerequisites')->upsert(
                $prerequisiteRows,
                ['school_id', 'subject_id', 'prerequisite_subject_id'],
                []
            );
        }

        $this->auditLogService->log(
            action: 'school_admin.subject_created',
            entityType: 'subject',
            entityId: (int) $subject->id,
            newValues: $subject->toArray(),
            schoolId: $schoolId,
            actorUserId: (int) $request->attributes->get('actor_user_id'),
            actorRoleCode: 'school_admin',
        );

        return response()->json([
            'message' => 'Subject created.',
            'data' => $subject,
        ], 201);
    }

    private function resolveGeneralPricePerCourseUnit(int $schoolId): ?float
    {
        $pricePerCourseUnit = FinanceFeeSetting::query()
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereNull('semester_id')
            ->whereNull('academic_year_id')
            ->whereNull('program_id')
            ->orderByDesc('id')
            ->value('price_per_course_unit');

        return $pricePerCourseUnit !== null ? (float) $pricePerCourseUnit : null;
    }

    private function subjectUnitOverrideFromEffectiveInput(mixed $effective, ?float $financeDefault): ?float
    {
        if ($effective === null || $effective === '') {
            return null;
        }

        $value = (float) $effective;

        if ($financeDefault !== null && abs($value - $financeDefault) < 0.005) {
            return null;
        }

        return $value;
    }

    private function resolveSubjectPriceForSchool(int $schoolId, float $units, float $fallbackPrice, ?float $pricePerCourseUnitOverride = null): float
    {
        if ($pricePerCourseUnitOverride !== null) {
            return round($units * max(0.0, $pricePerCourseUnitOverride), 2);
        }

        $pricePerCourseUnit = $this->resolveGeneralPricePerCourseUnit($schoolId);

        if ($pricePerCourseUnit === null) {
            return round($fallbackPrice, 2);
        }

        return round($units * $pricePerCourseUnit, 2);
    }
}
