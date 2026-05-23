<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ClearanceRequirement;
use App\Models\StudentClearance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClearanceController extends Controller
{
    /**
     * Show registrar clearance management page
     */
    public function index(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $view = $request->query('view', 'students');

        // Get clearance requirements for this school
        $requirements = ClearanceRequirement::forSchool($schoolId)
            ->active()
            ->ordered()
            ->get();

        // Get all students with their clearance status
        $students = User::query()
            ->join('user_roles', 'users.id', '=', 'user_roles.user_id')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->leftJoin('student_profiles', 'users.id', '=', 'student_profiles.user_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->select(
                'users.id',
                'users.full_name',
                'student_profiles.student_no'
            )
            ->orderBy('users.full_name')
            ->get();

        // Get clearance summary for each student
        foreach ($students as $student) {
            $clearances = StudentClearance::forStudent($student->id)
                ->where('school_id', $schoolId)
                ->whereNull('semester_id')
                ->with('requirement')
                ->get();

            $student->total_requirements = $requirements->count();
            $student->cleared_count = $clearances->where('status', 'cleared')->count();
            $student->pending_count = $clearances->where('status', 'pending')->count();
            $student->clearance_rate = $student->total_requirements > 0
                ? round(($student->cleared_count / $student->total_requirements) * 100)
                : 0;

            // Get pending billing balance
            $pendingBillings = \App\Models\Billing::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $student->id)
                ->where(function ($query) {
                    $query->where('payment_status', '!=', 'verified')
                        ->orWhereRaw('amount_paid < amount_due');
                })
                ->get();

            $student->billing_balance = $pendingBillings->sum(function ($billing) {
                return max(0, $billing->amount_due - $billing->amount_paid);
            });
        }

        return view('tenant.clearances', compact('requirements', 'students', 'view'));
    }

    /**
     * Show detailed clearance for specific student
     */
    public function showStudent(Request $request, int $studentUserId): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $student = User::query()
            ->join('user_roles', 'users.id', '=', 'user_roles.user_id')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->leftJoin('student_profiles', 'users.id', '=', 'student_profiles.user_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->where('users.id', $studentUserId)
            ->select(
                'users.id',
                'users.full_name',
                'users.email',
                'student_profiles.student_no'
            )
            ->firstOrFail();

        $requirements = ClearanceRequirement::forSchool($schoolId)
            ->active()
            ->ordered()
            ->get();

        // Get or create clearance entries for this student
        foreach ($requirements as $requirement) {
            $clearance = StudentClearance::forStudent($studentUserId)
                ->where('school_id', $schoolId)
                ->where('clearance_requirement_id', $requirement->id)
                ->whereNull('semester_id')
                ->first();

            if (! $clearance) {
                $clearance = StudentClearance::create([
                    'school_id' => $schoolId,
                    'student_user_id' => $studentUserId,
                    'clearance_requirement_id' => $requirement->id,
                    'status' => 'pending',
                ]);
            }

            $requirement->clearance = $clearance;
        }

        // Get pending billings
        $pendingBillings = \App\Models\Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where(function ($query) {
                // Show if not fully paid OR payment not verified
                $query->whereRaw('amount_paid < amount_due')
                    ->orWhere(function ($q) {
                        $q->where('payment_status', '!=', 'verified')
                            ->where('amount_due', '>', 0);
                    });
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($billing) {
                $billing->balance = max(0, $billing->amount_due - $billing->amount_paid);

                return $billing;
            })
            ->filter(function ($billing) {
                return $billing->balance > 0; // Only show billings with actual balance
            });

        $totalBalance = $pendingBillings->sum('balance');

        return view('tenant.student-clearance', compact('student', 'requirements', 'pendingBillings', 'totalBalance'));
    }

    /**
     * Update clearance status
     */
    public function updateClearance(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $validated = $request->validate([
            'clearance_id' => ['required', 'integer', 'exists:student_clearances,id'],
            'status' => ['required', 'in:pending,cleared,conditional,denied'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clearance = StudentClearance::query()
            ->where('id', $validated['clearance_id'])
            ->where('school_id', $schoolId)
            ->firstOrFail();

        $clearance->status = $validated['status'];
        $clearance->notes = $validated['notes'] ?? $clearance->notes;

        if ($validated['status'] === 'cleared') {
            $clearance->cleared_by_user_id = $actorUserId;
            $clearance->cleared_at = now();
        } else {
            $clearance->cleared_by_user_id = null;
            $clearance->cleared_at = null;
        }

        $clearance->save();

        return response()->json([
            'success' => true,
            'message' => 'Clearance status updated successfully',
            'clearance' => $clearance->load('requirement', 'clearedBy'),
        ]);
    }

    /**
     * Check if student can take exam
     */
    public function checkExamEligibility(Request $request, int $studentUserId): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $blockingRequirements = ClearanceRequirement::forSchool($schoolId)
            ->active()
            ->where('blocks_exam', true)
            ->get();

        $clearedCount = StudentClearance::forStudent($studentUserId)
            ->where('school_id', $schoolId)
            ->whereIn('clearance_requirement_id', $blockingRequirements->pluck('id'))
            ->cleared()
            ->count();

        $canTakeExam = $clearedCount === $blockingRequirements->count();

        $pendingRequirements = [];
        if (! $canTakeExam) {
            $clearedIds = StudentClearance::forStudent($studentUserId)
                ->where('school_id', $schoolId)
                ->cleared()
                ->pluck('clearance_requirement_id');

            $pendingRequirements = $blockingRequirements
                ->whereNotIn('id', $clearedIds)
                ->pluck('name');
        }

        return response()->json([
            'eligible' => $canTakeExam,
            'pending_requirements' => $pendingRequirements,
        ]);
    }

    /**
     * Manage clearance requirements (admin)
     */
    public function manageRequirements(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $requirements = ClearanceRequirement::forSchool($schoolId)
            ->ordered()
            ->get();

        return view('tenant.clearance-requirements', compact('requirements'));
    }

    /**
     * Store new clearance requirement
     */
    public function storeRequirement(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'requirement_type' => ['required', 'in:payment,document,approval,confirmation'],
            'responsible_office' => ['nullable', 'string', 'max:100'],
            'blocks_exam' => ['boolean'],
            'blocks_laboratory' => ['boolean'],
            'blocks_enrollment' => ['boolean'],
        ]);

        $validated['school_id'] = $schoolId;
        $validated['blocks_exam'] = $request->boolean('blocks_exam');
        $validated['blocks_laboratory'] = $request->boolean('blocks_laboratory');
        $validated['blocks_enrollment'] = $request->boolean('blocks_enrollment');

        ClearanceRequirement::create($validated);

        return back()->with('status', 'Clearance requirement created successfully');
    }

    /**
     * Update existing clearance requirement
     */
    public function updateRequirement(Request $request, int $id): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $requirement = ClearanceRequirement::forSchool($schoolId)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'requirement_type' => ['required', 'in:payment,document,approval,confirmation'],
            'responsible_office' => ['nullable', 'string', 'max:100'],
            'blocks_exam' => ['boolean'],
            'blocks_laboratory' => ['boolean'],
            'blocks_enrollment' => ['boolean'],
        ]);

        $validated['blocks_exam'] = $request->boolean('blocks_exam');
        $validated['blocks_laboratory'] = $request->boolean('blocks_laboratory');
        $validated['blocks_enrollment'] = $request->boolean('blocks_enrollment');

        $requirement->update($validated);

        return back()->with('status', 'Clearance requirement updated successfully');
    }

    /**
     * Toggle requirement active status
     */
    public function toggleRequirement(Request $request, int $id): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $requirement = ClearanceRequirement::forSchool($schoolId)->findOrFail($id);

        $requirement->update([
            'is_active' => $request->boolean('is_active'),
        ]);

        $status = $requirement->is_active ? 'activated' : 'deactivated';

        return back()->with('status', "Clearance requirement {$status} successfully");
    }

    /**
     * Delete clearance requirement
     */
    public function deleteRequirement(Request $request, int $id): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $requirement = ClearanceRequirement::forSchool($schoolId)->findOrFail($id);

        // Delete associated student clearances first
        StudentClearance::where('clearance_requirement_id', $id)->delete();

        $requirement->delete();

        return back()->with('status', 'Clearance requirement deleted successfully');
    }

    /**
     * Initialize clearances for all enrolled students
     */
    public function initializeClearances(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $requirements = ClearanceRequirement::forSchool($schoolId)
            ->active()
            ->get();

        $students = User::query()
            ->join('user_roles', 'users.id', '=', 'user_roles.user_id')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->pluck('users.id');

        $created = 0;
        foreach ($students as $studentUserId) {
            foreach ($requirements as $requirement) {
                $exists = StudentClearance::forStudent($studentUserId)
                    ->where('school_id', $schoolId)
                    ->where('clearance_requirement_id', $requirement->id)
                    ->whereNull('semester_id')
                    ->exists();

                if (! $exists) {
                    StudentClearance::create([
                        'school_id' => $schoolId,
                        'student_user_id' => $studentUserId,
                        'clearance_requirement_id' => $requirement->id,
                        'status' => 'pending',
                    ]);
                    $created++;
                }
            }
        }

        return back()->with('status', "Initialized {$created} clearance entries");
    }
}
