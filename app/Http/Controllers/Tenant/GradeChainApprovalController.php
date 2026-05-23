<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Services\GradeWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GradeChainApprovalController extends Controller
{
    public function __construct(
        private readonly GradeWorkflowService $gradeWorkflowService,
    ) {}

    public function index(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        $pendingGrades = Grade::query()
            ->with(['offering.subject', 'student', 'enrollment.section'])
            ->where('school_id', $schoolId)
            ->where('status', 'pending_custom_approval')
            ->where('pending_approver_user_id', $userId)
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return view('tenant.grades-pending-chain', [
            'pendingGrades' => $pendingGrades,
        ]);
    }

    public function decide(Request $request, Grade $grade): RedirectResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['grade' => 'Grade does not belong to your school.']);
        }

        $payload = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $actorId = (int) $request->attributes->get('actor_user_id');

        try {
            if ($payload['decision'] === 'approve') {
                $this->gradeWorkflowService->approveCustomChainStep($grade, $actorId);
            } else {
                $this->gradeWorkflowService->rejectCustomChainStep($grade, $actorId, $payload['remarks'] ?? null);
            }
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['grade' => $exception->getMessage()]);
        }

        return back()->with('status', 'Decision saved.');
    }
}
