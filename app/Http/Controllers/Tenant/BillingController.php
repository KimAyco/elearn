<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\BillingRule;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\AuditLogService;
use App\Services\BillingWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingWorkflowService $billingWorkflowService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function createRule(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'charge_type' => ['required', 'in:tuition,misc_fee,lab_fee,penalty,other'],
            'billing_category_id' => ['nullable', 'integer', 'exists:billing_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'is_required' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');

        $rule = BillingRule::query()->create([
            'school_id' => $schoolId,
            'semester_id' => null,
            'charge_type' => $payload['charge_type'],
            'billing_category_id' => isset($payload['billing_category_id']) ? (int) $payload['billing_category_id'] : null,
            'applicant_type_scope' => 'all',
            'billing_frequency' => 'yearly',
            'program_id' => null,
            'department_id' => null,
            'section_id' => null,
            'scope_student_user_id' => null,
            'year_level' => null,
            'description' => $payload['description'],
            'amount' => $payload['amount'],
            'is_required' => $payload['is_required'] ?? true,
            'status' => $payload['status'] ?? 'active',
            'created_by_finance_user_id' => (int) $request->attributes->get('actor_user_id'),
        ]);

        $this->auditLogService->log(
            action: 'billing_rule.created',
            entityType: 'billing_rule',
            entityId: (int) $rule->id,
            newValues: $rule->toArray(),
            schoolId: (int) $rule->school_id,
            actorUserId: (int) $request->attributes->get('actor_user_id'),
            actorRoleCode: 'finance_staff',
        );

        return response()->json([
            'message' => 'Billing rule created.',
            'data' => $rule,
        ], 201);
    }

    public function generateForEnrollment(Request $request, Enrollment $enrollment): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $enrollment->school_id !== $schoolId) {
            return response()->json(['message' => 'Enrollment does not belong to active tenant.'], 404);
        }

        $generated = $this->billingWorkflowService->generateForEnrollment(
            enrollment: $enrollment,
            generatedByFinanceUserId: (int) $request->attributes->get('actor_user_id'),
        );

        return response()->json([
            'message' => 'Billing generation completed.',
            'data' => $generated,
        ]);
    }

    public function submitPayment(Request $request, Billing $billing): JsonResponse
    {
        $payload = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');

        if ((int) $billing->school_id !== $schoolId || (int) $billing->student_user_id !== $studentUserId) {
            return response()->json(['message' => 'Billing record does not belong to the current student tenant context.'], 404);
        }

        $payment = $this->billingWorkflowService->submitPayment(
            billing: $billing,
            studentUserId: $studentUserId,
            amount: (float) $payload['amount'],
            referenceNo: $payload['reference_no'] ?? null,
        );

        return response()->json([
            'message' => 'Payment submitted for verification.',
            'data' => $payment,
        ], 201);
    }

    public function verifyPayment(Request $request, Payment $payment): JsonResponse
    {
        $payload = $request->validate([
            'approved' => ['required', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'official_receipt_no' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/'],
        ]);

        if ((int) $payment->school_id !== (int) $request->attributes->get('active_school_id')) {
            return response()->json(['message' => 'Payment does not belong to active tenant.'], 404);
        }

        $approved = (bool) $payload['approved'];
        if ($approved && blank($payload['official_receipt_no'] ?? null)) {
            return response()->json([
                'message' => 'Official receipt (OR) number is required when approving.',
                'errors' => ['official_receipt_no' => ['Official receipt (OR) number is required when approving.']],
            ], 422);
        }

        $updated = $this->billingWorkflowService->verifyPayment(
            payment: $payment,
            financeUserId: (int) $request->attributes->get('actor_user_id'),
            approved: $approved,
            remarks: $payload['remarks'] ?? null,
            officialReceiptNo: $approved ? (string) $payload['official_receipt_no'] : null,
            allowAutoGenerateOfficialReceipt: false,
        );

        return response()->json([
            'message' => 'Payment verification processed.',
            'data' => $updated,
        ]);
    }

    public function issueClearance(Request $request, Billing $billing): JsonResponse
    {
        if ((int) $billing->school_id !== (int) $request->attributes->get('active_school_id')) {
            return response()->json(['message' => 'Billing does not belong to active tenant.'], 404);
        }

        try {
            $updated = $this->billingWorkflowService->issueClearance(
                billing: $billing,
                financeUserId: (int) $request->attributes->get('actor_user_id'),
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Financial clearance issued.',
            'data' => $updated,
        ]);
    }

    public function myBilling(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');

        $rows = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $rows,
        ]);
    }
}
