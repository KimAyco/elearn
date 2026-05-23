<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\BillingGroup;
use App\Models\BillingRule;
use App\Models\Enrollment;
use App\Models\FinanceSetting;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingWorkflowService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly RbacService $rbacService,
    ) {}

    /**
     * @return Collection<int, Billing>
     */
    public function generateForEnrollment(Enrollment $enrollment, ?int $generatedByFinanceUserId = null): Collection
    {
        $generatedByFinanceUserId ??= $this->rbacService->firstBillingGeneratorUserId(
            (int) $enrollment->school_id,
            (int) $enrollment->student_user_id,
        );
        if ($generatedByFinanceUserId <= 0) {
            return new Collection;
        }

        $profile = StudentProfile::query()
            ->where('school_id', $enrollment->school_id)
            ->where('user_id', $enrollment->student_user_id)
            ->first();

        if ($profile === null) {
            return new Collection;
        }

        $applicantType = strtolower((string) (
            User::query()
                ->whereKey((int) $enrollment->student_user_id)
                ->value('applicant_type')
            ?? 'regular'
        ));
        if (! in_array($applicantType, ['regular', 'transferee'], true)) {
            $applicantType = 'regular';
        }

        $groups = BillingGroup::query()
            ->with(['items.billingRule'])
            ->where('school_id', $enrollment->school_id)
            ->where(function ($q) use ($enrollment): void {
                $q->where('semester_id', (int) $enrollment->semester_id)
                    ->orWhereNull('semester_id');
            })
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        /** @var array<int, array{rule: BillingRule, billing_frequency: string}> $candidates */
        $candidates = [];
        foreach ($groups as $group) {
            if (! $this->billingGroupMatchesEnrollment($group, $profile, $enrollment, $applicantType)) {
                continue;
            }
            foreach ($group->items as $item) {
                $rule = $item->billingRule;
                if ($rule === null || (string) $rule->status !== 'active') {
                    continue;
                }
                $rid = (int) $rule->id;
                if (! isset($candidates[$rid])) {
                    $candidates[$rid] = [
                        'rule' => $rule,
                        'billing_frequency' => (string) ($group->billing_frequency ?? 'yearly'),
                    ];
                }
            }
        }

        if ($candidates === []) {
            return new Collection;
        }

        /** @var Collection<int, Billing> $created */
        $created = DB::transaction(function () use ($candidates, $profile, $enrollment, $generatedByFinanceUserId): Collection {
            $rows = new Collection;

            foreach ($candidates as $entry) {
                $rule = $entry['rule'];
                if ($this->shouldSkipRuleBecauseAlreadyBilledOnce($rule, $enrollment, $entry['billing_frequency'])) {
                    continue;
                }
                if ($this->shouldSkipYearlyBecauseAlreadyBilledInAcademicYear($rule, $enrollment, $entry['billing_frequency'])) {
                    continue;
                }

                $billing = Billing::query()->firstOrCreate(
                    [
                        'school_id' => $enrollment->school_id,
                        'semester_id' => $enrollment->semester_id,
                        'student_user_id' => $enrollment->student_user_id,
                        'billing_rule_id' => $rule->id,
                        'charge_type' => $rule->charge_type,
                        'description' => $rule->description,
                    ],
                    [
                        'enrollment_id' => $enrollment->id,
                        'amount_due' => $rule->amount,
                        'amount_paid' => 0,
                        'payment_status' => 'unpaid',
                        'clearance_status' => 'not_cleared',
                        'generated_by_finance_user_id' => $generatedByFinanceUserId,
                    ],
                );

                // If an older billing exists without enrollment_id, attach it.
                if ($billing->enrollment_id === null) {
                    $billing->enrollment_id = $enrollment->id;
                    $billing->save();
                }

                $rows->push($billing);
            }

            $this->auditLogService->log(
                action: 'billing.generated',
                entityType: 'enrollment',
                entityId: (int) $enrollment->id,
                metadata: [
                    'billing_count' => $rows->count(),
                    'student_profile_id' => $profile->id,
                ],
                schoolId: (int) $enrollment->school_id,
                actorUserId: $generatedByFinanceUserId,
                actorRoleCode: 'finance_staff',
            );

            return $rows;
        });

        return $created;
    }

    public function submitPayment(
        Billing $billing,
        int $studentUserId,
        float $amount,
        ?string $referenceNo = null,
        ?string $paymentMethod = null,
        ?string $payFrom = null,
        ?string $manualReceiptPath = null,
        bool $forceCashierReview = false,
    ): Payment {
        /** @var Payment $payment */
        $payment = DB::transaction(function () use ($billing, $studentUserId, $amount, $referenceNo, $paymentMethod, $payFrom, $manualReceiptPath, $forceCashierReview): Payment {
            $payment = Payment::query()->create([
                'school_id' => $billing->school_id,
                'billing_id' => $billing->id,
                'student_user_id' => $studentUserId,
                'amount' => $amount,
                'reference_no' => $referenceNo,
                'payment_method' => $paymentMethod,
                'pay_from' => $payFrom,
                'manual_receipt_path' => $manualReceiptPath,
                'force_cashier_review' => $forceCashierReview,
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);

            $submittedAmount = (float) Payment::query()
                ->where('billing_id', $billing->id)
                ->whereIn('status', ['submitted', 'verified'])
                ->sum('amount');

            if ($submittedAmount <= 0.0) {
                $billing->payment_status = 'unpaid';
            } elseif ($submittedAmount < (float) $billing->amount_due) {
                $billing->payment_status = 'partial';
            } else {
                $billing->payment_status = 'paid_unverified';
            }

            $billing->save();

            $this->auditLogService->log(
                action: 'payment.submitted',
                entityType: 'payment',
                entityId: (int) $payment->id,
                newValues: $payment->toArray(),
                schoolId: (int) $billing->school_id,
                actorUserId: $studentUserId,
                actorRoleCode: 'student',
            );

            return $payment;
        });

        // Auto-approve (auto-verify) if enabled for the school.
        $setting = FinanceSetting::query()->firstOrCreate(
            ['school_id' => (int) $billing->school_id],
            ['auto_approve_payments' => false],
        );

        $mustSkipAutoApprove = $forceCashierReview
            || $paymentMethod === 'manual_receipt'
            || $manualReceiptPath !== null;
        if ((bool) $setting->auto_approve_payments && ! $mustSkipAutoApprove) {
            $financeUserId = $this->rbacService->firstFinanceUserId((int) $billing->school_id)
                ?? (int) ($billing->generated_by_finance_user_id ?? 0);

            if ($financeUserId > 0) {
                return $this->verifyPayment(
                    payment: $payment->fresh(),
                    financeUserId: $financeUserId,
                    approved: true,
                    remarks: 'Auto-approved',
                    officialReceiptNo: null,
                    allowAutoGenerateOfficialReceipt: true,
                );
            }
        }

        return $payment;
    }

    public function verifyPayment(
        Payment $payment,
        int $financeUserId,
        bool $approved,
        ?string $remarks = null,
        ?string $officialReceiptNo = null,
        bool $allowAutoGenerateOfficialReceipt = false,
    ): Payment {
        /** @var Payment $updated */
        $updated = DB::transaction(function () use ($payment, $financeUserId, $approved, $remarks, $officialReceiptNo, $allowAutoGenerateOfficialReceipt): Payment {
            $oldStatus = $payment->status;
            $payment->status = $approved ? 'verified' : 'rejected';
            $payment->remarks = $remarks;
            $payment->verified_by_finance_user_id = $financeUserId;
            $payment->verified_at = now();
            $payment->save();

            $billing = Billing::query()
                ->lockForUpdate()
                ->findOrFail($payment->billing_id);

            $verifiedAmount = (float) Payment::query()
                ->where('billing_id', $billing->id)
                ->where('status', 'verified')
                ->sum('amount');

            $billing->amount_paid = $verifiedAmount;
            $billing->verified_by_finance_user_id = $financeUserId;
            $billing->verified_at = now();

            if ($verifiedAmount <= 0.0) {
                $billing->payment_status = 'unpaid';
            } elseif ($verifiedAmount < (float) $billing->amount_due) {
                $billing->payment_status = 'partial';
            } else {
                $billing->payment_status = 'verified';
            }

            $billing->save();

            $autoApproveEnabled = (bool) FinanceSetting::query()
                ->where('school_id', (int) $billing->school_id)
                ->value('auto_approve_payments');

            if (
                $approved
                && $autoApproveEnabled
                && $billing->payment_status === 'verified'
                && $billing->clearance_status === 'not_cleared'
            ) {
                $billing->clearance_status = 'pending_approval';
                $billing->cleared_by_finance_user_id = $financeUserId;
                $billing->cleared_at = now();
                $billing->save();

                $this->auditLogService->log(
                    action: 'billing.clearance_issued',
                    entityType: 'billing',
                    entityId: (int) $billing->id,
                    newValues: ['clearance_status' => 'pending_approval'],
                    schoolId: (int) $billing->school_id,
                    actorUserId: $financeUserId,
                    actorRoleCode: 'finance_staff',
                );
            }

            if ($approved && $billing->semester_id !== null) {
                $this->advanceEnrollmentsWhenSemesterBillingSettled(
                    (int) $billing->school_id,
                    (int) $billing->student_user_id,
                    (int) $billing->semester_id,
                );
            }

            $this->auditLogService->log(
                action: 'payment.verified',
                entityType: 'payment',
                entityId: (int) $payment->id,
                oldValues: ['status' => $oldStatus],
                newValues: $payment->toArray(),
                metadata: ['approved' => $approved],
                schoolId: (int) $payment->school_id,
                actorUserId: $financeUserId,
                actorRoleCode: 'finance_staff',
            );

            $fresh = $payment->fresh();
            if ($approved) {
                if (filled($officialReceiptNo)) {
                    $this->applyOfficialReceiptNoToPaymentGroup($fresh, (string) $officialReceiptNo);
                } elseif ($allowAutoGenerateOfficialReceipt) {
                    $this->assignOfficialReceiptNumbersForPayment($fresh);
                }

                $fresh = $fresh->fresh();
            }

            return $fresh;
        });

        return $updated;
    }

    /**
     * Student-facing OR number (not the payment gateway reference).
     *
     * @param  SupportCollection<int, Payment>  $payments
     */
    public function ensureOfficialReceiptNumbersForPayments(SupportCollection $payments): string
    {
        $verified = $payments->filter(fn (Payment $payment): bool => (string) $payment->status === 'verified')->values();
        if ($verified->isEmpty()) {
            return '';
        }

        $withOr = $verified->first(fn (Payment $payment): bool => filled($payment->official_receipt_no));
        if ($withOr !== null) {
            $orNo = (string) $withOr->official_receipt_no;
            $missingIds = $verified
                ->filter(fn (Payment $payment): bool => blank($payment->official_receipt_no))
                ->pluck('id')
                ->all();
            if ($missingIds !== []) {
                Payment::query()->whereIn('id', $missingIds)->update(['official_receipt_no' => $orNo]);
            }

            return $orNo;
        }

        return '';
    }

    public function applyOfficialReceiptNoToPaymentGroup(Payment $payment, string $officialReceiptNo): void
    {
        if ((string) $payment->status !== 'verified') {
            return;
        }

        $orNo = $this->normalizeOfficialReceiptNo($officialReceiptNo);
        if ($orNo === '') {
            throw ValidationException::withMessages([
                'official_receipt_no' => 'Official receipt (OR) number is required when approving a payment.',
            ]);
        }

        $groupPaymentIds = $this->paymentIdsInTransactionGroup($payment);
        $this->assertOfficialReceiptNoIsUnique((int) $payment->school_id, $orNo, $groupPaymentIds);

        Payment::query()
            ->whereIn('id', $groupPaymentIds)
            ->where('status', 'verified')
            ->update(['official_receipt_no' => $orNo]);
    }

    public function normalizeOfficialReceiptNo(string $value): string
    {
        return strtoupper(trim($value));
    }

    /**
     * @return list<int>
     */
    private function paymentIdsInTransactionGroup(Payment $payment): array
    {
        $schoolId = (int) $payment->school_id;
        $studentUserId = (int) $payment->student_user_id;
        $referenceNo = trim((string) ($payment->reference_no ?? ''));

        $groupQuery = Payment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId);

        if ($referenceNo !== '') {
            $groupQuery->where('reference_no', $referenceNo);
        } else {
            $groupQuery->whereKey((int) $payment->id);
        }

        return $groupQuery->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * @param  list<int>  $excludePaymentIds
     */
    private function assertOfficialReceiptNoIsUnique(int $schoolId, string $orNo, array $excludePaymentIds): void
    {
        $conflictQuery = Payment::query()
            ->where('school_id', $schoolId)
            ->where('official_receipt_no', $orNo)
            ->where('status', 'verified');

        if ($excludePaymentIds !== []) {
            $conflictQuery->whereNotIn('id', $excludePaymentIds);
        }

        if ($conflictQuery->exists()) {
            throw ValidationException::withMessages([
                'official_receipt_no' => 'This OR number is already assigned to another verified payment.',
            ]);
        }
    }

    public function assignOfficialReceiptNumbersForPayment(Payment $payment): void
    {
        if ((string) $payment->status !== 'verified') {
            return;
        }

        $schoolId = (int) $payment->school_id;
        $studentUserId = (int) $payment->student_user_id;
        $referenceNo = trim((string) ($payment->reference_no ?? ''));

        $groupQuery = Payment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('status', 'verified');

        if ($referenceNo !== '') {
            $groupQuery->where('reference_no', $referenceNo);
        } else {
            $groupQuery->whereKey((int) $payment->id);
        }

        $existingOr = (string) ((clone $groupQuery)->whereNotNull('official_receipt_no')->value('official_receipt_no') ?? '');
        $orNo = $existingOr !== '' ? $existingOr : $this->generateOfficialReceiptNo($schoolId);

        (clone $groupQuery)->whereNull('official_receipt_no')->update(['official_receipt_no' => $orNo]);
    }

    private function generateOfficialReceiptNo(int $schoolId): string
    {
        do {
            $candidate = 'OR-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));
        } while (
            Payment::query()
                ->where('school_id', $schoolId)
                ->where('official_receipt_no', $candidate)
                ->exists()
        );

        return $candidate;
    }

    /**
     * Set enrollments to payment_verified only when every non-void billing for the term is fully settled
     * (verified or waived). Paying tuition alone must not advance status while misc/lab fees remain unpaid.
     */
    public function advanceEnrollmentsWhenSemesterBillingSettled(int $schoolId, int $studentUserId, int $semesterId): void
    {
        if ($semesterId <= 0) {
            return;
        }

        $allSettled = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->whereNotIn('payment_status', ['verified', 'waived', 'void'])
            ->doesntExist();

        if (! $allSettled) {
            return;
        }

        Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', ['selected', 'validated', 'billing_pending'])
            ->update(['status' => 'payment_verified']);
    }

    /**
     * Sum of (amount_due − amount_paid) for each non-void billing in the term (verified payments only — matches review UI).
     */
    public function termDisplayRemainingTotal(int $schoolId, int $studentUserId, int $semesterId): float
    {
        $sum = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->where('payment_status', '!=', 'void')
            ->get()
            ->sum(fn (Billing $b): float => max(0.0, (float) $b->amount_due - (float) $b->amount_paid));

        return round((float) $sum, 2);
    }

    /**
     * Billings the student should see and pay together with this anchor record.
     * Includes rows for the same semester, plus non-tuition rows with no semester (legacy / mis-filed misc fees).
     * When the anchor has no semester, groups all semester-null billings for the student.
     *
     * @return Collection<int, Billing>
     */
    public function billingsSharingTermPaymentContext(Billing $anchor): Collection
    {
        $schoolId = (int) $anchor->school_id;
        $studentUserId = (int) $anchor->student_user_id;

        if ($anchor->semester_id === null) {
            return Billing::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentUserId)
                ->whereNull('semester_id')
                ->where('payment_status', '!=', 'void')
                ->orderBy('id')
                ->get();
        }

        $forSemester = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', (int) $anchor->semester_id)
            ->where('payment_status', '!=', 'void')
            ->orderBy('id')
            ->get();

        $unscopedFees = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereNull('semester_id')
            ->where('payment_status', '!=', 'void')
            ->where('charge_type', '!=', 'tuition')
            ->orderBy('id')
            ->get();

        return $forSemester->merge($unscopedFees)->unique('id')->sortBy('id')->values();
    }

    /**
     * Full remaining balance for checkout / review when paying from this billing’s page.
     */
    public function termDisplayRemainingTotalForAnchor(Billing $anchor): float
    {
        $sum = $this->billingsSharingTermPaymentContext($anchor)
            ->sum(fn (Billing $b): float => $this->billingUnallocatedOwed($b));

        return round((float) $sum, 2);
    }

    /**
     * Balance not yet covered by submitted or verified payments (used when splitting one checkout across billings).
     */
    public function billingUnallocatedOwed(Billing $billing): float
    {
        $covered = (float) Payment::query()
            ->where('billing_id', $billing->id)
            ->whereIn('status', ['submitted', 'verified'])
            ->sum('amount');

        return max(0.0, round((float) $billing->amount_due - $covered, 2));
    }

    /**
     * Single checkout amount for students: all billings grouped with this anchor (term + unscoped fees).
     */
    public function studentOnlineCheckoutTotal(Billing $billing): float
    {
        return $this->termDisplayRemainingTotalForAnchor($billing);
    }

    /**
     * @param  array<int, int>|null  $includedBillingIds  When set, only these billing ids (within term context) are included. Anchor is always included.
     * @return Collection<int, Billing>
     */
    public function billingsForStudentCheckout(Billing $anchor, ?array $includedBillingIds = null): Collection
    {
        $context = $this->billingsSharingTermPaymentContext($anchor);

        if ($includedBillingIds === null) {
            return $context;
        }

        $allowedIds = $context->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $filterIds = array_values(array_unique(array_merge(
            [(int) $anchor->id],
            array_map(intval(...), $includedBillingIds),
        )));

        $selected = array_values(array_intersect($filterIds, $allowedIds));

        return $context->filter(fn (Billing $b): bool => in_array((int) $b->id, $selected, true))->values();
    }

    /**
     * @param  array<int, int>|null  $includedBillingIds
     */
    public function studentOnlineCheckoutTotalForIncluded(Billing $anchor, ?array $includedBillingIds = null): float
    {
        $sum = $this->billingsForStudentCheckout($anchor, $includedBillingIds)
            ->sum(fn (Billing $b): float => $this->billingUnallocatedOwed($b));

        return round((float) $sum, 2);
    }

    public function studentSubmittedOrVerifiedTotal(Billing $billing): float
    {
        return round((float) Payment::query()
            ->where('billing_id', $billing->id)
            ->whereIn('status', ['submitted', 'verified'])
            ->sum('amount'), 2);
    }

    public function studentDisplayPaymentStatus(Billing $billing): string
    {
        $stored = strtolower(trim((string) $billing->payment_status));

        if (in_array($stored, ['verified', 'waived', 'void'], true)) {
            return $stored;
        }

        if ($stored === 'paid_unverified') {
            return 'paid_unverified';
        }

        $owed = $this->billingUnallocatedOwed($billing);
        if ($owed <= 0.009) {
            $hasSubmitted = Payment::query()
                ->where('billing_id', $billing->id)
                ->where('status', 'submitted')
                ->exists();

            if ($hasSubmitted) {
                return 'paid_unverified';
            }
        }

        return $stored !== '' ? $stored : 'unpaid';
    }

    public function studentCanProceedToOnlinePayment(Billing $billing): bool
    {
        if (in_array((string) $billing->payment_status, ['verified', 'waived', 'void'], true)) {
            return false;
        }

        if ((string) $billing->payment_status === 'paid_unverified') {
            return false;
        }

        return $this->billingUnallocatedOwed($billing) > 0.009;
    }

    /**
     * Apply one successful online/manual payment across open billings in the term (oldest billing id first).
     * Reuses the same reference_no on every payment row for cashier reconciliation.
     *
     * @param  array<int, int>|null  $onlyBillingIds  When set, allocate only to these billings (anchor always included).
     */
    public function submitStudentTermPaymentAllocatedAcrossBillings(
        Billing $anchorBilling,
        float $totalAmount,
        string $referenceNo,
        string $paymentMethod,
        string $payFrom,
        ?string $manualReceiptPath = null,
        bool $forceCashierReview = false,
        ?array $onlyBillingIds = null,
    ): void {
        $schoolId = (int) $anchorBilling->school_id;
        $studentUserId = (int) $anchorBilling->student_user_id;

        $totalAmount = round($totalAmount, 2);
        if ($totalAmount <= 0.009) {
            return;
        }

        if (Payment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('reference_no', $referenceNo)
            ->exists()) {
            return;
        }

        $billings = $this->billingsForStudentCheckout($anchorBilling, $onlyBillingIds);

        $left = $totalAmount;
        $manualPath = $manualReceiptPath;

        foreach ($billings as $billing) {
            if ($left <= 0.009) {
                break;
            }

            $owed = $this->billingUnallocatedOwed($billing->fresh());
            if ($owed <= 0.009) {
                continue;
            }

            $chunk = round(min($owed, $left), 2);
            if ($chunk <= 0.009) {
                continue;
            }

            $receipt = $manualPath;
            $manualPath = null;

            $this->submitPayment(
                billing: $billing,
                studentUserId: $studentUserId,
                amount: $chunk,
                referenceNo: $referenceNo,
                paymentMethod: $paymentMethod,
                payFrom: $payFrom,
                manualReceiptPath: $receipt,
                forceCashierReview: $forceCashierReview,
            );

            $left = round($left - $chunk, 2);
        }
    }

    public function issueClearance(Billing $billing, int $financeUserId): Billing
    {
        /** @var Billing $updated */
        $updated = DB::transaction(function () use ($billing, $financeUserId): Billing {
            $billing = Billing::query()->lockForUpdate()->findOrFail($billing->id);

            if ($billing->payment_status !== 'verified') {
                throw new \RuntimeException('Billing must be verified before issuing clearance.');
            }

            $billing->clearance_status = 'pending_approval';
            $billing->cleared_by_finance_user_id = $financeUserId;
            $billing->cleared_at = now();
            $billing->save();

            $this->auditLogService->log(
                action: 'billing.clearance_issued',
                entityType: 'billing',
                entityId: (int) $billing->id,
                newValues: ['clearance_status' => 'pending_approval'],
                schoolId: (int) $billing->school_id,
                actorUserId: $financeUserId,
                actorRoleCode: 'finance_staff',
            );

            return $billing;
        });

        return $updated;
    }

    public function approveClearance(Billing $billing, int $registrarUserId): Billing
    {
        /** @var Billing $updated */
        $updated = DB::transaction(function () use ($billing, $registrarUserId): Billing {
            $billing = Billing::query()->lockForUpdate()->findOrFail($billing->id);

            if ($billing->clearance_status !== 'pending_approval') {
                throw new \RuntimeException('Billing clearance must be pending approval.');
            }

            $billing->clearance_status = 'cleared';
            $billing->approved_by_registrar_user_id = $registrarUserId;
            $billing->approved_at = now();
            $billing->save();

            // Check if all billings for this student's semester are now cleared
            $allCleared = $this->allBillingsClearedForSemester(
                (int) $billing->school_id,
                (int) $billing->student_user_id,
                (int) $billing->semester_id,
            );

            if ($allCleared) {
                // Update enrollments that are waiting for clearance approval
                $enrollments = Enrollment::query()
                    ->where('school_id', (int) $billing->school_id)
                    ->where('student_user_id', (int) $billing->student_user_id)
                    ->where('semester_id', (int) $billing->semester_id)
                    ->whereIn('status', ['payment_verified', 'billing_pending', 'registrar_confirmed'])
                    ->get();

                foreach ($enrollments as $enrollment) {
                    // If already confirmed by registrar (has confirmed_by_registrar_user_id), move directly to enrolled
                    if ($enrollment->confirmed_by_registrar_user_id !== null || $enrollment->status === 'registrar_confirmed') {
                        $enrollment->status = 'enrolled';
                        if ($enrollment->enrolled_at === null) {
                            $enrollment->enrolled_at = now();
                        }
                        if ($enrollment->confirmed_by_registrar_user_id === null) {
                            $enrollment->confirmed_by_registrar_user_id = $registrarUserId;
                            $enrollment->confirmed_at = now();
                        }
                        $enrollment->save();

                        // Activate student account if needed
                        User::query()
                            ->where('id', (int) $enrollment->student_user_id)
                            ->where('status', 'disabled')
                            ->update(['status' => 'active']);
                    } elseif (in_array($enrollment->status, ['payment_verified', 'billing_pending'], true)) {
                        // When all clearances are approved, automatically enroll (registrar approval of clearance = enrollment ready)
                        $enrollment->status = 'enrolled';
                        $enrollment->enrolled_at = now();
                        // Set registrar confirmation if not already set
                        if ($enrollment->confirmed_by_registrar_user_id === null) {
                            $enrollment->confirmed_by_registrar_user_id = $registrarUserId;
                            $enrollment->confirmed_at = now();
                        }
                        $enrollment->save();

                        // Activate student account if needed
                        User::query()
                            ->where('id', (int) $enrollment->student_user_id)
                            ->where('status', 'disabled')
                            ->update(['status' => 'active']);
                    }
                }
            }

            $this->auditLogService->log(
                action: 'billing.clearance_approved',
                entityType: 'billing',
                entityId: (int) $billing->id,
                oldValues: ['clearance_status' => 'pending_approval'],
                newValues: ['clearance_status' => 'cleared'],
                schoolId: (int) $billing->school_id,
                actorUserId: $registrarUserId,
                actorRoleCode: 'registrar_staff',
            );

            return $billing;
        });

        return $updated;
    }

    public function allBillingsClearedForSemester(int $schoolId, int $studentUserId, int $semesterId): bool
    {
        // Check if there are any billings that are:
        // 1. Payment verified BUT clearance not yet cleared (pending_approval or not_cleared)
        // OR
        // 2. Payment not yet verified
        //
        // We only consider billings that are relevant to enrollment clearance:
        // - If payment_status is 'verified', clearance_status must be 'cleared'
        // - Unpaid billings that have clearance_status = 'not_cleared' are ignored (they're just unpaid bills)
        // - Unpaid billings that have clearance_status = 'pending_approval' means finance tried to clear them, so they count

        return Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->where(function ($query): void {
                // Case 1: Payment is verified but clearance is not cleared yet
                $query->where(function ($q): void {
                    $q->where('payment_status', 'verified')
                        ->whereIn('clearance_status', ['not_cleared', 'pending_approval']);
                })
                // Case 2: Clearance is pending approval (regardless of payment status)
                // This means finance issued a clearance that needs registrar approval
                    ->orWhere('clearance_status', 'pending_approval');
            })
            ->doesntExist();
    }

    private function shouldSkipRuleBecauseAlreadyBilledOnce(BillingRule $rule, Enrollment $enrollment, string $billingFrequency): bool
    {
        if ($billingFrequency !== 'once') {
            return false;
        }

        return Billing::query()
            ->where('school_id', (int) $enrollment->school_id)
            ->where('student_user_id', (int) $enrollment->student_user_id)
            ->where('charge_type', (string) $rule->charge_type)
            ->where('description', (string) $rule->description)
            ->where('payment_status', '!=', 'void')
            ->exists();
    }

    /**
     * Yearly group fees: one billing per academic year (not one per term in the same year).
     */
    private function shouldSkipYearlyBecauseAlreadyBilledInAcademicYear(BillingRule $rule, Enrollment $enrollment, string $billingFrequency): bool
    {
        if ($billingFrequency !== 'yearly') {
            return false;
        }

        $semester = Semester::query()
            ->whereKey((int) $enrollment->semester_id)
            ->first(['id', 'academic_year_id']);
        if ($semester === null || $semester->academic_year_id === null) {
            return false;
        }

        $academicYearId = (int) $semester->academic_year_id;

        return Billing::query()
            ->where('school_id', (int) $enrollment->school_id)
            ->where('student_user_id', (int) $enrollment->student_user_id)
            ->where('billing_rule_id', (int) $rule->id)
            ->where('payment_status', '!=', 'void')
            ->whereIn('semester_id', Semester::query()
                ->where('school_id', (int) $enrollment->school_id)
                ->where('academic_year_id', $academicYearId)
                ->select('id'))
            ->exists();
    }

    private function billingGroupMatchesEnrollment(BillingGroup $group, StudentProfile $profile, Enrollment $enrollment, string $applicantType): bool
    {
        if ($group->semester_id !== null && (int) $group->semester_id !== (int) $enrollment->semester_id) {
            return false;
        }

        $scopeType = (string) ($group->scope_type ?? ($group->program_id ? 'program' : 'all'));

        $appScope = (string) ($group->applicant_type_scope ?? 'all');
        if ($appScope !== 'all' && $appScope !== $applicantType) {
            // By-program "Regular" fees (e.g. lab for BSIT) should still apply to transferees in that program;
            // school-wide "Regular" groups stay regular-only (scope_type !== program).
            $regularProgramIncludesTransferee = $appScope === 'regular'
                && $applicantType === 'transferee'
                && $scopeType === 'program'
                && $group->program_id !== null
                && (int) $group->program_id === (int) $profile->program_id;
            if (! $regularProgramIncludesTransferee) {
                return false;
            }
        }

        if ($scopeType === 'program') {
            if ($group->program_id === null || (int) $group->program_id !== (int) $profile->program_id) {
                return false;
            }
        }

        if ($group->year_level !== null && trim((string) $group->year_level) !== '') {
            if ($profile->year_level === null) {
                return false;
            }
            if (! $this->groupYearLevelMatches((string) $group->year_level, (int) $profile->year_level)) {
                return false;
            }
        }

        return true;
    }

    private function groupYearLevelMatches(string $groupYearLabel, int $profileYearLevel): bool
    {
        $g = strtolower(trim($groupYearLabel));
        if (preg_match('/^(\d+)/', $g, $m)) {
            return (int) $m[1] === $profileYearLevel;
        }

        return match ($profileYearLevel) {
            1 => str_contains($g, '1st') || str_contains($g, 'first') || str_contains($g, 'grade 1'),
            2 => str_contains($g, '2nd') || str_contains($g, 'second') || str_contains($g, 'grade 2'),
            3 => str_contains($g, '3rd') || str_contains($g, 'third') || str_contains($g, 'grade 3'),
            4 => str_contains($g, '4th') || str_contains($g, 'fourth') || str_contains($g, 'grade 4'),
            5 => str_contains($g, '5th') || str_contains($g, 'fifth') || str_contains($g, 'grade 5'),
            default => false,
        };
    }
}
