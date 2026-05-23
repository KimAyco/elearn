<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Billing;
use App\Models\BillingCategory;
use App\Models\BillingGroup;
use App\Models\BillingGroupItem;
use App\Models\BillingQueueItem;
use App\Models\BillingRule;
use App\Models\CashierPayment;
use App\Models\CashierCatalogItem;
use App\Models\ClassBreakBlock;
use App\Models\ClassDayProfile;
use App\Models\ClassGenerationRun;
use App\Models\ClassGroup;
use App\Models\ClassSession;
use App\Models\College;
use App\Models\Department;
use App\Models\Discount;
use App\Models\Enrollment;
use App\Models\FinanceFeeSetting;
use App\Models\FinanceSetting;
use App\Models\Grade;
use App\Models\LmsAttendanceEntry;
use App\Models\LmsAttendanceSession;
use App\Models\LmsClassroomMeeting;
use App\Models\LmsCourseCardCustomization;
use App\Models\LmsLesson;
use App\Models\LmsModule;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\Payment;
use App\Models\Program;
use App\Models\ProgramCurriculumItem;
use App\Models\ProgramProspectus;
use App\Models\ProgramProspectusItem;
use App\Models\RegistrarDocumentRequest;
use App\Models\RegistrarDocumentType;
use App\Models\Role;
use App\Models\Scholarship;
use App\Models\School;
use App\Models\SchoolBillingTemplate;
use App\Models\SchoolBillingTemplateGroup;
use App\Models\SchoolBillingTemplateLine;
use App\Models\SchoolProfile;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentCourseStatusOverride;
use App\Models\StudentProfile;
use App\Models\StudentWallet;
use App\Models\Subject;
use App\Models\SubjectOffering;
use App\Models\SubjectOfferingGradeScheme;
use App\Models\User;
use App\Models\UserRole;
use App\Services\BillingSetupReplicationService;
use App\Services\BillingWorkflowService;
use App\Services\ClassesSchedulingService;
use App\Services\CurriculumSequenceStatusService;
use App\Services\EnrollmentWorkflowService;
use App\Services\GoogleMeetService;
use App\Services\GradeSchemeService;
use App\Services\GradeWorkflowService;
use App\Services\GroqAcademicSetupService;
use App\Services\PayMongoService;
use App\Services\StudentEnrollmentGateService;
use App\Support\GradeApprovalVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;

class PortalController extends Controller
{
    public function __construct(
        private readonly EnrollmentWorkflowService $enrollmentWorkflowService,
        private readonly BillingWorkflowService $billingWorkflowService,
        private readonly BillingSetupReplicationService $billingSetupReplicationService,
        private readonly GradeWorkflowService $gradeWorkflowService,
        private readonly GradeSchemeService $gradeSchemeService,
        private readonly ClassesSchedulingService $classesSchedulingService,
        private readonly PayMongoService $payMongoService,
        private readonly GoogleMeetService $googleMeetService,
        private readonly StudentEnrollmentGateService $studentEnrollmentGateService,
        private readonly CurriculumSequenceStatusService $curriculumSequenceStatusService,
    ) {}

    public function dashboard(Request $request): View
    {
        $roleCodes = (array) $request->session()->get('role_codes', []);
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $teachableSubjects = collect();
        $teacherWeeklyScheduleRows = collect();
        $teacherWeeklyScheduleSummary = [
            'total_sessions' => 0,
            'days_covered' => 0,
            'subjects' => 0,
            'class_groups' => 0,
        ];

        $needsProgramEnrollment = false;
        $openEnrollmentSemesterName = null;
        $studentProfile = null;
        $myEnrollments = null;
        $studentScheduleRows = null;
        $showTransfereeDashboardEnrollmentCard = false;
        $transfereeDashboardMissingSubjectCount = 0;
        $showTransfereeAwaitingRegistrarManualEnrollment = false;
        $dashboardTuitionReviewUrl = null;
        $dashboardTuitionBalanceLabel = null;
        $upcomingTasks = collect();

        if (in_array('student', $roleCodes, true) && $schoolId > 0 && $userId > 0) {
            $semester = $this->resolveEnrollmentSemester($schoolId);
            $openEnrollmentSemesterName = $semester?->name;

            $studentProfile = StudentProfile::query()
                ->with(['program:id,code,name'])
                ->where('school_id', $schoolId)
                ->where('user_id', $userId)
                ->first();
            $hasStudentProfile = $studentProfile !== null;

            $hasAnyCurrentSemesterEnrollment = false;
            if ($semester !== null) {
                $hasAnyCurrentSemesterEnrollment = Enrollment::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $userId)
                    ->where('semester_id', (int) $semester->id)
                    ->whereIn('status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
                    ->exists();
            }

            $needsProgramEnrollment = (! $hasStudentProfile) || (! $hasAnyCurrentSemesterEnrollment);

            [$myEnrollments, $studentScheduleRows] = $this->loadStudentEnrollmentsAndWeeklyClassSessions($schoolId, $userId);

            $canRegistrarViewAllRecords = in_array('registrar_staff', $roleCodes, true)
                || in_array('registrar', $roleCodes, true)
                || in_array('school_admin', $roleCodes, true);

            if (! $canRegistrarViewAllRecords) {
                $dashTransfereeGate = $this->studentEnrollmentGateService->resolveTransfereeEnrollmentGate($schoolId, $userId);
                $dashEnrollmentReqGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $userId);
                if ((bool) ($dashTransfereeGate['is_transferee'] ?? false)
                    && (bool) ($dashTransfereeGate['can_proceed'] ?? true)
                    && (bool) ($dashEnrollmentReqGate['can_proceed'] ?? true)
                    && ($studentProfile === null || $studentProfile->transferee_manual_enrollment_completed_at === null)) {
                    $showTransfereeAwaitingRegistrarManualEnrollment = true;
                }
            }

            if (! $canRegistrarViewAllRecords
                && $semester !== null
                && $hasStudentProfile
                && (int) ($studentProfile->year_level ?? 0) > 0
                && $studentProfile->program_id !== null) {
                $transfereeGate = $this->studentEnrollmentGateService->resolveTransfereeEnrollmentGate($schoolId, $userId);
                $enrollmentRequirementGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $userId);
                if ((bool) ($transfereeGate['is_transferee'] ?? false)
                    && (bool) ($transfereeGate['can_proceed'] ?? true)
                    && (bool) ($enrollmentRequirementGate['can_proceed'] ?? true)
                    && $studentProfile->transferee_manual_enrollment_completed_at !== null) {
                    $scheduleYear = $this->resolveTransfereeSelfServiceScheduleYearLevel(
                        $schoolId,
                        $userId,
                        (int) $studentProfile->program_id,
                        (int) $studentProfile->year_level,
                        $semester,
                    );
                    $missingSelf = $this->resolveTransfereeSelfServiceMissingSubjectIds(
                        $schoolId,
                        $userId,
                        (int) $studentProfile->program_id,
                        $scheduleYear,
                        $semester,
                    );
                    if ($missingSelf !== []) {
                        $showTransfereeDashboardEnrollmentCard = true;
                        $transfereeDashboardMissingSubjectCount = count($missingSelf);
                    }
                }
            }

            if ($semester !== null) {
                $tuitionBilling = Billing::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $userId)
                    ->where('semester_id', (int) $semester->id)
                    ->where('charge_type', 'tuition')
                    ->orderByDesc('id')
                    ->first();
                if ($tuitionBilling !== null) {
                    $remaining = $this->billingWorkflowService->billingUnallocatedOwed($tuitionBilling);
                    $payStatus = (string) $tuitionBilling->payment_status;
                    if ($remaining > 0.0001 && ! in_array($payStatus, ['verified', 'waived'], true)) {
                        $dashboardTuitionReviewUrl = url('/tenant/billing/'.(int) $tuitionBilling->id.'/review');
                        $dashboardTuitionBalanceLabel = number_format($remaining, 2);
                    }
                }
            }

            if ($showTransfereeAwaitingRegistrarManualEnrollment) {
                $needsProgramEnrollment = false;
            }

            $studentCourseRows = $myEnrollments
                ? $myEnrollments
                    ->map(function (Enrollment $enrollment): ?array {
                        $subject = $enrollment->offering?->subject;
                        $identifier = (string) ($enrollment->section?->identifier ?? '');
                        $classGroupId = $this->extractClassGroupIdFromSectionIdentifier($identifier);
                        if (! $subject || $classGroupId <= 0) {
                            return null;
                        }

                        return [
                            'class_group_id' => $classGroupId,
                            'subject_id' => (int) ($subject->id ?? 0),
                            'subject_code' => (string) ($subject->code ?? ''),
                            'subject_title' => (string) ($subject->title ?? 'Subject'),
                        ];
                    })
                    ->filter()
                    ->unique(fn (array $row): string => ((int) $row['class_group_id']).'|'.((int) $row['subject_id']))
                    ->values()
                : collect();

            if ($studentCourseRows->isNotEmpty()) {
                $keys = $studentCourseRows->mapWithKeys(fn (array $row): array => [
                    ((int) $row['class_group_id']).'|'.((int) $row['subject_id']) => $row,
                ]);

                $classGroupIds = $studentCourseRows->pluck('class_group_id')->unique()->values()->all();
                $subjectIds = $studentCourseRows->pluck('subject_id')->unique()->values()->all();

                $quizTasks = LmsQuiz::query()
                    ->where('school_id', $schoolId)
                    ->where('is_published', true)
                    ->whereIn('class_group_id', $classGroupIds)
                    ->whereIn('subject_id', $subjectIds)
                    ->where(function ($q): void {
                        $q->whereNotNull('closes_at')
                            ->orWhereNotNull('due_date');
                    })
                    ->orderByRaw('COALESCE(closes_at, due_date) asc')
                    ->get()
                    ->filter(function (LmsQuiz $quiz) use ($keys): bool {
                        return $keys->has(((int) $quiz->class_group_id).'|'.((int) $quiz->subject_id));
                    });

                if ($quizTasks->isNotEmpty()) {
                    $quizIds = $quizTasks->pluck('id')->map(fn ($id): int => (int) $id)->all();
                    $attemptedQuizIdSet = LmsQuizAttempt::query()
                        ->where('student_user_id', $userId)
                        ->whereIn('quiz_id', $quizIds)
                        ->whereIn('status', ['submitted', 'graded'])
                        ->pluck('quiz_id')
                        ->map(fn ($id): int => (int) $id)
                        ->unique()
                        ->flip();

                    $upcomingTasks = $quizTasks
                        ->filter(function (LmsQuiz $quiz) use ($attemptedQuizIdSet): bool {
                            return ! $attemptedQuizIdSet->has((int) $quiz->id);
                        })
                        ->map(function (LmsQuiz $quiz) use ($keys): array {
                            $deadline = $quiz->closes_at ?? $quiz->due_date;
                            $meta = $keys->get(((int) $quiz->class_group_id).'|'.((int) $quiz->subject_id), []);
                            $daysLeft = max(0, now()->startOfDay()->diffInDays($deadline->copy()->startOfDay(), false));
                            $priority = $daysLeft <= 2 ? 'high' : ($daysLeft <= 7 ? 'medium' : 'low');

                            return [
                                'title' => 'Take quiz: '.(string) $quiz->title,
                                'subject' => (string) ($meta['subject_code'] ?? 'SUBJ'),
                                'subject_name' => (string) ($meta['subject_title'] ?? 'Subject'),
                                'deadline_label' => $deadline->timezone(config('app.timezone'))->format('M d, Y'),
                                'deadline_iso' => $deadline->toDateString(),
                                'priority' => $priority,
                            ];
                        })
                        ->take(12)
                        ->values();
                }
            }
        }

        if (in_array('teacher', $roleCodes, true) && $schoolId > 0 && $userId > 0) {
            $teachableSubjects = $this->fetchTeachableSubjects($schoolId, $userId);

            $teacherWeeklyScheduleRows = ClassSession::query()
                ->with(['subject:id,code,title', 'classGroup:id,name'])
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(function (ClassSession $session): array {
                    $dayLabel = match ((int) $session->day_of_week) {
                        1 => 'Monday',
                        2 => 'Tuesday',
                        3 => 'Wednesday',
                        4 => 'Thursday',
                        5 => 'Friday',
                        6 => 'Saturday',
                        7 => 'Sunday',
                        default => 'Day '.(int) $session->day_of_week,
                    };

                    $startTime = substr((string) $session->start_time, 0, 5);
                    $endTime = substr((string) $session->end_time, 0, 5);
                    $startMin = ((int) substr((string) $session->start_time, 0, 2) * 60) + (int) substr((string) $session->start_time, 3, 2);
                    $endMin = ((int) substr((string) $session->end_time, 0, 2) * 60) + (int) substr((string) $session->end_time, 3, 2);

                    return [
                        'day_order' => (int) $session->day_of_week,
                        'day_label' => $dayLabel,
                        'time_label' => $startTime.' - '.$endTime,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'start_min' => $startMin,
                        'end_min' => $endMin,
                        'subject_code' => (string) ($session->subject?->code ?? 'N/A'),
                        'subject_title' => (string) ($session->subject?->title ?? 'Untitled Subject'),
                        'class_group' => (string) ($session->classGroup?->name ?? 'N/A'),
                        'session_type' => strtoupper((string) ($session->session_type ?? 'CLASS')),
                    ];
                })
                ->values();

            $teacherWeeklyScheduleSummary = [
                'total_sessions' => (int) $teacherWeeklyScheduleRows->count(),
                'days_covered' => (int) $teacherWeeklyScheduleRows->pluck('day_order')->unique()->count(),
                'subjects' => (int) $teacherWeeklyScheduleRows->pluck('subject_code')->unique()->count(),
                'class_groups' => (int) $teacherWeeklyScheduleRows->pluck('class_group')->filter(fn ($name): bool => trim((string) $name) !== '')->unique()->count(),
            ];
        }

        $adminMetrics = null;
        if (in_array('school_admin', $roleCodes, true) && $schoolId > 0) {
            $adminMetrics = $this->buildSchoolAdminDashboardMetrics($schoolId);
        }

        $deanGradeReviewPendingCount = null;
        if (GradeApprovalVisibility::canAccessGradeApproval($request) && $schoolId > 0) {
            $actorUserId = (int) $request->attributes->get('actor_user_id');
            $deanDepartmentIds = UserRole::query()
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.school_id', $schoolId)
                ->where('user_roles.user_id', $actorUserId)
                ->where('user_roles.is_active', true)
                ->where('roles.code', 'dean')
                ->whereNotNull('user_roles.department_id')
                ->pluck('user_roles.department_id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->values();

            $deanGradeReviewPendingCount = (int) Grade::query()
                ->where('school_id', $schoolId)
                ->where('status', 'submitted')
                ->where(function ($q) use ($deanDepartmentIds, $schoolId): void {
                    if ($deanDepartmentIds->isEmpty()) {
                        return;
                    }

                    $q->whereHas('offering.subject', function ($subjectQ) use ($deanDepartmentIds): void {
                        $subjectQ->whereIn('department_id', $deanDepartmentIds->all());
                    })->orWhereHas('student.studentProfile', function ($profileQ) use ($deanDepartmentIds, $schoolId): void {
                        $profileQ->where('school_id', $schoolId)
                            ->where(function ($deptQ) use ($deanDepartmentIds): void {
                                $deptQ->whereIn('department_id', $deanDepartmentIds->all())
                                    ->orWhereHas('program', function ($programQ) use ($deanDepartmentIds): void {
                                        $programQ->whereIn('department_id', $deanDepartmentIds->all());
                                    });
                            });
                    });
                })
                ->count();
        }

        return view('tenant.dashboard', [
            'roleCodes' => $roleCodes,
            'needsProgramEnrollment' => $needsProgramEnrollment,
            'openEnrollmentSemesterName' => $openEnrollmentSemesterName,
            'studentProfile' => $studentProfile,
            'myEnrollments' => $myEnrollments,
            'studentScheduleRows' => $studentScheduleRows,
            'showTransfereeDashboardEnrollmentCard' => $showTransfereeDashboardEnrollmentCard,
            'transfereeDashboardMissingSubjectCount' => $transfereeDashboardMissingSubjectCount,
            'showTransfereeAwaitingRegistrarManualEnrollment' => $showTransfereeAwaitingRegistrarManualEnrollment,
            'dashboardTuitionReviewUrl' => $dashboardTuitionReviewUrl,
            'dashboardTuitionBalanceLabel' => $dashboardTuitionBalanceLabel,
            'upcomingTasks' => $upcomingTasks,
            'teachableSubjects' => $teachableSubjects,
            'teacherWeeklyScheduleRows' => $teacherWeeklyScheduleRows,
            'teacherWeeklyScheduleSummary' => $teacherWeeklyScheduleSummary,
            'adminMetrics' => $adminMetrics,
            'deanGradeReviewPendingCount' => $deanGradeReviewPendingCount,
        ]);
    }

    /**
     * Build the analytics + KPI snapshot used by the school admin dashboard.
     *
     * Keeps everything school-scoped and resilient to empty datasets so the
     * dashboard renders cleanly on a fresh tenant without any transactions.
     */
    private function buildSchoolAdminDashboardMetrics(int $schoolId): array
    {
        $usersInRole = function (string $roleCode) use ($schoolId): int {
            return (int) DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.school_id', $schoolId)
                ->where('user_roles.is_active', true)
                ->where('roles.code', $roleCode)
                ->distinct()
                ->count('user_roles.user_id');
        };

        $totalStudents = $usersInRole('student');
        $totalTeachers = $usersInRole('teacher');
        $totalStaff = (int) DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->whereNotIn('roles.code', ['student'])
            ->distinct()
            ->count('user_roles.user_id');

        $activeSemester = $this->resolveEnrollmentSemester($schoolId);
        $activeEnrollments = 0;
        if ($activeSemester !== null) {
            $activeEnrollments = (int) Enrollment::query()
                ->where('school_id', $schoolId)
                ->where('semester_id', (int) $activeSemester->id)
                ->whereIn('status', ['enrolled', 'registrar_confirmed', 'payment_verified'])
                ->count();
        }

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $lastMonthStart = now()->subMonth()->startOfMonth();
        $lastMonthEnd = now()->subMonth()->endOfMonth();

        $verifiedPaymentsBase = Payment::query()
            ->where('school_id', $schoolId)
            ->where('status', 'verified');

        $revenueAllTime = (float) (clone $verifiedPaymentsBase)->sum('amount');
        $revenueThisMonth = (float) (clone $verifiedPaymentsBase)
            ->whereBetween('verified_at', [$monthStart, $monthEnd])
            ->sum('amount');
        $revenueLastMonth = (float) (clone $verifiedPaymentsBase)
            ->whereBetween('verified_at', [$lastMonthStart, $lastMonthEnd])
            ->sum('amount');
        $verifiedPaymentsThisMonth = (int) (clone $verifiedPaymentsBase)
            ->whereBetween('verified_at', [$monthStart, $monthEnd])
            ->count();

        $revenueChange = null;
        if ($revenueLastMonth > 0) {
            $revenueChange = (($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100.0;
        } elseif ($revenueThisMonth > 0) {
            $revenueChange = 100.0;
        }

        $outstandingBalance = (float) Billing::query()
            ->where('school_id', $schoolId)
            ->whereIn('payment_status', ['unpaid', 'partial', 'pending'])
            ->sum(DB::raw('GREATEST(amount_due - amount_paid, 0)'));

        $pendingVerifications = (int) Payment::query()
            ->where('school_id', $schoolId)
            ->where('status', 'submitted')
            ->count();

        $pendingDocumentRequests = 0;
        try {
            $pendingDocumentRequests = (int) DB::table('registrar_document_requests')
                ->where('school_id', $schoolId)
                ->whereIn('status', ['submitted', 'ready_for_billing'])
                ->count();
        } catch (\Throwable $e) {
            $pendingDocumentRequests = 0;
        }

        $pendingClearances = (int) Billing::query()
            ->where('school_id', $schoolId)
            ->where('payment_status', 'verified')
            ->where('clearance_status', 'not_cleared')
            ->count();

        $trendMonths = collect(range(5, 0))->map(function (int $offset): array {
            $base = now()->subMonths($offset)->startOfMonth();

            return [
                'key' => $base->format('Y-m'),
                'label' => $base->format('M'),
                'year' => (int) $base->format('Y'),
                'start' => $base->copy()->startOfMonth(),
                'end' => $base->copy()->endOfMonth(),
                'amount' => 0.0,
            ];
        });

        $trendStart = $trendMonths->first()['start'];
        $trendEnd = $trendMonths->last()['end'];

        $trendRows = Payment::query()
            ->where('school_id', $schoolId)
            ->where('status', 'verified')
            ->whereBetween('verified_at', [$trendStart, $trendEnd])
            ->selectRaw("DATE_FORMAT(verified_at, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym')
            ->all();

        $revenueTrend = $trendMonths->map(function (array $row) use ($trendRows): array {
            $row['amount'] = (float) ($trendRows[$row['key']] ?? 0);
            unset($row['start'], $row['end']);

            return $row;
        })->values()->all();

        $revenueByType = Billing::query()
            ->where('school_id', $schoolId)
            ->where('amount_paid', '>', 0)
            ->selectRaw('charge_type, SUM(amount_paid) as total')
            ->groupBy('charge_type')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row): array {
                $type = (string) ($row->charge_type ?? 'other');
                $label = match ($type) {
                    'tuition' => 'Tuition',
                    'misc' => 'Miscellaneous',
                    'document' => 'Document Fees',
                    'penalty' => 'Penalties',
                    'other' => 'Other',
                    default => ucwords(str_replace('_', ' ', $type)),
                };

                return [
                    'type' => $type,
                    'label' => $label,
                    'amount' => (float) $row->total,
                ];
            })
            ->values()
            ->all();

        $recentTransactions = Payment::query()
            ->with(['billing:id,charge_type,description', 'student:id,full_name,email'])
            ->where('school_id', $schoolId)
            ->whereIn('status', ['verified', 'submitted'])
            ->orderByDesc(DB::raw('COALESCE(verified_at, submitted_at, created_at)'))
            ->limit(8)
            ->get()
            ->map(function (Payment $p): array {
                return [
                    'id' => (int) $p->id,
                    'reference' => (string) ($p->reference_no ?? ('#'.$p->id)),
                    'student' => (string) ($p->student?->full_name ?? $p->student?->email ?? '—'),
                    'description' => (string) ($p->billing?->description ?? ucfirst((string) ($p->billing?->charge_type ?? 'Payment'))),
                    'charge_type' => (string) ($p->billing?->charge_type ?? 'other'),
                    'amount' => (float) $p->amount,
                    'status' => (string) $p->status,
                    'when' => optional($p->verified_at ?? $p->submitted_at ?? $p->created_at)?->diffForHumans(),
                ];
            })
            ->all();

        return [
            'revenue_this_month' => $revenueThisMonth,
            'revenue_last_month' => $revenueLastMonth,
            'revenue_change_pct' => $revenueChange,
            'revenue_all_time' => $revenueAllTime,
            'verified_payments_this_month' => $verifiedPaymentsThisMonth,
            'outstanding_balance' => $outstandingBalance,
            'pending_verifications' => $pendingVerifications,
            'pending_document_requests' => $pendingDocumentRequests,
            'pending_clearances' => $pendingClearances,
            'total_students' => $totalStudents,
            'total_teachers' => $totalTeachers,
            'total_staff' => $totalStaff,
            'active_enrollments' => $activeEnrollments,
            'active_semester_name' => $activeSemester?->name,
            'revenue_trend' => $revenueTrend,
            'revenue_by_type' => $revenueByType,
            'recent_transactions' => $recentTransactions,
        ];
    }

    public function lmsPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        $teachableSubjects = $this->fetchTeachableSubjects($schoolId, $userId);

        $weeklySessions = ClassSession::query()
            ->with(['subject', 'classGroup'])
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $userId)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $courseCardCustomizations = [];
        if (! $weeklySessions->isEmpty()) {
            $classGroupIds = $weeklySessions->pluck('classGroup.id')->filter()->unique()->values()->all();
            $subjectIds = $weeklySessions->pluck('subject.id')->filter()->unique()->values()->all();

            $customizations = LmsCourseCardCustomization::query()
                ->where('school_id', $schoolId)
                ->whereIn('class_group_id', $classGroupIds)
                ->whereIn('subject_id', $subjectIds)
                ->get();

            foreach ($customizations as $c) {
                $key = 'cg'.(int) $c->class_group_id.'-sj'.(int) $c->subject_id;
                $courseCardCustomizations[$key] = [
                    'color' => $c->accent_color,
                    'image' => $c->image_data_url,
                ];
            }
        }

        return view('tenant.lms', compact('teachableSubjects', 'weeklySessions', 'courseCardCustomizations'));
    }

    public function saveLmsCourseCardAppearance(
        Request $request,
        ClassGroup $classGroup,
        Subject $subject
    ): JsonResponse {
        $roleCodes = (array) $request->attributes->get('role_codes', []);
        $permissionCodes = (array) $request->attributes->get('permission_codes', []);

        $isTeacherRole = in_array('teacher', $roleCodes, true);
        $hasManagePermission = in_array('teacher.content.manage', $permissionCodes, true);

        if (! $isTeacherRole && ! $hasManagePermission) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        $accentColorRaw = $request->input('accent_color');
        $imageDataUrlRaw = $request->input('image_data_url');

        $accentColorRaw = is_string($accentColorRaw) ? trim($accentColorRaw) : '';
        $imageDataUrlRaw = is_string($imageDataUrlRaw) ? trim($imageDataUrlRaw) : '';

        $accentColor = $accentColorRaw !== '' ? $accentColorRaw : null;
        $imageDataUrl = $imageDataUrlRaw !== '' ? $imageDataUrlRaw : null;

        $isValidHexOrRgb = static function (?string $v): bool {
            if (! $v) {
                return true;
            }
            $hex = preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v) === 1;
            $rgb = preg_match('/^rgb\(\s*(\d{1,3}\s*,){2}\s*\d{1,3}\s*\)$/i', $v) === 1;

            return $hex || $rgb;
        };

        if (! $isValidHexOrRgb($accentColor)) {
            $accentColor = null;
        }
        if ($imageDataUrl !== null && mb_strlen($imageDataUrl) > 2000000) {
            $imageDataUrl = null;
        }

        // If both fields are empty, delete the customization (if any).
        if ($accentColor === null && $imageDataUrl === null) {
            LmsCourseCardCustomization::query()
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->delete();

            return response()->json(['ok' => true]);
        }

        LmsCourseCardCustomization::query()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'class_group_id' => (int) $classGroup->id,
                'subject_id' => (int) $subject->id,
            ],
            [
                'accent_color' => $accentColor,
                'image_data_url' => $imageDataUrl,
                'created_by_user_id' => $request->attributes->get('actor_user_id'),
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function studentLessonsPage(Request $request, ClassGroup $classGroup, Subject $subject): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        $hasEnrollment = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $userId)
            ->whereHas('offering', function ($query) use ($subject): void {
                $query->where('subject_id', (int) $subject->id);
            })
            ->whereHas('section', function ($query) use ($classGroup): void {
                $query->where('identifier', 'CG-'.(int) $classGroup->id);
            })
            ->where('status', 'enrolled')
            ->exists();

        if (! $hasEnrollment) {
            abort(403);
        }

        $modules = LmsModule::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->whereNull('lesson_id')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $lessons = LmsLesson::query()
            ->with(['modules' => fn ($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc')])
            ->with(['quizzes' => fn ($q) => $q->where('is_published', true)->withCount('questions')])
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->orderByRaw('COALESCE(position, 999999) ASC')
            ->orderBy('id', 'asc')
            ->get();

        // Also fetch ungrouped published quizzes
        $ungroupedQuizzes = LmsQuiz::query()
            ->withCount('questions')
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->whereNull('lesson_id')
            ->where('is_published', true)
            ->get();

        $classroomMeeting = null;
        if (Schema::hasTable('lms_classroom_meetings')) {
            $classroomMeeting = LmsClassroomMeeting::query()
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->latest('created_at')
                ->first();
        }
        $attendanceSession = $this->resolveCurrentAttendanceSession($schoolId, $classGroup, $subject);
        $attendanceStatus = $attendanceSession ? $this->attendanceStatusPayload($attendanceSession, $userId) : null;
        $enrolledStudents = collect([User::find($userId)])->filter();
        $attendanceRecordsByStudent = [];
        $attendanceSessionCount = 0;
        if (Schema::hasTable('lms_attendance_sessions') && Schema::hasTable('lms_attendance_entries')) {
            $attendanceSessions = LmsAttendanceSession::query()
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->orderByDesc('opened_at')
                ->get(['id', 'opened_at', 'status']);
            $attendanceSessionCount = $attendanceSessions->count();

            $sessionIds = $attendanceSessions->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $entries = $sessionIds === []
                ? collect()
                : LmsAttendanceEntry::query()
                    ->whereIn('attendance_session_id', $sessionIds)
                    ->get(['attendance_session_id', 'student_user_id', 'marked_at']);

            $entryMap = [];
            foreach ($entries as $entry) {
                $entryMap[(int) $entry->attendance_session_id][(int) $entry->student_user_id] = $entry->marked_at;
            }

            foreach ($enrolledStudents as $student) {
                $studentId = (int) $student->id;
                $allPresentCount = 0;
                $recent = [];

                foreach ($attendanceSessions as $sessionRow) {
                    $sid = (int) $sessionRow->id;
                    $markedAt = $entryMap[$sid][$studentId] ?? null;
                    if ($markedAt) {
                        $allPresentCount++;
                    }
                }

                foreach ($attendanceSessions->take(10) as $sessionRow) {
                    $sid = (int) $sessionRow->id;
                    $markedAt = $entryMap[$sid][$studentId] ?? null;
                    $recent[] = [
                        'session_id' => $sid,
                        'opened_at' => $sessionRow->opened_at,
                        'status' => (string) $sessionRow->status,
                        'present' => (bool) $markedAt,
                        'marked_at' => $markedAt,
                    ];
                }

                $attendanceRecordsByStudent[$studentId] = [
                    'present_count' => $allPresentCount,
                    'absent_count' => max(0, $attendanceSessionCount - $allPresentCount),
                    'recent' => $recent,
                ];
            }
        }

        $courseTeachers = $this->teachersForClassSubject($schoolId, $classGroup, $subject);

        $enrollmentRow = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $userId)
            ->whereHas('offering', function ($query) use ($subject): void {
                $query->where('subject_id', (int) $subject->id);
            })
            ->whereHas('section', function ($query) use ($classGroup): void {
                $query->where('identifier', 'CG-'.(int) $classGroup->id);
            })
            ->where('status', 'enrolled')
            ->first();

        $studentGradeBreakdown = null;
        $showStudentReleasedGradesPanel = false;
        if ($enrollmentRow !== null) {
            $studentGradeRecord = Grade::query()
                ->with(['schemeItemScores'])
                ->where('school_id', $schoolId)
                ->where('enrollment_id', (int) $enrollmentRow->id)
                ->first();
            if ($studentGradeRecord !== null && (string) $studentGradeRecord->status === 'released') {
                $showStudentReleasedGradesPanel = true;
                $studentGradeBreakdown = $this->gradeSchemeService->studentFacingGradeBreakdown($studentGradeRecord);
            }
        }

        $lessonQuizIds = $lessons->flatMap(fn ($l) => collect($l->quizzes ?? [])->pluck('id'));
        $allQuizIds = $lessonQuizIds->merge(collect($ungroupedQuizzes ?? [])->pluck('id'))->unique()->filter()->values()->all();

        $studentQuizAttemptsByQuizId = [];
        if ($allQuizIds !== []) {
            $attemptRows = LmsQuizAttempt::query()
                ->with(['quiz:id,title,show_score_to_students'])
                ->where('student_user_id', $userId)
                ->whereIn('quiz_id', $allQuizIds)
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->get();
            foreach ($attemptRows as $attemptRow) {
                $qid = (int) $attemptRow->quiz_id;
                if (! isset($studentQuizAttemptsByQuizId[$qid])) {
                    $studentQuizAttemptsByQuizId[$qid] = $attemptRow;
                }
            }
        }

        return view('tenant.student-lessons', compact(
            'classGroup',
            'subject',
            'modules',
            'lessons',
            'ungroupedQuizzes',
            'classroomMeeting',
            'attendanceStatus',
            'courseTeachers',
            'studentGradeBreakdown',
            'studentQuizAttemptsByQuizId',
            'showStudentReleasedGradesPanel',
        ));
    }

    public function studentJoinClassroomMeet(Request $request, ClassGroup $classGroup, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        $hasEnrollment = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $userId)
            ->whereHas('offering', function ($query) use ($subject): void {
                $query->where('subject_id', (int) $subject->id);
            })
            ->whereHas('section', function ($query) use ($classGroup): void {
                $query->where('identifier', 'CG-'.(int) $classGroup->id);
            })
            ->where('status', 'enrolled')
            ->exists();

        if (! $hasEnrollment) {
            abort(403);
        }

        if (! Schema::hasTable('lms_classroom_meetings')) {
            abort(404);
        }

        $meeting = LmsClassroomMeeting::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->whereNotNull('meet_link')
            ->latest('created_at')
            ->first();

        if (! $meeting) {
            abort(404);
        }

        if ($meeting->hasScheduledMeetEnded()) {
            $back = url("/tenant/classes/{$classGroup->id}/{$subject->id}");

            return redirect($back)->with('status', 'This meeting has ended. The join link is no longer available.');
        }

        if (! $meeting->isOpenForStudentJoin()) {
            $back = url("/tenant/classes/{$classGroup->id}/{$subject->id}");
            $msg = 'The Google Meet link is only available during the scheduled session.';
            if ($meeting->scheduled_start && now()->lt($meeting->scheduled_start)) {
                $msg = 'This meeting has not started yet. You can join when the scheduled time begins.';
            } elseif ($meeting->restrictsLateEntry()) {
                $deadline = $meeting->studentJoinDeadline();
                if ($deadline && now()->gt($deadline)) {
                    $msg = 'Your teacher limited how long after the start time students may join. That window has closed.';
                }
            } elseif ($meeting->scheduled_start === null || $meeting->scheduled_end === null) {
                $msg = 'This meeting is not scheduled yet. Ask your teacher when you can join.';
            }

            return redirect($back)->with('status', $msg);
        }

        return redirect()->away((string) $meeting->meet_link);
    }

    public function lmsClassDashboard(Request $request, ClassGroup $classGroup, Subject $subject): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        $lessons = LmsLesson::query()
            ->with(['modules' => function ($q): void {
                $q->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc');
            }, 'modules.uploader', 'quizzes' => function ($q): void {
                $q->withCount('questions')
                    ->with(['questions' => function ($questionQuery): void {
                        $questionQuery->orderBy('position')->with('choices');
                    }]);
            }])
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->orderByRaw('COALESCE(position, 999999) ASC')
            ->orderBy('id')
            ->get();

        $ungroupedModules = LmsModule::query()
            ->with('uploader')
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->whereNull('lesson_id')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $ungroupedQuizzes = LmsQuiz::query()
            ->withCount('questions')
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->whereNull('lesson_id')
            ->get();

        // Get enrolled students for this class group and subject
        // Use the same logic as gradebook - fetch via Enrollments
        $enrolledStudents = \App\Models\Enrollment::query()
            ->with(['student.studentProfile'])
            ->where('school_id', $schoolId)
            ->whereHas('offering', function ($q) use ($subject) {
                $q->where('subject_id', (int) $subject->id);
            })
            ->whereHas('section', function ($q) use ($classGroup) {
                $q->where('identifier', 'CG-'.$classGroup->id);
            })
            ->get()
            ->map(function ($enrollment) {
                return $enrollment->student;
            })
            ->filter()
            ->unique('id')
            ->sortBy('full_name')
            ->values();

        $classroomMeeting = null;
        if (Schema::hasTable('lms_classroom_meetings')) {
            $classroomMeeting = LmsClassroomMeeting::query()
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->latest('created_at')
                ->first();
        }
        $attendanceSession = $this->resolveCurrentAttendanceSession($schoolId, $classGroup, $subject);
        $attendanceStatus = $attendanceSession ? $this->attendanceStatusPayload($attendanceSession, $userId) : null;
        $attendanceRecordsByStudent = [];
        $attendanceSessionCount = 0;
        $attendanceSessionsForGrid = collect();
        if (Schema::hasTable('lms_attendance_sessions') && Schema::hasTable('lms_attendance_entries')) {
            $attendanceSessions = LmsAttendanceSession::query()
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->orderByDesc('opened_at')
                ->get(['id', 'opened_at', 'status']);
            $attendanceSessionCount = $attendanceSessions->count();
            $attendanceSessionsForGrid = $attendanceSessions;

            $sessionIds = $attendanceSessions->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $entries = $sessionIds === []
                ? collect()
                : LmsAttendanceEntry::query()
                    ->whereIn('attendance_session_id', $sessionIds)
                    ->get(['attendance_session_id', 'student_user_id', 'marked_at']);

            $entryMap = [];
            foreach ($entries as $entry) {
                $entryMap[(int) $entry->attendance_session_id][(int) $entry->student_user_id] = $entry->marked_at;
            }

            foreach ($enrolledStudents as $student) {
                $studentId = (int) $student->id;
                $allPresentCount = 0;
                $recent = [];
                $bySession = [];

                foreach ($attendanceSessions as $sessionRow) {
                    $sid = (int) $sessionRow->id;
                    $markedAt = $entryMap[$sid][$studentId] ?? null;
                    if ($markedAt) {
                        $allPresentCount++;
                    }

                    $bySession[$sid] = [
                        'present' => (bool) $markedAt,
                        'marked_at' => $markedAt,
                    ];
                }

                foreach ($attendanceSessions->take(10) as $sessionRow) {
                    $sid = (int) $sessionRow->id;
                    $markedAt = $entryMap[$sid][$studentId] ?? null;
                    $recent[] = [
                        'session_id' => $sid,
                        'opened_at' => $sessionRow->opened_at,
                        'status' => (string) $sessionRow->status,
                        'present' => (bool) $markedAt,
                        'marked_at' => $markedAt,
                    ];
                }

                $attendanceRecordsByStudent[$studentId] = [
                    'present_count' => $allPresentCount,
                    'absent_count' => max(0, $attendanceSessionCount - $allPresentCount),
                    'recent' => $recent,
                    'by_session' => $bySession,
                ];
            }
        }

        $courseTeachers = $this->teachersForClassSubject($schoolId, $classGroup, $subject);

        $googleAccountEmail = $this->syncGoogleAccountEmailForUser(User::find($userId));

        $allQuizIds = collect();
        foreach ($lessons as $lessonRow) {
            foreach ($lessonRow->quizzes ?? [] as $lq) {
                $allQuizIds->push((int) $lq->id);
            }
        }
        foreach ($ungroupedQuizzes as $uq) {
            $allQuizIds->push((int) $uq->id);
        }
        $allQuizIds = $allQuizIds->unique()->filter()->values();

        $lmsQuizPendingGrading = [];
        if ($allQuizIds->isNotEmpty()) {
            $pendingGrouped = LmsQuizAttempt::query()
                ->whereIn('quiz_id', $allQuizIds->all())
                ->where('status', 'submitted')
                ->whereNotNull('submitted_at')
                ->with(['student:id,full_name'])
                ->orderByDesc('submitted_at')
                ->get()
                ->groupBy(fn (LmsQuizAttempt $a): int => (int) $a->quiz_id);

            $tz = config('app.timezone');
            foreach ($allQuizIds as $qid) {
                $rows = $pendingGrouped->get($qid, collect());
                $lmsQuizPendingGrading[(int) $qid] = [
                    'count' => $rows->count(),
                    'attempts' => $rows->map(fn (LmsQuizAttempt $a): array => [
                        'id' => (int) $a->id,
                        'student_name' => (string) ($a->student?->full_name ?? 'Student'),
                        'submitted_at' => $a->submitted_at?->timezone($tz)->format('M j, g:i A') ?? '',
                    ])->values()->all(),
                ];
            }
        }

        return view('tenant.lms-class-dashboard', [
            'classGroup' => $classGroup,
            'subject' => $subject,
            'lessons' => $lessons,
            'modules' => $ungroupedModules,
            'ungroupedQuizzes' => $ungroupedQuizzes,
            'enrolledStudents' => $enrolledStudents,
            'classroomMeeting' => $classroomMeeting,
            'attendanceStatus' => $attendanceStatus,
            'attendanceRecordsByStudent' => $attendanceRecordsByStudent,
            'attendanceSessionCount' => $attendanceSessionCount,
            'attendanceSessionsForGrid' => $attendanceSessionsForGrid,
            'courseTeachers' => $courseTeachers,
            'googleAccountEmail' => $googleAccountEmail,
            'lmsQuizPendingGrading' => $lmsQuizPendingGrading,
        ]);
    }

    public function lmsAttendanceRecordPage(Request $request, ClassGroup $classGroup, Subject $subject): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        $enrolledStudents = Enrollment::query()
            ->with(['student.studentProfile'])
            ->where('school_id', $schoolId)
            ->whereHas('offering', function ($q) use ($subject): void {
                $q->where('subject_id', (int) $subject->id);
            })
            ->whereHas('section', function ($q) use ($classGroup): void {
                $q->where('identifier', 'CG-'.(int) $classGroup->id);
            })
            ->get()
            ->map(fn ($enrollment) => $enrollment->student)
            ->filter()
            ->unique('id')
            ->sortBy('full_name')
            ->values();

        $attendanceSessionsForGrid = collect();
        $attendanceSessionCount = 0;
        $attendanceRecordsByStudent = [];
        if (Schema::hasTable('lms_attendance_sessions') && Schema::hasTable('lms_attendance_entries')) {
            $attendanceSessionsForGrid = LmsAttendanceSession::query()
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->orderByDesc('opened_at')
                ->get(['id', 'opened_at', 'status']);
            $attendanceSessionCount = $attendanceSessionsForGrid->count();

            $sessionIds = $attendanceSessionsForGrid->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $entries = $sessionIds === []
                ? collect()
                : LmsAttendanceEntry::query()
                    ->whereIn('attendance_session_id', $sessionIds)
                    ->get(['attendance_session_id', 'student_user_id', 'marked_at']);

            $entryMap = [];
            foreach ($entries as $entry) {
                $entryMap[(int) $entry->attendance_session_id][(int) $entry->student_user_id] = $entry->marked_at;
            }

            foreach ($enrolledStudents as $studentRow) {
                $studentId = (int) $studentRow->id;
                $bySession = [];
                $presentCount = 0;

                foreach ($attendanceSessionsForGrid as $sessionRow) {
                    $sessionId = (int) $sessionRow->id;
                    $markedAt = $entryMap[$sessionId][$studentId] ?? null;
                    $isPresent = (bool) $markedAt;
                    if ($isPresent) {
                        $presentCount++;
                    }
                    $bySession[$sessionId] = [
                        'present' => $isPresent,
                        'marked_at' => $markedAt,
                    ];
                }

                $attendanceRecordsByStudent[$studentId] = [
                    'present_count' => $presentCount,
                    'absent_count' => max(0, $attendanceSessionCount - $presentCount),
                    'by_session' => $bySession,
                ];
            }
        }

        return view('tenant.lms-attendance-record', [
            'classGroup' => $classGroup,
            'subject' => $subject,
            'enrolledStudents' => $enrolledStudents,
            'attendanceSessionsForGrid' => $attendanceSessionsForGrid,
            'attendanceRecordsByStudent' => $attendanceRecordsByStudent,
            'attendanceSessionCount' => $attendanceSessionCount,
        ]);
    }

    public function lmsDocumentEditor(Request $request, ClassGroup $classGroup, Subject $subject): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        $lessons = LmsLesson::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->orderByRaw('COALESCE(position, 999999) ASC')
            ->orderBy('id')
            ->get(['id', 'title']);

        return view('tenant.lms-document-editor', [
            'classGroup' => $classGroup,
            'subject' => $subject,
            'lessons' => $lessons,
            'selectedLessonId' => (string) $request->query('lesson_id', ''),
        ]);
    }

    public function lmsStoreModule(Request $request, ClassGroup $classGroup, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        $payload = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', 'string', 'in:file,link,doc'],
            'file_access_mode' => ['nullable', 'string', 'in:view_only,downloadable'],
            'file' => ['nullable', 'file', 'max:102400'], // Increased to 100MB for videos
            'content' => ['nullable', 'string'], // backward compatibility
            'link_url' => ['nullable', 'string'],
            'doc_content' => ['nullable', 'string'],
            'lesson_id' => ['nullable', 'integer'],
        ]);

        $lessonId = null;
        if (! empty($payload['lesson_id']) && (int) $payload['lesson_id'] > 0) {
            $lesson = LmsLesson::query()
                ->where('id', (int) $payload['lesson_id'])
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->first();
            if (! $lesson) {
                return back()->withErrors(['lesson_id' => 'Invalid lesson selected.']);
            }
            $lessonId = (int) $lesson->id;
        }

        $type = $payload['type'];
        $storedPath = null;
        $originalName = null;
        $mimeType = null;
        $fileSize = 0;
        $content = $payload['content'] ?? null;
        $fileAccessMode = ($type === 'file')
            ? (string) ($payload['file_access_mode'] ?? 'downloadable')
            : 'downloadable';
        if ($type === 'link') {
            $rawLink = (string) ($payload['link_url'] ?? $payload['content'] ?? '');
            $content = $this->normalizeExternalUrl($rawLink);
            if ($content === null) {
                return back()->withErrors(['content' => 'Please enter a link.']);
            }
        } elseif ($type === 'doc') {
            $content = (string) ($payload['doc_content'] ?? $payload['content'] ?? '');
        }

        if ($type === 'file') {
            $file = $request->file('file');
            if (! $file) {
                return back()->withErrors(['file' => 'File is required when type is file.']);
            }
            $dir = "lms/{$schoolId}/class-{$classGroup->id}/subject-{$subject->id}";
            $storedPath = Storage::disk('public')->putFile($dir, $file);
            $originalName = method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : null;
            $mimeType = method_exists($file, 'getClientMimeType') ? $file->getClientMimeType() : null;
            $fileSize = method_exists($file, 'getSize') ? (int) ($file->getSize() ?? 0) : 0;
        }

        LmsModule::query()->create([
            'school_id' => $schoolId,
            'class_group_id' => (int) $classGroup->id,
            'subject_id' => (int) $subject->id,
            'lesson_id' => $lessonId,
            'uploaded_by_user_id' => $userId,
            'type' => $type,
            'file_access_mode' => $fileAccessMode,
            'title' => (string) $payload['title'],
            'description' => $payload['description'] ?? null,
            'content' => $content,
            'file_path' => $storedPath,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ]);

        return redirect("/tenant/lms/classes/{$classGroup->id}/{$subject->id}")
            ->with('status', 'Resource added.');
    }

    public function lmsUpdateModule(Request $request, LmsModule $module): RedirectResponse
    {
        $this->assertCanManageLmsModule($request, $module);

        $rules = [
            'title' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'max:102400'],
        ];
        if ($module->type === 'link') {
            $rules['content'] = ['required', 'string', 'max:2083'];
        } elseif ($module->type === 'doc') {
            $rules['content'] = ['required', 'string'];
        } else {
            $rules['content'] = ['prohibited'];
            $rules['file_access_mode'] = ['required', 'string', 'in:view_only,downloadable'];
        }

        $payload = $request->validate($rules);

        $updates = [
            'title' => (string) $payload['title'],
            'description' => $payload['description'] ?? null,
        ];

        if (in_array($module->type, ['link', 'doc'], true)) {
            if ($module->type === 'link') {
                $normalized = $this->normalizeExternalUrl((string) $payload['content']);
                if ($normalized === null) {
                    return back()->withErrors(['content' => 'Please enter a link.']);
                }
                $updates['content'] = $normalized;
            } else {
                $updates['content'] = (string) $payload['content'];
            }
        }

        if ($module->type === 'file' && $request->hasFile('file')) {
            $file = $request->file('file');
            $schoolId = (int) $module->school_id;
            $dir = "lms/{$schoolId}/class-{$module->class_group_id}/subject-{$module->subject_id}";
            $storedPath = Storage::disk('public')->putFile($dir, $file);
            $oldPath = $module->file_path;
            if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            $updates['file_path'] = $storedPath;
            $updates['original_name'] = method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : null;
            $updates['mime_type'] = method_exists($file, 'getClientMimeType') ? $file->getClientMimeType() : null;
            $updates['file_size'] = method_exists($file, 'getSize') ? (int) ($file->getSize() ?? 0) : 0;
        }
        if ($module->type === 'file') {
            $updates['file_access_mode'] = (string) ($payload['file_access_mode'] ?? 'downloadable');
        }

        $module->update($updates);

        return redirect("/tenant/lms/classes/{$module->class_group_id}/{$module->subject_id}")
            ->with('status', 'Resource updated.');
    }

    public function lmsDestroyModule(Request $request, LmsModule $module): RedirectResponse
    {
        $this->assertCanManageLmsModule($request, $module);

        if ($module->type === 'file') {
            $path = $module->file_path;
            if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $classGroupId = (int) $module->class_group_id;
        $subjectId = (int) $module->subject_id;
        $module->delete();

        return redirect("/tenant/lms/classes/{$classGroupId}/{$subjectId}")
            ->with('status', 'Resource removed.');
    }

    public function lmsStoreClassroomMeeting(Request $request, ClassGroup $classGroup, Subject $subject): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        $payload = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:2000'],
            'meet_link' => ['required', 'string', 'max:2083', 'url'],
        ]);

        $meeting = LmsClassroomMeeting::query()->create([
            'school_id' => $schoolId,
            'class_group_id' => (int) $classGroup->id,
            'subject_id' => (int) $subject->id,
            'title' => (string) $payload['title'],
            'description' => $payload['description'] ?? null,
            'meet_link' => (string) $payload['meet_link'],
            'created_by_user_id' => $userId,
        ]);

        return response()->json([
            'ok' => true,
            'meeting_id' => $meeting->id,
        ]);
    }

    public function lmsOpenAttendance(Request $request, ClassGroup $classGroup, Subject $subject): JsonResponse|RedirectResponse
    {
        [$schoolId, $userId] = $this->assertCanManageClassSubject($request, $classGroup, $subject);

        $payload = $request->validate([
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
        ]);

        if (! Schema::hasTable('lms_attendance_sessions')) {
            return $this->attendanceErrorResponse($request, 'Attendance is not available yet.');
        }

        $now = now();
        $meeting = $this->latestClassroomMeeting($schoolId, $classGroup, $subject);

        $active = $this->resolveCurrentAttendanceSession($schoolId, $classGroup, $subject, true);
        if ($active) {
            return $this->attendanceSuccessResponse($request, 'Attendance is already open.', $active, $userId);
        }

        $duration = (int) $payload['duration_minutes'];
        $requestedClose = $now->copy()->addMinutes($duration);
        $effectiveClose = $requestedClose;

        $session = LmsAttendanceSession::query()->create([
            'school_id' => $schoolId,
            'class_group_id' => (int) $classGroup->id,
            'subject_id' => (int) $subject->id,
            'opened_by_user_id' => $userId,
            'meeting_id' => $meeting ? (int) $meeting->id : null,
            'duration_minutes' => $duration,
            'opened_at' => $now,
            'effective_close_at' => $effectiveClose,
            'status' => 'open',
        ]);

        return $this->attendanceSuccessResponse($request, 'Attendance opened.', $session, $userId);
    }

    public function lmsCloseAttendance(Request $request, ClassGroup $classGroup, Subject $subject): JsonResponse|RedirectResponse
    {
        [$schoolId, $userId] = $this->assertCanManageClassSubject($request, $classGroup, $subject);

        if (! Schema::hasTable('lms_attendance_sessions')) {
            return $this->attendanceErrorResponse($request, 'Attendance is not available yet.');
        }

        $session = $this->resolveCurrentAttendanceSession($schoolId, $classGroup, $subject, true);
        if (! $session) {
            return $this->attendanceErrorResponse($request, 'No active attendance session found.');
        }

        $session->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        return $this->attendanceSuccessResponse($request, 'Attendance closed.', $session->fresh(), $userId);
    }

    public function lmsAttendanceStatus(Request $request, ClassGroup $classGroup, Subject $subject): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! Schema::hasTable('lms_attendance_sessions')) {
            return response()->json(['ok' => true, 'attendance' => null]);
        }

        $session = $this->resolveCurrentAttendanceSession($schoolId, $classGroup, $subject);

        return response()->json([
            'ok' => true,
            'attendance' => $session ? $this->attendanceStatusPayload($session, $userId) : null,
        ]);
    }

    public function studentMarkAttendance(Request $request, ClassGroup $classGroup, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        $hasEnrollment = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $userId)
            ->whereHas('offering', function ($query) use ($subject): void {
                $query->where('subject_id', (int) $subject->id);
            })
            ->whereHas('section', function ($query) use ($classGroup): void {
                $query->where('identifier', 'CG-'.(int) $classGroup->id);
            })
            ->where('status', 'enrolled')
            ->exists();

        if (! $hasEnrollment) {
            abort(403);
        }

        if (! Schema::hasTable('lms_attendance_sessions') || ! Schema::hasTable('lms_attendance_entries')) {
            return redirect()->back()->withErrors(['attendance' => 'Attendance is not available yet.']);
        }

        $session = $this->resolveCurrentAttendanceSession($schoolId, $classGroup, $subject, true);
        if (! $session || ! $session->isOpen()) {
            return redirect()->back()->withErrors(['attendance' => 'Attendance is currently closed.']);
        }

        $alreadyMarked = LmsAttendanceEntry::query()
            ->where('attendance_session_id', (int) $session->id)
            ->where('student_user_id', $userId)
            ->exists();

        if ($alreadyMarked) {
            return redirect()->back()->with('status', 'Attendance already marked.');
        }

        LmsAttendanceEntry::query()->create([
            'attendance_session_id' => (int) $session->id,
            'student_user_id' => $userId,
            'marked_at' => now(),
            'source' => 'student_button',
        ]);

        return redirect()->back()->with('status', 'Attendance marked successfully.');
    }

    public function lmsGoogleAuth(Request $request): RedirectResponse
    {
        $classGroupId = $request->query('class_group_id');
        $subjectId = $request->query('subject_id');

        if ($classGroupId && $subjectId) {
            session(['google_oauth_return' => "/tenant/lms/classes/{$classGroupId}/{$subjectId}"]);
        }

        return redirect($this->googleMeetService->getAuthUrl());
    }

    public function lmsGoogleCallback(Request $request): RedirectResponse
    {
        $userId = (int) $request->attributes->get('actor_user_id');
        $returnUrl = session('google_oauth_return', '/tenant/lms');
        session()->forget('google_oauth_return');

        if ($request->has('error')) {
            return redirect($returnUrl)->with('error', 'Google authentication was cancelled.');
        }

        $code = $request->query('code');
        if (! $code) {
            return redirect($returnUrl)->with('error', 'Invalid Google authorization response.');
        }

        try {
            $token = $this->googleMeetService->authenticate($code);
            $user = User::findOrFail($userId);
            $this->googleMeetService->setAccessToken($token);
            $googleEmail = $this->googleMeetService->fetchGoogleAccountEmail();
            $finalToken = $this->googleMeetService->getClientAccessTokenArray() ?? $token;
            $user->update([
                'google_token' => json_encode($finalToken),
                'google_account_email' => $googleEmail,
            ]);

            return redirect($returnUrl)->with('status', 'Google Calendar connected successfully!');
        } catch (\Exception $e) {
            return redirect($returnUrl)->with('error', 'Failed to connect Google Calendar: '.$e->getMessage());
        }
    }

    public function lmsCreateClassroomMeetingWithGoogle(Request $request, ClassGroup $classGroup, Subject $subject): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            return response()->json(['ok' => false, 'message' => 'Not found.'], 404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                return response()->json(['ok' => false, 'message' => 'Forbidden.'], 403);
            }
        }

        $payload = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'late_entry_minutes' => ['nullable', 'integer', 'min:1', 'max:300'],
        ]);

        $user = User::findOrFail($userId);

        if (! $this->googleMeetService->isTokenValid($user)) {
            return response()->json([
                'ok' => false,
                'needs_auth' => true,
                'auth_url' => url("/tenant/lms/google/auth?class_group_id={$classGroup->id}&subject_id={$subject->id}"),
                'message' => 'Please connect your Google Calendar first.',
            ], 401);
        }

        try {
            $result = $this->googleMeetService->createMeetingWithLink(
                $user,
                $payload['title'],
                $payload['description'] ?? '',
                $payload['start_time'],
                $payload['end_time']
            );

            $meeting = LmsClassroomMeeting::query()->create([
                'school_id' => $schoolId,
                'class_group_id' => (int) $classGroup->id,
                'subject_id' => (int) $subject->id,
                'title' => (string) $payload['title'],
                'description' => $payload['description'] ?? null,
                'meet_link' => $result['meet_link'],
                'google_calendar_html_link' => $result['html_link'] ?? null,
                'scheduled_start' => $payload['start_time'],
                'scheduled_end' => $payload['end_time'],
                'late_entry_minutes' => $payload['late_entry_minutes'] ?? null,
                'google_event_id' => $result['event_id'] ?? null,
                'created_by_user_id' => $userId,
            ]);

            return response()->json([
                'ok' => true,
                'meeting_id' => $meeting->id,
                'meet_link' => $result['meet_link'],
                'google_calendar_html_link' => $result['html_link'] ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function lmsCheckGoogleConnection(Request $request): JsonResponse
    {
        $userId = (int) $request->attributes->get('actor_user_id');
        $user = User::find($userId);

        $connected = $user && $this->googleMeetService->isTokenValid($user);
        $googleAccountEmail = $connected ? $this->syncGoogleAccountEmailForUser($user) : null;

        return response()->json([
            'connected' => $connected,
            'google_account_email' => $googleAccountEmail,
        ]);
    }

    public function lmsStoreLesson(Request $request, ClassGroup $classGroup, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        $payload = $request->validate([
            'title' => ['required', 'string', 'max:140'],
        ]);

        $maxPosition = (int) LmsLesson::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->max('position');

        LmsLesson::query()->create([
            'school_id' => $schoolId,
            'class_group_id' => (int) $classGroup->id,
            'subject_id' => (int) $subject->id,
            'title' => $payload['title'],
            'position' => $maxPosition ? $maxPosition + 1 : 1,
            'created_by_user_id' => $userId,
        ]);

        return redirect("/tenant/lms/classes/{$classGroup->id}/{$subject->id}")
            ->with('status', 'Section created.');
    }

    public function lmsUpdateLesson(Request $request, LmsLesson $lesson): RedirectResponse
    {
        $this->assertCanManageLmsLesson($request, $lesson);

        $payload = $request->validate([
            'title' => ['required', 'string', 'max:140'],
        ]);

        $lesson->update(['title' => $payload['title']]);

        return redirect("/tenant/lms/classes/{$lesson->class_group_id}/{$lesson->subject_id}")
            ->with('status', 'Section updated.');
    }

    public function lmsReorderLessons(Request $request, ClassGroup $classGroup, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        $payload = $request->validate([
            'lesson_ids' => ['required', 'array', 'min:1'],
            'lesson_ids.*' => ['required', 'integer'],
        ]);

        // Keep ordering, but ensure uniqueness.
        $lessonIds = array_values(array_unique(array_map(static fn ($v): int => (int) $v, $payload['lesson_ids'])));

        $lessonCount = LmsLesson::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->whereIn('id', $lessonIds)
            ->count();

        if ($lessonCount !== count($lessonIds)) {
            return redirect("/tenant/lms/classes/{$classGroup->id}/{$subject->id}")
                ->withErrors(['lessons' => 'Invalid section list for reorder.']);
        }

        // Re-position in the order received (1..N).
        foreach ($lessonIds as $index => $lessonId) {
            LmsLesson::query()
                ->where('id', (int) $lessonId)
                ->where('school_id', $schoolId)
                ->update(['position' => $index + 1]);
        }

        return redirect("/tenant/lms/classes/{$classGroup->id}/{$subject->id}")
            ->with('status', 'Sections reordered.');
    }

    public function lmsDestroyLesson(Request $request, LmsLesson $lesson): RedirectResponse
    {
        $this->assertCanManageLmsLesson($request, $lesson);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $classGroupId = (int) $lesson->class_group_id;
        $subjectId = (int) $lesson->subject_id;

        LmsQuiz::query()
            ->where('school_id', $schoolId)
            ->where('lesson_id', (int) $lesson->id)
            ->update([
                'lesson_id' => null,
                // If a section is removed, hide its quizzes from students
                // until the teacher explicitly republishes them.
                'is_published' => false,
            ]);

        $lesson->delete();

        return redirect("/tenant/lms/classes/{$classGroupId}/{$subjectId}")
            ->with('status', 'Section removed.');
    }

    private function assertCanManageLmsLesson(Request $request, LmsLesson $lesson): void
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $lesson->school_id !== $schoolId) {
            abort(404);
        }

        if ($isSchoolAdmin) {
            return;
        }

        $hasTeachingAssignment = ClassSession::query()
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $userId)
            ->where('class_group_id', (int) $lesson->class_group_id)
            ->where('subject_id', (int) $lesson->subject_id)
            ->exists();

        if (! $hasTeachingAssignment) {
            abort(403);
        }
    }

    private function assertCanManageLmsModule(Request $request, LmsModule $module): void
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $module->school_id !== $schoolId) {
            abort(404);
        }

        if ($isSchoolAdmin) {
            return;
        }

        $hasTeachingAssignment = ClassSession::query()
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $userId)
            ->where('class_group_id', (int) $module->class_group_id)
            ->where('subject_id', (int) $module->subject_id)
            ->exists();

        if (! $hasTeachingAssignment) {
            abort(403);
        }
    }

    /**
     * @return array{0:int,1:int}
     */
    private function assertCanManageClassSubject(Request $request, ClassGroup $classGroup, Subject $subject): array
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        if (! $isSchoolAdmin) {
            $hasTeachingAssignment = ClassSession::query()
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $userId)
                ->where('class_group_id', (int) $classGroup->id)
                ->where('subject_id', (int) $subject->id)
                ->exists();

            if (! $hasTeachingAssignment) {
                abort(403);
            }
        }

        return [$schoolId, $userId];
    }

    private function latestClassroomMeeting(int $schoolId, ClassGroup $classGroup, Subject $subject): ?LmsClassroomMeeting
    {
        if (! Schema::hasTable('lms_classroom_meetings')) {
            return null;
        }

        return LmsClassroomMeeting::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->latest('created_at')
            ->first();
    }

    private function resolveCurrentAttendanceSession(int $schoolId, ClassGroup $classGroup, Subject $subject, bool $lock = false): ?LmsAttendanceSession
    {
        if (! Schema::hasTable('lms_attendance_sessions')) {
            return null;
        }

        $query = LmsAttendanceSession::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->latest('id');
        if ($lock) {
            $query->lockForUpdate();
        }

        /** @var LmsAttendanceSession|null $session */
        $session = $query->first();
        if (! $session) {
            return null;
        }

        if ($session->status === 'open' && $session->effective_close_at && now()->gt($session->effective_close_at)) {
            $session->update([
                'status' => 'auto_closed',
                'closed_at' => $session->closed_at ?? now(),
            ]);
            $session = $session->fresh();
        }

        return $session;
    }

    /**
     * @return array<string, mixed>
     */
    private function attendanceStatusPayload(LmsAttendanceSession $session, int $userId): array
    {
        $markedCount = 0;
        $studentMarked = false;
        if (Schema::hasTable('lms_attendance_entries')) {
            $markedCount = LmsAttendanceEntry::query()
                ->where('attendance_session_id', (int) $session->id)
                ->count();
            $studentMarked = LmsAttendanceEntry::query()
                ->where('attendance_session_id', (int) $session->id)
                ->where('student_user_id', $userId)
                ->exists();
        }

        return [
            'id' => (int) $session->id,
            'status' => (string) $session->status,
            'opened_at' => optional($session->opened_at)->toIso8601String(),
            'effective_close_at' => optional($session->effective_close_at)->toIso8601String(),
            'closed_at' => optional($session->closed_at)->toIso8601String(),
            'duration_minutes' => (int) $session->duration_minutes,
            'marked_count' => $markedCount,
            'student_marked' => $studentMarked,
            'is_open' => $session->isOpen(),
        ];
    }

    private function attendanceErrorResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return redirect()->back()->withErrors(['attendance' => $message]);
    }

    private function attendanceSuccessResponse(Request $request, string $message, LmsAttendanceSession $session, int $userId): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'attendance' => $this->attendanceStatusPayload($session, $userId),
            ]);
        }

        return redirect()->back()->with('status', $message);
    }

    public function lmsDownloadModule(Request $request, LmsModule $module)
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        if ((int) $module->school_id !== $schoolId) {
            abort(404);
        }
        if ($module->type === 'file' && (string) ($module->file_access_mode ?? 'downloadable') === 'view_only') {
            return redirect("/tenant/lms/classes/{$module->class_group_id}/{$module->subject_id}")
                ->withErrors(['download' => 'This file is view-only and cannot be downloaded.']);
        }

        $path = $module->file_path;
        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $downloadName = $module->original_name ?: basename($path);

        return Storage::disk('public')->download($path, $downloadName);
    }

    public function lmsViewModule(Request $request, LmsModule $module)
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $module->school_id !== $schoolId) {
            abort(404);
        }

        $path = $module->file_path;
        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $absolutePath = Storage::disk('public')->path($path);
        $mime = (string) ($module->mime_type ?: mime_content_type($absolutePath) ?: 'application/octet-stream');
        $inlineName = $module->original_name ?: basename($path);

        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($inlineName).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function normalizeExternalUrl(string $raw): ?string
    {
        $url = trim($raw);
        if ($url === '') {
            return null;
        }

        $lower = strtolower($url);
        if (
            str_starts_with($lower, 'javascript:') ||
            str_starts_with($lower, 'data:') ||
            str_starts_with($lower, 'vbscript:')
        ) {
            return null;
        }

        if (! preg_match('#^[a-z][a-z0-9+\-.]*://#i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        return $url;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Subject>
     */
    private function fetchTeachableSubjects(int $schoolId, int $teacherUserId)
    {
        $teachableSubjectIds = DB::table('teacher_subjects')
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $teacherUserId)
            ->distinct()
            ->pluck('subject_id')
            ->map(fn ($id): int => (int) $id)
            ->values();

        if ($teachableSubjectIds->isEmpty()) {
            return collect();
        }

        return Subject::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $teachableSubjectIds->all())
            ->orderBy('code')
            ->get();
    }

    /**
     * Calendar events are created on this Google account; teachers must open Meet signed in as this user to be host.
     */
    private function syncGoogleAccountEmailForUser(?User $user): ?string
    {
        if (! $user || empty($user->google_token)) {
            return $user?->google_account_email;
        }
        if (filled($user->google_account_email)) {
            return $user->google_account_email;
        }
        if (! $this->googleMeetService->isTokenValid($user)) {
            return null;
        }
        try {
            $tokenArray = is_string($user->google_token) ? json_decode($user->google_token, true) : $user->google_token;
            if (! is_array($tokenArray)) {
                return null;
            }
            $before = $tokenArray;
            $this->googleMeetService->setAccessToken($tokenArray);
            $email = $this->googleMeetService->fetchGoogleAccountEmail();
            $this->googleMeetService->persistRefreshedTokenIfChanged($user, $before);
            if ($email) {
                $user->forceFill(['google_account_email' => $email])->saveQuietly();
            }

            return $email ?? $user->fresh()->google_account_email;
        } catch (\Throwable $e) {
            return $user->google_account_email;
        }
    }

    /**
     * Teachers linked to this class + subject via scheduled class sessions.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function teachersForClassSubject(int $schoolId, ClassGroup $classGroup, Subject $subject)
    {
        return ClassSession::query()
            ->where('school_id', $schoolId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->whereNotNull('teacher_user_id')
            ->with('teacher')
            ->get()
            ->map(fn (ClassSession $session): ?User => $session->teacher)
            ->filter()
            ->unique('id')
            ->values();
    }

    public function classPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $currentSemester = $this->resolveEnrollmentSemester($schoolId);

        if ($currentSemester === null) {
            $currentTermCode = strtoupper((string) ($request->session()->get('tenant_current_term_code') ?? ''));
            $activeAcademicYearId = AcademicYear::query()
                ->where('school_id', $schoolId)
                ->where('status', 'active')
                ->value('id');

            if ($activeAcademicYearId && in_array($currentTermCode, $this->allowedTermCodes(), true)) {
                $currentSemester = Semester::query()
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', (int) $activeAcademicYearId)
                    ->where('term_code', $currentTermCode)
                    ->orderByDesc('id')
                    ->first();
            }
        }

        if ($currentSemester === null) {
            $currentSemester = Semester::query()
                ->where('school_id', $schoolId)
                ->whereIn(
                    'id',
                    Enrollment::query()
                        ->where('school_id', $schoolId)
                        ->where('student_user_id', $userId)
                        ->whereIn('status', ['enrolled'])
                        ->select('semester_id')
                )
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->first();
        }

        $enrollmentsQuery = Enrollment::query()
            ->with(['offering.subject', 'offering.semester', 'section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $userId)
            ->orderByDesc('id');

        if ($currentSemester !== null) {
            $enrollmentsQuery->where('semester_id', (int) $currentSemester->id);
        } else {
            // No active semester configured: do not leak classes from past terms.
            $enrollmentsQuery->whereRaw('1 = 0');
        }

        $enrollments = $enrollmentsQuery->get();

        // When we cannot resolve a reference term at all, fall back to the student's latest
        // enrolled semester so misconfigured schools still see courses. When a current term IS
        // resolved (e.g. session Second Semester) but the student has no rows for that term,
        // do not substitute a prior term — they must enroll for the new term.
        if ($enrollments->isEmpty() && $currentSemester === null) {
            $latestEnrolledSemesterId = Enrollment::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->where('status', 'enrolled')
                ->orderByDesc('id')
                ->value('semester_id');

            if ($latestEnrolledSemesterId) {
                $enrollments = Enrollment::query()
                    ->with(['offering.subject', 'offering.semester', 'section'])
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $userId)
                    ->where('semester_id', (int) $latestEnrolledSemesterId)
                    ->orderByDesc('id')
                    ->get();
            }
        }

        $classesEmptyStateTermLabel = trim((string) ($currentSemester?->name ?? ''));

        $classGroupNameById = $this->classGroupNamesForSectionIdentifiers(
            $schoolId,
            $enrollments->pluck('section.identifier')->all()
        );

        $enrollments->each(function (Enrollment $enrollment) use ($classGroupNameById): void {
            $enrollment->setAttribute(
                'class_group_label',
                $this->resolveClassGroupLabelFromSectionIdentifier(
                    $enrollment->section?->identifier,
                    $classGroupNameById
                )
            );
        });

        $activeStatuses = ['enrolled'];

        $classSubjectRows = $enrollments
            ->filter(fn (Enrollment $enrollment): bool => in_array((string) $enrollment->status, $activeStatuses, true))
            ->map(function (Enrollment $enrollment): ?array {
                $subject = $enrollment->offering?->subject;
                $identifier = (string) ($enrollment->section?->identifier ?? '');
                $classGroupId = $this->extractClassGroupIdFromSectionIdentifier($identifier);

                if (! $subject || $classGroupId <= 0) {
                    return null;
                }

                return [
                    'class_group_id' => $classGroupId,
                    'subject_id' => (int) ($subject->id ?? 0),
                    'class_label' => (string) ($enrollment->class_group_label ?? 'N/A'),
                    'subject_code' => (string) ($subject->code ?? ''),
                    'subject_title' => (string) ($subject->title ?? ''),
                    'term_code' => (string) ($enrollment->offering?->semester->term_code ?? ''),
                ];
            })
            ->filter(fn (?array $row): bool => $row !== null && $row['subject_code'] !== '' && ($row['subject_id'] ?? 0) > 0)
            ->unique(fn (array $row): string => ($row['class_group_id'] ?? 0).'|'.($row['subject_id'] ?? 0))
            ->sortBy(fn (array $row): string => strtoupper((string) $row['class_label']).'|'.strtoupper((string) $row['subject_code']))
            ->values();

        if ($classSubjectRows->isNotEmpty()) {
            $courseKeys = $classSubjectRows
                ->mapWithKeys(fn (array $row): array => [
                    ((int) $row['class_group_id']).'|'.((int) $row['subject_id']) => true,
                ]);
            $classGroupIds = $classSubjectRows->pluck('class_group_id')->filter()->unique()->values()->all();
            $subjectIds = $classSubjectRows->pluck('subject_id')->filter()->unique()->values()->all();

            $publishedQuizzes = LmsQuiz::query()
                ->select(['id', 'class_group_id', 'subject_id'])
                ->where('school_id', $schoolId)
                ->where('is_published', true)
                ->whereIn('class_group_id', $classGroupIds)
                ->whereIn('subject_id', $subjectIds)
                ->get()
                ->filter(fn (LmsQuiz $quiz): bool => $courseKeys->has(((int) $quiz->class_group_id).'|'.((int) $quiz->subject_id)))
                ->values();

            $quizIds = $publishedQuizzes->pluck('id')->map(fn ($id): int => (int) $id)->values();
            $submittedAttemptedQuizIds = $quizIds->isEmpty()
                ? collect()
                : LmsQuizAttempt::query()
                    ->where('student_user_id', $userId)
                    ->whereIn('quiz_id', $quizIds->all())
                    ->whereIn('status', ['submitted', 'graded'])
                    ->pluck('quiz_id')
                    ->map(fn ($id): int => (int) $id)
                    ->unique();
            $submittedAttemptedSet = $submittedAttemptedQuizIds->flip();

            $quizzesByCourse = $publishedQuizzes
                ->groupBy(fn (LmsQuiz $quiz): string => ((int) $quiz->class_group_id).'|'.((int) $quiz->subject_id));

            $recentSince = now()->subDays(7);
            $recentModulesByCourse = LmsModule::query()
                ->select(['class_group_id', 'subject_id'])
                ->where('school_id', $schoolId)
                ->whereIn('class_group_id', $classGroupIds)
                ->whereIn('subject_id', $subjectIds)
                ->where('created_at', '>=', $recentSince)
                ->get()
                ->filter(fn (LmsModule $module): bool => $courseKeys->has(((int) $module->class_group_id).'|'.((int) $module->subject_id)))
                ->groupBy(fn (LmsModule $module): string => ((int) $module->class_group_id).'|'.((int) $module->subject_id))
                ->map(fn ($items): int => (int) $items->count());

            $recentQuizzesByCourse = LmsQuiz::query()
                ->select(['class_group_id', 'subject_id'])
                ->where('school_id', $schoolId)
                ->where('is_published', true)
                ->whereIn('class_group_id', $classGroupIds)
                ->whereIn('subject_id', $subjectIds)
                ->where('created_at', '>=', $recentSince)
                ->get()
                ->filter(fn (LmsQuiz $quiz): bool => $courseKeys->has(((int) $quiz->class_group_id).'|'.((int) $quiz->subject_id)))
                ->groupBy(fn (LmsQuiz $quiz): string => ((int) $quiz->class_group_id).'|'.((int) $quiz->subject_id))
                ->map(fn ($items): int => (int) $items->count());

            $classSubjectRows = $classSubjectRows->map(function (array $row) use ($quizzesByCourse, $submittedAttemptedSet, $recentModulesByCourse, $recentQuizzesByCourse): array {
                $key = ((int) ($row['class_group_id'] ?? 0)).'|'.((int) ($row['subject_id'] ?? 0));
                $quizItems = collect($quizzesByCourse->get($key, collect()));
                $totalQuizCount = (int) $quizItems->count();
                $completedQuizCount = (int) $quizItems
                    ->filter(fn (LmsQuiz $quiz): bool => $submittedAttemptedSet->has((int) $quiz->id))
                    ->count();
                $progressPercent = $totalQuizCount > 0
                    ? (int) round(($completedQuizCount / $totalQuizCount) * 100)
                    : 0;
                $recentUpdatesCount = (int) ($recentModulesByCourse->get($key, 0) + $recentQuizzesByCourse->get($key, 0));

                $row['progress_percent'] = max(0, min(100, $progressPercent));
                $row['progress_text'] = $totalQuizCount > 0
                    ? ($completedQuizCount.'/'.$totalQuizCount.' quizzes done')
                    : 'No quizzes yet';
                $row['recent_updates_count'] = $recentUpdatesCount;

                return $row;
            })->values();
        }

        $courseCardCustomizations = [];
        if ($classSubjectRows->isNotEmpty()) {
            $classGroupIds = $classSubjectRows->pluck('class_group_id')->filter()->unique()->values()->all();
            $subjectIds = $classSubjectRows->pluck('subject_id')->filter()->unique()->values()->all();

            $customizations = LmsCourseCardCustomization::query()
                ->where('school_id', $schoolId)
                ->whereIn('class_group_id', $classGroupIds)
                ->whereIn('subject_id', $subjectIds)
                ->get();

            foreach ($customizations as $c) {
                $key = 'cg'.(int) $c->class_group_id.'-sj'.(int) $c->subject_id;
                $courseCardCustomizations[$key] = [
                    'color' => $c->accent_color,
                    'image' => $c->image_data_url,
                ];
            }
        }

        return view('tenant.class', compact(
            'classSubjectRows',
            'courseCardCustomizations',
            'classesEmptyStateTermLabel',
        ));
    }

    public function enrollmentsPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $canRegistrarViewAllRecords = in_array('registrar_staff', $roleCodes, true)
            || in_array('registrar', $roleCodes, true)
            || in_array('school_admin', $roleCodes, true);

        $enrollmentHideProgramYearForm = false;
        $enrollmentProgramSummaryLabel = null;

        $activeEnrollmentStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];

        $semesters = Semester::query()->where('school_id', $schoolId)->orderByDesc('id')->get();
        $sections = Section::query()
            ->with(['offering.subject', 'offering.semester'])
            ->where('school_id', $schoolId)
            ->where('status', 'open')
            ->orderByDesc('id')
            ->get();

        $semesterForStudentEnrollment = $this->resolveEnrollmentSemester($schoolId);
        $studentEnrollmentSemesterIdFilter = $semesterForStudentEnrollment !== null
            ? (int) $semesterForStudentEnrollment->id
            : null;

        [$myEnrollments, $studentWeeklyScheduleRows] = $this->loadStudentEnrollmentsAndWeeklyClassSessions(
            $schoolId,
            $userId,
            $studentEnrollmentSemesterIdFilter
        );

        $studentWeeklyScheduleSummary = [
            'total_sessions' => (int) $studentWeeklyScheduleRows->count(),
            'days_covered' => (int) $studentWeeklyScheduleRows->pluck('day_order')->unique()->count(),
            'subjects' => (int) $studentWeeklyScheduleRows->pluck('subject_code')->unique()->count(),
            'class_groups' => (int) $studentWeeklyScheduleRows->pluck('class_group')->filter(fn ($name): bool => trim((string) $name) !== '')->unique()->count(),
        ];

        // Student weekly schedule table pagination (10 rows/page)
        $studentWeeklyScheduleTable = new LengthAwarePaginator(
            items: $studentWeeklyScheduleRows
                ->forPage((int) $request->query('student_schedule_page', 1), 10)
                ->values(),
            total: $studentWeeklyScheduleRows->count(),
            perPage: 10,
            currentPage: max(1, (int) $request->query('student_schedule_page', 1)),
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'student_schedule_page',
            ]
        );

        $pendingForRegistrar = Enrollment::query()
            ->with(['offering.subject', 'section'])
            ->where('school_id', $schoolId)
            ->whereIn('status', ['billing_pending', 'payment_verified'])
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('billing as b')
                    ->whereColumn('b.school_id', 'enrollments.school_id')
                    ->whereColumn('b.student_user_id', 'enrollments.student_user_id')
                    ->whereColumn('b.semester_id', 'enrollments.semester_id')
                    ->where(function ($inner): void {
                        $inner->where('b.payment_status', '!=', 'verified')
                            ->orWhere('b.clearance_status', '!=', 'cleared');
                    });
            })
            ->orderByDesc('id')
            ->get();

        $studentHasProgramSelection = false;
        $studentHasRegistrarVerifiedSubjects = false;
        $studentHasPaidTuition = false;
        $showProgramSelectionCard = false;
        $showProgramYearLoadForm = false;
        $isTransfereeStudent = false;
        $transfereeCanProceedWithEnrollment = true;
        $transfereeBlockingMessage = null;
        $studentApplicantType = null;
        $transfereeRequirementTypes = collect();
        $transfereeRequirementRequestsByCode = collect();
        $isEnrollmentRequirementApplicant = false;
        $enrollmentRequirementsCanProceed = true;
        $enrollmentRequirementBlockingMessage = null;
        $enrollmentRequirementApplicantLabel = null;
        $enrollmentRequirementTypes = collect();
        $enrollmentRequirementRequestsByCode = collect();
        $programsForStudent = collect();
        $yearLevelsByProgram = [];
        $selectedProgramId = 0;
        $selectedYearLevel = 0;
        $availableYearLevels = [];
        $subjectScheduleRows = [];
        $prerequisiteBlockedPlanSubjects = [];
        $upcomingCurriculumSubjects = [];
        $selectedSubjectChoice = [];
        $shouldLoadSchedules = false;

        $registrarVerifiedSearch = trim((string) $request->query('registrar_verified_q', ''));
        $registrarClearanceSearch = trim((string) $request->query('registrar_clearance_q', ''));
        $registrarClassGroupSearch = trim((string) $request->query('registrar_class_group_q', ''));
        $registrarInactiveSearch = trim((string) $request->query('registrar_inactive_q', ''));
        $registrarAllStudentsSearch = trim((string) $request->query('registrar_all_students_q', ''));
        $registrarStaffSearch = trim((string) $request->query('registrar_staff_q', ''));
        $registrarGradeSubmissionsSearch = trim((string) $request->query('registrar_grade_submissions_q', ''));
        $financeVerifiedForRegistrar = collect();
        $pendingClearancesForRegistrar = collect();
        $classGroupCapacityForRegistrar = collect();
        $inactiveStudentAccountsForRegistrar = collect();
        $allStudentsForRegistrar = collect();
        $studentCurrentEnrollmentLabelByUserIdForRegistrar = [];
        $registrarPendingTransfereeManualEnrollmentCount = 0;
        $registrarTransfereePendingManualEnrollmentUserIds = [];
        $schoolStaffForRegistrar = collect();
        $gradeSubmissionsForRegistrar = collect();

        if ($canRegistrarViewAllRecords) {
            // Pending clearances that need registrar approval
            $pendingClearancesForRegistrarQuery = Billing::query()
                ->with(['student', 'rule', 'clearedByFinance'])
                ->where('school_id', $schoolId)
                ->where('clearance_status', 'pending_approval')
                ->where('payment_status', 'verified')
                ->orderByDesc('cleared_at');

            if ($registrarClearanceSearch !== '') {
                $escaped = addcslashes($registrarClearanceSearch, '%_\\');
                $like = '%'.$escaped.'%';
                $pendingClearancesForRegistrarQuery->where(function ($query) use ($like, $registrarClearanceSearch): void {
                    $query->where('description', 'like', $like)
                        ->orWhereHas('student', function ($studentQuery) use ($like): void {
                            $studentQuery->where('full_name', 'like', $like);
                        });

                    if (is_numeric($registrarClearanceSearch)) {
                        $id = (int) $registrarClearanceSearch;
                        $query->orWhere('id', $id)
                            ->orWhere('student_user_id', $id);
                    }
                });
            }

            $pendingClearancesForRegistrar = $pendingClearancesForRegistrarQuery
                ->paginate(10, ['*'], 'registrar_clearance_page')
                ->appends($request->except('registrar_clearance_page'));

            $financeVerifiedForRegistrarQuery = Enrollment::query()
                ->with(['offering.subject', 'section', 'student'])
                ->where('school_id', $schoolId)
                ->where('status', 'payment_verified')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('billing as b')
                        ->whereColumn('b.school_id', 'enrollments.school_id')
                        ->whereColumn('b.student_user_id', 'enrollments.student_user_id')
                        ->whereColumn('b.semester_id', 'enrollments.semester_id')
                        ->where(function ($inner): void {
                            $inner->where('b.payment_status', '!=', 'verified')
                                ->orWhere('b.clearance_status', '!=', 'cleared');
                        });
                })
                ->orderByDesc('id');

            if ($registrarVerifiedSearch !== '') {
                $escaped = addcslashes($registrarVerifiedSearch, '%_\\');
                $like = '%'.$escaped.'%';
                $financeVerifiedForRegistrarQuery->where(function ($query) use ($like, $registrarVerifiedSearch): void {
                    $query->whereHas('student', function ($studentQuery) use ($like): void {
                        $studentQuery->where('full_name', 'like', $like);
                    });

                    if (is_numeric($registrarVerifiedSearch)) {
                        $id = (int) $registrarVerifiedSearch;
                        $query->orWhere('id', $id)
                            ->orWhere('student_user_id', $id);
                    }
                });
            }

            $financeVerifiedForRegistrar = $financeVerifiedForRegistrarQuery
                ->paginate(10, ['*'], 'registrar_verified_page')
                ->appends($request->except('registrar_verified_page'));

            $classGroupCapacityQuery = ClassGroup::query()
                ->with(['program', 'semester'])
                ->withCount(['studentAssignments as students_inside_count'])
                ->where('school_id', $schoolId)
                ->orderByDesc('id');

            if ($registrarClassGroupSearch !== '') {
                $escaped = addcslashes($registrarClassGroupSearch, '%_\\');
                $like = '%'.$escaped.'%';
                $classGroupCapacityQuery->where(function ($query) use ($like): void {
                    $query->where('name', 'like', $like)
                        ->orWhereHas('program', function ($programQuery) use ($like): void {
                            $programQuery->where('code', 'like', $like)
                                ->orWhere('name', 'like', $like);
                        });
                });
            }

            $classGroupCapacityForRegistrar = $classGroupCapacityQuery
                ->paginate(10, ['*'], 'registrar_class_group_page')
                ->appends($request->except('registrar_class_group_page'));

            $studentUserIds = UserRole::query()
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.school_id', $schoolId)
                ->where('user_roles.is_active', true)
                ->where('roles.code', 'student')
                ->pluck('user_roles.user_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values();

            $registrarTransfereePendingManualEnrollmentUserIds = $this->studentEnrollmentGateService
                ->registrarPendingTransfereeManualEnrollmentUserIds($schoolId);
            $registrarPendingTransfereeManualEnrollmentCount = count($registrarTransfereePendingManualEnrollmentUserIds);

            $verifiedBillingStudentIds = Billing::query()
                ->where('school_id', $schoolId)
                ->where('payment_status', 'verified')
                ->where('clearance_status', 'cleared')
                ->pluck('student_user_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values();

            $inactiveStudentAccountsQuery = User::query()
                ->whereIn('id', $studentUserIds->all())
                ->whereIn('id', $verifiedBillingStudentIds->all())
                ->where('status', '!=', 'active')
                ->orderBy('full_name');

            if ($registrarInactiveSearch !== '') {
                $escaped = addcslashes($registrarInactiveSearch, '%_\\');
                $like = '%'.$escaped.'%';
                $inactiveStudentAccountsQuery->where(function ($q) use ($like, $registrarInactiveSearch): void {
                    $q->where('full_name', 'like', $like);
                    if (is_numeric($registrarInactiveSearch)) {
                        $q->orWhere('id', (int) $registrarInactiveSearch);
                    }
                });
            }

            $inactiveStudentAccountsForRegistrar = $inactiveStudentAccountsQuery
                ->paginate(10, ['*'], 'registrar_inactive_page')
                ->appends($request->except('registrar_inactive_page'));

            $allStudentsForRegistrarQuery = User::query()
                ->whereIn('id', $studentUserIds->all())
                ->orderBy('full_name');

            if ($registrarAllStudentsSearch !== '') {
                $escaped = addcslashes($registrarAllStudentsSearch, '%_\\');
                $like = '%'.$escaped.'%';
                $allStudentsForRegistrarQuery->where(function ($q) use ($like, $registrarAllStudentsSearch): void {
                    $q->where('full_name', 'like', $like);
                    if (is_numeric($registrarAllStudentsSearch)) {
                        $q->orWhere('id', (int) $registrarAllStudentsSearch);
                    }
                });
            }

            $allStudentsForRegistrar = $allStudentsForRegistrarQuery
                ->paginate(10, ['*'], 'registrar_all_students_page')
                ->appends($request->except('registrar_all_students_page'));

            $allStudentRows = collect(method_exists($allStudentsForRegistrar, 'items') ? $allStudentsForRegistrar->items() : $allStudentsForRegistrar);
            $allStudentIds = $allStudentRows
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->values();

            if ($allStudentIds->isNotEmpty()) {
                $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
                $enrollmentsByStudent = Enrollment::query()
                    ->with(['offering.semester'])
                    ->where('school_id', $schoolId)
                    ->whereIn('student_user_id', $allStudentIds->all())
                    ->whereIn('status', $activeStatuses)
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('student_user_id');

                foreach ($allStudentIds as $studentId) {
                    $enrollment = $enrollmentsByStudent->get($studentId)?->first();
                    $semester = $enrollment?->offering?->semester;
                    $termCode = strtoupper((string) ($semester?->term_code ?? ''));
                    $semesterName = (string) ($semester?->name ?? '');

                    if ($semesterName !== '' && $termCode !== '') {
                        $studentCurrentEnrollmentLabelByUserIdForRegistrar[$studentId] = $semesterName.' - '.$termCode.' term';
                    } elseif ($semesterName !== '') {
                        $studentCurrentEnrollmentLabelByUserIdForRegistrar[$studentId] = $semesterName;
                    } else {
                        $studentCurrentEnrollmentLabelByUserIdForRegistrar[$studentId] = 'Not enrolled';
                    }
                }
            }

            $schoolStaffQuery = User::query()
                ->whereIn('id', function ($sub) use ($schoolId): void {
                    $sub->select('user_roles.user_id')
                        ->from('user_roles')
                        ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                        ->where('user_roles.school_id', $schoolId)
                        ->where('user_roles.is_active', true)
                        ->where('roles.code', '!=', 'student')
                        ->distinct();
                })
                ->orderBy('full_name');

            if ($registrarStaffSearch !== '') {
                $escaped = addcslashes($registrarStaffSearch, '%_\\');
                $like = '%'.$escaped.'%';
                $schoolStaffQuery->where(function ($q) use ($like, $registrarStaffSearch): void {
                    $q->where('full_name', 'like', $like);
                    if (is_numeric($registrarStaffSearch)) {
                        $q->orWhere('id', (int) $registrarStaffSearch);
                    }
                });
            }

            $schoolStaffPaginator = $schoolStaffQuery
                ->paginate(10, ['*'], 'registrar_staff_page')
                ->appends($request->except('registrar_staff_page'));

            $staffUserIds = $schoolStaffPaginator->getCollection()->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $roleRowsByUserId = collect();
            if ($staffUserIds !== []) {
                $roleRowsByUserId = UserRole::query()
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('user_roles.school_id', $schoolId)
                    ->where('user_roles.is_active', true)
                    ->where('roles.code', '!=', 'student')
                    ->whereIn('user_roles.user_id', $staffUserIds)
                    ->select(['user_roles.user_id', 'roles.code as role_code'])
                    ->get()
                    ->groupBy(static fn ($row): int => (int) $row->user_id);
            }

            $schoolStaffPaginator->setCollection(
                $schoolStaffPaginator->getCollection()->map(function (User $user) use ($roleRowsByUserId): array {
                    $rows = $roleRowsByUserId->get((int) $user->id, collect());

                    return [
                        'id' => (int) $user->id,
                        'full_name' => (string) ($user->full_name ?? ''),
                        'email' => (string) ($user->email ?? ''),
                        'phone' => (string) ($user->phone ?? ''),
                        'status' => (string) ($user->status ?? ''),
                        'roles' => collect($rows)->pluck('role_code')->filter()->unique()->values()->all(),
                    ];
                })->values()
            );

            $schoolStaffForRegistrar = $schoolStaffPaginator;

            $gradeSubmissionsForRegistrarQuery = Grade::query()
                ->where('school_id', $schoolId)
                ->whereIn('status', Grade::REGISTRAR_QUEUE_STATUSES);

            if ($registrarGradeSubmissionsSearch !== '') {
                $escaped = addcslashes($registrarGradeSubmissionsSearch, '%_\\');
                $like = '%'.$escaped.'%';
                $gradeSubmissionsForRegistrarQuery->where(function ($q) use ($like, $registrarGradeSubmissionsSearch): void {
                    $q->whereHas('student', function ($studentQuery) use ($like): void {
                        $studentQuery->where('full_name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    })->orWhereHas('offering.subject', function ($subjectQuery) use ($like): void {
                        $subjectQuery->where('code', 'like', $like)
                            ->orWhere('title', 'like', $like);
                    });

                    if (is_numeric($registrarGradeSubmissionsSearch)) {
                        $id = (int) $registrarGradeSubmissionsSearch;
                        $q->orWhere('id', $id)
                            ->orWhere('student_user_id', $id)
                            ->orWhere('teacher_user_id', $id);
                    }
                });
            }

            $gradeSubmissionsForRegistrar = $gradeSubmissionsForRegistrarQuery
                ->selectRaw('student_user_id, MAX(submitted_at) as latest_submitted_at, MAX(id) as latest_grade_id')
                ->groupBy('student_user_id')
                ->orderByDesc('latest_submitted_at')
                ->orderByDesc('latest_grade_id')
                ->paginate(10, ['student_user_id'], 'registrar_grade_submissions_page')
                ->appends($request->except('registrar_grade_submissions_page'));

            $studentIdsForPage = $gradeSubmissionsForRegistrar->getCollection()
                ->pluck('student_user_id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->values()
                ->all();

            $outstandingByStudentId = Billing::query()
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIdsForPage)
                ->whereIn('payment_status', ['unpaid', 'partial', 'pending', 'paid_unverified'])
                ->selectRaw('student_user_id, (COALESCE(SUM(amount_due), 0) - COALESCE(SUM(amount_paid), 0)) AS outstanding_balance')
                ->groupBy('student_user_id')
                ->pluck('outstanding_balance', 'student_user_id')
                ->mapWithKeys(function ($amount, $studentId): array {
                    return [(int) $studentId => max(0, round((float) $amount, 2))];
                });

            $submittedGradesForPage = Grade::query()
                ->with(['student', 'offering.subject', 'schemeItemScores'])
                ->where('school_id', $schoolId)
                ->whereIn('status', Grade::REGISTRAR_QUEUE_STATUSES)
                ->whereIn('student_user_id', $studentIdsForPage)
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy(fn (Grade $grade): int => (int) $grade->student_user_id);

            $gradeSubmissionsForRegistrar->setCollection(
                $gradeSubmissionsForRegistrar->getCollection()->map(function ($row) use ($submittedGradesForPage, $outstandingByStudentId): array {
                    $studentUserId = (int) ($row->student_user_id ?? 0);
                    $grades = $submittedGradesForPage->get($studentUserId, collect())->values();
                    $student = $grades->first()?->student;
                    $latestSubmittedAt = $grades->first()?->submitted_at;
                    $studentOutstandingBalance = (float) ($outstandingByStudentId->get($studentUserId, 0) ?? 0);

                    $sectionPeriodHeader1 = 'Midterm';
                    $sectionPeriodHeader2 = 'Finals';
                    foreach ($grades as $g) {
                        /** @var Grade $g */
                        $g->loadMissing('schemeItemScores');
                        $sectionParts = $this->gradeSchemeService->sectionWeightedPercentsForGrade($g);
                        if (count($sectionParts) >= 2) {
                            $sectionPeriodHeader1 = Str::title(trim((string) ($sectionParts[0]['label'] ?? '')) ?: $sectionPeriodHeader1);
                            $sectionPeriodHeader2 = Str::title(trim((string) ($sectionParts[1]['label'] ?? '')) ?: $sectionPeriodHeader2);

                            break;
                        }
                        if (count($sectionParts) === 1) {
                            $sectionPeriodHeader1 = Str::title(trim((string) ($sectionParts[0]['label'] ?? '')) ?: $sectionPeriodHeader1);
                        }
                    }

                    $fmtPct = static function (?float $v): ?string {
                        if ($v === null) {
                            return null;
                        }

                        return number_format($v, 2, '.', '');
                    };

                    $gradeRows = $grades->map(function (Grade $g) use ($fmtPct, $studentOutstandingBalance): array {
                        $g->loadMissing('schemeItemScores');
                        $sectionParts = $this->gradeSchemeService->sectionWeightedPercentsForGrade($g);
                        $p1 = null;
                        $p2 = null;
                        if ($sectionParts !== []) {
                            $p1 = $sectionParts[0]['percent'] ?? null;
                            $p2 = $sectionParts[1]['percent'] ?? null;
                        } else {
                            $p1 = $g->midterm_grade !== null ? (float) $g->midterm_grade : null;
                            $p2 = $g->finals_grade !== null ? (float) $g->finals_grade : null;
                        }

                        return [
                            'grade' => $g,
                            'period1_display' => $fmtPct($p1),
                            'period2_display' => $fmtPct($p2),
                            'outstanding_balance' => $studentOutstandingBalance,
                        ];
                    })->values();

                    return [
                        'student_user_id' => $studentUserId,
                        'student_name' => (string) ($student?->full_name ?? ('#'.$studentUserId)),
                        'student_email' => (string) ($student?->email ?? 'N/A'),
                        'latest_submitted_at' => $latestSubmittedAt,
                        'submitted_count' => $grades->count(),
                        'grades' => $gradeRows,
                        'section_period_header_1' => $sectionPeriodHeader1,
                        'section_period_header_2' => $sectionPeriodHeader2,
                        'outstanding_balance' => $studentOutstandingBalance,
                    ];
                })->values()
            );
        } else {
            $enrollmentRequirementGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $userId);
            $transfereeGate = $this->studentEnrollmentGateService->resolveTransfereeEnrollmentGate($schoolId, $userId);
            $isTransfereeStudent = (bool) ($transfereeGate['is_transferee'] ?? false);
            $transfereeCanProceedWithEnrollment = (bool) ($transfereeGate['can_proceed'] ?? true);
            $transfereeBlockingMessage = (string) ($transfereeGate['message'] ?? '');
            $studentApplicantType = (string) ($enrollmentRequirementGate['applicant_type'] ?? (User::query()->where('id', $userId)->value('applicant_type') ?? ''));
            $isEnrollmentRequirementApplicant = (bool) ($enrollmentRequirementGate['is_requirement_applicant'] ?? false);
            $enrollmentRequirementsCanProceed = (bool) ($enrollmentRequirementGate['can_proceed'] ?? true);
            $enrollmentRequirementBlockingMessage = (string) ($enrollmentRequirementGate['message'] ?? '');
            $enrollmentRequirementApplicantLabel = (string) ($enrollmentRequirementGate['applicant_label'] ?? '');

            $enrollmentRequirementTypes = RegistrarDocumentType::query()
                ->where('school_id', $schoolId)
                ->where('used_for_enrollment', true)
                ->where('is_active', true)
                ->whereIn('applicant_type', ['all', 'new_applicant', 'transferee'])
                ->where(function ($query) use ($studentApplicantType): void {
                    if ($studentApplicantType === 'transferee') {
                        $query->whereIn('applicant_type', ['all', 'transferee']);
                    } elseif ($studentApplicantType === 'new_applicant') {
                        $query->whereIn('applicant_type', ['all', 'new_applicant']);
                    } else {
                        $query->whereIn('applicant_type', ['all', 'new_applicant']);
                    }
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'code', 'label', 'description']);

            if ($enrollmentRequirementTypes->isNotEmpty()) {
                $latestRequests = RegistrarDocumentRequest::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $userId)
                    ->whereIn('document_type', $enrollmentRequirementTypes->pluck('code')->all())
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('document_type')
                    ->map(fn ($rows) => $rows->first());
                $enrollmentRequirementRequestsByCode = $latestRequests;
            }
            $transfereeRequirementTypes = $enrollmentRequirementTypes;
            $transfereeRequirementRequestsByCode = $enrollmentRequirementRequestsByCode;

            $studentHasActiveSubjectSelectionsQuery = Enrollment::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->whereIn('status', $activeEnrollmentStatuses);

            if ($semesterForStudentEnrollment !== null) {
                $studentHasActiveSubjectSelectionsQuery->where('semester_id', (int) $semesterForStudentEnrollment->id);
            }

            $studentHasActiveSubjectSelections = $studentHasActiveSubjectSelectionsQuery->exists();

            $studentHasProgramSelection = StudentProfile::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $userId)
                ->whereNotNull('program_id')
                ->exists();

            // Some legacy rows may have enrollments/billing before student_profiles.program_id is set.
            if (! $studentHasProgramSelection && $studentHasActiveSubjectSelections) {
                $studentHasProgramSelection = true;
            }

            $studentHasRegistrarVerifiedSubjects = Enrollment::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->whereIn('status', ['registrar_confirmed', 'enrolled'])
                ->exists();

            $studentHasPaidTuition = Billing::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->where('charge_type', 'tuition')
                ->where(function ($query): void {
                    $query->whereIn('payment_status', ['verified', 'paid_unverified', 'waived'])
                        ->orWhere(function ($paidInFull): void {
                            $paidInFull->whereColumn('amount_paid', '>=', 'amount_due')
                                ->where('amount_due', '>', 0);
                        });
                })
                ->exists();

            // Show selection UI whenever the student has no active enrollment workflow rows for the
            // current term. Do not hide because they paid tuition in a previous term — each semester
            // needs its own subject selection (see studentHasActiveSubjectSelections scoped above).
            $showProgramSelectionCard = ! $studentHasActiveSubjectSelections;
            if (! $enrollmentRequirementsCanProceed) {
                $showProgramSelectionCard = false;
            }

            // Transferees use registrar manual enrollment (program + credited courses) first; no full self-service plan until then.
            if (($isTransfereeStudent ?? false) && $showProgramSelectionCard) {
                $transfereeProfileForPlan = StudentProfile::query()
                    ->where('school_id', $schoolId)
                    ->where('user_id', $userId)
                    ->first();
                if ($transfereeProfileForPlan === null || $transfereeProfileForPlan->transferee_manual_enrollment_completed_at === null) {
                    $showProgramSelectionCard = false;
                }
            }

            $showProgramYearLoadForm = $showProgramSelectionCard && $semesterForStudentEnrollment !== null;

            if ($showProgramSelectionCard && $semesterForStudentEnrollment !== null) {
                $studentProfileForEnrollmentDefaults = null;
                if ($studentHasProgramSelection) {
                    $studentProfileForEnrollmentDefaults = StudentProfile::query()
                        ->where('school_id', $schoolId)
                        ->where('user_id', $userId)
                        ->whereNotNull('program_id')
                        ->first();
                }

                $programsForStudent = Program::query()
                    ->where('school_id', $schoolId)
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get();

                $termSlotIdsForYearDiscovery = Semester::idsForSameTermSlot(
                    $schoolId,
                    (int) $semesterForStudentEnrollment->id
                );
                $openClassGroups = ClassGroup::query()
                    ->where('school_id', $schoolId)
                    ->where(function ($q) use ($termSlotIdsForYearDiscovery): void {
                        $q->whereNull('semester_id')->orWhereIn('semester_id', $termSlotIdsForYearDiscovery);
                    })
                    ->where('status', '!=', 'archived')
                    ->orderBy('program_id')
                    ->orderBy('year_level')
                    ->orderBy('name')
                    ->get();

                $yearLevelsByProgram = $openClassGroups
                    ->groupBy('program_id')
                    ->map(fn ($rows) => $rows->pluck('year_level')->map(fn ($v): int => (int) $v)->unique()->sort()->values()->all())
                    ->all();

                if ($yearLevelsByProgram === []) {
                    $yearLevelsByProgram = ClassGroup::query()
                        ->where('school_id', $schoolId)
                        ->where('status', '!=', 'archived')
                        ->get(['program_id', 'year_level'])
                        ->groupBy('program_id')
                        ->map(fn ($rows) => $rows->pluck('year_level')->map(fn ($v): int => (int) $v)->unique()->sort()->values()->all())
                        ->all();
                }

                $curriculumYearLevelsByProgram = ProgramCurriculumItem::query()
                    ->where('school_id', $schoolId)
                    ->where('status', 'active')
                    ->get(['program_id', 'year_level'])
                    ->groupBy('program_id')
                    ->map(fn ($rows) => $rows->pluck('year_level')->map(fn ($v): int => (int) $v)->unique()->sort()->values()->all())
                    ->all();

                foreach ($curriculumYearLevelsByProgram as $programId => $levels) {
                    $existing = collect((array) ($yearLevelsByProgram[$programId] ?? []))
                        ->map(fn ($v): int => (int) $v)
                        ->all();
                    $merged = collect(array_merge($existing, (array) $levels))
                        ->map(fn ($v): int => (int) $v)
                        ->filter(fn (int $v): bool => $v > 0)
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();
                    if ($merged !== []) {
                        $yearLevelsByProgram[$programId] = $merged;
                    }
                }

                $selectedProgramId = max((int) $request->query('program_id', 0), 0);
                if (! $programsForStudent->contains(fn (Program $p): bool => (int) $p->id === $selectedProgramId)) {
                    $selectedProgramId = 0;
                }

                if ($selectedProgramId === 0 && $studentProfileForEnrollmentDefaults !== null) {
                    $pidFromProfile = (int) $studentProfileForEnrollmentDefaults->program_id;
                    if ($programsForStudent->contains(fn (Program $p): bool => (int) $p->id === $pidFromProfile)) {
                        $selectedProgramId = $pidFromProfile;
                    }
                }

                $availableYearLevels = $selectedProgramId > 0
                    ? collect($yearLevelsByProgram[$selectedProgramId] ?? [])->map(fn ($v): int => (int) $v)->values()->all()
                    : [];

                if ($availableYearLevels === []) {
                    $availableYearLevels = [1, 2, 3, 4];
                }

                $suggestedYearFromGate = 0;
                $enrollmentHistoryStandingYear = 0;
                if ($selectedProgramId > 0
                    && $semesterForStudentEnrollment !== null
                    && ! ($isTransfereeStudent ?? false)) {
                    $suggestedYearFromGate = $this->suggestEnrollmentYearLevelFromFirstSemesterGate(
                        $schoolId,
                        $userId,
                        $selectedProgramId,
                        $semesterForStudentEnrollment,
                    );
                    // Also infer standing from enrollment history: if the student has been enrolled
                    // in Year Y's last term, the school advanced them — their standing is Year Y+1
                    // even if they still have a failed/INC subject from Year Y's first term.
                    $enrollmentHistoryStandingYear = $this->resolveRegularStudentEnrollmentStandingYear(
                        $schoolId,
                        $userId,
                        $selectedProgramId,
                        (int) $semesterForStudentEnrollment->id,
                    );
                }

                $selectedYearLevel = max((int) $request->query('year_level', 0), 0);
                if ($selectedYearLevel === 0 && $studentProfileForEnrollmentDefaults !== null) {
                    $ylFromProfile = (int) ($studentProfileForEnrollmentDefaults->year_level ?? 0);
                    if ($ylFromProfile > 0 && in_array($ylFromProfile, $availableYearLevels, true)) {
                        $selectedYearLevel = $ylFromProfile;
                    }
                }
                if (! in_array($selectedYearLevel, $availableYearLevels, true)) {
                    $selectedYearLevel = $availableYearLevels[0] ?? 0;
                }

                // Merge enrollment-history standing into available levels and selected level
                if ($enrollmentHistoryStandingYear > 0 && ! in_array($enrollmentHistoryStandingYear, $availableYearLevels, true)) {
                    $availableYearLevels = array_values(array_unique(array_merge($availableYearLevels, [$enrollmentHistoryStandingYear])));
                    sort($availableYearLevels);
                }

                if ($suggestedYearFromGate > 0 && ! in_array($suggestedYearFromGate, $availableYearLevels, true)) {
                    $availableYearLevels = array_values(array_unique(array_merge($availableYearLevels, [$suggestedYearFromGate])));
                    sort($availableYearLevels);
                }

                if (! $request->has('year_level')) {
                    if ($enrollmentHistoryStandingYear > 0
                        && in_array($enrollmentHistoryStandingYear, $availableYearLevels, true)) {
                        $selectedYearLevel = max($selectedYearLevel, $enrollmentHistoryStandingYear);
                    }
                    if ($suggestedYearFromGate > 0
                        && in_array($suggestedYearFromGate, $availableYearLevels, true)) {
                        $selectedYearLevel = max($selectedYearLevel, $suggestedYearFromGate);
                    }
                }

                // Lock new applicants to Year 1 only when they haven't yet been advanced
                // past Year 1 by enrollment history. Once they've been enrolled in Year 1's
                // last semester they are treated as Year 2+ students going forward.
                if (($studentApplicantType ?? '') === 'new_applicant'
                    && $enrollmentHistoryStandingYear <= 1) {
                    $availableYearLevels = [1];
                    $selectedYearLevel = 1;
                }

                // Auto-update student profile year_level if enrollment history or gate suggests higher
                $highestComputedYear = max($suggestedYearFromGate, $enrollmentHistoryStandingYear);
                if ($studentProfileForEnrollmentDefaults !== null
                    && ($studentApplicantType ?? '') !== 'new_applicant'
                    && ! ($isTransfereeStudent ?? false)
                    && $highestComputedYear > 0
                    && (int) ($studentProfileForEnrollmentDefaults->program_id ?? 0) === $selectedProgramId
                    && $highestComputedYear > (int) ($studentProfileForEnrollmentDefaults->year_level ?? 0)) {
                    $studentProfileForEnrollmentDefaults->year_level = $highestComputedYear;
                    $studentProfileForEnrollmentDefaults->save();
                }

                $forceShowEnrollmentProgramYearForm = (int) $request->query('edit_program', 0) === 1;
                $enrollmentHideProgramYearForm = $studentProfileForEnrollmentDefaults !== null
                    && $selectedProgramId > 0
                    && $selectedYearLevel > 0
                    && (int) ($studentProfileForEnrollmentDefaults->program_id ?? 0) === $selectedProgramId
                    && (int) ($studentProfileForEnrollmentDefaults->year_level ?? 0) === $selectedYearLevel
                    && ! $forceShowEnrollmentProgramYearForm;

                if ($enrollmentHideProgramYearForm) {
                    $programRow = $programsForStudent->firstWhere('id', $selectedProgramId);
                    $code = $programRow ? (string) $programRow->code : '';
                    $enrollmentProgramSummaryLabel = $code !== ''
                        ? ($code.' · Year '.$selectedYearLevel)
                        : ('Year '.$selectedYearLevel);
                }

                $shouldLoadSchedules = ((int) $request->query('load_schedules', 0) === 1);
                if (! $shouldLoadSchedules && ! $forceShowEnrollmentProgramYearForm && $selectedProgramId > 0 && $selectedYearLevel > 0) {
                    if (! $request->filled('program_id') && ! $request->filled('year_level')) {
                        $shouldLoadSchedules = true;
                    }
                }
                if ($shouldLoadSchedules && $selectedProgramId > 0 && $selectedYearLevel > 0) {
                    $subjectScheduleRows = $this->buildMergedStudentPlanScheduleRows(
                        schoolId: $schoolId,
                        semesterId: (int) $semesterForStudentEnrollment->id,
                        programId: $selectedProgramId,
                        standingYearLevel: $selectedYearLevel,
                        studentUserId: $userId,
                        isTransfereeStudent: (bool) ($isTransfereeStudent ?? false),
                    );
                    $prerequisiteBlockedPlanSubjects = $this->buildPrerequisiteBlockedSubjectsForStandingTerm(
                        $schoolId,
                        $userId,
                        $semesterForStudentEnrollment,
                        $selectedProgramId,
                        $selectedYearLevel,
                    );
                    $listedScheduleSubjectIds = array_values(array_filter(array_map(
                        static fn (array $r): int => (int) ($r['subject_id'] ?? 0),
                        $subjectScheduleRows
                    )));
                    if ($listedScheduleSubjectIds !== []) {
                        $prerequisiteBlockedPlanSubjects = array_values(array_filter(
                            $prerequisiteBlockedPlanSubjects,
                            static fn (array $b): bool => ! in_array((int) ($b['subject_id'] ?? 0), $listedScheduleSubjectIds, true)
                        ));
                    }
                    if ($subjectScheduleRows === []) {
                        $upcomingCurriculumSubjects = $this->curriculumSubjectRowsForProgramYearAndEnrollmentTerm(
                            $schoolId,
                            $semesterForStudentEnrollment,
                            $selectedProgramId,
                            $selectedYearLevel,
                            $userId,
                        );
                    }
                }

                $selectedSubjectChoice = (array) old('subject_choice', []);
            }
        }

        $showTransfereeAdditionalEnrollmentCard = false;
        $transfereeAdditionalSubjectScheduleRows = [];
        $transfereeAddSubjectsCurriculumHint = null;
        $showTransfereeAwaitingRegistrarManualEnrollment = false;
        if (! $canRegistrarViewAllRecords
            && ($isTransfereeStudent ?? false)
            && ($transfereeCanProceedWithEnrollment ?? false)
            && ($enrollmentRequirementsCanProceed ?? true)) {
            $transfereeGateProfile = StudentProfile::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $userId)
                ->first();
            if ($transfereeGateProfile === null || $transfereeGateProfile->transferee_manual_enrollment_completed_at === null) {
                $showTransfereeAwaitingRegistrarManualEnrollment = true;
            }
        }
        if (! $canRegistrarViewAllRecords
            && ($isTransfereeStudent ?? false)
            && ($transfereeCanProceedWithEnrollment ?? false)
            && ($enrollmentRequirementsCanProceed ?? true)
            && ($semesterForStudentEnrollment ?? null) !== null) {
            $profileForAdditional = StudentProfile::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $userId)
                ->whereNotNull('program_id')
                ->first();
            if ($profileForAdditional !== null
                && (int) $profileForAdditional->year_level > 0
                && $profileForAdditional->transferee_manual_enrollment_completed_at !== null) {
                $transfereeScheduleYear = $this->resolveTransfereeSelfServiceScheduleYearLevel(
                    $schoolId,
                    $userId,
                    (int) $profileForAdditional->program_id,
                    (int) $profileForAdditional->year_level,
                    $semesterForStudentEnrollment,
                );
                $missingForSelf = $this->resolveTransfereeSelfServiceMissingSubjectIds(
                    $schoolId,
                    $userId,
                    (int) $profileForAdditional->program_id,
                    $transfereeScheduleYear,
                    $semesterForStudentEnrollment,
                );
                if ($missingForSelf !== []) {
                    $termHint = $this->normalizeTermCode(
                        strtoupper((string) ($semesterForStudentEnrollment->term_code ?? '1ST')),
                        '1ST'
                    );
                    $transfereeAddSubjectsCurriculumHint = 'Offerings match your current program term: Year '
                        .$transfereeScheduleYear.' · '.$this->shortTermLabel($termHint).' (same progression as Program Progress).';
                    $allRows = $this->buildMergedStudentPlanScheduleRows(
                        $schoolId,
                        (int) $semesterForStudentEnrollment->id,
                        (int) $profileForAdditional->program_id,
                        $transfereeScheduleYear,
                        $userId,
                        true,
                    );
                    $allow = array_fill_keys($missingForSelf, true);
                    $transfereeAdditionalSubjectScheduleRows = array_values(array_filter(
                        $allRows,
                        fn (array $row): bool => isset($allow[(int) ($row['subject_id'] ?? 0)])
                    ));
                    $showTransfereeAdditionalEnrollmentCard = $transfereeAdditionalSubjectScheduleRows !== [];
                    if ($showTransfereeAdditionalEnrollmentCard) {
                        $showProgramSelectionCard = false;
                        $showProgramYearLoadForm = false;
                    }
                }
            }
        }

        if ($request->query('partial') === 'registrar-verified' && $canRegistrarViewAllRecords) {
            return view('tenant.partials.enrollments-registrar-verified-section', [
                'financeVerifiedForRegistrar' => $financeVerifiedForRegistrar,
                'registrarVerifiedSearch' => $registrarVerifiedSearch,
            ]);
        }
        if ($request->query('partial') === 'registrar-clearances' && $canRegistrarViewAllRecords) {
            return view('tenant.partials.enrollments-registrar-clearances-section', [
                'pendingClearancesForRegistrar' => $pendingClearancesForRegistrar,
                'registrarClearanceSearch' => $registrarClearanceSearch,
            ]);
        }
        if ($request->query('partial') === 'registrar-class-groups' && $canRegistrarViewAllRecords) {
            return view('tenant.partials.enrollments-registrar-class-groups-section', [
                'classGroupCapacityForRegistrar' => $classGroupCapacityForRegistrar,
                'registrarClassGroupSearch' => $registrarClassGroupSearch,
            ]);
        }
        if ($request->query('partial') === 'registrar-inactive' && $canRegistrarViewAllRecords) {
            return view('tenant.partials.enrollments-registrar-inactive-section', [
                'inactiveStudentAccountsForRegistrar' => $inactiveStudentAccountsForRegistrar,
                'registrarInactiveSearch' => $registrarInactiveSearch,
            ]);
        }
        if ($request->query('partial') === 'registrar-all-students' && $canRegistrarViewAllRecords) {
            return view('tenant.partials.enrollments-registrar-all-students-section', [
                'allStudentsForRegistrar' => $allStudentsForRegistrar,
                'registrarAllStudentsSearch' => $registrarAllStudentsSearch,
                'studentCurrentEnrollmentLabelByUserIdForRegistrar' => $studentCurrentEnrollmentLabelByUserIdForRegistrar,
                'registrarPendingTransfereeManualEnrollmentCount' => $registrarPendingTransfereeManualEnrollmentCount,
                'registrarTransfereePendingManualEnrollmentUserIds' => $registrarTransfereePendingManualEnrollmentUserIds,
            ]);
        }
        if ($request->query('partial') === 'registrar-staff' && $canRegistrarViewAllRecords) {
            return view('tenant.partials.enrollments-registrar-staff-section', [
                'schoolStaffForRegistrar' => $schoolStaffForRegistrar,
                'registrarStaffSearch' => $registrarStaffSearch,
            ]);
        }
        if ($request->query('partial') === 'registrar-grade-submissions' && $canRegistrarViewAllRecords) {
            return view('tenant.partials.enrollments-registrar-grade-submissions-section', [
                'gradeSubmissionsForRegistrar' => $gradeSubmissionsForRegistrar,
                'registrarGradeSubmissionsSearch' => $registrarGradeSubmissionsSearch,
            ]);
        }

        $enrollmentsTuitionPayUrl = null;
        $enrollmentsTuitionBalanceLabel = null;
        $enrollmentsTuitionPaymentHint = null;
        $enrollmentsShowTuitionPayCard = false;
        if (! $canRegistrarViewAllRecords && ($semesterForStudentEnrollment ?? null) !== null) {
            $enrollmentSemesterId = (int) $semesterForStudentEnrollment->id;
            $hasBillingPendingThisTerm = $myEnrollments->contains(function (Enrollment $e) use ($enrollmentSemesterId): bool {
                return (string) $e->status === 'billing_pending'
                    && (int) $e->semester_id === $enrollmentSemesterId;
            });
            if ($hasBillingPendingThisTerm) {
                $this->syncStudentSemesterTuitionBilling($schoolId, $userId, $enrollmentSemesterId);
                [$myEnrollments, $studentWeeklyScheduleRows] = $this->loadStudentEnrollmentsAndWeeklyClassSessions(
                    $schoolId,
                    $userId,
                    $studentEnrollmentSemesterIdFilter
                );
                $studentWeeklyScheduleSummary = [
                    'total_sessions' => (int) $studentWeeklyScheduleRows->count(),
                    'days_covered' => (int) $studentWeeklyScheduleRows->pluck('day_order')->unique()->count(),
                    'subjects' => (int) $studentWeeklyScheduleRows->pluck('subject_code')->unique()->count(),
                    'class_groups' => (int) $studentWeeklyScheduleRows->pluck('class_group')->filter(fn ($name): bool => trim((string) $name) !== '')->unique()->count(),
                ];
                $studentWeeklyScheduleTable = new LengthAwarePaginator(
                    items: $studentWeeklyScheduleRows
                        ->forPage((int) $request->query('student_schedule_page', 1), 10)
                        ->values(),
                    total: $studentWeeklyScheduleRows->count(),
                    perPage: 10,
                    currentPage: max(1, (int) $request->query('student_schedule_page', 1)),
                    options: [
                        'path' => $request->url(),
                        'query' => $request->query(),
                        'pageName' => 'student_schedule_page',
                    ]
                );

                $tuitionBillingForTerm = Billing::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $userId)
                    ->where('semester_id', $enrollmentSemesterId)
                    ->where('charge_type', 'tuition')
                    ->orderByDesc('id')
                    ->first();

                if ($tuitionBillingForTerm !== null) {
                    $remaining = $this->billingWorkflowService->billingUnallocatedOwed($tuitionBillingForTerm);
                    $payStatus = (string) $tuitionBillingForTerm->payment_status;
                    $enrollmentsTuitionPayUrl = url('/tenant/billing/'.(int) $tuitionBillingForTerm->id.'/review');
                    $tuitionFullyCovered = $remaining <= 0.009
                        || in_array($payStatus, ['verified', 'waived'], true)
                        || $this->billingWorkflowService->tuitionBillingSettledForSemester($schoolId, $userId, $enrollmentSemesterId);

                    if (! $tuitionFullyCovered) {
                        $enrollmentsShowTuitionPayCard = true;
                        $enrollmentsTuitionBalanceLabel = number_format($remaining, 2);
                    } elseif (in_array($payStatus, ['paid_unverified', 'partial'], true)) {
                        $enrollmentsTuitionPaymentHint = 'Your tuition payment is pending finance verification. You will be enrolled in your courses once it is approved.';
                    }
                } else {
                    // No per-subject-priced tuition billing exists. Try generating billing-group fees and
                    // then surface tuition (or first unsettled) billing for this term.
                    $this->ensureBillingGroupBillingsForStudentSemester($schoolId, $userId, $enrollmentSemesterId);

                    $anyUnpaidBillingForTerm = Billing::query()
                        ->where('school_id', $schoolId)
                        ->where('student_user_id', $userId)
                        ->where('semester_id', $enrollmentSemesterId)
                        ->whereNotIn('payment_status', ['verified', 'waived', 'void'])
                        ->orderByRaw("CASE WHEN charge_type = 'tuition' THEN 0 ELSE 1 END")
                        ->orderBy('id')
                        ->first();

                    if ($anyUnpaidBillingForTerm !== null) {
                        $remaining = $this->billingWorkflowService->billingUnallocatedOwed($anyUnpaidBillingForTerm);
                        $payStatus = (string) $anyUnpaidBillingForTerm->payment_status;
                        $enrollmentsTuitionPayUrl = url('/tenant/billing/'.(int) $anyUnpaidBillingForTerm->id.'/review');
                        if ($remaining > 0.009 && ! in_array($payStatus, ['verified', 'waived'], true)) {
                            $enrollmentsShowTuitionPayCard = true;
                            $enrollmentsTuitionBalanceLabel = number_format($remaining, 2);
                        } elseif (in_array($payStatus, ['paid_unverified', 'partial'], true)) {
                            $enrollmentsTuitionPaymentHint = $remaining > 0.009
                                ? 'A payment is pending finance verification. You may add another payment on the review page if needed.'
                                : 'Your latest payment is pending finance verification.';
                        }
                    } else {
                        $enrollmentsTuitionPaymentHint = 'Tuition billing is not available yet (check that each subject has a course price). Open Payments or contact the registrar.';
                    }
                }
            }
        }

        $showUndoFirstEnrollmentPlan = $this->evaluateUndoFirstPlanEligibility(
            $schoolId,
            $userId,
            $semesterForStudentEnrollment,
            $canRegistrarViewAllRecords,
        ) !== null;

        return view('tenant.enrollments', compact(
            'pendingClearancesForRegistrar',
            'semesters',
            'sections',
            'myEnrollments',
            'pendingForRegistrar',
            'canRegistrarViewAllRecords',
            'financeVerifiedForRegistrar',
            'registrarVerifiedSearch',
            'registrarClearanceSearch',
            'registrarClassGroupSearch',
            'classGroupCapacityForRegistrar',
            'registrarInactiveSearch',
            'inactiveStudentAccountsForRegistrar',
            'registrarAllStudentsSearch',
            'allStudentsForRegistrar',
            'studentCurrentEnrollmentLabelByUserIdForRegistrar',
            'registrarPendingTransfereeManualEnrollmentCount',
            'registrarTransfereePendingManualEnrollmentUserIds',
            'registrarStaffSearch',
            'schoolStaffForRegistrar',
            'registrarGradeSubmissionsSearch',
            'gradeSubmissionsForRegistrar',
            'semesterForStudentEnrollment',
            'studentHasProgramSelection',
            'studentHasRegistrarVerifiedSubjects',
            'studentHasPaidTuition',
            'showProgramSelectionCard',
            'showProgramYearLoadForm',
            'enrollmentHideProgramYearForm',
            'enrollmentProgramSummaryLabel',
            'isTransfereeStudent',
            'transfereeCanProceedWithEnrollment',
            'transfereeBlockingMessage',
            'isEnrollmentRequirementApplicant',
            'enrollmentRequirementsCanProceed',
            'enrollmentRequirementBlockingMessage',
            'enrollmentRequirementApplicantLabel',
            'enrollmentRequirementTypes',
            'enrollmentRequirementRequestsByCode',
            'studentApplicantType',
            'transfereeRequirementTypes',
            'transfereeRequirementRequestsByCode',
            'programsForStudent',
            'yearLevelsByProgram',
            'selectedProgramId',
            'selectedYearLevel',
            'availableYearLevels',
            'subjectScheduleRows',
            'prerequisiteBlockedPlanSubjects',
            'upcomingCurriculumSubjects',
            'selectedSubjectChoice',
            'shouldLoadSchedules',
            'studentWeeklyScheduleRows',
            'studentWeeklyScheduleTable',
            'studentWeeklyScheduleSummary',
            'showTransfereeAdditionalEnrollmentCard',
            'transfereeAdditionalSubjectScheduleRows',
            'transfereeAddSubjectsCurriculumHint',
            'showTransfereeAwaitingRegistrarManualEnrollment',
            'enrollmentsTuitionPayUrl',
            'enrollmentsTuitionBalanceLabel',
            'enrollmentsTuitionPaymentHint',
            'enrollmentsShowTuitionPayCard',
            'showUndoFirstEnrollmentPlan',
        ));
    }

    public function enrollSelect(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');
        $enrollmentRequirementGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $studentUserId);
        if (! (bool) ($enrollmentRequirementGate['can_proceed'] ?? true)) {
            return back()->withErrors([
                'enrollment' => (string) ($enrollmentRequirementGate['message'] ?? 'Enrollment requirements must be confirmed before enrollment.'),
            ])->withInput();
        }
        $transfereeGate = $this->studentEnrollmentGateService->resolveTransfereeEnrollmentGate($schoolId, $studentUserId);
        if (! (bool) ($transfereeGate['can_proceed'] ?? true)) {
            return back()->withErrors([
                'enrollment' => (string) ($transfereeGate['message'] ?? 'Transferee requirements must be confirmed before enrollment.'),
            ])->withInput();
        }
        if ((bool) ($transfereeGate['is_transferee'] ?? false)) {
            $transfereeSelectProfile = StudentProfile::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $studentUserId)
                ->first();
            if ($transfereeSelectProfile === null || $transfereeSelectProfile->transferee_manual_enrollment_completed_at === null) {
                return back()->withErrors([
                    'enrollment' => 'Transferee enrollment must be started by the registrar before you can select subjects this way.',
                ])->withInput();
            }
        }

        $payload = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'subject_offering_id' => ['required', 'integer', 'exists:subject_offerings,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
        ]);

        try {
            $this->enrollmentWorkflowService->selectOffering(
                schoolId: (int) $request->attributes->get('active_school_id'),
                studentUserId: (int) $request->attributes->get('actor_user_id'),
                semesterId: (int) $payload['semester_id'],
                subjectOfferingId: (int) $payload['subject_offering_id'],
                sectionId: (int) $payload['section_id'],
            );

            return back()->with('status', 'Enrollment request submitted.');
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['enrollment' => $exception->getMessage()])->withInput();
        }
    }

    public function undoFirstEnrollmentPlan(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');

        $semester = $this->resolveEnrollmentSemester($schoolId);
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $canRegistrarViewAllRecords = in_array('registrar_staff', $roleCodes, true)
            || in_array('registrar', $roleCodes, true)
            || in_array('school_admin', $roleCodes, true);

        $gate = $this->evaluateUndoFirstPlanEligibility(
            $schoolId,
            $studentUserId,
            $semester,
            $canRegistrarViewAllRecords,
        );

        if ($gate === null) {
            return redirect('/tenant/enrollments')->withErrors([
                'enrollment' => 'Undo is not available for your current enrollment or term.',
            ]);
        }

        try {
            DB::transaction(function () use ($schoolId, $studentUserId, $gate): void {
                /** @var \Illuminate\Support\Collection<int, Billing> $billings */
                $billings = $gate['billings'];
                $semesterId = (int) $gate['semester_id'];
                $enrollmentIds = $gate['enrollment_ids'];

                $locked = Enrollment::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $studentUserId)
                    ->where('semester_id', $semesterId)
                    ->whereIn('id', $enrollmentIds)
                    ->lockForUpdate()
                    ->get();

                if ($locked->count() !== count($enrollmentIds)
                    || ! $locked->every(fn (Enrollment $e): bool => (string) $e->status === 'billing_pending')) {
                    throw new \RuntimeException('Enrollments changed; refresh the page and try again.');
                }

                $billingIds = $billings->pluck('id')->map(fn ($id): int => (int) $id)->unique()->values()->all();

                foreach ($billingIds as $billingId) {
                    $billing = Billing::query()->whereKey($billingId)->lockForUpdate()->first();
                    if ($billing === null) {
                        continue;
                    }
                    if (Payment::query()
                        ->where('billing_id', $billingId)
                        ->whereIn('status', ['submitted', 'verified'])
                        ->exists()) {
                        throw new \RuntimeException('A payment is already in progress for this term.');
                    }
                    if (in_array((string) $billing->payment_status, ['verified', 'waived'], true)) {
                        throw new \RuntimeException('This term already has a settled bill.');
                    }
                    Payment::query()->where('billing_id', $billingId)->delete();
                    $billing->delete();
                }

                Enrollment::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $studentUserId)
                    ->where('semester_id', $semesterId)
                    ->whereIn('id', $enrollmentIds)
                    ->where('status', 'billing_pending')
                    ->delete();

                $profile = StudentProfile::query()
                    ->where('school_id', $schoolId)
                    ->where('user_id', $studentUserId)
                    ->lockForUpdate()
                    ->first();
                if ($profile !== null) {
                    $profile->program_id = null;
                    $profile->department_id = null;
                    $profile->year_level = 0;
                    $profile->save();
                }
            });
        } catch (\RuntimeException $exception) {
            return redirect('/tenant/enrollments')->withErrors([
                'enrollment' => $exception->getMessage(),
            ]);
        }

        return redirect('/tenant/enrollments')->with('status', 'Your first-term plan, enrollments, and unpaid bills were cleared. You may choose your program again.');
    }

    public function submitStudentPlan(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');
        $enrollmentRequirementGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $studentUserId);
        if (! (bool) ($enrollmentRequirementGate['can_proceed'] ?? true)) {
            return back()->withErrors([
                'student_plan' => (string) ($enrollmentRequirementGate['message'] ?? 'Enrollment requirements must be confirmed before enrollment.'),
            ])->withInput();
        }
        $transfereeGate = $this->studentEnrollmentGateService->resolveTransfereeEnrollmentGate($schoolId, $studentUserId);
        if (! (bool) ($transfereeGate['can_proceed'] ?? true)) {
            return back()->withErrors([
                'student_plan' => (string) ($transfereeGate['message'] ?? 'Transferee requirements must be confirmed before enrollment.'),
            ])->withInput();
        }
        if ((bool) ($transfereeGate['is_transferee'] ?? false)) {
            $transfereePlanProfile = StudentProfile::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $studentUserId)
                ->first();
            if ($transfereePlanProfile === null || $transfereePlanProfile->transferee_manual_enrollment_completed_at === null) {
                return back()->withErrors([
                    'student_plan' => 'Transferee students cannot self-enroll until the registrar assigns your program and records credited courses from your previous school. After that, use “Add subjects” for any remaining courses.',
                ])->withInput();
            }
        }

        $semester = $this->resolveEnrollmentSemester($schoolId);
        if ($semester === null) {
            return back()->withErrors([
                'student_plan' => 'No semester is currently available for enrollment.',
            ])->withInput();
        }

        $payload = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'year_level' => ['required', 'integer', 'min:1', 'max:8'],
            'subject_choice' => ['required', 'array'],
            'subject_choice.*' => ['nullable', 'integer'],
        ]);

        $program = Program::query()
            ->where('school_id', $schoolId)
            ->where('id', (int) $payload['program_id'])
            ->where('status', 'active')
            ->first();
        if ($program === null) {
            return back()->withErrors(['program_id' => 'Selected program is invalid for this school.'])->withInput();
        }

        $isTransfereePlan = (bool) ($transfereeGate['is_transferee'] ?? false);
        $payloadYearLevel = (int) $payload['year_level'];
        $gateYear = $this->suggestEnrollmentYearLevelFromFirstSemesterGate(
            $schoolId,
            $studentUserId,
            (int) $program->id,
            $semester,
        );
        $yearLevelForProfile = $payloadYearLevel;
        $yearLevelForSchedule = $payloadYearLevel;
        if ($gateYear > 0) {
            $yearLevelForProfile = max($payloadYearLevel, $gateYear);
            if ($isTransfereePlan && $gateYear < $payloadYearLevel) {
                $yearLevelForSchedule = $gateYear;
            } else {
                $yearLevelForSchedule = max($payloadYearLevel, $gateYear);
            }
        }

        $subjectScheduleRows = $this->buildMergedStudentPlanScheduleRows(
            $schoolId,
            (int) $semester->id,
            (int) $program->id,
            $yearLevelForSchedule,
            $studentUserId,
            $isTransfereePlan,
        );
        if ($subjectScheduleRows === []) {
            return back()->withErrors([
                'subject_choice' => 'No generated class schedules are available for the selected program/year level.',
            ])->withInput();
        }

        $actionableScheduleRows = array_values(array_filter(
            $subjectScheduleRows,
            fn (array $row): bool => empty($row['already_completed'])
        ));

        $choiceInput = collect((array) ($payload['subject_choice'] ?? []))
            ->mapWithKeys(fn ($classGroupId, $subjectId): array => [(int) $subjectId => (int) $classGroupId])
            ->all();

        $availableBySubject = [];
        foreach ($actionableScheduleRows as $row) {
            $subjectId = (int) ($row['subject_id'] ?? 0);
            $availableBySubject[$subjectId] = collect((array) ($row['options'] ?? []))
                ->keyBy(fn (array $option): int => (int) ($option['class_group_id'] ?? 0))
                ->all();
        }

        $selectedOptions = [];
        foreach ($choiceInput as $subjectId => $chosenClassGroupId) {
            $subjectId = (int) $subjectId;
            $chosenClassGroupId = (int) $chosenClassGroupId;
            if ($chosenClassGroupId <= 0) {
                continue;
            }
            $optionsByGroupId = $availableBySubject[$subjectId] ?? [];
            if (! isset($optionsByGroupId[$chosenClassGroupId])) {
                return back()->withErrors([
                    'subject_choice' => 'One or more selected schedules are not valid for this term.',
                ])->withInput();
            }

            $selectedOption = (array) $optionsByGroupId[$chosenClassGroupId];
            if (! (bool) ($selectedOption['is_open'] ?? true)) {
                return back()->withErrors([
                    'subject_choice' => (($selectedOption['subject_code'] ?? 'Subject').' in class group '.($selectedOption['class_group_name'] ?? '?').' is closed for enrollment.'),
                ])->withInput();
            }
            if ((int) ($selectedOption['remaining'] ?? 0) <= 0) {
                return back()->withErrors([
                    'subject_choice' => (($selectedOption['subject_code'] ?? 'Subject').' in class group '.($selectedOption['class_group_name'] ?? '?').' is already full.'),
                ])->withInput();
            }

            $selectedOptions[] = $selectedOption;
        }

        $hasOfferedActionable = false;
        foreach ($actionableScheduleRows as $row) {
            foreach ((array) ($row['options'] ?? []) as $opt) {
                if ((bool) ($opt['is_open'] ?? true) && (int) ($opt['remaining'] ?? 0) > 0) {
                    $hasOfferedActionable = true;
                    break 2;
                }
            }
        }

        if ($selectedOptions === [] && $hasOfferedActionable) {
            return back()->withErrors([
                'subject_choice' => 'Select at least one class schedule, or skip subjects you will take in a later term.',
            ])->withInput();
        }

        $conflictMessage = $this->detectScheduleConflictMessage($selectedOptions);
        if ($conflictMessage !== null) {
            return back()->withErrors(['subject_choice' => $conflictMessage])->withInput();
        }

        try {
            DB::transaction(function () use ($schoolId, $studentUserId, $semester, $program, $yearLevelForProfile, $yearLevelForSchedule, $selectedOptions): void {
                $profile = \App\Models\StudentProfile::query()
                    ->where('school_id', $schoolId)
                    ->where('user_id', $studentUserId)
                    ->first();

                if ($profile === null) {
                    \App\Models\StudentProfile::query()->create([
                        'school_id' => $schoolId,
                        'user_id' => $studentUserId,
                        'student_no' => $this->generateStudentNo($schoolId),
                        'program_id' => (int) $program->id,
                        'department_id' => (int) $program->department_id,
                        'year_level' => $yearLevelForProfile,
                    ]);
                } else {
                    $profile->program_id = (int) $program->id;
                    $profile->department_id = (int) $program->department_id;
                    $profile->year_level = $yearLevelForProfile;
                    $profile->save();
                }

                if ($selectedOptions === []) {
                    return;
                }

                [$selectedOfferingIds, $selectedSubjectIds] = $this->commitScheduleSelectionsToEnrollments(
                    schoolId: $schoolId,
                    studentUserId: $studentUserId,
                    semester: $semester,
                    program: $program,
                    yearLevel: $yearLevelForSchedule,
                    selectedOptions: $selectedOptions,
                );

                Enrollment::query()
                    ->where('school_id', $schoolId)
                    ->where('semester_id', (int) $semester->id)
                    ->where('student_user_id', $studentUserId)
                    ->whereIn('status', ['selected', 'validated', 'billing_pending'])
                    ->whereNotIn('subject_offering_id', $selectedOfferingIds)
                    ->delete();

                $this->syncStudentSemesterTuitionBilling($schoolId, $studentUserId, (int) $semester->id);
            });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['student_plan' => $exception->getMessage()])->withInput();
        }

        if ($selectedOptions === []) {
            return redirect('/tenant/enrollments')->with(
                'status',
                'Program saved. Every subject in this schedule list is already completed—no new enrollments to add.'
            );
        }

        return $this->redirectToStudentTermPaymentReview(
            $schoolId,
            $studentUserId,
            (int) $semester->id,
            'Program and subject schedules saved. Proceed to payment.',
        );
    }

    public function submitTransfereeAdditionalEnrollments(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');

        $enrollmentRequirementGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $studentUserId);
        if (! (bool) ($enrollmentRequirementGate['can_proceed'] ?? true)) {
            return back()->withErrors([
                'transferee_add' => (string) ($enrollmentRequirementGate['message'] ?? 'Enrollment requirements must be confirmed before enrollment.'),
            ])->withInput();
        }
        $transfereeGate = $this->studentEnrollmentGateService->resolveTransfereeEnrollmentGate($schoolId, $studentUserId);
        if (! (bool) ($transfereeGate['can_proceed'] ?? true)) {
            return back()->withErrors([
                'transferee_add' => (string) ($transfereeGate['message'] ?? 'Transferee requirements must be confirmed before enrollment.'),
            ])->withInput();
        }
        if (! (bool) ($transfereeGate['is_transferee'] ?? false)) {
            return back()->withErrors(['transferee_add' => 'Only transferee students can use this enrollment path.']);
        }

        $semester = $this->resolveEnrollmentSemester($schoolId);
        if ($semester === null) {
            return back()->withErrors(['transferee_add' => 'No semester is open for enrollment.']);
        }

        $profile = StudentProfile::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $studentUserId)
            ->whereNotNull('program_id')
            ->first();
        if ($profile === null || (int) $profile->year_level <= 0) {
            return back()->withErrors(['transferee_add' => 'Your program and year level must be set by the registrar before you can add subjects.']);
        }
        if ($profile->transferee_manual_enrollment_completed_at === null) {
            return back()->withErrors([
                'transferee_add' => 'The registrar must finish your transferee setup (program, credited courses) before you can add remaining subjects.',
            ])->withInput();
        }

        $transfereeScheduleYear = $this->resolveTransfereeSelfServiceScheduleYearLevel(
            $schoolId,
            $studentUserId,
            (int) $profile->program_id,
            (int) $profile->year_level,
            $semester,
        );
        $missing = $this->resolveTransfereeSelfServiceMissingSubjectIds(
            $schoolId,
            $studentUserId,
            (int) $profile->program_id,
            $transfereeScheduleYear,
            $semester,
        );
        if ($missing === []) {
            return back()->withErrors(['transferee_add' => 'No remaining subjects to add for this term (nothing scheduled for your year level that you have not already taken or selected).']);
        }

        $payload = $request->validate([
            'subject_choice' => ['required', 'array', 'min:1'],
            'subject_choice.*' => ['required', 'integer'],
        ]);

        $dropChoiceSentinel = -1;
        $choiceInput = collect((array) ($payload['subject_choice'] ?? []))
            ->mapWithKeys(fn ($classGroupId, $subjectId): array => [(int) $subjectId => (int) $classGroupId])
            ->filter(fn (int $classGroupId, int $subjectId): bool => $subjectId > 0 && ($classGroupId > 0 || $classGroupId === $dropChoiceSentinel))
            ->all();
        $dropSubjectIds = array_values(array_map('intval', array_keys(array_filter(
            $choiceInput,
            fn (int $classGroupId): bool => $classGroupId === $dropChoiceSentinel
        ))));
        $enrollChoiceInput = array_filter(
            $choiceInput,
            fn (int $classGroupId): bool => $classGroupId > 0
        );

        $missingSet = array_fill_keys($missing, true);
        foreach (array_keys($choiceInput) as $subjectId) {
            if (! isset($missingSet[(int) $subjectId])) {
                return back()->withErrors(['transferee_add' => 'One or more selected subjects are not available for self-enrollment.'])->withInput();
            }
        }

        $subjectScheduleRows = array_values(array_filter(
            $this->buildMergedStudentPlanScheduleRows(
                $schoolId,
                (int) $semester->id,
                (int) $profile->program_id,
                $transfereeScheduleYear,
                $studentUserId,
                true,
            ),
            fn (array $row): bool => isset($missingSet[(int) ($row['subject_id'] ?? 0)])
        ));

        $availableBySubject = [];
        foreach ($subjectScheduleRows as $row) {
            if (! empty($row['already_completed'])) {
                continue;
            }
            $subjectId = (int) ($row['subject_id'] ?? 0);
            $availableBySubject[$subjectId] = collect((array) ($row['options'] ?? []))
                ->keyBy(fn (array $option): int => (int) ($option['class_group_id'] ?? 0))
                ->all();
        }

        $selectedOptions = [];
        foreach ($enrollChoiceInput as $subjectId => $chosenClassGroupId) {
            $subjectId = (int) $subjectId;
            $chosenClassGroupId = (int) $chosenClassGroupId;
            $optionsByGroupId = $availableBySubject[$subjectId] ?? [];
            if ($chosenClassGroupId <= 0 || ! isset($optionsByGroupId[$chosenClassGroupId])) {
                return back()->withErrors(['transferee_add' => 'Invalid schedule choice for a subject.'])->withInput();
            }
            $selectedOption = (array) $optionsByGroupId[$chosenClassGroupId];
            if (! (bool) ($selectedOption['is_open'] ?? true)) {
                return back()->withErrors(['transferee_add' => (($selectedOption['subject_code'] ?? 'Subject').' is closed for enrollment.')])->withInput();
            }
            if ((int) ($selectedOption['remaining'] ?? 0) <= 0) {
                return back()->withErrors(['transferee_add' => (($selectedOption['subject_code'] ?? 'Subject').' section is full.')])->withInput();
            }
            $selectedOptions[] = $selectedOption;
        }

        if ($selectedOptions !== []) {
            $baselinePlaced = $this->buildScheduleConflictBaselinePlacedForStudentSemester(
                $schoolId,
                $studentUserId,
                (int) $semester->id,
            );
            $conflictMessage = $this->detectScheduleConflictMessageWithBaseline($selectedOptions, $baselinePlaced);
            if ($conflictMessage !== null) {
                return back()->withErrors(['transferee_add' => $conflictMessage])->withInput();
            }
        }

        $program = Program::query()
            ->where('school_id', $schoolId)
            ->where('id', (int) $profile->program_id)
            ->where('status', 'active')
            ->first();
        if ($program === null) {
            return back()->withErrors(['transferee_add' => 'Your program is not valid for this school.']);
        }

        try {
            DB::transaction(function () use (
                $schoolId,
                $studentUserId,
                $semester,
                $program,
                $selectedOptions,
                $transfereeScheduleYear,
            ): void {
                if ($selectedOptions !== []) {
                    $this->commitScheduleSelectionsToEnrollments(
                        schoolId: $schoolId,
                        studentUserId: $studentUserId,
                        semester: $semester,
                        program: $program,
                        yearLevel: $transfereeScheduleYear,
                        selectedOptions: $selectedOptions,
                    );
                }
                $this->syncStudentSemesterTuitionBilling($schoolId, $studentUserId, (int) $semester->id);
            });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['transferee_add' => $exception->getMessage()])->withInput();
        }

        $this->ensureBillingGroupBillingsForStudentSemester(
            $schoolId,
            $studentUserId,
            (int) $semester->id,
        );

        $enrolledCount = count($selectedOptions);
        $droppedCount = count($dropSubjectIds);
        if ($enrolledCount > 0) {
            return $this->redirectToStudentTermPaymentReview(
                $schoolId,
                $studentUserId,
                (int) $semester->id,
                $enrolledCount > 0 && $droppedCount > 0
                    ? 'Subjects updated: '.$enrolledCount.' enrolled and '.$droppedCount.' marked as drop. Complete payment to continue.'
                    : 'Subjects added. Complete payment to continue.',
            );
        }

        if ($droppedCount > 0) {
            return redirect('/tenant/enrollments')->with(
                'status',
                'Subjects marked as drop. No enrollment or tuition was added for dropped subjects.',
            );
        }

        return redirect('/tenant/enrollments')->with('status', 'No subject schedules were selected.');
    }

    public function updateTransfereeTranscriptGrade(Request $request, User $user, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentId = (int) $user->id;

        if ((int) ($subject->school_id ?? 0) !== $schoolId) {
            abort(404);
        }

        $isStudent = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', $studentId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->exists();
        if (! $isStudent) {
            abort(404);
        }

        $payload = $request->validate([
            'transcript_grade' => ['required', 'string', 'max:32'],
        ]);
        $value = trim((string) $payload['transcript_grade']);
        if ($value === '') {
            return back()->withErrors(['transcript_grade' => 'Enter a grade from the transferee transcript.']);
        }

        $grade = Grade::query()
            ->with(['enrollment.section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentId)
            ->where('status', 'released')
            ->whereHas('offering', fn ($q) => $q->where('subject_id', (int) $subject->id))
            ->orderByDesc('id')
            ->get()
            ->first(fn (Grade $g): bool => str_starts_with((string) ($g->enrollment?->section?->identifier ?? ''), 'TRC-'));

        if ($grade === null) {
            return back()->withErrors(['transcript_grade' => 'No credited (transfer) grade record found for this subject.']);
        }

        $grade->transcript_grade_value = $value;
        $grade->save();

        return back()->with('status', 'Transcript grade saved for '.(string) $subject->code.'.');
    }

    public function setStudentApplicantType(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        $isStudent = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', $userId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->exists();
        if (! $isStudent) {
            return back()->withErrors(['applicant_type' => 'Only students can update applicant type.']);
        }

        $payload = $request->validate([
            'applicant_type' => ['required', 'in:new_applicant,transferee'],
        ]);

        User::query()
            ->where('id', $userId)
            ->update(['applicant_type' => (string) $payload['applicant_type']]);

        return back()->with('status', 'Applicant type updated.');
    }

    public function submitTransfereeRequirement(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $enrollmentRequirementGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $userId);
        if (! (bool) ($enrollmentRequirementGate['is_requirement_applicant'] ?? false)) {
            return back()->withErrors(['transferee_requirement' => 'Only applicants with enrollment requirements can submit this requirement.']);
        }
        $applicantType = (string) ($enrollmentRequirementGate['applicant_type'] ?? '');

        $allowedDocTypes = RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->where('used_for_enrollment', true)
            ->where('is_active', true)
            ->where(function ($query) use ($applicantType): void {
                if ($applicantType === 'transferee') {
                    $query->whereIn('applicant_type', ['all', 'transferee']);
                } else {
                    $query->whereIn('applicant_type', ['all', 'new_applicant']);
                }
            })
            ->orderBy('id')
            ->get();

        $allowedCodes = $allowedDocTypes->pluck('code')->map(fn ($c): string => (string) $c)->all();

        $fileBag = $request->file('documents', []);
        if (! is_array($fileBag)) {
            $fileBag = [];
        }
        foreach (array_keys($fileBag) as $submittedCode) {
            if (! in_array((string) $submittedCode, $allowedCodes, true)) {
                return back()->withErrors(['documents' => 'Invalid document slot in this form.']);
            }
        }

        $semesterId = (int) ($this->resolveEnrollmentSemester($schoolId)?->id ?? 0);
        if ($semesterId <= 0) {
            $semesterId = (int) (Semester::query()
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->value('id') ?? 0);
        }
        if ($semesterId <= 0) {
            return back()->withErrors(['documents' => 'No semester is configured. Please contact admin.']);
        }

        $maxKb = (int) config('uploads.document_upload_max_kb');
        $defaultNote = 'Submitted by '.($applicantType === 'transferee' ? 'transferee' : 'new applicant').' student from tenant portal.';
        $submittedLabels = [];

        foreach ($allowedDocTypes as $docType) {
            $code = (string) $docType->code;
            $file = $fileBag[$code] ?? null;
            if (! $file instanceof \Illuminate\Http\UploadedFile) {
                continue;
            }
            if (! $file->isValid()) {
                return back()->withErrors(['documents.'.$code => 'Upload failed for '.$docType->label.'. Please try again.']);
            }

            $validator = \Illuminate\Support\Facades\Validator::make(
                ['document' => $file],
                ['document' => ['required', 'file', 'max:'.$maxKb, 'mimes:pdf,doc,docx,jpg,jpeg,png']]
            );
            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $dir = 'enrollment_requirements/'.$schoolId.'/'.$userId.'/'.$code;
            $path = (string) $file->store($dir, 'local');
            $originalName = (string) $file->getClientOriginalName();

            $latest = RegistrarDocumentRequest::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->where('document_type', $code)
                ->orderByDesc('id')
                ->first();

            if ($latest !== null && in_array((string) $latest->status, ['ready_for_billing', 'billing_issued'], true)) {
                Storage::disk('local')->delete($path);

                return back()->withErrors(['documents.'.$code => $docType->label.' is already confirmed by the school.']);
            }

            if ($latest !== null) {
                if ($latest->document_path) {
                    Storage::disk('local')->delete((string) $latest->document_path);
                }
                $latest->semester_id = $semesterId;
                $latest->student_notes = $defaultNote;
                $latest->status = 'submitted';
                $latest->document_path = $path;
                $latest->document_original_name = $originalName;
                $latest->save();
            } else {
                RegistrarDocumentRequest::query()->create([
                    'school_id' => $schoolId,
                    'student_user_id' => $userId,
                    'semester_id' => $semesterId,
                    'document_type' => $code,
                    'document_type_label' => null,
                    'student_notes' => $defaultNote,
                    'status' => 'submitted',
                    'document_path' => $path,
                    'document_original_name' => $originalName,
                ]);
            }

            $submittedLabels[] = (string) $docType->label;
        }

        if ($submittedLabels === []) {
            return back()->withErrors(['documents' => 'Choose at least one file in the table, then use Upload documents. Requirements you leave empty stay not submitted.']);
        }

        $count = count($submittedLabels);
        $status = $count === 1
            ? $submittedLabels[0].' submitted. Other requirements without a file remain not submitted. Please wait for registrar confirmation.'
            : $count.' documents submitted ('.implode(', ', $submittedLabels).'). Other requirements without a file remain not submitted. Please wait for registrar confirmation.';

        return back()->with('status', $status);
    }

    public function enrollConfirm(Request $request, Enrollment $enrollment): RedirectResponse
    {
        if ((int) $enrollment->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['enrollment' => 'Enrollment does not belong to your school.']);
        }

        try {
            $this->enrollmentWorkflowService->confirmByRegistrar(
                enrollment: $enrollment,
                registrarUserId: (int) $request->attributes->get('actor_user_id'),
            );

            return back()->with('status', 'Enrollment confirmed.');
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['enrollment' => $exception->getMessage()]);
        }
    }

    public function registrarActivateStudentAccount(Request $request, User $user): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $isStudent = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', (int) $user->id)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->exists();
        if (! $isStudent) {
            return back()->withErrors(['student' => 'User is not an active student in this school.']);
        }

        $hasVerifiedBilling = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', (int) $user->id)
            ->where('payment_status', 'verified')
            ->exists();
        if (! $hasVerifiedBilling) {
            return back()->withErrors(['student' => 'Student has no finance-verified payment record yet.']);
        }

        $user->status = 'active';
        $user->save();
        $this->sendBrevoStudentActivationEmail($schoolId, $user);

        return back()->with('status', 'Student account activated.');
    }

    public function studentProfilePage(Request $request, User $user): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        // Verify user is a student in this school
        $isStudent = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', (int) $user->id)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->exists();

        if (! $isStudent) {
            abort(404, 'Student not found in this school.');
        }

        $studentId = (int) $user->id;
        $actorUserId = (int) $request->attributes->get('actor_user_id');
        $school = School::findOrFail($schoolId);
        $studentApplicantType = strtolower((string) ($user->applicant_type ?? ''));
        $isTransfereeStudentProfile = $studentApplicantType === 'transferee';

        // Load student profile
        $profile = StudentProfile::query()
            ->with(['program.department'])
            ->where('school_id', $schoolId)
            ->where('user_id', $studentId)
            ->first();

        // Current term: match mock-topbar / Enrollments — session tenant_current_term_code first, then
        // same fallbacks as resolveEnrollmentSemester. Fallback to resolveCurriculumReferenceSemester only
        // when nothing else resolves (keeps behavior when no session term).
        $currentSemester = $this->resolveEnrollmentSemester($schoolId)
            ?? $this->resolveCurriculumReferenceSemester($schoolId);
        $currentTermCode = $this->normalizeTermCode(
            strtoupper((string) ($currentSemester?->term_code ?? '1ST')),
            '1ST'
        );

        // Enrollments
        $enrollments = Enrollment::query()
            ->with(['offering.subject', 'offering.semester', 'section', 'semester'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentId)
            ->whereIn('status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
            ->orderByDesc('id')
            ->get();

        // "Currently enrolled" must be strict: only enrollments in the exact current
        // semester row count. Falling back to a term-code match across semesters would
        // pick up stale enrollments from past academic years that share the term code
        // (e.g. an un-graded MATH102 from a prior 2ND sem) and mis-label them as
        // "ongoing" when they should remain as INC/failed retakeable courses.
        $currentEnrollments = $enrollments->filter(function (Enrollment $e) use ($currentSemester): bool {
            return $currentSemester !== null
                && (int) $e->semester_id === (int) $currentSemester->id;
        })->values();

        // Grades
        $failedGradeValues = ['5.0', '5.00', 'F', 'INC', 'DRP', 'W', 'NG'];
        $grades = Grade::query()
            ->with(['enrollment.offering.subject', 'enrollment.offering.semester', 'enrollment.section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentId)
            ->whereIn('status', Grade::STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT)
            ->orderByDesc('id')
            ->get();

        $transcriptGradeBySubjectId = [];
        $trcCreditedSubjectIdSet = [];
        foreach ($grades as $g) {
            $sid = (int) ($g->enrollment?->offering?->subject_id ?? 0);
            $idf = (string) ($g->enrollment?->section?->identifier ?? '');
            if ($sid > 0 && str_starts_with($idf, 'TRC-')) {
                $trcCreditedSubjectIdSet[$sid] = true;
                $tg = trim((string) ($g->transcript_grade_value ?? ''));
                if ($tg !== '') {
                    $transcriptGradeBySubjectId[$sid] = $tg;
                }
            }
        }

        $passedSubjects = $grades->filter(function (Grade $grade) use ($failedGradeValues): bool {
            return ! in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true);
        })->map(function (Grade $grade): array {
            return [
                'subject_id' => (int) ($grade->enrollment?->offering?->subject_id ?? 0),
                'subject_code' => (string) ($grade->enrollment?->offering?->subject?->code ?? 'N/A'),
                'subject_title' => (string) ($grade->enrollment?->offering?->subject?->title ?? 'N/A'),
                'grade_value' => (string) ($grade->grade_value ?? 'N/A'),
                'transcript_grade' => trim((string) ($grade->transcript_grade_value ?? '')) !== ''
                    ? (string) $grade->transcript_grade_value
                    : null,
            ];
        })->values();

        $failedCount = $grades->filter(fn (Grade $g): bool => in_array(strtoupper((string) ($g->grade_value ?? '')), $failedGradeValues, true)
        )->count();

        // Financial
        $wallet = StudentWallet::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentId)
            ->first();

        $billings = Billing::query()
            ->with(['payments'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentId)
            ->orderByDesc('id')
            ->get();

        $totalAmountDue = $billings->sum('amount_due') ?? 0;
        $totalAmountPaid = $billings->sum('amount_paid') ?? 0;
        $outstandingBalance = max(0, $totalAmountDue - $totalAmountPaid);

        // First enrolled school year + computed current year level
        $firstEnrolledSchoolYear = null;
        $firstEnrolledAcademicYearId = null;
        $firstEnrollment = Enrollment::query()
            ->select('enrollments.*')
            ->join('semesters', 'semesters.id', '=', 'enrollments.semester_id')
            ->where('enrollments.school_id', $schoolId)
            ->where('enrollments.student_user_id', $studentId)
            ->whereIn('enrollments.status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
            ->orderByRaw('COALESCE(semesters.start_date, semesters.created_at)')
            ->orderBy('semesters.academic_year_id')
            ->orderBy('semesters.id')
            ->first();
        if ($firstEnrollment && $firstEnrollment->semester_id) {
            $firstSemester = Semester::find($firstEnrollment->semester_id);
            if ($firstSemester && $firstSemester->academic_year_id) {
                $firstEnrolledAcademicYearId = (int) $firstSemester->academic_year_id;
                $firstAcademicYear = AcademicYear::find($firstEnrolledAcademicYearId);
                $firstEnrolledSchoolYear = $firstAcademicYear?->name;
            }
        }

        $currentAcademicYearId = $currentSemester?->academic_year_id ? (int) $currentSemester->academic_year_id : null;

        $computedYearLevel = 1;
        if ($firstEnrolledAcademicYearId && $currentAcademicYearId) {
            $distinctYearIds = AcademicYear::query()
                ->where('school_id', $schoolId)
                ->whereBetween('id', [
                    min($firstEnrolledAcademicYearId, $currentAcademicYearId),
                    max($firstEnrolledAcademicYearId, $currentAcademicYearId),
                ])
                ->orderBy('id')
                ->pluck('id')
                ->values();
            $computedYearLevel = max(1, $distinctYearIds->count());
        }

        // Document requests
        $documentRequests = RegistrarDocumentRequest::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentId)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        // Clearances
        $clearances = \App\Models\StudentClearance::query()
            ->with('requirement:id,name')
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentId)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        // Program Progress
        $programProgress = [];
        $manualCourseStatusBySubjectId = [];
        if (Schema::hasTable('student_course_status_overrides')) {
            $manualCourseStatusBySubjectId = StudentCourseStatusOverride::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentId)
                ->pluck('status', 'subject_id')
                ->mapWithKeys(fn ($status, $subjectId): array => [(int) $subjectId => (string) $status])
                ->all();
        }
        if ($profile && $profile->program_id) {
            $prospectus = ProgramProspectus::query()
                ->where('school_id', $schoolId)
                ->where('program_id', (int) $profile->program_id)
                ->where('status', 'active')
                ->orderByDesc('id')
                ->first();

            $curriculumItems = collect();
            if ($prospectus) {
                $curriculumItems = ProgramProspectusItem::query()
                    ->with(['subject.prerequisites', 'semester'])
                    ->where('program_prospectus_id', (int) $prospectus->id)
                    ->where('status', 'active')
                    ->orderBy('year_level')
                    ->orderBy('semester_id')
                    ->get();
            }

            if ($curriculumItems->isEmpty()) {
                $curriculumItems = ProgramCurriculumItem::query()
                    ->with(['subject.prerequisites', 'semester'])
                    ->where('school_id', $schoolId)
                    ->where('program_id', (int) $profile->program_id)
                    ->where('status', 'active')
                    ->orderBy('year_level')
                    ->orderBy('semester_id')
                    ->get();
            }

            if ($curriculumItems->isNotEmpty()) {
                $passedSubjectIds = $passedSubjects->pluck('subject_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
                $droppedGradeValues = ['DRP', 'W', 'DROPPED'];
                $droppedSubjectIds = $grades->filter(function (Grade $grade) use ($droppedGradeValues): bool {
                    return in_array(strtoupper((string) ($grade->grade_value ?? '')), $droppedGradeValues, true);
                })->map(fn (Grade $grade): int => (int) ($grade->enrollment?->offering?->subject_id ?? 0))
                    ->filter(fn (int $id): bool => $id > 0)
                    ->unique()
                    ->values()
                    ->all();
                $officialProgressStatuses = CurriculumSequenceStatusService::OFFICIAL_ENROLLMENT_STATUSES_FOR_PROGRESS;
                $currentlyEnrolledSubjectIds = $currentEnrollments
                    ->filter(fn (Enrollment $e): bool => in_array((string) ($e->status ?? ''), $officialProgressStatuses, true))
                    ->map(fn (Enrollment $e): int => (int) ($e->offering?->subject_id ?? 0))
                    ->filter(fn (int $id): bool => $id > 0)
                    ->unique()
                    ->values()
                    ->all();

                $slotOrder = $this->curriculumSequenceStatusService->buildSlotOrder($curriculumItems);
                $maxChartYear = (int) $curriculumItems->pluck('year_level')->map(fn ($yl): int => (int) $yl)->max();
                $programProgressCalendarYear = min(8, max(1, $computedYearLevel));
                if ($maxChartYear > 0) {
                    $programProgressCalendarYear = min($programProgressCalendarYear, $maxChartYear);
                }
                $currentSlotIndex = $this->curriculumSequenceStatusService->currentSlotIndex(
                    $slotOrder,
                    $programProgressCalendarYear,
                    $currentTermCode
                );
                $programProgressHighlightYear = $programProgressCalendarYear;
                if ($currentSlotIndex !== null && isset($slotOrder[$currentSlotIndex])) {
                    $programProgressHighlightYear = (int) $slotOrder[$currentSlotIndex]['year_level'];
                }

                $itemsByYear = $curriculumItems->groupBy('year_level');
                foreach ($itemsByYear as $yearLevel => $items) {
                    $coursesByTerm = [];
                    $termOrderMap = [];

                    foreach ($items as $item) {
                        $subjectId = (int) ($item->subject_id ?? 0);
                        $itemYearLevel = (int) ($item->year_level ?? 0);
                        $itemTermCodeRaw = strtoupper(trim((string) ($item->semester?->term_code ?? '1ST')));
                        $itemSlotIndex = $this->curriculumSequenceStatusService->slotIndexFor(
                            $slotOrder,
                            $itemYearLevel,
                            $itemTermCodeRaw !== '' ? $itemTermCodeRaw : '1ST'
                        );

                        $status = $this->curriculumSequenceStatusService->resolveStatus(
                            $slotOrder,
                            $currentSlotIndex,
                            $itemSlotIndex,
                            $subjectId,
                            $passedSubjectIds,
                            $droppedSubjectIds,
                            $currentlyEnrolledSubjectIds,
                            $trcCreditedSubjectIdSet,
                            $transcriptGradeBySubjectId,
                            $itemYearLevel > 0 ? $itemYearLevel : null,
                            $programProgressCalendarYear,
                            $isTransfereeStudentProfile,
                        );

                        $manualStatus = (string) ($manualCourseStatusBySubjectId[$subjectId] ?? '');
                        if (in_array($manualStatus, ['not_started', 'ongoing', 'completed', 'dropped', 'failed'], true)) {
                            $status = $manualStatus;
                        }

                        $rawTermCode = strtoupper(trim((string) ($item->semester?->term_code ?? '1ST')));
                        $rawTermName = trim((string) ($item->semester?->name ?? ''));
                        $termKey = $rawTermCode !== '' ? $rawTermCode : 'TERM';
                        preg_match('/\d+/', $termKey, $termNumberMatches);
                        $termSortOrder = isset($termNumberMatches[0]) ? (int) $termNumberMatches[0] : 99;
                        $termLabel = $rawTermName !== '' ? $rawTermName : $termKey;

                        if (! isset($coursesByTerm[$termKey])) {
                            $coursesByTerm[$termKey] = [
                                'label' => $termLabel,
                                'courses' => [],
                            ];
                            $termOrderMap[$termKey] = $termSortOrder;
                        }

                        $prereqCodes = $item->subject?->prerequisites
                            ? $item->subject->prerequisites
                                ->map(fn ($p): string => (string) ($p->code ?? ''))
                                ->filter()
                                ->values()
                                ->all()
                            : [];

                        $coursesByTerm[$termKey]['courses'][] = [
                            'subject_id' => $subjectId,
                            'code' => (string) ($item->subject?->code ?? 'N/A'),
                            'title' => (string) ($item->subject?->title ?? 'N/A'),
                            'units' => (float) ($item->subject?->units ?? 0),
                            'term' => $termKey,
                            'term_label' => $termLabel,
                            'status' => $status,
                            'manual_status' => $manualStatus,
                            'transcript_grade' => (string) ($transcriptGradeBySubjectId[$subjectId] ?? ''),
                            'is_trc_credit' => isset($trcCreditedSubjectIdSet[$subjectId]),
                            'prerequisites' => $prereqCodes,
                        ];
                    }

                    uksort($coursesByTerm, function (string $a, string $b) use ($termOrderMap): int {
                        $left = $termOrderMap[$a] ?? 99;
                        $right = $termOrderMap[$b] ?? 99;
                        if ($left === $right) {
                            return strcmp($a, $b);
                        }

                        return $left <=> $right;
                    });

                    $allCourses = collect($coursesByTerm)->flatMap(fn (array $termData) => $termData['courses'])->values()->all();
                    $completedCount = collect($allCourses)->where('status', 'completed')->count();
                    $totalCount = count($allCourses);

                    $programProgress[] = [
                        'year' => (string) $yearLevel,
                        'is_current' => (int) $yearLevel === (int) $programProgressHighlightYear,
                        'current_term_code' => $currentTermCode,
                        'courses_by_term' => $coursesByTerm,
                        'completed_count' => $completedCount,
                        'total_count' => $totalCount,
                        'progress_percent' => $totalCount > 0 ? round(($completedCount / $totalCount) * 100, 0) : 0,
                    ];
                }
            }
        }

        // Grade history grouped by term
        $gradesByTerm = $grades->groupBy(function (Grade $grade): string {
            return (string) ($grade->enrollment?->offering?->semester?->name ?? 'Unknown');
        });

        $gradeHistory = [];
        foreach ($gradesByTerm as $termName => $termGrades) {
            $gradeHistory[] = [
                'term' => $termName,
                'grades' => $termGrades->map(function (Grade $grade) use ($failedGradeValues): array {
                    $transcript = trim((string) ($grade->transcript_grade_value ?? ''));

                    return [
                        'subject_code' => (string) ($grade->enrollment?->offering?->subject?->code ?? 'N/A'),
                        'subject_title' => (string) ($grade->enrollment?->offering?->subject?->title ?? 'N/A'),
                        'grade_value' => (string) ($grade->grade_value ?? 'N/A'),
                        'transcript_grade' => $transcript !== '' ? $transcript : null,
                        'status' => in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true) ? 'failed' : 'passed',
                    ];
                })->take(20)->values()->all(),
            ];
        }

        $transfereeEnrollmentSubjects = collect();
        $transfereeProgramOptions = collect();
        $transfereeSelectedProgramId = (int) ($profile->program_id ?? 0);
        $transfereeManualEnrollmentCompleted = false;
        if ($isTransfereeStudentProfile && $profile?->program_id) {
            $transfereeEnrollmentSubjects = $this->resolveProgramCurriculumSubjects(
                schoolId: $schoolId,
                programId: (int) $profile->program_id
            );
            $curriculumSubjectIds = $transfereeEnrollmentSubjects
                ->pluck('subject_id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();
            $coveredSubjectIds = collect(array_merge(
                $passedSubjects->pluck('subject_id')->map(fn ($id): int => (int) $id)->all(),
                Enrollment::query()
                    ->where('school_id', $schoolId)
                    ->where('student_user_id', $studentId)
                    ->whereIn('status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
                    ->with('offering:id,subject_id')
                    ->get()
                    ->map(fn (Enrollment $e): int => (int) ($e->offering?->subject_id ?? 0))
                    ->filter(fn (int $id): bool => $id > 0)
                    ->all()
            ))
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();
            $missingSubjectIds = array_values(array_diff($curriculumSubjectIds, $coveredSubjectIds));
            $transfereeManualEnrollmentCompleted = $curriculumSubjectIds !== [] && $missingSubjectIds === [];
        }
        if ($isTransfereeStudentProfile && $profile !== null
            && $profile->transferee_manual_enrollment_completed_at === null
            && $transfereeManualEnrollmentCompleted) {
            $profile->forceFill(['transferee_manual_enrollment_completed_at' => now()])->saveQuietly();
        }
        $transfereeCurriculumByProgramId = [];
        if ($isTransfereeStudentProfile) {
            $transfereeProgramOptions = Program::query()
                ->where('school_id', $schoolId)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'department_id']);
            $selectedFromOld = (int) old('program_id', 0);
            if ($selectedFromOld > 0) {
                $transfereeSelectedProgramId = $selectedFromOld;
            }
            foreach ($transfereeProgramOptions as $programRow) {
                $pid = (int) $programRow->id;
                $transfereeCurriculumByProgramId[$pid] = $this->resolveProgramCurriculumSubjects(
                    schoolId: $schoolId,
                    programId: $pid
                )->values()->all();
            }
        }

        $roleCodes = array_map('strtolower', (array) $request->attributes->get('role_codes', []));
        $canEditStudentPersonal = in_array('school_admin', $roleCodes, true)
            || in_array('registrar', $roleCodes, true);

        return view('tenant.student-profile', compact(
            'user',
            'profile',
            'actorUserId',
            'canEditStudentPersonal',
            'studentApplicantType',
            'isTransfereeStudentProfile',
            'school',
            'currentSemester',
            'currentEnrollments',
            'enrollments',
            'grades',
            'passedSubjects',
            'failedCount',
            'wallet',
            'billings',
            'totalAmountDue',
            'totalAmountPaid',
            'outstandingBalance',
            'documentRequests',
            'clearances',
            'programProgress',
            'gradeHistory',
            'transfereeProgramOptions',
            'transfereeSelectedProgramId',
            'transfereeCurriculumByProgramId',
            'firstEnrolledSchoolYear'
        ));
    }

    public function manualEnrollTransfereeStudent(Request $request, User $user): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');
        $studentUserId = (int) $user->id;

        $isStudent = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', $studentUserId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->exists();
        if (! $isStudent) {
            return back()->withErrors(['student' => 'User is not an active student in this school.']);
        }

        $enrollmentRequirementGate = $this->studentEnrollmentGateService->resolveEnrollmentRequirementGate($schoolId, $studentUserId);
        if (strtolower((string) ($enrollmentRequirementGate['applicant_type'] ?? '')) !== 'transferee') {
            return back()->withErrors(['transferee' => 'Manual transferee enrollment is only available for transferee students.']);
        }
        if (! (bool) ($enrollmentRequirementGate['can_proceed'] ?? true)) {
            return back()->withErrors(['transferee' => (string) ($enrollmentRequirementGate['message'] ?? 'Transferee requirements must be confirmed first.')]);
        }

        $payload = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'credited_subject_ids' => ['nullable', 'array'],
            'credited_subject_ids.*' => ['integer', 'min:1'],
            'placement_year_level' => ['nullable', 'integer', 'min:1', 'max:8'],
        ]);

        $generalFeeSetting = FinanceFeeSetting::query()
            ->where('school_id', $schoolId)
            ->whereNull('semester_id')
            ->whereNull('academic_year_id')
            ->whereNull('program_id')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();
        $manualEnrollmentTransactionFee = (float) ($generalFeeSetting?->manual_enrollment_transaction_fee ?? 0);

        $semester = $this->resolveEnrollmentSemester($schoolId);
        if ($semester === null) {
            return back()->withErrors(['transferee' => 'No open semester is available for enrollment.']);
        }

        $program = Program::query()
            ->where('school_id', $schoolId)
            ->where('id', (int) $payload['program_id'])
            ->where('status', 'active')
            ->first();
        if ($program === null) {
            return back()->withErrors(['transferee' => 'Selected program is invalid for this school.'])->withInput();
        }

        $profile = StudentProfile::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $studentUserId)
            ->first();
        if ($profile === null) {
            $profile = StudentProfile::query()->create([
                'school_id' => $schoolId,
                'user_id' => $studentUserId,
                'student_no' => $this->generateStudentNo($schoolId),
                'program_id' => (int) $program->id,
                'department_id' => (int) $program->department_id,
                'year_level' => 1,
            ]);
        } else {
            $profile->program_id = (int) $program->id;
            $profile->department_id = (int) $program->department_id;
            if ((int) ($profile->year_level ?? 0) <= 0) {
                $profile->year_level = 1;
            }
            $profile->save();
        }

        $curriculumSubjects = $this->resolveProgramCurriculumSubjects($schoolId, (int) $program->id);
        if ($curriculumSubjects->isEmpty()) {
            return back()->withErrors(['transferee' => 'No curriculum subjects found for this student program.']);
        }

        $curriculumSubjectIds = $curriculumSubjects->pluck('subject_id')->map(fn ($id): int => (int) $id)->all();
        $creditedSubjectIds = collect((array) ($payload['credited_subject_ids'] ?? []))
            ->map(fn ($id): int => (int) $id)
            ->filter(fn ($id): bool => in_array($id, $curriculumSubjectIds, true))
            ->unique()
            ->values()
            ->all();
        $uncreditedSubjectCount = count(array_diff($curriculumSubjectIds, $creditedSubjectIds));

        $maxCreditedCurriculumYear = 0;
        foreach ($curriculumSubjects as $curriculumRow) {
            $csid = (int) ($curriculumRow['subject_id'] ?? 0);
            if ($csid > 0 && in_array($csid, $creditedSubjectIds, true)) {
                $maxCreditedCurriculumYear = max($maxCreditedCurriculumYear, (int) ($curriculumRow['year_level'] ?? 0));
            }
        }
        // First year with remaining load ≈ year after highest credited curriculum year (when credits exist).
        $inferredPlacementYear = $maxCreditedCurriculumYear > 0
            ? min(8, max(1, $maxCreditedCurriculumYear + 1))
            : 1;
        $placementInput = isset($payload['placement_year_level']) ? (int) $payload['placement_year_level'] : 0;
        $resolvedPlacementYear = ($placementInput >= 1 && $placementInput <= 8)
            ? $placementInput
            : $inferredPlacementYear;

        try {
            DB::transaction(function () use (
                $schoolId,
                $actorUserId,
                $studentUserId,
                $semester,
                $profile,
                $creditedSubjectIds,
                $manualEnrollmentTransactionFee,
                $resolvedPlacementYear
            ): void {
                $profile->year_level = $resolvedPlacementYear;
                $profile->save();

                // Uncredited curriculum subjects are not auto-placed into a class group (that always
                // picked the first open group, e.g. "A"). The student adds them under Enrollments and
                // chooses a class group per subject.

                // Mark credited subjects as passed via real grade records.
                foreach ($creditedSubjectIds as $subjectId) {
                    $offering = SubjectOffering::query()
                        ->where('school_id', $schoolId)
                        ->where('semester_id', (int) $semester->id)
                        ->where('subject_id', (int) $subjectId)
                        ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'draft' THEN 1 ELSE 9 END")
                        ->orderBy('id')
                        ->first();

                    if ($offering === null) {
                        $offering = SubjectOffering::query()->create([
                            'school_id' => $schoolId,
                            'subject_id' => (int) $subjectId,
                            'semester_id' => (int) $semester->id,
                            'assigned_teacher_user_id' => null,
                            'schedule_summary' => 'Credited transferee subject.',
                            'status' => 'draft',
                            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : $studentUserId,
                        ]);
                    }

                    $section = Section::query()
                        ->where('school_id', $schoolId)
                        ->where('subject_offering_id', (int) $offering->id)
                        ->where('identifier', 'TRC-'.(int) $subjectId)
                        ->first();
                    if ($section === null) {
                        $section = Section::query()->create([
                            'school_id' => $schoolId,
                            'subject_offering_id' => (int) $offering->id,
                            'identifier' => 'TRC-'.(int) $subjectId,
                            'max_capacity' => 1,
                            'status' => 'open',
                        ]);
                    }

                    $enrollment = Enrollment::query()->updateOrCreate(
                        [
                            'school_id' => $schoolId,
                            'semester_id' => (int) $semester->id,
                            'student_user_id' => $studentUserId,
                            'subject_offering_id' => (int) $offering->id,
                        ],
                        [
                            'section_id' => (int) $section->id,
                            'status' => 'enrolled',
                            'confirmed_by_registrar_user_id' => $actorUserId > 0 ? $actorUserId : null,
                            'confirmed_at' => now(),
                            'enrolled_at' => now(),
                            'validation_remarks' => 'Credited as transferee equivalent.',
                        ]
                    );

                    Grade::query()->updateOrCreate(
                        [
                            'school_id' => $schoolId,
                            'enrollment_id' => (int) $enrollment->id,
                        ],
                        [
                            'student_user_id' => $studentUserId,
                            'subject_offering_id' => (int) $offering->id,
                            'section_id' => (int) $section->id,
                            'midterm_grade' => null,
                            'finals_grade' => null,
                            'grade_value' => 'PASSED',
                            'status' => 'released',
                            'teacher_user_id' => $actorUserId > 0 ? $actorUserId : $studentUserId,
                            'submitted_at' => now(),
                            'registrar_user_id' => $actorUserId > 0 ? $actorUserId : null,
                            'finalized_at' => now(),
                            'released_at' => now(),
                        ]
                    );
                }

                if ($manualEnrollmentTransactionFee > 0) {
                    BillingQueueItem::query()->create([
                        'school_id' => $schoolId,
                        'student_user_id' => $studentUserId,
                        'semester_id' => (int) $semester->id,
                        'source' => BillingQueueItem::SOURCE_TRANSFEREE_CREDIT_PROCESSING,
                        'amount' => $manualEnrollmentTransactionFee,
                        'description' => 'Transferee credit processing fee',
                        'status' => BillingQueueItem::STATUS_PENDING,
                        'prepared_by_registrar_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    ]);
                }

                $profile->forceFill(['transferee_manual_enrollment_completed_at' => now()])->save();
            });
        } catch (\Throwable $exception) {
            return back()->withErrors(['transferee' => 'Manual enrollment failed: '.$exception->getMessage()])->withInput();
        }

        $msg = 'Transferee student manually enrolled. Credited subjects were marked as passed.';
        if ($uncreditedSubjectCount > 0) {
            $msg .= ' The student should open Enrollments, add remaining subjects for this term, and select a class group for each course.';
        }
        if ($manualEnrollmentTransactionFee > 0) {
            $msg .= ' The configured manual enrollment transaction fee was sent to the cashier to issue billing.';
        }

        return back()->with('status', $msg);
    }

    public function cashierIssueBillingQueueItem(Request $request, BillingQueueItem $billingQueueItem): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        if ((int) $billingQueueItem->school_id !== $schoolId) {
            abort(404);
        }

        if ($billingQueueItem->status !== BillingQueueItem::STATUS_PENDING || $billingQueueItem->billing_id !== null) {
            return back()->withErrors(['billing' => 'This fee is not waiting for billing issuance.']);
        }

        $fee = (float) $billingQueueItem->amount;
        if ($fee <= 0) {
            return back()->withErrors(['billing' => 'Fee amount must be greater than zero.']);
        }

        $generatedBy = $actorUserId > 0 ? $actorUserId : (int) DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'finance_staff')
            ->orderBy('user_roles.id')
            ->value('user_roles.user_id');
        if ($generatedBy <= 0) {
            return back()->withErrors(['billing' => 'Unable to assign billing to a finance user. Please contact support.']);
        }

        $desc = trim((string) $billingQueueItem->description);
        if ($desc === '') {
            $desc = 'Transferee credit processing fee';
        }
        $desc .= ' (Queue #'.$billingQueueItem->id.')';
        if (strlen($desc) > 255) {
            $desc = substr($desc, 0, 252).'...';
        }

        DB::transaction(function () use ($billingQueueItem, $schoolId, $generatedBy, $fee, $desc): void {
            $billing = Billing::query()->create([
                'school_id' => $schoolId,
                'semester_id' => (int) $billingQueueItem->semester_id,
                'student_user_id' => (int) $billingQueueItem->student_user_id,
                'enrollment_id' => null,
                'billing_rule_id' => null,
                'charge_type' => 'misc_fee',
                'description' => $desc,
                'amount_due' => $fee,
                'amount_paid' => 0,
                'payment_status' => 'unpaid',
                'clearance_status' => 'not_cleared',
                'generated_by_finance_user_id' => $generatedBy,
            ]);

            $billingQueueItem->billing_id = (int) $billing->id;
            $billingQueueItem->status = BillingQueueItem::STATUS_ISSUED;
            $billingQueueItem->save();
        });

        return back()->with('status', 'Billing #'.$billingQueueItem->billing_id.' created. The student can pay under Payments.');
    }

    public function updateStudentCourseStatus(Request $request, User $user, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');
        $studentId = (int) $user->id;

        if (! Schema::hasTable('student_course_status_overrides')) {
            return back()->withErrors([
                'course_status' => 'Course status overrides table is missing. Please run migrations first.',
            ]);
        }

        if ((int) ($subject->school_id ?? 0) !== $schoolId) {
            abort(404);
        }

        $isStudent = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', $studentId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->exists();
        if (! $isStudent) {
            abort(404);
        }

        $payload = $request->validate([
            'status' => ['required', 'in:not_started,ongoing,completed,dropped,failed'],
        ]);

        StudentCourseStatusOverride::query()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'student_user_id' => $studentId,
                'subject_id' => (int) $subject->id,
            ],
            [
                'status' => (string) $payload['status'],
                'set_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            ]
        );

        return back()->with('status', 'Course status updated.');
    }

    /**
     * Pick the semester row that matches Admin → Classes “current term”:
     * active {@link AcademicYear} for the school + {@code tenant_current_term_code} in session
     * (same signals used on the Classes tab). Falls back to an in-progress term slot, else null.
     *
     * @param  \Illuminate\Support\Collection<int, Semester>  $billingSemestersInUiOrder
     */
    private function resolveDefaultFinanceBillingSemesterIdForSchool(
        Request $request,
        int $schoolId,
        School $school,
        $billingSemestersInUiOrder,
    ): ?int {
        if ($billingSemestersInUiOrder->isEmpty()) {
            return null;
        }

        $allowedForSchool = collect($school->term_codes ?? ['1ST', '2ND'])
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();
        if ($allowedForSchool === []) {
            $allowedForSchool = ['1ST', '2ND'];
        }

        $activeAyId = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->value('id');

        $sessionTermRaw = trim((string) ($request->session()->get('tenant_current_term_code') ?? ''));
        $defaultTc = $allowedForSchool[0];
        $termCode = $this->normalizeTermCode($sessionTermRaw !== '' ? $sessionTermRaw : $defaultTc, $defaultTc);
        if (! in_array($termCode, $allowedForSchool, true)) {
            $termCode = $defaultTc;
        }

        if ($activeAyId !== null) {
            $byActiveYear = Semester::query()
                ->where('school_id', $schoolId)
                ->where('academic_year_id', (int) $activeAyId)
                ->whereRaw('UPPER(TRIM(term_code)) = ?', [$termCode])
                ->value('id');
            if ($byActiveYear !== null) {
                $id = (int) $byActiveYear;
                if ($billingSemestersInUiOrder->contains('id', $id)) {
                    return $id;
                }
            }
        }

        $inProgress = Semester::query()
            ->where('school_id', $schoolId)
            ->whereRaw('UPPER(TRIM(term_code)) = ?', [$termCode])
            ->whereIn('status', ['in_progress', 'enrollment_open'])
            ->orderByDesc('id')
            ->value('id');
        if ($inProgress !== null) {
            $id = (int) $inProgress;
            if ($billingSemestersInUiOrder->contains('id', $id)) {
                return $id;
            }
        }

        return null;
    }

    public function billingPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isFinanceUser = in_array('finance_staff', $roleCodes, true)
            || in_array('school_admin', $roleCodes, true);

        // Finance group billings: semester context matches Admin → Classes (no query override).
        $selectedBillingSemesterId = null;

        $myBilling = $isFinanceUser
            ? Billing::query()
                ->with(['payments'])
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->orderByDesc('id')
                ->get()
            : $this->refreshStudentOpenBillings($schoolId, $userId);

        $billings = $myBilling;
        $payments = collect();
        $pendingPayments = collect();
        $forClearance = collect();
        $billingRules = collect();
        $rules = collect();
        $billingSemesters = collect();
        $billingAcademicYears = collect();
        $billingPrograms = collect();
        $financeFeeSettings = collect();
        $generalEnrollmentFeeSetting = null;
        $semesterNameMap = collect();
        $academicYearNameMap = collect();
        $programNameMap = collect();
        $subjectsForPricing = collect();
        $billingCategories = collect();
        $billingGroups = collect();
        $billingTemplates = collect();
        $selectedBillingTemplate = null;
        $cashierCatalogItems = collect();

        $schoolForTerms = School::query()->whereKey($schoolId)->first();
        $billingTermCodes = $schoolForTerms?->term_codes ?? ['1ST', '2ND'];
        $billingTermSystemLabel = match ($schoolForTerms?->term_system ?? 'semester') {
            'trimester' => 'Trimester system (3 terms per year)',
            'quarter' => 'Quarter system (4 terms per year)',
            default => 'Semester system (2 terms per year)',
        };

        if ($isFinanceUser) {
            $payments = Payment::query()
                ->with(['billing'])
                ->whereHas('billing', function ($query) use ($schoolId): void {
                    $query->where('school_id', $schoolId);
                })
                ->whereIn('status', ['submitted'])
                ->orderByDesc('id')
                ->get();

            $pendingPayments = $payments;

            $billingSemesters = Semester::query()
                ->with('academicYear')
                ->where('school_id', $schoolId)
                ->whereIn('term_code', $billingTermCodes)
                ->orderByDesc('id')
                ->get();

            // Default: align with Admin → Classes “current term” (active school year + session term),
            // not simply the newest semester row — otherwise group billings “disappear” after saving
            // a different term on the Classes tab.
            if ($billingSemesters->isNotEmpty()) {
                $aligned = $schoolForTerms !== null
                    ? $this->resolveDefaultFinanceBillingSemesterIdForSchool(
                        $request,
                        $schoolId,
                        $schoolForTerms,
                        $billingSemesters,
                    )
                    : null;
                $selectedBillingSemesterId = $aligned ?? (int) $billingSemesters->first()->id;
            }

            // Validate the selected semester belongs to this school.
            if ($selectedBillingSemesterId !== null) {
                $semesterBelongs = $billingSemesters->contains('id', $selectedBillingSemesterId);
                if (! $semesterBelongs) {
                    $selectedBillingSemesterId = $billingSemesters->isNotEmpty() ? (int) $billingSemesters->first()->id : null;
                }
            }

            // Rules: same term scope as group billings — only rows for the resolved billing semester.
            $billingRules = BillingRule::query()
                ->with(['category'])
                ->where('school_id', $schoolId)
                ->when(
                    $selectedBillingSemesterId !== null,
                    fn ($q) => $q->where('semester_id', $selectedBillingSemesterId),
                    fn ($q) => $q->whereNull('semester_id'),
                )
                ->orderByDesc('id')
                ->get();
            $rules = $billingRules;

            $billingCategories = BillingCategory::query()
                ->where('school_id', $schoolId)
                ->orderBy('name')
                ->get();

            // Groups: show groups scoped to the selected semester OR legacy null-semester groups.
            $billingGroups = BillingGroup::query()
                ->with(['program', 'semester', 'items.billingRule.category'])
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($selectedBillingSemesterId): void {
                    if ($selectedBillingSemesterId !== null) {
                        $q->where('semester_id', $selectedBillingSemesterId)
                          ->orWhereNull('semester_id');
                    } else {
                        $q->whereNull('semester_id');
                    }
                })
                ->orderByDesc('id')
                ->get();

            // Inline display: strictly current semester only — no legacy null-semester groups.
            $billingGroupsCurrentTermOnly = $selectedBillingSemesterId !== null
                ? $billingGroups->where('semester_id', $selectedBillingSemesterId)->values()
                : collect();

            $billingTemplates = SchoolBillingTemplate::query()
                ->with(['groups.lines.category', 'groups.program'])
                ->where('school_id', $schoolId)
                ->orderBy('name')
                ->get();

            $cashierCatalogItems = CashierCatalogItem::query()
                ->where('school_id', $schoolId)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
            $billingAcademicYears = AcademicYear::query()
                ->where('school_id', $schoolId)
                ->orderByDesc('name')
                ->get();
            $billingPrograms = Program::query()
                ->where('school_id', $schoolId)
                ->orderBy('name')
                ->get();
            $financeFeeSettings = FinanceFeeSetting::query()
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->get();
            $generalEnrollmentFeeSetting = FinanceFeeSetting::query()
                ->where('school_id', $schoolId)
                ->whereNull('semester_id')
                ->whereNull('academic_year_id')
                ->whereNull('program_id')
                ->where('status', 'active')
                ->orderByDesc('id')
                ->first();

            $semesterNameMap = Semester::query()
                ->where('school_id', $schoolId)
                ->whereIn('term_code', $billingTermCodes)
                ->pluck('name', 'id');
            $academicYearNameMap = AcademicYear::query()
                ->where('school_id', $schoolId)
                ->pluck('name', 'id');
            $programNameMap = Program::query()
                ->where('school_id', $schoolId)
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (Program $program): array => [
                    (int) $program->id => trim(($program->code ?? '').' - '.$program->name, ' -'),
                ]);
            $subjectsForPricing = Subject::query()
                ->where('school_id', $schoolId)
                ->orderBy('code')
                ->orderBy('title')
                ->limit(300)
                ->get();
        }

        return view('tenant.billing', compact(
            'myBilling', 'billings', 'payments', 'pendingPayments', 'billingRules', 'rules',
            'billingSemesters', 'billingAcademicYears', 'billingPrograms', 'financeFeeSettings',
            'semesterNameMap', 'academicYearNameMap', 'programNameMap', 'generalEnrollmentFeeSetting',
            'subjectsForPricing', 'isFinanceUser', 'billingCategories', 'billingGroups',
            'billingGroupsCurrentTermOnly', 'billingTermSystemLabel', 'selectedBillingSemesterId',
            'billingTemplates',
            'cashierCatalogItems'
        ));
    }

    public function payBillingReview(Request $request, Billing $billing): View|\Illuminate\Http\RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');
        if ((int) $billing->school_id !== $schoolId || (int) $billing->student_user_id !== $studentUserId) {
            return redirect('/tenant/payments')->withErrors(['billing' => 'Billing record not accessible.']);
        }

        if ($billing->semester_id !== null) {
            $this->ensureBillingGroupBillingsForStudentSemester(
                $schoolId,
                $studentUserId,
                (int) $billing->semester_id,
            );
        }

        $isTuitionBreakdown = ((string) $billing->charge_type === 'tuition');

        if ($isTuitionBreakdown) {
            $billingId = (int) $billing->id;
            $this->syncStudentSemesterTuitionBilling($schoolId, $studentUserId, (int) $billing->semester_id);
            $billing = Billing::query()->where('id', $billingId)->where('school_id', $schoolId)->first();
            if ($billing === null) {
                return redirect('/tenant/payments')->with('status', 'There is no tuition balance left for this term.');
            }

            $enrollments = Enrollment::query()
                ->with(['offering.subject', 'section'])
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentUserId)
                ->where('semester_id', (int) $billing->semester_id)
                ->whereIn('status', $this->tuitionBillableEnrollmentStatuses())
                ->get()
                ->filter(fn (Enrollment $e): bool => ! str_starts_with((string) ($e->section?->identifier ?? ''), 'TRC-'))
                ->values();

            $breakdown = $enrollments->map(function (Enrollment $e) use ($schoolId) {
                $subject = $e->offering?->subject;
                $units = (float) ($subject?->units ?? 0);
                $fallback = (float) ($subject?->price_per_subject ?? 0);
                $override = $subject !== null && $subject->price_per_course_unit_override !== null
                    ? (float) $subject->price_per_course_unit_override
                    : null;
                $amount = $this->resolveSubjectPriceForSchool($schoolId, $units, $fallback, $override);

                return [
                    'code' => (string) ($subject?->code ?? 'N/A'),
                    'title' => (string) ($subject?->title ?? 'Untitled'),
                    'units' => $units,
                    'amount' => $amount,
                ];
            })->values();
        } else {
            $desc = trim((string) ($billing->description ?? ''));
            if ($desc === '') {
                $desc = ucfirst(str_replace('_', ' ', (string) $billing->charge_type));
            }
            $typeLabel = strtoupper(str_replace('_', ' ', (string) $billing->charge_type));

            $breakdown = collect([
                [
                    'code' => $typeLabel,
                    'title' => $desc,
                    'units' => null,
                    'amount' => (float) $billing->amount_due,
                ],
            ]);
        }

        if (! $this->billingWorkflowService->studentCanProceedToOnlinePayment($billing)) {
            return redirect('/tenant/payments')->with(
                'status',
                'Your payment has been submitted and is waiting for school confirmation.'
            );
        }

        $totalDue = (float) $billing->amount_due;
        $amountPaid = $this->billingWorkflowService->studentSubmittedOrVerifiedTotal($billing);
        $remaining = $this->billingWorkflowService->billingUnallocatedOwed($billing);

        $termBillings = $this->billingWorkflowService->billingsSharingTermPaymentContext($billing);
        $termTotalRemaining = (float) $termBillings->sum(
            fn (Billing $b): float => $this->billingWorkflowService->billingUnallocatedOwed($b)
        );

        $otherOutstandingTermBillings = $termBillings
            ->filter(function (Billing $b) use ($billing): bool {
                if ((int) $b->id === (int) $billing->id) {
                    return false;
                }

                return $this->billingWorkflowService->billingUnallocatedOwed($b) > 0.009;
            })
            ->values();

        $school = School::query()->where('id', $schoolId)->first();
        $financeSetting = FinanceSetting::query()->firstOrCreate(
            ['school_id' => $schoolId],
            ['auto_approve_payments' => false],
        );

        return view('tenant.payment-review', [
            'billing' => $billing,
            'breakdown' => $breakdown,
            'isTuitionBreakdown' => $isTuitionBreakdown,
            'totalDue' => $totalDue,
            'amountPaid' => $amountPaid,
            'remaining' => $remaining,
            'termTotalRemaining' => $termTotalRemaining,
            'otherOutstandingTermBillings' => $otherOutstandingTermBillings,
            'canProceedToPayment' => $this->billingWorkflowService->studentCanProceedToOnlinePayment($billing),
            'school' => $school,
            'financeSetting' => $financeSetting,
        ]);
    }

    public function createCashierCatalogItem(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'catalog_name' => ['required', 'string', 'max:120'],
            'catalog_description' => ['nullable', 'string', 'max:255'],
            'catalog_amount' => ['required', 'numeric', 'min:0.01'],
            'catalog_status' => ['required', 'in:active,inactive'],
            'catalog_sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        CashierCatalogItem::query()->create([
            'school_id' => $schoolId,
            'name' => trim((string) $payload['catalog_name']),
            'description' => isset($payload['catalog_description']) && trim((string) $payload['catalog_description']) !== ''
                ? trim((string) $payload['catalog_description'])
                : null,
            'amount' => round((float) $payload['catalog_amount'], 2),
            'status' => (string) $payload['catalog_status'],
            'sort_order' => isset($payload['catalog_sort_order']) ? (int) $payload['catalog_sort_order'] : 0,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
        ]);

        return redirect()->to(url('/tenant/billing'))->with('status', 'Other transactions catalog item created.');
    }

    public function updateCashierCatalogItem(Request $request, CashierCatalogItem $cashierCatalogItem): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');
        abort_unless((int) $cashierCatalogItem->school_id === $schoolId, 404);

        $payload = $request->validate([
            'edit_catalog_name' => ['required', 'string', 'max:120'],
            'edit_catalog_description' => ['nullable', 'string', 'max:255'],
            'edit_catalog_amount' => ['required', 'numeric', 'min:0.01'],
            'edit_catalog_status' => ['required', 'in:active,inactive'],
            'edit_catalog_sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $cashierCatalogItem->name = trim((string) $payload['edit_catalog_name']);
        $cashierCatalogItem->description = isset($payload['edit_catalog_description']) && trim((string) $payload['edit_catalog_description']) !== ''
            ? trim((string) $payload['edit_catalog_description'])
            : null;
        $cashierCatalogItem->amount = round((float) $payload['edit_catalog_amount'], 2);
        $cashierCatalogItem->status = (string) $payload['edit_catalog_status'];
        $cashierCatalogItem->sort_order = isset($payload['edit_catalog_sort_order'])
            ? (int) $payload['edit_catalog_sort_order']
            : (int) ($cashierCatalogItem->sort_order ?? 0);
        $cashierCatalogItem->updated_by_user_id = $actorUserId > 0 ? $actorUserId : null;
        $cashierCatalogItem->save();

        return redirect()->to(url('/tenant/billing'))->with('status', 'Other transactions catalog item updated.');
    }

    public function deleteCashierCatalogItem(Request $request, CashierCatalogItem $cashierCatalogItem): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        abort_unless((int) $cashierCatalogItem->school_id === $schoolId, 404);

        $cashierCatalogItem->delete();

        return redirect()->to(url('/tenant/billing'))->with('status', 'Other transactions catalog item deleted.');
    }

    public function payBillingStripe(Request $request, Billing $billing): \Illuminate\Http\RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');
        if ((int) $billing->school_id !== $schoolId || (int) $billing->student_user_id !== $studentUserId) {
            return redirect('/tenant/payments')->withErrors(['billing' => 'Billing record not accessible.']);
        }

        if (! $this->billingWorkflowService->studentCanProceedToOnlinePayment($billing)) {
            return redirect('/tenant/payments')->with(
                'status',
                'Your payment has been submitted and is waiting for school confirmation.'
            );
        }

        $includedBillingIds = $this->resolveStudentCheckoutIncludedBillingIds($request, $billing);
        $chargeAmount = $this->billingWorkflowService->studentOnlineCheckoutTotalForIncluded($billing, $includedBillingIds);
        if ($chargeAmount <= 0.0) {
            return redirect('/tenant/payments')->with('status', 'There is no balance left to pay for this term.');
        }

        $request->session()->put('stripe_checkout_'.(int) $billing->id, [
            'included_billing_ids' => $includedBillingIds,
            'checkout_billings_specified' => $request->boolean('checkout_billings_specified'),
        ]);

        $school = School::query()->where('id', $schoolId)->first();

        Stripe::setApiKey(env('STRIPE_SECRET'));

        $productData = [
            'name' => $billing->semester_id !== null ? 'Term fees (all open billings)' : 'School billing',
            'description' => $billing->semester_id !== null
                ? 'Payment toward all open charges for this term'
                : 'Billing #'.(int) $billing->id,
        ];
        if (! empty($school?->logo_url)) {
            $productData['images'] = [$school->logo_url];
        }

        $session = StripeSession::create([
            'payment_method_types' => ['card'],
            'customer_email' => auth()->user()?->email,
            'line_items' => [[
                'price_data' => [
                    'currency' => 'php',
                    'product_data' => $productData,
                    'unit_amount' => (int) round($chargeAmount * 100),
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => url('/tenant/payments/stripe/success?billing_id='.(int) $billing->id.'&session_id={CHECKOUT_SESSION_ID}'),
            'cancel_url' => url('/tenant/payments'),
        ]);

        return redirect($session->url);
    }

    public function stripePaymentSuccess(Request $request): \Illuminate\Http\RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');
        $billingId = (int) $request->query('billing_id');
        $sessionId = (string) $request->query('session_id', '');

        $billing = Billing::query()->where('id', $billingId)->where('school_id', $schoolId)->where('student_user_id', $studentUserId)->first();
        if ($billing === null || $sessionId === '') {
            return redirect('/tenant/payments')->withErrors(['payment' => 'Invalid payment session.']);
        }

        Stripe::setApiKey(env('STRIPE_SECRET'));
        $session = StripeSession::retrieve($sessionId);
        if (($session->payment_status ?? '') !== 'paid') {
            return redirect('/tenant/payments')->withErrors(['payment' => 'Payment not completed.']);
        }

        $paidPesos = round(((int) ($session->amount_total ?? 0)) / 100, 2);
        if ($paidPesos > 0.009) {
            $stripeCheckout = $request->session()->pull('stripe_checkout_'.$billingId);
            $onlyBillingIds = null;
            if (is_array($stripeCheckout) && ($stripeCheckout['checkout_billings_specified'] ?? false)) {
                $onlyBillingIds = $stripeCheckout['included_billing_ids'] ?? [];
            }

            $referenceNo = (string) ($session->payment_intent ?? $sessionId);
            $this->billingWorkflowService->submitStudentTermPaymentAllocatedAcrossBillings(
                anchorBilling: $billing,
                totalAmount: $paidPesos,
                referenceNo: $referenceNo,
                paymentMethod: 'stripe',
                payFrom: 'Stripe',
                onlyBillingIds: $onlyBillingIds,
            );
        }

        return redirect('/tenant/payments')->with('status', 'Payment submitted. Awaiting cashier verification.');
    }

    public function payBillingPayMongo(Request $request, Billing $billing): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');
        if ((int) $billing->school_id !== $schoolId || (int) $billing->student_user_id !== $studentUserId) {
            return redirect('/tenant/payments')->withErrors(['billing' => 'Billing record not accessible.']);
        }

        if (! $this->billingWorkflowService->studentCanProceedToOnlinePayment($billing)) {
            return redirect('/tenant/payments')->with(
                'status',
                'Your payment has been submitted and is waiting for school confirmation.'
            );
        }

        $includedBillingIds = $this->resolveStudentCheckoutIncludedBillingIds($request, $billing);
        $chargeAmount = $this->billingWorkflowService->studentOnlineCheckoutTotalForIncluded($billing, $includedBillingIds);
        if ($chargeAmount <= 0.0) {
            return redirect('/tenant/payments')->with('status', 'There is no balance left to pay for this term.');
        }

        $wallet = trim((string) $request->input('wallet', ''));
        if (! in_array($wallet, ['gcash', 'paymaya'], true)) {
            return redirect('/tenant/billing/'.(int) $billing->id.'/review')->withErrors(['payment' => 'Invalid payment method.']);
        }

        $user = $request->user();
        $name = $user?->full_name ?? $user?->name ?? 'Customer';
        $email = $user?->email ?? '';
        $rawPhone = $user?->phone ?? '09171234567';
        $phoneDigits = preg_replace('/\D/', '', $rawPhone);
        if (strlen($phoneDigits) === 10 && str_starts_with($phoneDigits, '9')) {
            $phone = '+63'.$phoneDigits;
        } elseif (strlen($phoneDigits) === 11 && str_starts_with($phoneDigits, '09')) {
            $phone = '+63'.substr($phoneDigits, 1);
        } elseif (strlen($phoneDigits) === 12 && str_starts_with($phoneDigits, '63')) {
            $phone = '+'.$phoneDigits;
        } else {
            $phone = '+639171234567';
        }

        $returnUrl = url('/tenant/payments/paymongo/success?billing_id='.(int) $billing->id);

        try {
            $amountCentavos = (int) round($chargeAmount * 100);
            $description = $billing->semester_id !== null
                ? 'Term payment (all open billings) — includes Billing #'.(int) $billing->id
                : 'School billing payment — Billing #'.(int) $billing->id;

            $intentResp = $this->payMongoService->createPaymentIntent($amountCentavos, $description);
            $intentId = $intentResp['data']['id'] ?? null;
            if (! $intentId) {
                throw new \RuntimeException('PayMongo did not return a payment intent ID.');
            }

            $request->session()->put('paymongo_checkout_'.(int) $billing->id, [
                'intent_id' => $intentId,
                'included_billing_ids' => $includedBillingIds,
                'checkout_billings_specified' => $request->boolean('checkout_billings_specified'),
            ]);

            $pmResp = $this->payMongoService->createEwalletPaymentMethod($wallet, $name, $email, $phone);
            $pmId = $pmResp['data']['id'] ?? null;
            if (! $pmId) {
                throw new \RuntimeException('PayMongo did not return a payment method ID.');
            }

            $attach = $this->payMongoService->attachPaymentMethod($intentId, $pmId, $returnUrl);
            $attrs = $attach['data']['attributes'] ?? [];
            $status = $attrs['status'] ?? '';

            if ($status === 'succeeded') {
                $request->session()->forget('paymongo_checkout_'.(int) $billing->id);
                $this->billingWorkflowService->submitStudentTermPaymentAllocatedAcrossBillings(
                    anchorBilling: $billing,
                    totalAmount: $chargeAmount,
                    referenceNo: (string) $intentId,
                    paymentMethod: 'paymongo',
                    payFrom: strtoupper($wallet),
                    onlyBillingIds: $includedBillingIds,
                );

                return redirect($returnUrl)->with('status', 'Payment submitted. Awaiting cashier verification.');
            }

            $redirectUrl = $attrs['next_action']['redirect']['url'] ?? null;
            if ($redirectUrl) {
                return redirect()->away($redirectUrl);
            }

            throw new \RuntimeException('No redirect URL from PayMongo. Status: '.$status);
        } catch (\Throwable $e) {
            report($e);

            return redirect('/tenant/billing/'.(int) $billing->id.'/review')
                ->withErrors(['payment' => 'Payment gateway error: '.$e->getMessage()]);
        }
    }

    public function paymongoPaymentSuccess(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');
        $billingId = (int) $request->query('billing_id');

        $billing = Billing::query()
            ->where('id', $billingId)
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->first();

        if ($billing === null) {
            return redirect('/tenant/payments')->withErrors(['payment' => 'Invalid payment session.']);
        }

        $checkoutSession = $this->pullPaymongoCheckoutSession($request, $billingId);
        if ($checkoutSession === null) {
            return redirect('/tenant/payments')->with('status', 'Payment submitted. Awaiting cashier verification.');
        }

        $intentId = $checkoutSession['intent_id'];
        $onlyBillingIds = ($checkoutSession['checkout_billings_specified'] ?? false)
            ? $checkoutSession['included_billing_ids']
            : null;

        try {
            $intent = $this->payMongoService->getPaymentIntent($intentId);
            $status = $intent['data']['attributes']['status'] ?? '';
            if ($status === 'succeeded') {
                $attrs = $intent['data']['attributes'] ?? [];
                $paidPesos = round(((int) ($attrs['amount'] ?? 0)) / 100, 2);
                if ($paidPesos > 0.009) {
                    $this->billingWorkflowService->submitStudentTermPaymentAllocatedAcrossBillings(
                        anchorBilling: $billing,
                        totalAmount: $paidPesos,
                        referenceNo: (string) $intentId,
                        paymentMethod: 'paymongo',
                        payFrom: 'PayMongo',
                        onlyBillingIds: $onlyBillingIds,
                    );
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect('/tenant/payments')->with('status', 'Payment submitted. Awaiting cashier verification.');
    }

    public function createBillingCategory(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) ($request->attributes->get('actor_user_id') ?? 0);

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        BillingCategory::query()->firstOrCreate([
            'school_id' => $schoolId,
            'name' => trim($payload['name']),
        ], [
            'status' => 'active',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
        ]);

        return back()->with('status', 'Billing category created.');
    }

    public function updateBillingCategory(Request $request, BillingCategory $billingCategory): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        abort_unless((int) $billingCategory->school_id === $schoolId, 404);

        $payload = $request->validate([
            'edit_category_name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('billing_categories', 'name')
                    ->where('school_id', $schoolId)
                    ->ignore($billingCategory->id),
            ],
            'edit_category_status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $billingCategory->name = trim((string) $payload['edit_category_name']);
        $billingCategory->status = (string) $payload['edit_category_status'];
        $billingCategory->save();

        return back()->with('status', 'Billing category updated.');
    }

    public function createBillingGroup(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) ($request->attributes->get('actor_user_id') ?? 0);

        $payload = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'name' => ['required', 'string', 'max:160'],
            'scope_type' => ['required', 'in:all,program'],
            'program_id' => ['nullable', 'integer', 'min:1'],
            'year_level' => ['nullable', 'string', 'max:40'],
            'applicant_type_scope' => ['required', 'in:all,regular,transferee'],
            'billing_rule_ids' => ['required', 'array', 'min:1'],
            'billing_rule_ids.*' => ['integer', 'min:1'],
        ]);

        // Validate the semester belongs to this school when provided.
        $semesterId = null;
        if (! empty($payload['semester_id'])) {
            $semesterId = (int) $payload['semester_id'];
            if (! Semester::query()->where('school_id', $schoolId)->whereKey($semesterId)->exists()) {
                return back()->withErrors(['semester_id' => 'Selected semester does not belong to your school.'])->withInput();
            }
        }

        $scopeType = (string) $payload['scope_type'];
        $programId = null;
        if ($scopeType === 'program') {
            if (empty($payload['program_id'])) {
                return back()->withErrors(['program_id' => 'Program is required when scope is By Program.'])->withInput();
            }
            if (! Program::query()->where('school_id', $schoolId)->whereKey((int) $payload['program_id'])->exists()) {
                return back()->withErrors(['program_id' => 'Selected program does not belong to your school.'])->withInput();
            }
            $programId = (int) $payload['program_id'];
        }

        $group = BillingGroup::query()->create([
            'school_id' => $schoolId,
            'semester_id' => $semesterId,
            'name' => trim($payload['name']),
            'scope_type' => $scopeType,
            'program_id' => $programId,
            'year_level' => $payload['year_level'] ?? null,
            'applicant_type_scope' => (string) $payload['applicant_type_scope'],
            'billing_frequency' => 'yearly',
            'status' => 'active',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
        ]);

        $ruleIds = collect($payload['billing_rule_ids'])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $validRuleIds = BillingRule::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $ruleIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach (array_values($validRuleIds) as $i => $ruleId) {
            BillingGroupItem::query()->create([
                'billing_group_id' => (int) $group->id,
                'billing_rule_id' => (int) $ruleId,
                'sort_order' => $i,
            ]);
        }

        return back()->with('status', 'Billing group created.');
    }

    public function updateBillingGroup(Request $request, BillingGroup $group): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $group->school_id !== $schoolId) {
            return back()->withErrors(['billing_group' => 'Billing group does not belong to your school.']);
        }

        $payload = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'name' => ['required', 'string', 'max:160'],
            'scope_type' => ['required', 'in:all,program'],
            'program_id' => ['nullable', 'integer', 'min:1'],
            'year_level' => ['nullable', 'string', 'max:40'],
            'applicant_type_scope' => ['required', 'in:all,regular,transferee'],
            'billing_rule_ids' => ['required', 'array', 'min:1'],
            'billing_rule_ids.*' => ['integer', 'min:1'],
        ]);

        $semesterId = null;
        if (! empty($payload['semester_id'])) {
            $semesterId = (int) $payload['semester_id'];
            if (! Semester::query()->where('school_id', $schoolId)->whereKey($semesterId)->exists()) {
                return back()->withErrors(['semester_id' => 'Selected semester does not belong to your school.'])->withInput();
            }
        }

        $scopeType = (string) $payload['scope_type'];
        $programId = null;
        if ($scopeType === 'program') {
            if (empty($payload['program_id'])) {
                return back()->withErrors(['program_id' => 'Program is required when scope is By Program.'])->withInput();
            }
            if (! Program::query()->where('school_id', $schoolId)->whereKey((int) $payload['program_id'])->exists()) {
                return back()->withErrors(['program_id' => 'Selected program does not belong to your school.'])->withInput();
            }
            $programId = (int) $payload['program_id'];
        }

        $group->update([
            'name' => trim($payload['name']),
            'semester_id' => $semesterId,
            'scope_type' => $scopeType,
            'program_id' => $programId,
            'year_level' => $payload['year_level'] ?? null,
            'applicant_type_scope' => (string) $payload['applicant_type_scope'],
        ]);

        $ruleIds = collect($payload['billing_rule_ids'])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $validRuleIds = BillingRule::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $ruleIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        BillingGroupItem::query()
            ->where('billing_group_id', (int) $group->id)
            ->delete();

        foreach (array_values($validRuleIds) as $i => $ruleId) {
            BillingGroupItem::query()->create([
                'billing_group_id' => (int) $group->id,
                'billing_rule_id' => (int) $ruleId,
                'sort_order' => $i,
            ]);
        }

        return back()->with('status', 'Billing group updated.');
    }

    public function deleteBillingGroup(Request $request, BillingGroup $group): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $group->school_id !== $schoolId) {
            return back()->withErrors(['billing_group' => 'Billing group does not belong to your school.']);
        }

        $group->delete(); // billing_group_items cascades

        return back()->with('status', 'Billing group deleted.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // BILLING SETUP REPLICATION — named templates (copySemesterToSemester remains on the service for tests / future use)
    // ──────────────────────────────────────────────────────────────────────────

    public function saveBillingTemplate(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) ($request->attributes->get('actor_user_id') ?? 0);

        $payload = $request->validate([
            'semester_id'   => ['required', 'integer', 'exists:semesters,id'],
            'template_name' => ['required', 'string', 'max:160'],
            'description'   => ['nullable', 'string', 'max:500'],
        ]);

        $semesterId = (int) $payload['semester_id'];
        if (! Semester::query()->where('school_id', $schoolId)->whereKey($semesterId)->exists()) {
            return back()->withErrors(['semester_id' => 'Semester does not belong to your school.']);
        }

        $this->billingSetupReplicationService->snapshotSemesterToTemplate(
            schoolId: $schoolId,
            semesterId: $semesterId,
            templateName: $payload['template_name'],
            description: $payload['description'] ?? null,
            actorUserId: $actorUserId,
        );

        return back()->with('status', 'Billing template saved.');
    }

    public function applyBillingTemplate(Request $request, SchoolBillingTemplate $template): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $template->school_id !== $schoolId) {
            return back()->withErrors(['template' => 'Template does not belong to your school.']);
        }

        $actorUserId = (int) ($request->attributes->get('actor_user_id') ?? 0);

        $payload = $request->validate([
            'to_semester_id'   => ['required', 'integer', 'exists:semesters,id'],
            'replace_existing' => ['nullable', 'boolean'],
        ]);

        $toSemesterId = (int) $payload['to_semester_id'];
        if (! Semester::query()->where('school_id', $schoolId)->whereKey($toSemesterId)->exists()) {
            return back()->withErrors(['to_semester_id' => 'Target semester does not belong to your school.']);
        }

        try {
            $created = $this->billingSetupReplicationService->applyNamedTemplateToSemester(
                schoolId: $schoolId,
                templateId: (int) $template->id,
                toSemesterId: $toSemesterId,
                actorUserId: $actorUserId,
                replaceExisting: (bool) ($payload['replace_existing'] ?? false),
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['apply' => $e->getMessage()]);
        }

        return back()->with('status', "Template applied: {$created} group(s) created.");
    }

    public function updateBillingTemplate(Request $request, SchoolBillingTemplate $template): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $template->school_id !== $schoolId) {
            return back()->withErrors(['template' => 'Template does not belong to your school.']);
        }

        $actorUserId = (int) ($request->attributes->get('actor_user_id') ?? 0);

        $payload = $request->validate([
            'name'        => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $template->update([
            'name'        => trim($payload['name']),
            'description' => $payload['description'] ? trim($payload['description']) : null,
        ]);

        return back()->with('status', 'Template renamed.');
    }

    public function deleteBillingTemplate(Request $request, SchoolBillingTemplate $template): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $template->school_id !== $schoolId) {
            return back()->withErrors(['template' => 'Template does not belong to your school.']);
        }

        $template->delete();

        return back()->with('status', 'Billing template deleted.');
    }

    public function paymentsPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');

        $myBilling = $this->refreshStudentOpenBillings($schoolId, $studentUserId);

        $transactions = Payment::query()
            ->with('billing')
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $billingBreakdownById = [];
        foreach ($transactions as $txn) {
            $billing = $txn->billing;
            if ($billing === null) {
                continue;
            }
            $billingId = (int) $billing->id;
            if (! array_key_exists($billingId, $billingBreakdownById)) {
                $billingBreakdownById[$billingId] = $this->studentBillingLineBreakdown($billing, $schoolId, $studentUserId);
            }
        }

        $billingTermRemainingById = [];
        foreach ($myBilling as $row) {
            $billingTermRemainingById[(int) $row->id] = $this->billingWorkflowService->termDisplayRemainingTotalForAnchor($row);
        }

        return view('tenant.payments', compact('myBilling', 'transactions', 'billingTermRemainingById', 'billingBreakdownById'));
    }

    public function studentOfficialReceipt(Request $request, Payment $payment): View|RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');

        if ((int) $payment->school_id !== $schoolId || (int) $payment->student_user_id !== $studentUserId) {
            return redirect('/tenant/payments')->withErrors(['payment' => 'Payment record not accessible.']);
        }

        $referenceNo = trim((string) ($payment->reference_no ?? ''));
        $paymentRows = Payment::query()
            ->with(['billing', 'verifiedBy'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->when(
                $referenceNo !== '',
                fn ($query) => $query->where('reference_no', $referenceNo),
                fn ($query) => $query->whereKey((int) $payment->id),
            )
            ->orderBy('billing_id')
            ->get();

        if ($paymentRows->isEmpty()) {
            return redirect('/tenant/payments')->withErrors(['payment' => 'Payment record not found.']);
        }

        if ($paymentRows->contains(fn (Payment $row): bool => (string) $row->status !== 'verified')) {
            return redirect('/tenant/payments')->with(
                'status',
                'Official receipt is available after the school verifies your payment.'
            );
        }

        $school = School::query()->whereKey($schoolId)->firstOrFail();
        $student = User::query()->whereKey($studentUserId)->first();
        $anchor = $paymentRows->first();
        $totalAmount = round((float) $paymentRows->sum('amount'), 2);
        $verifiedAt = $paymentRows->max('verified_at') ?? $anchor->verified_at ?? $anchor->created_at;

        $orNumber = $this->billingWorkflowService->ensureOfficialReceiptNumbersForPayments($paymentRows);

        $billingBreakdownById = [];
        foreach ($paymentRows as $row) {
            $billing = $row->billing;
            if ($billing === null) {
                continue;
            }
            $billingId = (int) $billing->id;
            if (! array_key_exists($billingId, $billingBreakdownById)) {
                $billingBreakdownById[$billingId] = $this->studentBillingLineBreakdown($billing, $schoolId, $studentUserId);
            }
        }

        return view('tenant.payment-official-receipt', [
            'school' => $school,
            'student' => $student,
            'paymentRows' => $paymentRows,
            'billingBreakdownById' => $billingBreakdownById,
            'orNumber' => $orNumber,
            'totalAmount' => $totalAmount,
            'verifiedAt' => $verifiedAt,
            'anchorPayment' => $anchor,
        ]);
    }

    public function studentStatementOfAccount(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $studentUserId = (int) $request->attributes->get('actor_user_id');

        $school = School::query()->whereKey($schoolId)->firstOrFail();
        $student = User::query()->whereKey($studentUserId)->first();

        $transactions = Payment::query()
            ->with(['billing', 'verifiedBy'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $groups = $transactions->groupBy(function (Payment $row): string {
            $ref = trim((string) ($row->reference_no ?? ''));

            return $ref !== '' ? $ref : ('solo:'.$row->id);
        });

        foreach ($groups as $group) {
            $verified = $group->filter(fn (Payment $payment): bool => (string) $payment->status === 'verified');
            if ($verified->isNotEmpty() && $verified->contains(fn (Payment $payment): bool => blank($payment->official_receipt_no))) {
                $this->billingWorkflowService->ensureOfficialReceiptNumbersForPayments($verified);
            }
        }

        $transactions = Payment::query()
            ->with(['billing', 'verifiedBy'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $billingBreakdownById = [];
        foreach ($transactions as $txn) {
            $billing = $txn->billing;
            if ($billing === null) {
                continue;
            }
            $billingId = (int) $billing->id;
            if (! array_key_exists($billingId, $billingBreakdownById)) {
                $billingBreakdownById[$billingId] = $this->studentBillingLineBreakdown($billing, $schoolId, $studentUserId);
            }
        }

        $txnGroups = $transactions->groupBy(function (Payment $row): string {
            $ref = trim((string) ($row->reference_no ?? ''));

            return $ref !== '' ? $ref : ('solo:'.$row->id);
        });

        $totalVerified = round((float) $transactions->where('status', 'verified')->sum('amount'), 2);
        $totalSubmitted = round((float) $transactions->where('status', 'submitted')->sum('amount'), 2);
        $totalRejected = round((float) $transactions->where('status', 'rejected')->sum('amount'), 2);

        $openBillings = $this->refreshStudentOpenBillings($schoolId, $studentUserId);
        $outstandingTotal = round((float) $openBillings->sum(
            fn (Billing $billing): float => $this->billingWorkflowService->billingUnallocatedOwed($billing)
        ), 2);

        return view('tenant.payment-statement-of-account', [
            'school' => $school,
            'student' => $student,
            'txnGroups' => $txnGroups,
            'billingBreakdownById' => $billingBreakdownById,
            'generatedAt' => now(),
            'totalVerified' => $totalVerified,
            'totalSubmitted' => $totalSubmitted,
            'totalRejected' => $totalRejected,
            'openBillings' => $openBillings,
            'outstandingTotal' => $outstandingTotal,
        ]);
    }

    public function updateEnrollmentFee(Request $request, FinanceFeeSetting $feeSetting): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $feeSetting->school_id !== $schoolId) {
            return back()->withErrors(['billing' => 'Fee setting does not belong to your school.']);
        }

        $payload = $request->validate([
            'enrollment_fee' => ['required', 'numeric', 'min:0'],
        ]);

        $feeSetting->enrollment_fee = (float) $payload['enrollment_fee'];
        $feeSetting->save();

        return back()->with('status', 'Enrollment fee updated.');
    }

    public function saveGeneralEnrollmentFee(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'enrollment_fee' => ['required', 'numeric', 'min:0'],
            'price_per_course_unit' => ['nullable', 'numeric', 'min:0'],
            'manual_enrollment_transaction_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        $setting = FinanceFeeSetting::query()->firstOrNew([
            'school_id' => $schoolId,
            'semester_id' => null,
            'academic_year_id' => null,
            'program_id' => null,
        ]);

        if (! $setting->exists) {
            $setting->created_by_user_id = $actorUserId > 0 ? $actorUserId : null;
            $setting->status = 'active';
            $setting->tuition_fee = (float) ($setting->tuition_fee ?? 0);
        }

        $setting->enrollment_fee = (float) $payload['enrollment_fee'];
        if (array_key_exists('price_per_course_unit', $payload)) {
            $setting->price_per_course_unit = $payload['price_per_course_unit'] !== null
                ? (float) $payload['price_per_course_unit']
                : null;
        }
        $setting->manual_enrollment_transaction_fee = (float) ($payload['manual_enrollment_transaction_fee'] ?? 0);
        $setting->save();

        if (array_key_exists('price_per_course_unit', $payload) && $setting->price_per_course_unit !== null) {
            $this->recalculateCoursePricesByUnitRate($schoolId, (float) $setting->price_per_course_unit);
        }

        return back()->with('status', 'General enrollment fee saved.');
    }

    public function updateCoursePrice(Request $request, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $subject->school_id !== $schoolId) {
            return back()->withErrors(['course_price' => 'Course does not belong to your school.']);
        }

        $pricePerCourseUnit = $this->resolveGeneralPricePerCourseUnit($schoolId);
        if ($pricePerCourseUnit !== null) {
            if ($subject->price_per_course_unit_override !== null) {
                return back()->withErrors([
                    'course_price' => 'This subject has a custom price per course unit. Edit the subject to clear the override if you want it to follow Finance rates.',
                ]);
            }
            $subject->price_per_subject = round((float) $subject->units * $pricePerCourseUnit, 2);
            $subject->save();

            return back()->with('status', 'Course price recalculated from the school price per course unit.');
        }

        $payload = $request->validate([
            'price_per_subject' => ['required', 'numeric', 'min:0'],
        ]);

        $subject->price_per_subject = (float) $payload['price_per_subject'];
        $subject->save();

        return back()->with('status', 'Course price updated.');
    }

    public function createBillingRule(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'charge_type' => ['required', 'in:tuition,misc_fee,lab_fee,penalty,other'],
            'billing_category_id' => ['required', 'integer', 'exists:billing_categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
            'semester_id' => [
                'nullable',
                'integer',
                Rule::exists('semesters', 'id')->where('school_id', (int) $request->attributes->get('active_school_id')),
            ],
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');

        $actorUserId = (int) ($request->attributes->get('actor_user_id') ?? auth()->id() ?? 0);

        $semesterId = isset($payload['semester_id']) ? (int) $payload['semester_id'] : null;
        if ($semesterId <= 0) {
            $semesterId = null;
        }

        BillingRule::query()->create([
            'school_id' => $schoolId,
            'semester_id' => $semesterId,
            'charge_type' => $payload['charge_type'],
            'billing_category_id' => (int) $payload['billing_category_id'],
            'applicant_type_scope' => 'all',
            'billing_frequency' => 'yearly',
            'year_level' => null,
            'program_id' => null,
            'department_id' => null,
            'section_id' => null,
            'scope_student_user_id' => null,
            'amount' => $payload['amount'],
            'description' => $payload['description'],
            'created_by_finance_user_id' => $actorUserId ?: auth()->id(),
        ]);

        return back()->with('status', $semesterId !== null
            ? 'Billing item created for this term. Add it to Group Billing to set audience and schedule.'
            : 'Billing item created. Add it to Group Billing to set audience and schedule.');
    }

    public function updateBillingRule(Request $request, BillingRule $rule): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $rule->school_id !== $schoolId) {
            return back()->withErrors(['billing_rule' => 'Billing rule does not belong to your school.']);
        }

        $payload = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'charge_type' => ['required', 'in:tuition,misc_fee,lab_fee,penalty,other'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $rule->update([
            'description' => $payload['description'],
            'charge_type' => $payload['charge_type'],
            'amount' => $payload['amount'],
            'status' => $payload['status'] ?? 'active',
        ]);

        return back()->with('status', 'Billing rule updated.');
    }

    public function deleteBillingRule(Request $request, BillingRule $rule): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $rule->school_id !== $schoolId) {
            return back()->withErrors(['billing_rule' => 'Billing rule does not belong to your school.']);
        }

        // If this rule is used inside any billing group templates, remove those references first.
        BillingGroupItem::query()
            ->where('billing_rule_id', (int) $rule->id)
            ->delete();

        // Remove already-generated bills for students.
        // - If there are NO payments yet → safe to delete the billing rows.
        // - If there are payments → keep history, but void the bill.
        $billings = Billing::query()
            ->where('school_id', $schoolId)
            ->where('billing_rule_id', (int) $rule->id)
            ->get();

        foreach ($billings as $billing) {
            $hasPayments = Payment::query()
                ->where('billing_id', (int) $billing->id)
                ->exists();

            if (! $hasPayments) {
                $billing->delete();

                continue;
            }

            $billing->payment_status = 'void';
            $billing->clearance_status = 'not_cleared';
            $billing->save();
        }

        $rule->delete();

        return back()->with('status', 'Billing rule deleted.');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // CASHIER
    // ══════════════════════════════════════════════════════════════════════════

    public function financeSettingsPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $financeSetting = FinanceSetting::query()->firstOrCreate(
            ['school_id' => $schoolId],
            ['auto_approve_payments' => false],
        );
        $autoApprovePaymentsEnabled = (bool) $financeSetting->auto_approve_payments;

        return view('tenant.finance-settings', [
            'financeSetting' => $financeSetting,
            'autoApprovePaymentsEnabled' => $autoApprovePaymentsEnabled,
        ]);
    }

    public function cashierStatementOfAccount(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::query()->whereKey($schoolId)->firstOrFail();

        $payments = Payment::query()
            ->with(['billing', 'student', 'verifiedBy'])
            ->where('school_id', $schoolId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3000)
            ->get();

        $paymentGroups = $payments->groupBy(function (Payment $row): string {
            $ref = trim((string) ($row->reference_no ?? ''));
            $studentUserId = (int) $row->student_user_id;

            return $ref !== '' ? ($studentUserId.'|'.$ref) : ('solo:'.$row->id);
        });

        foreach ($paymentGroups as $group) {
            $verified = $group->filter(fn (Payment $payment): bool => (string) $payment->status === 'verified');
            if ($verified->isNotEmpty() && $verified->contains(fn (Payment $payment): bool => blank($payment->official_receipt_no))) {
                $this->billingWorkflowService->ensureOfficialReceiptNumbersForPayments($verified);
            }
        }

        $payments = Payment::query()
            ->with(['billing', 'student', 'verifiedBy'])
            ->where('school_id', $schoolId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3000)
            ->get();

        $txnGroups = $payments->groupBy(function (Payment $row): string {
            $ref = trim((string) ($row->reference_no ?? ''));
            $studentUserId = (int) $row->student_user_id;

            return $ref !== '' ? ($studentUserId.'|'.$ref) : ('solo:'.$row->id);
        });

        $cashierPayments = CashierPayment::query()
            ->with(['student', 'billing', 'processedBy'])
            ->where('school_id', $schoolId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3000)
            ->get();

        $totalVerified = round((float) $payments->where('status', 'verified')->sum('amount'), 2);
        $totalSubmitted = round((float) $payments->where('status', 'submitted')->sum('amount'), 2);
        $totalRejected = round((float) $payments->where('status', 'rejected')->sum('amount'), 2);
        $totalCashierOther = round((float) $cashierPayments->sum('amount'), 2);
        $grandTotal = round($totalVerified + $totalCashierOther, 2);

        return view('tenant.cashier-statement-of-account', [
            'school' => $school,
            'txnGroups' => $txnGroups,
            'cashierPayments' => $cashierPayments,
            'generatedAt' => now(),
            'totalVerified' => $totalVerified,
            'totalSubmitted' => $totalSubmitted,
            'totalRejected' => $totalRejected,
            'totalCashierOther' => $totalCashierOther,
            'grandTotal' => $grandTotal,
            'paymentCount' => $payments->count(),
            'cashierPaymentCount' => $cashierPayments->count(),
        ]);
    }

    public function cashierPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $perPage = 10;

        $pendingSearch = trim((string) $request->query('pending_q', ''));
        $pendingTypeFilter = $request->query('pending_type', 'all'); // all, tuition, enrollment, other
        $pendingSort = $request->query('pending_sort', 'latest'); // latest, oldest, amount_high, amount_low

        $confirmedSearch = trim((string) $request->query('confirmed_q', ''));
        $confirmedTypeFilter = $request->query('confirmed_type', 'all'); // all, tuition, enrollment, other
        $confirmedSort = $request->query('confirmed_sort', 'latest'); // latest, oldest, amount_high, amount_low

        $applyCashierFilters = function ($query, string $search, string $typeFilter, string $sort) {
            $query
                ->when($typeFilter !== 'all', function ($query) use ($typeFilter): void {
                    $query->whereHas('billing', function ($billingQuery) use ($typeFilter): void {
                        if ($typeFilter === 'tuition') {
                            $billingQuery->where('charge_type', 'tuition');
                        } elseif ($typeFilter === 'enrollment') {
                            $billingQuery->where('charge_type', 'misc_fee');
                        } elseif ($typeFilter === 'other') {
                            $billingQuery->whereNotIn('charge_type', ['tuition', 'misc_fee']);
                        }
                    });
                })
                ->when($search !== '', function ($query) use ($search): void {
                    $like = '%'.$search.'%';
                    $asInt = is_numeric($search) ? (int) $search : null;

                    $query->where(function ($inner) use ($like, $asInt): void {
                        $inner->whereHas('student', function ($studentQuery) use ($like): void {
                            $studentQuery->where('full_name', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        })
                            ->orWhere('reference_no', 'like', $like)
                            ->orWhere('official_receipt_no', 'like', $like);

                        if ($asInt !== null) {
                            $inner->orWhere('id', $asInt)
                                ->orWhere('billing_id', $asInt);
                        }
                    });
                });

            return match ($sort) {
                'oldest' => $query->orderBy('id', 'asc'),
                'amount_high' => $query->orderByDesc('amount'),
                'amount_low' => $query->orderBy('amount', 'asc'),
                default => $query->orderByDesc('id'),
            };
        };

        $pendingQuery = Payment::query()
            ->with(['billing', 'student'])
            ->whereHas('billing', function ($query) use ($schoolId): void {
                $query->where('school_id', $schoolId);
            })
            ->whereIn('status', ['submitted']);
        $pendingQuery = $applyCashierFilters($pendingQuery, $pendingSearch, (string) $pendingTypeFilter, (string) $pendingSort);

        $pendingPayments = $pendingQuery->paginate($perPage, ['*'], 'pending_page');

        $confirmedQuery = Payment::query()
            ->with(['billing', 'student'])
            ->whereHas('billing', function ($query) use ($schoolId): void {
                $query->where('school_id', $schoolId);
            })
            ->where('status', 'verified');
        $confirmedQuery = $applyCashierFilters($confirmedQuery, $confirmedSearch, (string) $confirmedTypeFilter, (string) $confirmedSort);

        $confirmedPayments = $confirmedQuery->paginate($perPage, ['*'], 'confirmed_page');
        $this->refreshOfficialReceiptNumbersOnPaginator($confirmedPayments);

        $forClearance = Billing::query()
            ->with(['payments', 'student'])
            ->where('school_id', $schoolId)
            ->where('payment_status', 'verified')
            ->where('clearance_status', 'not_cleared')
            ->orderByDesc('id')
            ->get();

        $walkInBillings = Billing::query()
            ->with(['student'])
            ->where('school_id', $schoolId)
            ->whereNotIn('payment_status', ['verified', 'void'])
            ->whereRaw('amount_due > amount_paid')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $otherCashierTransactions = CashierPayment::query()
            ->with(['processedBy'])
            ->where('school_id', $schoolId)
            ->whereNull('student_user_id')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $cashierCatalogItems = CashierCatalogItem::query()
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $pendingBillingQueueItems = collect();
        if (Schema::hasTable('billing_queue_items')) {
            $pendingBillingQueueItems = BillingQueueItem::query()
                ->with(['student'])
                ->where('school_id', $schoolId)
                ->where('status', BillingQueueItem::STATUS_PENDING)
                ->orderByDesc('id')
                ->limit(200)
                ->get();
        }

        $partial = $request->query('partial');
        if ($partial === 'pending') {
            return view('tenant.partials.cashier-pending-section', [
                'pendingPayments' => $pendingPayments,
                'pendingBillingQueueItems' => $pendingBillingQueueItems,
                'pendingSearch' => $pendingSearch,
                'pendingTypeFilter' => $pendingTypeFilter,
                'pendingSort' => $pendingSort,
            ]);
        }
        if ($partial === 'confirmed') {
            return view('tenant.partials.cashier-confirmed-section', [
                'confirmedPayments' => $confirmedPayments,
                'confirmedSearch' => $confirmedSearch,
                'confirmedTypeFilter' => $confirmedTypeFilter,
                'confirmedSort' => $confirmedSort,
            ]);
        }

        return view('tenant.cashier', [
            'pendingPayments' => $pendingPayments,
            'pendingBillingQueueItems' => $pendingBillingQueueItems,
            'confirmedPayments' => $confirmedPayments,
            'forClearance' => $forClearance,
            'walkInBillings' => $walkInBillings,
            'cashierCatalogItems' => $cashierCatalogItems,
            'otherCashierTransactions' => $otherCashierTransactions,
            'pendingSearch' => $pendingSearch,
            'pendingTypeFilter' => $pendingTypeFilter,
            'pendingSort' => $pendingSort,
            'confirmedSearch' => $confirmedSearch,
            'confirmedTypeFilter' => $confirmedTypeFilter,
            'confirmedSort' => $confirmedSort,
        ]);
    }

    /**
     * @param  \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, Payment>  $paginator
     */
    private function refreshOfficialReceiptNumbersOnPaginator(LengthAwarePaginator $paginator): void
    {
        $items = collect($paginator->items());
        if ($items->isEmpty()) {
            return;
        }

        $groups = $items->groupBy(function (Payment $row): string {
            $ref = trim((string) ($row->reference_no ?? ''));

            return $ref !== '' ? ((int) $row->student_user_id).'|'.$ref : 'solo:'.$row->id;
        });

        foreach ($groups as $group) {
            $this->billingWorkflowService->ensureOfficialReceiptNumbersForPayments($group);
        }

        foreach ($items as $payment) {
            $payment->refresh();
        }
    }

    /**
     * Walk-in cashier student lookup (unpaid billings only).
     * Returns a small payload of students + their open billing rows so the UI can
     * populate the picker without preloading the entire school's billing table.
     */
    public function cashierWalkinSearch(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([
                'ok' => true,
                'students' => [],
            ]);
        }

        $like = '%'.$q.'%';
        $asInt = is_numeric($q) ? (int) $q : null;

        $billings = Billing::query()
            ->with(['student'])
            ->where('school_id', $schoolId)
            ->whereNotIn('payment_status', ['verified', 'void'])
            ->whereRaw('amount_due > amount_paid')
            ->when($q !== '', function ($query) use ($like, $asInt): void {
                $query->where(function ($inner) use ($like, $asInt): void {
                    $inner->whereHas('student', function ($studentQuery) use ($like): void {
                        $studentQuery->where('full_name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    });

                    if ($asInt !== null) {
                        $inner->orWhere('student_user_id', $asInt)
                            ->orWhere('id', $asInt);
                    }
                });
            })
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $students = [];
        foreach ($billings as $billing) {
            $studentId = (int) $billing->student_user_id;
            if ($studentId <= 0) {
                continue;
            }
            if (! isset($students[$studentId])) {
                $students[$studentId] = [
                    'student_user_id' => $studentId,
                    'student_name' => (string) ($billing->student?->full_name ?? ('Student #'.$studentId)),
                    'student_email' => (string) ($billing->student?->email ?? ''),
                    'billings' => [],
                ];
            }
            $remaining = max((float) $billing->amount_due - (float) $billing->amount_paid, 0.0);
            $students[$studentId]['billings'][] = [
                'billing_id' => (int) $billing->id,
                'remaining' => (float) $remaining,
                'label' => '#'.(int) $billing->id.' — '.($students[$studentId]['student_name']).' — Remaining ₱'.number_format($remaining, 2),
            ];
        }

        return response()->json([
            'ok' => true,
            'students' => array_values($students),
        ]);
    }

    public function cashierToggleAutoApprovePayments(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $setting = FinanceSetting::query()->firstOrCreate(
            ['school_id' => $schoolId],
            ['auto_approve_payments' => false],
        );

        $setting->auto_approve_payments = (bool) $payload['enabled'];
        $setting->updated_by_user_id = $actorUserId > 0 ? $actorUserId : null;
        $setting->save();

        return redirect()->to(url('/tenant/finance-settings'))->with('status', 'Auto approve payment is now '.($setting->auto_approve_payments ? 'ON' : 'OFF').'.');
    }

    public function cashierUpdateManualPaymentDestination(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'manual_payment_destination_name' => ['required', 'string', 'max:120'],
            'manual_payment_destination_account_name' => ['required', 'string', 'max:120'],
            'manual_payment_destination_account_number' => ['required', 'string', 'max:120'],
            'manual_payment_destination_instructions' => ['nullable', 'string', 'max:255'],
            'manual_payment_channels_raw' => ['required', 'string', 'max:2000'],
        ]);

        $setting = FinanceSetting::query()->firstOrCreate(
            ['school_id' => $schoolId],
            ['auto_approve_payments' => false],
        );

        $setting->manual_payment_destination_name = trim((string) $payload['manual_payment_destination_name']);
        $setting->manual_payment_destination_account_name = trim((string) $payload['manual_payment_destination_account_name']);
        $setting->manual_payment_destination_account_number = trim((string) $payload['manual_payment_destination_account_number']);
        $setting->manual_payment_destination_instructions = isset($payload['manual_payment_destination_instructions'])
            ? trim((string) $payload['manual_payment_destination_instructions'])
            : null;

        $raw = (string) $payload['manual_payment_channels_raw'];
        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
        $channels = [];
        $seen = [];
        foreach ($lines as $line) {
            $v = trim((string) $line);
            if ($v === '') {
                continue;
            }
            if (mb_strlen($v) > 120) {
                $v = mb_substr($v, 0, 120);
            }
            $key = mb_strtolower($v);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $channels[] = $v;
            if (count($channels) >= 30) {
                break;
            }
        }
        if ($channels === []) {
            return redirect()->to(url('/tenant/finance-settings'))->withErrors([
                'manual_payment_channels_raw' => 'Please enter at least one manual payment channel (one per line).',
            ])->withInput();
        }
        $setting->manual_payment_channels = $channels;

        $setting->updated_by_user_id = $actorUserId > 0 ? $actorUserId : null;
        $setting->save();

        return redirect()->to(url('/tenant/finance-settings'))->with('status', 'Manual payment destination updated.');
    }

    public function cashierCreatePayment(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'billing_id' => ['required', 'integer', 'exists:billing,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $billing = Billing::query()
            ->with('student')
            ->where('id', (int) $payload['billing_id'])
            ->where('school_id', $schoolId)
            ->first();

        if ($billing === null) {
            return back()->withErrors(['walkin' => 'Selected billing record was not found for this school.'])->withInput();
        }

        if ((string) $billing->payment_status === 'void') {
            return back()->withErrors(['walkin' => 'Selected billing is void and cannot accept walk-in payments.'])->withInput();
        }

        $remainingAmount = max((float) $billing->amount_due - (float) $billing->amount_paid, 0.0);
        $submittedAmount = (float) $payload['amount'];
        if ($submittedAmount > $remainingAmount) {
            return back()->withErrors(['amount' => 'Walk-in amount exceeds remaining balance of ₱ '.number_format($remainingAmount, 2).'.'])->withInput();
        }

        $transactionId = 'TXN-'.strtoupper(bin2hex(random_bytes(6))).'-'.time();

        $paymentType = 'cash';
        $referenceNo = trim((string) ($payload['reference_no'] ?? ''));
        if ($referenceNo === '') {
            $referenceNo = 'WALKIN-CASH-'.substr($transactionId, 4, 8);
        }

        $payment = $this->billingWorkflowService->submitPayment(
            billing: $billing,
            studentUserId: (int) $billing->student_user_id,
            amount: $submittedAmount,
            referenceNo: $referenceNo,
            paymentMethod: 'walkin',
            payFrom: 'Cash (Walk-in)',
        );

        if ((string) $payment->status !== 'verified') {
            $payment = $this->billingWorkflowService->verifyPayment(
                payment: $payment,
                financeUserId: $actorUserId,
                approved: true,
                remarks: 'Walk-in payment (cash)',
            );
        }

        $cashierPayment = CashierPayment::query()->create([
            'school_id' => $schoolId,
            'student_user_id' => (int) $billing->student_user_id,
            'billing_id' => (int) $billing->id,
            'transaction_id' => $transactionId,
            'description' => $payload['description'] ?? ('Walk-in payment for Billing #'.(int) $billing->id),
            'amount' => $submittedAmount,
            'payment_type' => $paymentType,
            'reference_no' => $referenceNo,
            'status' => 'completed',
            'processed_by_user_id' => $actorUserId,
        ]);

        return back()
            ->with('status', 'Walk-in payment recorded and verified for '.($billing->student?->full_name ?? 'student').'.')
            ->with('cashier_receipt_url', url('/tenant/cashier/payments/'.(int) $cashierPayment->id.'/receipt'))
            ->with('cashier_active_tab', 'walkin');
    }

    public function cashierStoreOtherTransaction(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'cashier_tab' => ['nullable', 'string', 'max:24'],
            'catalog_item_id' => ['required', 'integer'],
            'payer_name' => ['nullable', 'string', 'max:255'],
            'payment_type' => ['required', 'in:cash,card,bank_transfer,wallet,other'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        /** @var CashierCatalogItem|null $catalogItem */
        $catalogItem = CashierCatalogItem::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $payload['catalog_item_id'])
            ->where('status', 'active')
            ->first();
        if ($catalogItem === null) {
            return back()->withErrors(['other' => 'Selected product/service is not available.'])->withInput();
        }

        $transactionId = 'OTHER-'.strtoupper(bin2hex(random_bytes(6))).'-'.time();
        $referenceNo = trim((string) ($payload['reference_no'] ?? ''));
        if ($referenceNo === '') {
            $referenceNo = 'OTHER-'.substr($transactionId, 7, 10);
        }

        $payerName = isset($payload['payer_name']) && trim((string) $payload['payer_name']) !== ''
            ? trim((string) $payload['payer_name'])
            : null;

        $amount = (float) ($catalogItem->amount ?? 0);
        if ($amount <= 0) {
            return back()->withErrors(['other' => 'Selected product/service has an invalid amount.'])->withInput();
        }

        // Resolve a best-effort semester id (matches Cashier term context loosely; allowed to be null for external payments).
        $semesterId = null;
        $school = School::query()->whereKey($schoolId)->first();
        if ($school !== null) {
            $billingSemesters = Semester::query()
                ->with('academicYear')
                ->where('school_id', $schoolId)
                ->whereIn('term_code', $school->term_codes ?? ['1ST', '2ND'])
                ->orderByDesc('id')
                ->get();
            if ($billingSemesters->isNotEmpty()) {
                $aligned = $this->resolveDefaultFinanceBillingSemesterIdForSchool(
                    $request,
                    $schoolId,
                    $school,
                    $billingSemesters,
                );
                $semesterId = $aligned ?? (int) $billingSemesters->first()->id;
            }
        }

        // Create a billing row for finance reporting. No student_user_id.
        $billing = Billing::query()->create([
            'school_id' => $schoolId,
            'semester_id' => $semesterId,
            'student_user_id' => null,
            'enrollment_id' => null,
            'billing_rule_id' => null,
            'charge_type' => 'other_transaction',
            'description' => (string) $catalogItem->name,
            'amount_due' => round($amount, 2),
            'amount_paid' => round($amount, 2),
            'payment_status' => 'verified',
            'clearance_status' => 'cleared',
            'generated_by_finance_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'verified_by_finance_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'verified_at' => now(),
            'due_date' => null,
        ]);

        $cashierPayment = CashierPayment::query()->create([
            'school_id' => $schoolId,
            'student_user_id' => null,
            'billing_id' => (int) $billing->id,
            'transaction_id' => $transactionId,
            'description' => (string) $catalogItem->name,
            'payer_name' => $payerName,
            'amount' => round($amount, 2),
            'payment_type' => (string) $payload['payment_type'],
            'reference_no' => $referenceNo,
            'status' => 'completed',
            'processed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
        ]);

        return back()
            ->with('status', 'Other transaction recorded.')
            ->with('cashier_receipt_url', url('/tenant/cashier/payments/'.(int) $cashierPayment->id.'/receipt'))
            ->with('cashier_active_tab', 'other');
    }

    public function cashierReceipt(Request $request, CashierPayment $cashierPayment): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $cashierPayment->school_id !== $schoolId) {
            abort(404);
        }

        $cashierPayment->loadMissing(['student', 'billing', 'processedBy']);

        return view('tenant.cashier-receipt', [
            'cashierPayment' => $cashierPayment,
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // DISCOUNT
    // ══════════════════════════════════════════════════════════════════════════

    public function discountPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $discounts = Discount::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->get();

        return view('tenant.discount', compact('discounts'));
    }

    public function createDiscount(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:amount,percentage'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'placement' => ['required', 'in:regular,admission,all'],
        ]);

        Discount::create([
            'school_id' => $schoolId,
            'name' => $payload['name'],
            'type' => $payload['type'],
            'amount' => $payload['type'] === 'amount' ? ($payload['amount'] ?? 0) : null,
            'percentage' => $payload['type'] === 'percentage' ? ($payload['percentage'] ?? 0) : null,
            'placement' => $payload['placement'],
            'status' => 'active',
            'created_by_user_id' => $actorUserId,
        ]);

        return back()->with('status', 'Discount created successfully.');
    }

    public function updateDiscount(Request $request, Discount $discount): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $discount->school_id !== $schoolId) {
            return back()->withErrors(['discount' => 'Discount does not belong to your school.']);
        }

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:amount,percentage'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'placement' => ['required', 'in:regular,admission,all'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $discount->update([
            'name' => $payload['name'],
            'type' => $payload['type'],
            'amount' => $payload['type'] === 'amount' ? ($payload['amount'] ?? 0) : null,
            'percentage' => $payload['type'] === 'percentage' ? ($payload['percentage'] ?? 0) : null,
            'placement' => $payload['placement'],
            'status' => $payload['status'] ?? 'active',
        ]);

        return back()->with('status', 'Discount updated successfully.');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // SCHOLARSHIP
    // ══════════════════════════════════════════════════════════════════════════

    public function scholarshipPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $scholarships = Scholarship::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->get();

        return view('tenant.scholarship', compact('scholarships'));
    }

    public function createScholarship(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:amount,percentage'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'placement' => ['required', 'in:regular,admission,all'],
        ]);

        Scholarship::create([
            'school_id' => $schoolId,
            'name' => $payload['name'],
            'type' => $payload['type'],
            'amount' => $payload['type'] === 'amount' ? ($payload['amount'] ?? 0) : null,
            'percentage' => $payload['type'] === 'percentage' ? ($payload['percentage'] ?? 0) : null,
            'placement' => $payload['placement'],
            'status' => 'active',
            'created_by_user_id' => $actorUserId,
        ]);

        return back()->with('status', 'Scholarship created successfully.');
    }

    public function updateScholarship(Request $request, Scholarship $scholarship): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $scholarship->school_id !== $schoolId) {
            return back()->withErrors(['scholarship' => 'Scholarship does not belong to your school.']);
        }

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:amount,percentage'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'placement' => ['required', 'in:regular,admission,all'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $scholarship->update([
            'name' => $payload['name'],
            'type' => $payload['type'],
            'amount' => $payload['type'] === 'amount' ? ($payload['amount'] ?? 0) : null,
            'percentage' => $payload['type'] === 'percentage' ? ($payload['percentage'] ?? 0) : null,
            'placement' => $payload['placement'],
            'status' => $payload['status'] ?? 'active',
        ]);

        return back()->with('status', 'Scholarship updated successfully.');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // STUDENT WALLET
    // ══════════════════════════════════════════════════════════════════════════

    public function studentWalletPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $students = User::query()
            ->whereHas('userRoles', function ($q) use ($schoolId): void {
                $q->where('school_id', $schoolId)
                    ->where('is_active', true)
                    ->whereHas('role', fn ($r) => $r->where('code', 'student'));
            })
            ->with(['studentWallets' => fn ($q) => $q->where('school_id', $schoolId)])
            ->orderBy('full_name')
            ->limit(500)
            ->get();

        return view('tenant.student-wallet', compact('students'));
    }

    public function addStudentWallet(Request $request, User $user): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $wallet = StudentWallet::firstOrCreate(
            ['school_id' => $schoolId, 'student_user_id' => $user->id],
            ['balance' => 0]
        );

        $wallet->increment('balance', (float) $payload['amount']);
        $wallet->update(['last_transaction_at' => now()]);

        return back()->with('status', 'Wallet credited successfully.');
    }

    public function submitPayment(Request $request, Billing $billing): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);
        $isFinanceUser = in_array('finance_staff', $roleCodes, true) || in_array('school_admin', $roleCodes, true);

        if ((int) $billing->school_id !== $schoolId) {
            return back()->withErrors(['payment' => 'Billing does not belong to your school.']);
        }
        if (! $isFinanceUser && (int) $billing->student_user_id !== $actorUserId) {
            return back()->withErrors(['payment' => 'You can only submit payments for your own billing records.']);
        }

        if (! $isFinanceUser && ! $this->billingWorkflowService->studentCanProceedToOnlinePayment($billing)) {
            return redirect('/tenant/payments')->with(
                'status',
                'Your payment has been submitted and is waiting for school confirmation.'
            );
        }

        $payload = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'reference_no' => ['required', 'string', 'max:80'],
            'payment_method' => ['required', 'in:manual_receipt'],
            'pay_from' => ['required', 'string', 'max:120'],
            'receipt_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $financeSetting = FinanceSetting::query()->firstOrCreate(
            ['school_id' => $schoolId],
            ['auto_approve_payments' => false],
        );
        $allowedChannels = collect($financeSetting->manual_payment_channels ?? [])
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->map(fn ($v) => trim((string) $v))
            ->values()
            ->all();
        if ($allowedChannels === []) {
            return back()->withErrors([
                'pay_from' => 'Manual payment channels are not configured yet. Please contact the cashier.',
            ])->withInput();
        }
        if (! in_array((string) $payload['pay_from'], $allowedChannels, true)) {
            return back()->withErrors([
                'pay_from' => 'Invalid payment channel selected. Please choose one of the allowed options.',
            ])->withInput();
        }

        $remainingAmount = $this->billingWorkflowService->billingUnallocatedOwed($billing);
        $submittedAmount = (float) $payload['amount'];
        $includedBillingIds = $this->resolveStudentCheckoutIncludedBillingIds($request, $billing);
        $checkoutTotal = $this->billingWorkflowService->studentOnlineCheckoutTotalForIncluded($billing, $includedBillingIds);
        $termPayableTotal = $this->billingWorkflowService->termDisplayRemainingTotalForAnchor($billing);

        $studentMustPayFullTerm = ! $isFinanceUser
            && $termPayableTotal > $remainingAmount + 0.009;

        if ($studentMustPayFullTerm) {
            if (abs($submittedAmount - $checkoutTotal) > 0.02) {
                return back()
                    ->withErrors([
                        'amount' => 'Submit one payment for the selected balance of ₱ '.number_format($checkoutTotal, 2).' (this bill plus checked additional bills).',
                    ])
                    ->withInput();
            }
        } elseif ($submittedAmount > $remainingAmount + 0.009) {
            return back()
                ->withErrors(['amount' => 'Submitted amount exceeds remaining balance of ₱ '.number_format($remainingAmount, 2).'.'])
                ->withInput();
        }

        $manualReceiptPath = $request->file('receipt_image')?->store(
            'payments/manual-receipts/'.$schoolId,
            'public'
        );

        if ($studentMustPayFullTerm) {
            $this->billingWorkflowService->submitStudentTermPaymentAllocatedAcrossBillings(
                anchorBilling: $billing,
                totalAmount: $submittedAmount,
                referenceNo: (string) $payload['reference_no'],
                paymentMethod: (string) $payload['payment_method'],
                payFrom: (string) $payload['pay_from'],
                manualReceiptPath: $manualReceiptPath,
                forceCashierReview: true,
                onlyBillingIds: $includedBillingIds,
            );

            $statusMessage = count($includedBillingIds) < count($this->billingWorkflowService->billingsSharingTermPaymentContext($billing))
                ? 'Manual receipt submitted for the selected billings. Awaiting cashier verification.'
                : 'Manual receipt submitted for your full term balance. Awaiting cashier verification.';

            return back()->with('status', $statusMessage);
        }

        $payment = $this->billingWorkflowService->submitPayment(
            billing: $billing,
            studentUserId: (int) $billing->student_user_id,
            amount: (float) $payload['amount'],
            referenceNo: (string) $payload['reference_no'],
            paymentMethod: (string) $payload['payment_method'],
            payFrom: (string) $payload['pay_from'],
            manualReceiptPath: $manualReceiptPath,
            forceCashierReview: true,
        );

        if ($payment->status === 'verified') {
            return back()->with('status', 'Payment auto-approved.');
        }

        return back()->with('status', 'Manual receipt submitted. Awaiting cashier verification.');
    }

    public function verifyPayment(Request $request, Payment $payment): RedirectResponse
    {
        $billing = $payment->billing;
        if ($billing === null || (int) $billing->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['payment' => 'Payment does not belong to your school.']);
        }

        $payload = $request->validate([
            'approved' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:verified,rejected'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'official_receipt_no' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/'],
        ]);

        $resolvedStatus = null;
        if (array_key_exists('approved', $payload) && $payload['approved'] !== null) {
            $resolvedStatus = ((bool) $payload['approved']) ? 'verified' : 'rejected';
        } elseif (! empty($payload['status'])) {
            $resolvedStatus = (string) $payload['status'];
        }

        if ($resolvedStatus === null) {
            return back()->withErrors(['status' => 'The status field is required.']);
        }

        if ($resolvedStatus === 'verified' && blank($payload['official_receipt_no'] ?? null)) {
            return back()->withErrors([
                'official_receipt_no' => 'Enter the official receipt (OR) number before approving.',
            ]);
        }

        try {
            $this->billingWorkflowService->verifyPayment(
                payment: $payment,
                financeUserId: (int) $request->attributes->get('actor_user_id'),
                approved: $resolvedStatus === 'verified',
                remarks: $payload['remarks'] ?? null,
                officialReceiptNo: $resolvedStatus === 'verified' ? (string) $payload['official_receipt_no'] : null,
                allowAutoGenerateOfficialReceipt: false,
            );
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', 'Payment '.$resolvedStatus.'.');
    }

    public function bulkApprovePayments(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        if (! $request->has('payment_ids')) {
            return back()->withErrors([
                'official_receipt_no' => 'Approve each transaction individually and enter an OR number.',
            ]);
        }

        $payload = $request->validate([
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['integer'],
            'official_receipt_no' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/'],
        ]);

        $idFilter = array_values(array_map('intval', (array) $payload['payment_ids']));

        $pendingPayments = Payment::query()
            ->whereHas('billing', fn ($q) => $q->where('school_id', $schoolId))
            ->whereNotIn('status', ['verified', 'rejected'])
            ->whereIn('id', $idFilter)
            ->get();

        $approvedCount = 0;
        $orNo = (string) $payload['official_receipt_no'];

        try {
            foreach ($pendingPayments as $payment) {
                $this->billingWorkflowService->verifyPayment(
                    payment: $payment,
                    financeUserId: $actorUserId,
                    approved: true,
                    remarks: null,
                    officialReceiptNo: $orNo,
                    allowAutoGenerateOfficialReceipt: false,
                );
                $approvedCount++;
            }
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', $approvedCount > 0
            ? "Approved {$approvedCount} pending payment(s)."
            : 'No pending payments to approve.');
    }

    public function bulkIssueClearance(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $billings = Billing::query()
            ->where('school_id', $schoolId)
            ->where('payment_status', 'verified')
            ->where('clearance_status', 'not_cleared')
            ->get();

        $count = 0;
        foreach ($billings as $billing) {
            $billing->clearance_status = 'pending_approval';
            $billing->cleared_at = now();
            $billing->cleared_by_finance_user_id = $actorUserId;
            $billing->save();
            $count++;
        }

        return back()->with('status', $count > 0
            ? "Issued clearance for {$count} billing(s). Awaiting registrar approval."
            : 'No billings ready for clearance.');
    }

    public function bulkIssueClearanceByBillingIds(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'billing_ids' => ['required', 'array', 'min:1'],
            'billing_ids.*' => ['integer', 'distinct'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $payload['billing_ids'])));
        if ($ids === []) {
            return back()->withErrors(['billing' => 'No billing IDs provided.']);
        }

        $billings = Billing::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $ids)
            ->where('payment_status', 'verified')
            ->where('clearance_status', 'not_cleared')
            ->orderBy('id')
            ->get();

        if ($billings->count() !== count($ids)) {
            return back()->withErrors(['billing' => 'One or more billings are missing, not in your school, not verified, or clearance was already issued.']);
        }

        $count = 0;
        foreach ($billings as $billing) {
            $billing->clearance_status = 'pending_approval';
            $billing->cleared_at = now();
            $billing->cleared_by_finance_user_id = $actorUserId;
            $billing->save();
            $count++;
        }

        return back()->with('status', $count > 0
            ? "Issued clearance for {$count} billing(s). Awaiting registrar approval."
            : 'No billings ready for clearance.');
    }

    public function issueClearance(Request $request, Billing $billing): RedirectResponse
    {
        if ((int) $billing->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['billing' => 'Billing does not belong to your school.']);
        }

        $billing->clearance_status = 'pending_approval';
        $billing->cleared_at = now();
        $billing->cleared_by_finance_user_id = (int) $request->attributes->get('actor_user_id');
        $billing->save();

        return back()->with('status', 'Clearance issued. Awaiting registrar approval.');
    }

    public function approveClearance(Request $request, Billing $billing): RedirectResponse
    {
        if ((int) $billing->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['billing' => 'Billing does not belong to your school.']);
        }

        if ($billing->clearance_status !== 'pending_approval') {
            return back()->withErrors(['billing' => 'Clearance is not pending approval.']);
        }

        $this->billingWorkflowService->approveClearance(
            billing: $billing,
            registrarUserId: (int) $request->attributes->get('actor_user_id'),
        );

        return back()->with('status', 'Clearance approved. Enrollment can now be confirmed.');
    }

    public function approveAllClearancesForStudent(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $registrarUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'student_user_id' => ['required', 'integer'],
            'semester_id' => ['required', 'integer'],
        ]);

        $studentUserId = (int) $payload['student_user_id'];
        $semesterId = (int) $payload['semester_id'];

        // Get all pending clearances for this student
        $pendingBillings = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->where('clearance_status', 'pending_approval')
            ->where('payment_status', 'verified')
            ->get();

        if ($pendingBillings->isEmpty()) {
            return back()->withErrors(['billing' => 'No pending clearances found for this student.']);
        }

        $approvedCount = 0;
        foreach ($pendingBillings as $billing) {
            try {
                $this->billingWorkflowService->approveClearance(
                    billing: $billing,
                    registrarUserId: $registrarUserId,
                );
                $approvedCount++;
            } catch (\Exception $e) {
                // Continue with other billings even if one fails
                continue;
            }
        }

        if ($approvedCount === 0) {
            return back()->withErrors(['billing' => 'Failed to approve any clearances.']);
        }

        return back()->with('status', "Approved {$approvedCount} clearance(s). All enrollments have been confirmed.");
    }

    /**
     * Approve only the listed billing clearances (e.g. one finance batch shown as a group on the registrar UI).
     */
    public function bulkApproveClearancesByBillingIds(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $registrarUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'billing_ids' => ['required', 'array', 'min:1'],
            'billing_ids.*' => ['integer', 'distinct'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $payload['billing_ids'])));
        if ($ids === []) {
            return back()->withErrors(['billing' => 'No billing IDs provided.']);
        }

        $billings = Billing::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $ids)
            ->where('clearance_status', 'pending_approval')
            ->where('payment_status', 'verified')
            ->orderBy('id')
            ->get();

        if ($billings->count() !== count($ids)) {
            return back()->withErrors(['billing' => 'One or more billings are missing, not in your school, or not pending clearance approval.']);
        }

        $approvedCount = 0;
        foreach ($billings as $billing) {
            try {
                $this->billingWorkflowService->approveClearance(
                    billing: $billing,
                    registrarUserId: $registrarUserId,
                );
                $approvedCount++;
            } catch (\Throwable) {
                continue;
            }
        }

        if ($approvedCount === 0) {
            return back()->withErrors(['billing' => 'Failed to approve any clearances.']);
        }

        return back()->with('status', "Approved {$approvedCount} clearance(s).");
    }

    public function bulkApproveAllClearances(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $registrarUserId = (int) $request->attributes->get('actor_user_id');

        $pendingBillings = Billing::query()
            ->where('school_id', $schoolId)
            ->where('clearance_status', 'pending_approval')
            ->where('payment_status', 'verified')
            ->get();

        if ($pendingBillings->isEmpty()) {
            return back()->with('status', 'No pending clearances to approve.');
        }

        $approvedCount = 0;
        foreach ($pendingBillings as $billing) {
            try {
                $this->billingWorkflowService->approveClearance(
                    billing: $billing,
                    registrarUserId: $registrarUserId,
                );
                $approvedCount++;
            } catch (\Exception) {
                continue;
            }
        }

        return back()->with('status', $approvedCount > 0
            ? "Approved {$approvedCount} clearance(s). Enrollments have been confirmed."
            : 'Failed to approve any clearances.');
    }

    public function gradesPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role) => strtolower((string) $role))
            ->filter(fn ($role) => $role !== '')
            ->values()
            ->all();

        $isStudent = in_array('student', $roleCodes, true);
        $hasGradeStaffRole = count(array_intersect($roleCodes, ['school_admin', 'teacher', 'dean', 'registrar', 'registrar_staff'])) > 0;
        $isStudentGradesView = $isStudent && ! $hasGradeStaffRole;

        if ($isStudentGradesView) {
            // Same gate as Classes / LMS: only show subjects once registrar clearance completed → `enrolled`.
            $studentGradesEnrollmentStatuses = ['enrolled'];

            $studentEnrollments = Enrollment::query()
                ->with(['offering.subject', 'section'])
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->whereIn('status', $studentGradesEnrollmentStatuses)
                ->orderByDesc('id')
                ->get();

            $classGroupNameById = $this->classGroupNamesForSectionIdentifiers(
                $schoolId,
                $studentEnrollments->pluck('section.identifier')->all()
            );

            $semesterNameMap = Semester::query()
                ->where('school_id', $schoolId)
                ->whereIn('id', $studentEnrollments->pluck('semester_id')->filter()->unique()->values())
                ->pluck('name', 'id');

            $gradesByEnrollment = Grade::query()
                ->with(['schemeItemScores'])
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->orderByDesc('id')
                ->get()
                ->keyBy('enrollment_id');

            $studentGradeRows = $studentEnrollments->map(function (Enrollment $enrollment) use ($gradesByEnrollment, $semesterNameMap, $classGroupNameById): array {
                $grade = $gradesByEnrollment->get((int) $enrollment->id);
                $subject = $enrollment->offering?->subject;
                $section = $enrollment->section;
                $isReleased = (string) ($grade?->status ?? '') === 'released';

                $gradePeriod1 = null;
                $gradePeriod2 = null;
                $schemeSectionLabels = [];
                $schemeSectionWeights = [];

                if ($isReleased && $grade !== null) {
                    $sectionParts = $this->gradeSchemeService->sectionWeightedPercentsForGrade($grade);
                    if ($sectionParts !== []) {
                        foreach ($sectionParts as $part) {
                            $schemeSectionLabels[] = (string) ($part['label'] ?? '');
                            $schemeSectionWeights[] = (float) ($part['weight_percent'] ?? 0);
                        }
                        $gradePeriod1 = $sectionParts[0]['percent'] ?? null;
                        $gradePeriod2 = $sectionParts[1]['percent'] ?? null;
                    } else {
                        $gradePeriod1 = $grade->midterm_grade !== null ? (float) $grade->midterm_grade : null;
                        $gradePeriod2 = $grade->finals_grade !== null ? (float) $grade->finals_grade : null;
                    }
                }

                return [
                    'enrollment_id' => (int) $enrollment->id,
                    'subject_code' => (string) ($subject?->code ?? 'N/A'),
                    'subject_title' => (string) ($subject?->title ?? 'Untitled Subject'),
                    'section_name' => $this->resolveClassGroupLabelFromSectionIdentifier(
                        $section?->identifier,
                        $classGroupNameById
                    ),
                    'semester_name' => (string) ($semesterNameMap[(int) $enrollment->semester_id] ?? 'N/A'),
                    'grade_period_1' => $gradePeriod1 !== null ? number_format($gradePeriod1, 2, '.', '') : null,
                    'grade_period_2' => $gradePeriod2 !== null ? number_format($gradePeriod2, 2, '.', '') : null,
                    'scheme_section_labels' => $schemeSectionLabels,
                    'scheme_section_weights' => $schemeSectionWeights,
                    'overall_grade' => $isReleased ? $grade?->grade_value : null,
                    'grade_value' => $isReleased ? $grade?->grade_value : null,
                    'grade_status' => (string) ($grade?->status ?? 'pending'),
                    'released_at' => $isReleased ? $grade?->released_at : null,
                    'is_released' => $isReleased,
                ];
            })->values();

            $studentGradePeriodHeader1 = 'Midterm';
            $studentGradePeriodHeader2 = 'Finals';
            $studentGradePeriodWeight1 = null;
            $studentGradePeriodWeight2 = null;
            $formatSchemeSectionWeight = static function (float $w): string {
                if (abs($w) < 0.0000001) {
                    return '0';
                }

                return rtrim(rtrim(number_format($w, 2, '.', ''), '0'), '.');
            };
            foreach ($studentGradeRows as $row) {
                $labels = $row['scheme_section_labels'] ?? [];
                $weights = $row['scheme_section_weights'] ?? [];
                if (count($labels) >= 2 && count($weights) >= 2) {
                    $studentGradePeriodHeader1 = $labels[0] !== '' ? Str::title($labels[0]) : $studentGradePeriodHeader1;
                    $studentGradePeriodHeader2 = $labels[1] !== '' ? Str::title($labels[1]) : $studentGradePeriodHeader2;
                    $studentGradePeriodWeight1 = $formatSchemeSectionWeight((float) $weights[0]);
                    $studentGradePeriodWeight2 = $formatSchemeSectionWeight((float) $weights[1]);

                    break;
                }
                if (count($labels) === 1 && $labels[0] !== '') {
                    $studentGradePeriodHeader1 = Str::title($labels[0]);
                    if ($weights !== []) {
                        $studentGradePeriodWeight1 = $formatSchemeSectionWeight((float) $weights[0]);
                    }
                }
            }

            $teacherGrades = collect();
            $teacherEnrollments = collect();
            $registrarQueue = collect();
            $studentReleased = collect();
            $myGrades = collect();
            $pendingForRegistrar = collect();
            $releasedGrades = collect();
            $pendingCustomChainGrades = collect();
            $offeringGradeSchemes = collect();

            return view('tenant.grades', compact(
                'teacherGrades', 'teacherEnrollments', 'registrarQueue', 'studentReleased',
                'myGrades', 'pendingForRegistrar', 'releasedGrades',
                'isStudentGradesView', 'studentGradeRows', 'roleCodes',
                'pendingCustomChainGrades',
                'offeringGradeSchemes',
                'studentGradePeriodHeader1',
                'studentGradePeriodHeader2',
                'studentGradePeriodWeight1',
                'studentGradePeriodWeight2'
            ));
        }

        // Teacher's draft grades
        $teacherGrades = Grade::query()
            ->with(['offering.subject', 'student', 'enrollment', 'schemeItemScores'])
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $userId)
            ->orderByDesc('id')
            ->get();

        // Get teacher's subject assignments via ClassSessions (same as LMS)
        $teacherSessions = \App\Models\ClassSession::query()
            ->with(['subject', 'classGroup'])
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $userId)
            ->get();

        // Get unique subject-classGroup combinations
        $teacherSubjectClasses = $teacherSessions
            ->unique(function ($session) {
                return ($session->subject_id ?? 0).'-'.($session->class_group_id ?? 0);
            })
            ->map(function ($session) use ($schoolId) {
                // Get enrollments for this subject and class group
                $enrollments = \App\Models\Enrollment::query()
                    ->with(['student', 'offering.subject', 'section'])
                    ->where('school_id', $schoolId)
                    ->whereHas('offering', function ($q) use ($session) {
                        $q->where('subject_id', $session->subject_id);
                    })
                    ->whereHas('section', function ($q) use ($session) {
                        $q->where('identifier', 'CG-'.$session->class_group_id);
                    })
                    ->get();

                return [
                    'subject' => $session->subject,
                    'section' => $enrollments->first()?->section,
                    'class_group' => $session->classGroup,
                    'enrollments' => $enrollments,
                    'student_count' => $enrollments->count(),
                ];
            })
            ->values(); // Show all classes, even with 0 students

        // Get ALL enrollments for teacher's subjects for the modal
        $teacherEnrollments = \App\Models\Enrollment::query()
            ->with(['student', 'offering.subject', 'section'])
            ->where('school_id', $schoolId)
            ->whereHas('offering', function ($q) use ($teacherSessions) {
                $q->whereIn('subject_id', $teacherSessions->pluck('subject_id')->unique());
            })
            ->get();

        // Index grades by enrollment_id for easy lookup
        $teacherGradesByEnrollmentId = $teacherGrades->keyBy('enrollment_id');

        $offeringIdsForSchemes = $teacherEnrollments->pluck('subject_offering_id')->unique()->filter();
        $offeringGradeSchemes = SubjectOfferingGradeScheme::query()
            ->where('school_id', $schoolId)
            ->whereIn('subject_offering_id', $offeringIdsForSchemes->all())
            ->with([
                'sections' => fn ($q) => $q->orderBy('sort_order'),
                'sections.items' => fn ($q) => $q->orderBy('sort_order'),
                'items' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->get()
            ->keyBy('subject_offering_id');

        // Registrar queue — excludes custom-chain pending steps.
        $registrarQueue = Grade::query()
            ->with(['subject', 'student'])
            ->where('school_id', $schoolId)
            ->whereIn('status', Grade::REGISTRAR_QUEUE_STATUSES)
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $pendingCustomChainGrades = Grade::query()
            ->with(['offering.subject', 'student'])
            ->where('school_id', $schoolId)
            ->where('status', 'pending_custom_approval')
            ->where('pending_approver_user_id', $userId)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        // Student's released grades
        $studentReleased = Grade::query()
            ->with(['subject', 'student'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $userId)
            ->where('status', 'released')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        // For backward compatibility
        $myGrades = $studentReleased;
        $pendingForRegistrar = $registrarQueue;
        $releasedGrades = Grade::query()
            ->with(['subject', 'student'])
            ->where('school_id', $schoolId)
            ->where('status', 'released')
            ->orderByDesc('id')
            ->limit(100)
            ->get();
        $isStudentGradesView = false;
        $studentGradeRows = collect();

        return view('tenant.grades', compact(
            'teacherGrades', 'teacherEnrollments', 'teacherSubjectClasses', 'teacherGradesByEnrollmentId',
            'registrarQueue', 'studentReleased',
            'myGrades', 'pendingForRegistrar', 'releasedGrades',
            'isStudentGradesView', 'studentGradeRows', 'roleCodes',
            'pendingCustomChainGrades',
            'offeringGradeSchemes'
        ));
    }

    public function gradeApprovalPage(Request $request): View
    {
        if (! GradeApprovalVisibility::canAccessGradeApproval($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role) => strtolower((string) $role))
            ->filter(fn ($role) => $role !== '')
            ->values()
            ->all();

        $deanQueue = Grade::query()
            ->with(['offering.subject.department', 'student', 'teacher', 'schemeItemScores.schemeItem', 'deanApprovals.dean'])
            ->where('school_id', $schoolId)
            ->where('status', 'submitted')
            ->where(function ($q) use ($schoolId, $request): void {
                $actorUserId = (int) $request->attributes->get('actor_user_id');
                $deanDepartmentIds = UserRole::query()
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('user_roles.school_id', $schoolId)
                    ->where('user_roles.user_id', $actorUserId)
                    ->where('user_roles.is_active', true)
                    ->where('roles.code', 'dean')
                    ->whereNotNull('user_roles.department_id')
                    ->pluck('user_roles.department_id')
                    ->map(fn ($id): int => (int) $id)
                    ->filter(fn (int $id): bool => $id > 0)
                    ->values();

                if ($deanDepartmentIds->isEmpty()) {
                    return;
                }

                $q->whereHas('offering.subject', function ($subjectQ) use ($deanDepartmentIds): void {
                    $subjectQ->whereIn('department_id', $deanDepartmentIds->all());
                })->orWhereHas('student.studentProfile', function ($profileQ) use ($deanDepartmentIds, $schoolId): void {
                    $profileQ->where('school_id', $schoolId)
                        ->where(function ($deptQ) use ($deanDepartmentIds): void {
                            $deptQ->whereIn('department_id', $deanDepartmentIds->all())
                                ->orWhereHas('program', function ($programQ) use ($deanDepartmentIds): void {
                                    $programQ->whereIn('department_id', $deanDepartmentIds->all());
                                });
                        });
                });
            })
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $currentUserId = (int) $request->attributes->get('actor_user_id');

        return view('tenant.grade-approval', compact('deanQueue', 'roleCodes', 'currentUserId'));
    }

    public function gradeDraft(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'prelim_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'midterm_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'finals_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $this->gradeWorkflowService->submitDraft(
                schoolId: (int) $request->attributes->get('active_school_id'),
                subjectId: (int) $payload['subject_id'],
                studentUserId: (int) $payload['student_user_id'],
                teacherUserId: (int) $request->attributes->get('actor_user_id'),
                prelimGrade: isset($payload['prelim_grade']) ? (float) $payload['prelim_grade'] : null,
                midtermGrade: isset($payload['midterm_grade']) ? (float) $payload['midterm_grade'] : null,
                finalsGrade: isset($payload['finals_grade']) ? (float) $payload['finals_grade'] : null,
            );

            return back()->with('status', 'Grade draft saved.');
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['grade' => $exception->getMessage()]);
        }
    }

    public function gradeSubmit(Request $request, Grade $grade): RedirectResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['grade' => 'Grade does not belong to your school.']);
        }

        try {
            $this->gradeWorkflowService->submitForDeanApproval($grade);

            return back()->with('status', 'Grade submitted for dean approval.');
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['grade' => $exception->getMessage()]);
        }
    }

    public function gradeDeanDecision(Request $request, Grade $grade): RedirectResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['grade' => 'Grade does not belong to your school.']);
        }

        $payload = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            if ($payload['decision'] === 'approve') {
                $this->gradeWorkflowService->deanApprove(
                    grade: $grade,
                    deanUserId: (int) $request->attributes->get('actor_user_id'),
                );
            } else {
                $this->gradeWorkflowService->deanReject(
                    grade: $grade,
                    deanUserId: (int) $request->attributes->get('actor_user_id'),
                    remarks: $payload['remarks'] ?? null,
                );
            }

            return back()->with('status', 'Grade '.($payload['decision'] === 'approve' ? 'approved' : 'rejected').'.');
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['grade' => $exception->getMessage()]);
        }
    }

    public function gradeFinalize(Request $request, Grade $grade): RedirectResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['grade' => 'Grade does not belong to your school.']);
        }

        try {
            $this->gradeWorkflowService->finalizeByRegistrar(
                grade: $grade,
                registrarUserId: (int) $request->attributes->get('actor_user_id'),
            );

            return back()->with('status', 'Grade finalized.');
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['grade' => $exception->getMessage()]);
        }
    }

    public function gradeRelease(Request $request, Grade $grade): RedirectResponse
    {
        if ((int) $grade->school_id !== (int) $request->attributes->get('active_school_id')) {
            return back()->withErrors(['grade' => 'Grade does not belong to your school.']);
        }

        try {
            $outstandingBalance = (float) Billing::query()
                ->where('school_id', (int) $grade->school_id)
                ->where('student_user_id', (int) $grade->student_user_id)
                ->whereIn('payment_status', ['unpaid', 'partial', 'pending', 'paid_unverified'])
                ->selectRaw('COALESCE(SUM(amount_due), 0) - COALESCE(SUM(amount_paid), 0) AS outstanding')
                ->value('outstanding');
            $outstandingBalance = max(0, round($outstandingBalance, 2));

            $this->gradeWorkflowService->releaseByRegistrar(
                grade: $grade,
                registrarUserId: (int) $request->attributes->get('actor_user_id'),
            );

            if ($outstandingBalance > 0) {
                return back()->with('status', 'Warning: Student has an outstanding balance of P'.number_format($outstandingBalance, 2).'. Grade was still released.');
            }

            return back()->with('status', 'Grade released to student.');
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['grade' => $exception->getMessage()]);
        }
    }

    public function adminPage(Request $request): View
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values()
            ->all();
        $canAccessAdminPage = count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0;
        abort_unless($canAccessAdminPage, 403);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::findOrFail($schoolId);

        $schoolUserIds = UserRole::query()
            ->where('school_id', $schoolId)
            ->distinct()
            ->pluck('user_id');
        $users = User::query()
            ->whereIn('id', $schoolUserIds)
            ->orderBy('full_name')
            ->limit(500)
            ->get();
        $roles = Role::query()->orderBy('name')->get();
        $activeAdminTab = (string) $request->query('tab', 'structure');

        // Curriculum data
        $colleges = College::query()->where('school_id', $schoolId)->orderBy('name')->get();
        $departments = Department::query()->with('college')->where('school_id', $schoolId)->orderBy('name')->get();
        $programs = Program::query()->with('department.college')->where('school_id', $schoolId)->orderBy('name')->get();
        $subjects = Subject::query()
            ->with(['prerequisites:id,code,title'])
            ->where('school_id', $schoolId)
            ->orderBy('code')
            ->orderBy('title')
            ->get();
        $isBrandNewSchool = $departments->isEmpty()
            && $programs->isEmpty()
            && ! Subject::query()->where('school_id', $schoolId)->exists();
        $aiSetupConfigured = app(GroqAcademicSetupService::class)->isConfigured();
        $openAiSetupModal = $request->boolean('ai_setup');
        $aiSetupDepartmentCount = $departments->count();
        $aiSetupProgramCount = $programs->count();
        $aiSetupSubjectCount = (int) Subject::query()->where('school_id', $schoolId)->count();
        $pricePerCourseUnit = $this->resolveGeneralPricePerCourseUnit($schoolId);

        $this->ensureSemesterRowsForSchoolTermConfiguration($schoolId, $school);

        // Academic data
        $academicYears = AcademicYear::query()->where('school_id', $schoolId)->orderByDesc('name')->get();
        $semesters = Semester::query()->where('school_id', $schoolId)->orderByDesc('id')->get();
        $termCodesList = collect((array) $school->term_codes)
            ->map(fn ($tc): string => $this->normalizeTermCode((string) $tc, '1ST'))
            ->filter(fn (string $tc): bool => in_array($tc, $this->allowedTermCodes(), true))
            ->unique()
            ->values()
            ->all();
        $termLabelsList = (array) $school->term_labels;
        $fixedSemesters = collect($termCodesList)
            ->map(function (string $termCode) use ($semesters, $termCodesList, $termLabelsList): ?array {
                $semester = $semesters->first(
                    fn (Semester $item): bool => strtoupper((string) $item->term_code) === $termCode
                );

                if (! $semester) {
                    return null;
                }

                $idx = array_search($termCode, $termCodesList, true);
                $label = $idx !== false && isset($termLabelsList[$idx])
                    ? (string) $termLabelsList[$idx]
                    : $this->termLabel($termCode);

                return [
                    'model' => $semester,
                    'label' => $label !== '' ? $label : $semester->name,
                ];
            })
            ->filter()
            ->values();
        $offerings = SubjectOffering::query()->with(['subject', 'semester', 'teacher'])->where('school_id', $schoolId)->orderByDesc('id')->limit(100)->get();
        $sections = Section::query()->with(['offering.subject'])->where('school_id', $schoolId)->orderByDesc('id')->limit(100)->get();
        $curriculumItems = ProgramCurriculumItem::query()
            ->with(['program.department', 'semester', 'subject.prerequisites:id,code,title'])
            ->where('school_id', $schoolId)
            ->get()
            ->sort(function ($a, $b) {
                if ((int) $a->program_id !== (int) $b->program_id) {
                    return (int) $a->program_id <=> (int) $b->program_id;
                }
                if ((int) $a->year_level !== (int) $b->year_level) {
                    return (int) $a->year_level <=> (int) $b->year_level;
                }
                $orderA = $this->termOrder($a->semester->term_code ?? '');
                $orderB = $this->termOrder($b->semester->term_code ?? '');
                if ($orderA !== $orderB) {
                    return $orderA <=> $orderB;
                }

                return (int) $a->id <=> (int) $b->id;
            })
            ->values();

        $programProspectusesByProgramId = ProgramProspectus::query()
            ->where('school_id', $schoolId)
            ->withCount('items')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('program_id');

        $teachers = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'teacher')
            ->select('users.id', 'users.full_name', 'users.email')
            ->distinct()
            ->orderBy('users.full_name')
            ->get();

        // Classes data (for classes tab)
        $classDayProfiles = ClassDayProfile::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $classGroups = ClassGroup::query()
            ->with(['program', 'semester', 'profile'])
            ->withCount('sessions')
            ->where('school_id', $schoolId)
            ->where('status', '!=', 'archived')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $currentTermCode = strtoupper((string) (
            $request->query('term_code')
            ?? $request->session()->get('tenant_current_term_code')
            ?? '1ST'
        ));
        $currentTermCode = $this->normalizeTermCode($currentTermCode, '1ST');
        $currentTermLabel = $this->termLabel($currentTermCode);
        $classesCanonicalAyDisplayNames = $this->canonicalAcademicYearDisplayNamesById($schoolId);
        $activeAyForClassesHero = $academicYears->firstWhere('status', 'active');
        if ($activeAyForClassesHero !== null) {
            $currentSchoolYearName = (string) ($classesCanonicalAyDisplayNames[(int) $activeAyForClassesHero->id]
                ?? trim((string) $activeAyForClassesHero->name));
        } else {
            $oldestAy = AcademicYear::query()->where('school_id', $schoolId)->orderBy('id')->first();
            $currentSchoolYearName = $oldestAy !== null
                ? (string) ($classesCanonicalAyDisplayNames[(int) $oldestAy->id] ?? trim((string) $oldestAy->name))
                : '';
        }

        $classGroupsActive = $classGroups->values();

        $selectedClassGroupId = max((int) $request->query('class_group_id', 0), 0);
        $selectedClassGroup = $selectedClassGroupId > 0
            ? $classGroups->first(fn (ClassGroup $g): bool => (int) $g->id === $selectedClassGroupId)
            : null;

        $classSessions = $selectedClassGroup
            ? ClassSession::query()
                ->with(['subject', 'teacher', 'classGroup.program', 'classGroup.semester'])
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $selectedClassGroup->id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $selectedTeacherUserId = max((int) $request->query('teacher_user_id', 0), 0);
        $selectedTeacher = $selectedTeacherUserId > 0
            ? $teachers->first(fn ($t): bool => (int) ($t->id ?? 0) === $selectedTeacherUserId)
            : null;

        $teacherWeeklySessions = $selectedTeacher
            ? ClassSession::query()
                ->with(['subject', 'classGroup.program', 'classGroup.semester', 'semester'])
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $selectedTeacherUserId)
                ->when(
                    $selectedClassGroupId > 0,
                    fn ($query) => $query->where('class_group_id', $selectedClassGroupId)
                )
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $latestClassGenerationRun = ClassGenerationRun::query()
            ->where('school_id', $schoolId)
            ->when(
                $selectedClassGroupId > 0,
                fn ($query) => $query->where('class_group_id', $selectedClassGroupId)
            )
            ->orderByDesc('id')
            ->first();

        $subjectTeacherOptions = $subjects
            ->mapWithKeys(fn (Subject $subject): array => [(int) $subject->id => $teachers->values()->all()])
            ->all();

        // Roles/students data
        $userRolesByUserId = UserRole::query()
            ->with(['role', 'department'])
            ->where('school_id', $schoolId)
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->groupBy('user_id');

        $usersWithRoles = $users->map(function (User $user) use ($userRolesByUserId): array {
            return [
                'user' => $user,
                'roles' => $userRolesByUserId->get((int) $user->id, collect())->values(),
            ];
        })->values();

        $managedUsers = $usersWithRoles
            ->reject(function (array $entry): bool {
                return collect($entry['roles'])->contains(function ($userRole): bool {
                    return ($userRole->role->code ?? null) === 'student';
                });
            })
            ->values();

        $studentUsers = $usersWithRoles
            ->filter(function (array $entry): bool {
                return collect($entry['roles'])->contains(function ($userRole): bool {
                    return ($userRole->role->code ?? null) === 'student';
                });
            })
            ->values();

        $studentIds = $studentUsers
            ->pluck('user.id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $studentCurrentEnrollmentLabelByUserId = [];
        if ($studentIds !== []) {
            $latestEnrollmentIdsByStudent = Enrollment::query()
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->whereIn('status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
                ->selectRaw('student_user_id, MAX(id) as latest_enrollment_id')
                ->groupBy('student_user_id')
                ->pluck('latest_enrollment_id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->values()
                ->all();

            if ($latestEnrollmentIdsByStudent !== []) {
                $studentCurrentEnrollmentLabelByUserId = Enrollment::query()
                    ->with(['offering.semester'])
                    ->where('school_id', $schoolId)
                    ->whereIn('id', $latestEnrollmentIdsByStudent)
                    ->get()
                    ->mapWithKeys(function (Enrollment $enrollment): array {
                        $semester = $enrollment->offering?->semester;
                        $termCode = strtoupper((string) ($semester?->term_code ?? ''));
                        $termLabel = $this->shortTermLabel($termCode);
                        $yearLabel = trim((string) ($semester?->name ?? ''));
                        $label = trim($yearLabel.($termLabel !== '' ? ' - '.$termLabel : ''));
                        if ($label === '') {
                            $label = 'Not enrolled';
                        }

                        return [(int) $enrollment->student_user_id => $label];
                    })
                    ->all();
            }
        }

        $enrolledStudentUsers = $studentUsers
            ->filter(function (array $entry) use ($studentCurrentEnrollmentLabelByUserId): bool {
                $userId = (int) ($entry['user']->id ?? 0);

                return ($studentCurrentEnrollmentLabelByUserId[$userId] ?? 'Not enrolled') !== 'Not enrolled';
            })
            ->values();

        $notEnrolledStudentUsers = $studentUsers
            ->reject(function (array $entry) use ($studentCurrentEnrollmentLabelByUserId): bool {
                $userId = (int) ($entry['user']->id ?? 0);

                return ($studentCurrentEnrollmentLabelByUserId[$userId] ?? 'Not enrolled') !== 'Not enrolled';
            })
            ->values();

        $studentProgressMap = [];
        if ($studentIds !== []) {
            $activeEnrollmentStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
            $failedGradeValues = ['F', 'FAILED', 'INC', 'DROP', 'W'];

            $studentUsersById = User::query()
                ->whereIn('id', $studentIds)
                ->get()
                ->keyBy('id');

            $studentProfiles = StudentProfile::query()
                ->with(['program:id,code,name', 'program.department:id,code,name'])
                ->where('school_id', $schoolId)
                ->whereIn('user_id', $studentIds)
                ->get()
                ->keyBy('user_id');

            $allEnrollments = Enrollment::query()
                ->with(['offering.subject:id,code,title,units', 'offering.semester:id,name,term_code', 'section:id,identifier'])
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('student_user_id');

            $activeEnrollments = Enrollment::query()
                ->with(['offering.subject', 'offering.semester'])
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->whereIn('status', $activeEnrollmentStatuses)
                ->orderByDesc('id')
                ->get()
                ->groupBy('student_user_id');

            $allGrades = Grade::query()
                ->with(['offering.subject:id,code,title', 'offering.semester:id,name,term_code'])
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->where('status', 'released')
                ->orderByDesc('id')
                ->get()
                ->groupBy('student_user_id');

            $studentWallets = StudentWallet::query()
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->get()
                ->keyBy('student_user_id');

            $billingData = Billing::query()
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('student_user_id');

            $documentRequests = \App\Models\RegistrarDocumentRequest::query()
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->groupBy('student_user_id');

            $clearances = \App\Models\StudentClearance::query()
                ->with('requirement:id,name')
                ->where('school_id', $schoolId)
                ->whereIn('student_user_id', $studentIds)
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->groupBy('student_user_id');

            foreach ($studentIds as $studentId) {
                $user = $studentUsersById->get($studentId);
                $profile = $studentProfiles->get($studentId);
                $enrollmentsForStudent = collect($activeEnrollments->get($studentId, collect()));
                $allEnrollmentsForStudent = collect($allEnrollments->get($studentId, collect()));
                $gradesForStudent = collect($allGrades->get($studentId, collect()));
                $wallet = $studentWallets->get($studentId);
                $billingsForStudent = collect($billingData->get($studentId, collect()));
                $documentsForStudent = collect($documentRequests->get($studentId, collect()));
                $clearancesForStudent = collect($clearances->get($studentId, collect()));

                $currentTermEnrollments = $enrollmentsForStudent
                    ->filter(fn (Enrollment $enrollment): bool => strtoupper((string) ($enrollment->offering?->semester?->term_code ?? '')) === $currentTermCode)
                    ->values();

                $effectiveCurrentEnrollments = $currentTermEnrollments->isNotEmpty()
                    ? $currentTermEnrollments
                    : $enrollmentsForStudent;

                $effectiveSemesterName = (string) ($effectiveCurrentEnrollments->first()?->offering?->semester?->name ?? ($studentCurrentEnrollmentLabelByUserId[$studentId] ?? 'Not enrolled'));
                $effectiveTermCode = strtoupper((string) ($effectiveCurrentEnrollments->first()?->offering?->semester?->term_code ?? $currentTermCode));
                $effectiveTermLabel = $this->shortTermLabel($effectiveTermCode);

                $enrolledSubjectCount = $effectiveCurrentEnrollments
                    ->pluck('offering.subject_id')
                    ->map(fn ($id): int => (int) $id)
                    ->filter(fn (int $id): bool => $id > 0)
                    ->unique()
                    ->count();

                $passedGrades = $gradesForStudent
                    ->filter(function (Grade $grade) use ($failedGradeValues): bool {
                        return ! in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true);
                    })
                    ->values();

                $passedSubjects = $passedGrades
                    ->map(function (Grade $grade): string {
                        $subject = $grade->offering?->subject;
                        $code = trim((string) ($subject?->code ?? ''));
                        $title = trim((string) ($subject?->title ?? ''));
                        if ($code !== '' && $title !== '') {
                            return $code.' - '.$title;
                        }

                        return $code !== '' ? $code : ($title !== '' ? $title : 'Subject #'.(int) ($subject?->id ?? 0));
                    })
                    ->filter(fn (string $label): bool => trim($label) !== '')
                    ->unique()
                    ->values();

                $currentTermGrades = $gradesForStudent
                    ->filter(fn (Grade $grade): bool => strtoupper((string) ($grade->enrollment?->offering?->semester?->term_code ?? '')) === $currentTermCode)
                    ->values();

                $currentTermFailedCount = $currentTermGrades
                    ->filter(fn (Grade $grade): bool => in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true))
                    ->count();

                $qualificationStatus = 'No current enrollment';
                $qualificationNote = 'Student is not currently enrolled in the active term.';

                if ($enrolledSubjectCount > 0) {
                    if ($currentTermGrades->count() < $enrolledSubjectCount) {
                        $qualificationStatus = 'Pending grades';
                        $qualificationNote = 'Some enrolled subjects do not have released grades yet.';
                    } elseif ($currentTermFailedCount > 0) {
                        $qualificationStatus = 'Not qualified';
                        $qualificationNote = 'Student has failing/incomplete grades in current term subjects.';
                    } else {
                        $isYearBoundary = in_array($currentTermCode, ['4TH', 'SUMMER'], true);
                        $qualificationStatus = $isYearBoundary ? 'Qualified for next year' : 'Qualified for next term';
                        $qualificationNote = 'All currently enrolled subjects are released and passing.';
                    }
                }

                $gradesByTerm = $gradesForStudent->groupBy(function (Grade $grade) {
                    return (string) ($grade->offering?->semester?->name ?? 'Unknown');
                });

                $gradeHistory = [];
                foreach ($gradesByTerm as $termName => $termGrades) {
                    $gradeHistory[] = [
                        'term' => $termName,
                        'grades' => $termGrades->map(function (Grade $grade) use ($failedGradeValues) {
                            return [
                                'subject_code' => (string) ($grade->offering?->subject?->code ?? 'N/A'),
                                'subject_title' => (string) ($grade->offering?->subject?->title ?? 'N/A'),
                                'grade_value' => (string) ($grade->grade_value ?? 'N/A'),
                                'status' => in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true) ? 'failed' : 'passed',
                            ];
                        })->take(20)->values()->all(),
                    ];
                }

                $currentEnrollmentDetails = $effectiveCurrentEnrollments->map(function (Enrollment $enrollment) {
                    return [
                        'subject_code' => (string) ($enrollment->offering?->subject?->code ?? 'N/A'),
                        'subject_title' => (string) ($enrollment->offering?->subject?->title ?? 'N/A'),
                        'section' => (string) ($enrollment->section?->identifier ?? 'N/A'),
                        'units' => (float) ($enrollment->offering?->subject?->units ?? 0),
                        'status' => (string) ($enrollment->status ?? 'unknown'),
                    ];
                })->take(20)->values()->all();

                $totalAmountDue = $billingsForStudent->sum('amount_due') ?? 0;
                $totalAmountPaid = $billingsForStudent->sum('amount_paid') ?? 0;
                $outstandingBalance = max(0, $totalAmountDue - $totalAmountPaid);

                $billingHistory = $billingsForStudent->map(function (Billing $billing) {
                    return [
                        'description' => (string) ($billing->description ?? 'N/A'),
                        'amount_due' => (float) ($billing->amount_due ?? 0),
                        'amount_paid' => (float) ($billing->amount_paid ?? 0),
                        'payment_status' => (string) ($billing->payment_status ?? 'pending'),
                        'due_date' => $billing->due_date ? $billing->due_date->format('Y-m-d') : null,
                    ];
                })->take(10)->values()->all();

                $documentRequestsList = $documentsForStudent->map(function ($doc) {
                    return [
                        'type' => (string) ($doc->document_type_label ?? $doc->document_type ?? 'N/A'),
                        'status' => (string) ($doc->status ?? 'pending'),
                        'fee' => (float) ($doc->fee_amount ?? 0),
                        'created_at' => $doc->created_at ? $doc->created_at->format('Y-m-d') : null,
                    ];
                })->take(10)->values()->all();

                $clearancesList = $clearancesForStudent->map(function ($clearance) {
                    return [
                        'requirement' => (string) ($clearance->requirement?->name ?? 'N/A'),
                        'status' => (string) ($clearance->status ?? 'pending'),
                        'cleared_at' => $clearance->cleared_at ? $clearance->cleared_at->format('Y-m-d') : null,
                    ];
                })->take(10)->values()->all();

                $failedCount = $gradesForStudent->filter(fn (Grade $grade): bool => in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true)
                )->count();

                // Program Progress Roadmap - Course-based from curriculum
                $programProgress = [];
                if ($profile && $profile->program_id) {
                    // Try active prospectus first, then fall back to curriculum items
                    $prospectus = ProgramProspectus::query()
                        ->where('school_id', $schoolId)
                        ->where('program_id', (int) $profile->program_id)
                        ->where('status', 'active')
                        ->orderByDesc('id')
                        ->first();

                    $studentCurriculumItems = collect();
                    if ($prospectus) {
                        $studentCurriculumItems = ProgramProspectusItem::query()
                            ->with(['subject', 'semester'])
                            ->where('program_prospectus_id', (int) $prospectus->id)
                            ->where('status', 'active')
                            ->orderBy('year_level')
                            ->orderBy('semester_id')
                            ->get();
                    }

                    // Fall back to ProgramCurriculumItem if no prospectus or empty
                    if ($studentCurriculumItems->isEmpty()) {
                        $studentCurriculumItems = ProgramCurriculumItem::query()
                            ->with(['subject', 'semester'])
                            ->where('school_id', $schoolId)
                            ->where('program_id', (int) $profile->program_id)
                            ->where('status', 'active')
                            ->orderBy('year_level')
                            ->orderBy('semester_id')
                            ->get();
                    }

                    if ($studentCurriculumItems->isNotEmpty()) {
                        $passedSubjectIds = $passedSubjects->pluck('subject_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
                        $officialProgressStatuses = CurriculumSequenceStatusService::OFFICIAL_ENROLLMENT_STATUSES_FOR_PROGRESS;
                        $currentlyEnrolledSubjectIds = $effectiveCurrentEnrollments
                            ->filter(fn (Enrollment $e): bool => in_array((string) ($e->status ?? ''), $officialProgressStatuses, true))
                            ->map(fn (Enrollment $e): int => (int) ($e->offering?->subject_id ?? 0))
                            ->filter(fn (int $id): bool => $id > 0)
                            ->unique()
                            ->values()
                            ->all();

                        $itemsByYear = $studentCurriculumItems->groupBy('year_level');
                        foreach ($itemsByYear as $yearLevel => $items) {
                            $courses = [];
                            foreach ($items as $item) {
                                $subjectId = (int) ($item->subject_id ?? 0);
                                $isPassed = in_array($subjectId, $passedSubjectIds, true);
                                $isOngoing = in_array($subjectId, $currentlyEnrolledSubjectIds, true);

                                $status = 'not_started';
                                if ($isPassed) {
                                    $status = 'completed';
                                } elseif ($isOngoing) {
                                    $status = 'ongoing';
                                }

                                $courses[] = [
                                    'subject_id' => $subjectId,
                                    'code' => (string) ($item->subject?->code ?? 'N/A'),
                                    'title' => (string) ($item->subject?->title ?? 'N/A'),
                                    'units' => (float) ($item->subject?->units ?? 0),
                                    'term' => (string) ($item->semester?->term_code ?? ''),
                                    'status' => $status,
                                ];
                            }

                            $completedCount = collect($courses)->where('status', 'completed')->count();
                            $totalCount = count($courses);

                            $programProgress[] = [
                                'year' => (string) $yearLevel,
                                'is_current' => (string) ($profile->year_level ?? '') === (string) $yearLevel,
                                'courses' => $courses,
                                'completed_count' => $completedCount,
                                'total_count' => $totalCount,
                                'progress_percent' => $totalCount > 0 ? round(($completedCount / $totalCount) * 100, 0) : 0,
                            ];
                        }
                    }
                }

                $studentProgressMap[$studentId] = [
                    'full_name' => (string) ($user?->full_name ?? 'N/A'),
                    'email' => (string) ($user?->email ?? 'N/A'),
                    'phone' => (string) ($user?->phone ?? 'N/A'),
                    'birth_date' => $user?->birth_date ? $user->birth_date->format('Y-m-d') : null,
                    'age' => $user?->age ?? null,
                    'gender' => $user?->gender === 'other' ? "I'd rather not say" : ucfirst((string) ($user?->gender ?? 'N/A')),
                    'gender_value' => (string) ($user?->gender ?? ''),
                    'birth_date_value' => $user?->birth_date ? $user->birth_date->format('Y-m-d') : '',
                    'address' => (string) ($user?->address ?? 'N/A'),
                    'status' => (string) ($user?->status ?? 'unknown'),
                    'last_login_at' => $user?->last_login_at ? $user->last_login_at->format('Y-m-d H:i') : null,
                    'profile_photo_path' => (string) ($user?->profile_photo_path ?? ''),
                    'student_no' => (string) ($profile?->student_no ?? 'N/A'),
                    'enrollment_label' => trim($effectiveSemesterName.($effectiveTermLabel !== '' ? ' - '.$effectiveTermLabel : '')),
                    'year_level' => (string) ($profile?->year_level ?? 'N/A'),
                    'program_label' => trim((string) (($profile?->program?->code ?? '').' '.($profile?->program?->name ?? ''))),
                    'department_label' => (string) ($profile?->program?->department?->name ?? 'N/A'),
                    'enrolled_subjects_count' => (int) $enrolledSubjectCount,
                    'passed_subjects_count' => (int) $passedSubjects->count(),
                    'failed_subjects_count' => (int) $failedCount,
                    'passed_subjects' => $passedSubjects->take(8)->all(),
                    'qualification_status' => $qualificationStatus,
                    'qualification_note' => $qualificationNote,
                    'current_enrollment' => $currentEnrollmentDetails,
                    'grade_history' => array_slice($gradeHistory, 0, 5),
                    'wallet_balance' => (float) ($wallet?->balance ?? 0),
                    'total_amount_due' => (float) $totalAmountDue,
                    'total_amount_paid' => (float) $totalAmountPaid,
                    'outstanding_balance' => (float) $outstandingBalance,
                    'billing_history' => $billingHistory,
                    'document_requests' => $documentRequestsList,
                    'clearances' => $clearancesList,
                    'financial_status' => $outstandingBalance > 0 ? 'has_balance' : 'cleared',
                    'program_progress' => $programProgress,
                ];
            }
        }

        $teacherSubjectMap = DB::table('teacher_subjects')
            ->where('school_id', $schoolId)
            ->select('teacher_user_id', 'subject_id')
            ->get()
            ->groupBy(fn ($row): int => (int) $row->teacher_user_id)
            ->map(fn ($rows): array => $rows->pluck('subject_id')->map(fn ($id): int => (int) $id)->unique()->values()->all())
            ->all();

        $classesTermSlotsForNav = $this->buildOrderedClassesTermSlots($schoolId, $school);
        $activeAyForNav = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->first();
        $classesTermSlotIndex = $this->findClassesTermSlotIndex(
            $schoolId,
            $school,
            $currentSchoolYearName,
            $currentTermCode,
            $activeAyForNav
        );
        $classesTermCanGoPrevious = $classesTermSlotsForNav->isNotEmpty()
            && $classesTermSlotIndex !== null
            && $classesTermSlotIndex > 0;
        $classesTermCanGoNext = $classesTermSlotsForNav->isNotEmpty();
        $classesTermSlotsPayload = $this->buildClassesTermSlotsPayload($school, $classesTermSlotsForNav);
        $classesTermInitialSlotIndex = (int) ($classesTermSlotIndex ?? 0);

        // Dean per department: keyed by department_id → first active dean's full_name
        $deansByDepartmentId = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->whereNotNull('user_roles.department_id')
            ->where('roles.code', 'dean')
            ->select('user_roles.department_id', 'users.full_name')
            ->orderBy('users.full_name')
            ->get()
            ->groupBy('department_id')
            ->map(fn ($rows) => $rows->pluck('full_name')->filter()->values()->all())
            ->all();

        $canEditStudentPersonal = in_array('school_admin', $roleCodes, true);

        return view('tenant.admin', compact(
            'school',
            'canEditStudentPersonal',
            'users', 'roles', 'subjects', 'offerings', 'teachers',
            'colleges', 'departments', 'programs', 'academicYears', 'semesters', 'fixedSemesters', 'sections', 'curriculumItems',
            'programProspectusesByProgramId',
            'activeAdminTab', 'classGroups', 'classDayProfiles', 'classSessions', 'classGroupsActive',
            'currentTermCode', 'currentTermLabel', 'currentSchoolYearName', 'selectedClassGroupId', 'selectedClassGroup',
            'selectedTeacherUserId', 'selectedTeacher', 'teacherWeeklySessions', 'latestClassGenerationRun',
            'subjectTeacherOptions', 'managedUsers', 'studentUsers', 'enrolledStudentUsers', 'notEnrolledStudentUsers',
            'teacherSubjectMap', 'pricePerCourseUnit',
            'studentCurrentEnrollmentLabelByUserId', 'studentProgressMap',
            'isBrandNewSchool',
            'aiSetupConfigured',
            'openAiSetupModal',
            'aiSetupDepartmentCount',
            'aiSetupProgramCount',
            'aiSetupSubjectCount',
            'classesTermCanGoPrevious', 'classesTermCanGoNext',
            'classesTermSlotsPayload', 'classesTermInitialSlotIndex',
            'deansByDepartmentId'
        ));
    }

    public function adminConfirmClassesTerm(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::findOrFail($schoolId);

        $validated = $request->validate([
            'term_code' => ['required', Rule::in($school->term_codes)],
            'create_next_school_year' => ['sometimes', 'integer', 'min:0'],
            'academic_year_id' => [
                Rule::requiredIf(! $request->integer('create_next_school_year')),
                'nullable',
                'integer',
                'min:1',
                Rule::exists('academic_years', 'id')->where('school_id', $schoolId),
            ],
        ]);

        $termCode = $this->normalizeTermCode((string) $validated['term_code'], '1ST');

        $createNextCount = $request->integer('create_next_school_year', 0);
        if ($createNextCount > 0) {
            for ($i = 0; $i < $createNextCount; $i++) {
                $this->appendFollowingSchoolYearForClasses($schoolId, $school);
            }
            $academicYear = AcademicYear::query()
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->firstOrFail();
        } else {
            $ayId = (int) ($validated['academic_year_id'] ?? 0);
            if ($ayId <= 0) {
                return back()->withErrors(['academic_year_id' => 'Select a valid school year.']);
            }
            $academicYear = AcademicYear::query()
                ->where('school_id', $schoolId)
                ->whereKey($ayId)
                ->firstOrFail();
        }

        $this->applyClassesActiveTerm($school, $academicYear, $termCode);
        $request->session()->put('tenant_current_term_code', $termCode);

        return redirect('/tenant/admin?tab=classes&term_code='.$termCode)
            ->with('status', 'Current term saved.');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array{academic_year_id: int, academic_year_name: string, term_code: string}>  $slots
     * @return array<int, array{academic_year_id: int, academic_year_name: string, term_code: string, term_label: string}>
     */
    private function buildClassesTermSlotsPayload(School $school, \Illuminate\Support\Collection $slots): array
    {
        $termCodes = $school->term_codes;
        $termLabels = $school->term_labels;
        $out = [];
        foreach ($slots as $slot) {
            $tc = (string) $slot['term_code'];
            $idx = array_search($tc, $termCodes, true);
            $termLabel = ($idx !== false && isset($termLabels[$idx]))
                ? (string) $termLabels[$idx]
                : $this->termLabel($tc);
            $out[] = [
                'academic_year_id' => (int) $slot['academic_year_id'],
                'academic_year_name' => (string) $slot['academic_year_name'],
                'term_code' => $tc,
                'term_label' => $termLabel,
            ];
        }

        return $out;
    }

    public function adminClassGroupsPage(Request $request): View
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values()
            ->all();
        $canAccessAdminPage = count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0;
        abort_unless($canAccessAdminPage, 403);

        $schoolId = (int) $request->attributes->get('active_school_id');

        $classGroups = ClassGroup::query()
            ->with(['program', 'semester', 'profile'])
            ->withCount('sessions')
            ->where('school_id', $schoolId)
            ->where('status', '!=', 'archived')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $classGroupsActive = $classGroups->values();

        $sortBy = in_array($request->query('sort'), ['name', 'program', 'year', 'sessions'], true)
            ? $request->query('sort')
            : 'year';
        $sortDir = strtolower((string) $request->query('dir')) === 'desc' ? 'desc' : 'asc';

        $classGroupsActive = match ($sortBy) {
            'name' => $sortDir === 'desc'
                ? $classGroupsActive->sortByDesc(fn (ClassGroup $g): string => strtoupper((string) $g->name))->values()
                : $classGroupsActive->sortBy(fn (ClassGroup $g): string => strtoupper((string) $g->name))->values(),
            'program' => $sortDir === 'desc'
            ? $classGroupsActive->sortByDesc(fn (ClassGroup $g): string => strtoupper(($g->program->code ?? '').' '.($g->program->name ?? '')))->values()
            : $classGroupsActive->sortBy(fn (ClassGroup $g): string => strtoupper(($g->program->code ?? '').' '.($g->program->name ?? '')))->values(),
            'year' => $sortDir === 'desc'
                ? $classGroupsActive->sortByDesc(fn (ClassGroup $g): int => (int) $g->year_level)->values()
                : $classGroupsActive->sortBy(fn (ClassGroup $g): int => (int) $g->year_level)->values(),
            'sessions' => $sortDir === 'desc'
                ? $classGroupsActive->sortByDesc(fn (ClassGroup $g): int => (int) ($g->sessions_count ?? 0))->values()
                : $classGroupsActive->sortBy(fn (ClassGroup $g): int => (int) ($g->sessions_count ?? 0))->values(),
            default => $classGroupsActive,
        };

        return view('tenant.class-groups', compact('classGroupsActive', 'sortBy', 'sortDir'));
    }

    public function adminCreateClassDayProfile(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $payload = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'class_start_time' => ['required', 'date_format:H:i'],
            'class_end_time' => ['required', 'date_format:H:i', 'after:class_start_time'],
            'slot_minutes' => ['nullable', 'integer', 'min:30', 'max:180'],
        ]);

        ClassDayProfile::query()->create([
            'school_id' => $schoolId,
            'name' => trim((string) $payload['name']),
            'class_start_time' => (string) $payload['class_start_time'],
            'class_end_time' => (string) $payload['class_end_time'],
            'slot_minutes' => (int) ($payload['slot_minutes'] ?? 30),
            'days_mask' => [1, 2, 3, 4, 5],
        ]);

        return redirect('/tenant/admin?tab=classes')
            ->with('status', 'Time profile created.');
    }

    public function adminUpdateClassDayProfile(Request $request, ClassDayProfile $profile): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $profile->school_id !== $schoolId) {
            abort(403);
        }

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'class_start_time' => ['required', 'date_format:H:i'],
            'class_end_time' => ['required', 'date_format:H:i', 'after:class_start_time'],
            'slot_minutes' => ['nullable', 'integer', 'min:30', 'max:180'],
            'days_mask' => ['nullable', 'array'],
            'days_mask.*' => ['integer', 'between:1,7'],
        ]);

        $profile->name = trim((string) $payload['name']);
        $profile->class_start_time = (string) $payload['class_start_time'];
        $profile->class_end_time = (string) $payload['class_end_time'];
        $profile->slot_minutes = (int) ($payload['slot_minutes'] ?? 30);
        $profile->days_mask = collect((array) ($payload['days_mask'] ?? []))
            ->map(fn ($day): int => (int) $day)
            ->unique()
            ->sort()
            ->values()
            ->all();
        $profile->save();

        return redirect('/tenant/admin?tab=classes')
            ->with('status', 'Time profile updated.');
    }

    public function adminAddClassDayProfileBreak(Request $request, ClassDayProfile $profile): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $profile->school_id !== $schoolId) {
            abort(403);
        }

        $payload = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $nextSortOrder = (int) (ClassBreakBlock::query()
            ->where('school_id', $schoolId)
            ->where('class_day_profile_id', (int) $profile->id)
            ->max('sort_order') ?? 0) + 1;

        ClassBreakBlock::query()->create([
            'school_id' => $schoolId,
            'class_day_profile_id' => (int) $profile->id,
            'label' => trim((string) $payload['label']),
            'start_time' => (string) $payload['start_time'],
            'end_time' => (string) $payload['end_time'],
            'sort_order' => $nextSortOrder,
        ]);

        return redirect('/tenant/admin?tab=classes')
            ->with('status', 'Break block added.');
    }

    public function adminRemoveClassDayProfileBreak(Request $request, ClassBreakBlock $breakBlock): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $breakBlock->school_id !== $schoolId) {
            abort(403);
        }

        $breakBlock->delete();

        return redirect('/tenant/admin?tab=classes')
            ->with('status', 'Break block removed.');
    }

    public function adminRemoveClassDayProfile(Request $request, ClassDayProfile $profile): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $profile->school_id !== $schoolId) {
            abort(403);
        }

        $isInUse = ClassGroup::query()
            ->where('school_id', $schoolId)
            ->where('day_profile_id', (int) $profile->id)
            ->exists();

        if ($isInUse) {
            return back()->withErrors([
                'profile' => 'This time profile is currently used by one or more class groups.',
            ]);
        }

        $profile->delete();

        return redirect('/tenant/admin?tab=classes')
            ->with('status', 'Time profile deleted.');
    }

    public function adminCreateClassGroup(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $payload = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'year_level' => ['required', 'integer', 'min:1', 'max:8'],
            'name' => ['required', 'string', 'max:80'],
            'day_profile_id' => ['required', 'integer', 'exists:class_day_profiles,id'],
        ]);

        $program = Program::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $payload['program_id'])
            ->exists();
        $dayProfile = ClassDayProfile::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $payload['day_profile_id'])
            ->exists();

        if (! $program || ! $dayProfile) {
            return back()->withErrors(['class_group' => 'Selected program or time profile is invalid for this school.'])->withInput();
        }

        ClassGroup::query()->create([
            'school_id' => $schoolId,
            'program_id' => (int) $payload['program_id'],
            'semester_id' => null,
            'year_level' => (int) $payload['year_level'],
            'name' => trim((string) $payload['name']),
            'day_profile_id' => (int) $payload['day_profile_id'],
            'status' => 'published',
            'student_capacity' => 40,
            'is_enrollment_open' => true,
        ]);

        return redirect('/tenant/admin?tab=classes')
            ->with('status', 'Class group created.');
    }

    public function adminUpdateClassGroupSettings(Request $request, ClassGroup $group): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $group->school_id !== $schoolId) {
            abort(403);
        }

        $payload = $request->validate([
            'student_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'is_enrollment_open' => ['required', 'in:0,1'],
        ]);

        $group->student_capacity = (int) $payload['student_capacity'];
        $group->is_enrollment_open = (int) $payload['is_enrollment_open'] === 1;
        $group->save();

        return redirect()->to(url('/tenant/admin/class-groups'))
            ->with('status', 'Class group settings saved.');
    }

    public function adminArchiveClassGroup(Request $request, ClassGroup $group): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $group->school_id !== $schoolId) {
            abort(403);
        }

        $group->status = 'archived';
        $group->save();

        return redirect('/tenant/admin/class-groups')
            ->with('status', 'Class group archived (deactivated).');
    }

    public function adminAddStructurePage(Request $request): View
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values()
            ->all();
        $canAccessAdminPage = count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0;
        abort_unless($canAccessAdminPage, 403);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $colleges = College::query()->where('school_id', $schoolId)->orderBy('name')->get();
        $departments = Department::query()->with('college')->where('school_id', $schoolId)->orderBy('name')->get();

        return view('tenant.admin-add-structure', compact('colleges', 'departments'));
    }

    public function adminWeeklyTimetablePage(Request $request): View
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values()
            ->all();
        $canAccessAdminPage = count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0;
        abort_unless($canAccessAdminPage, 403);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $currentTermCode = strtoupper((string) (
            $request->query('term_code')
            ?? $request->session()->get('tenant_current_term_code')
            ?? '1ST'
        ));
        $currentTermCode = $this->normalizeTermCode($currentTermCode, '1ST');
        $currentTermLabel = $this->termLabel($currentTermCode);

        $classGroups = ClassGroup::query()
            ->with(['program', 'semester', 'profile'])
            ->withCount('sessions')
            ->where('school_id', $schoolId)
            ->where('status', '!=', 'archived')
            ->orderByDesc('id')
            ->limit(200)
            ->get();
        $classGroupsActive = $classGroups->values();

        $selectedClassGroupId = max((int) $request->query('class_group_id', 0), 0);
        $selectedClassGroup = $selectedClassGroupId > 0
            ? $classGroups->first(fn (ClassGroup $g): bool => (int) $g->id === $selectedClassGroupId)
            : null;

        $classSessions = $selectedClassGroup
            ? ClassSession::query()
                ->with(['subject', 'teacher', 'classGroup.program', 'classGroup.semester'])
                ->where('school_id', $schoolId)
                ->where('class_group_id', (int) $selectedClassGroup->id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $teachers = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'teacher')
            ->select('users.id', 'users.full_name', 'users.email')
            ->distinct()
            ->orderBy('users.full_name')
            ->get();

        $subjects = Subject::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->limit(200)
            ->get();
        $subjectTeacherOptions = $subjects
            ->mapWithKeys(fn (Subject $subject): array => [(int) $subject->id => $teachers->values()->all()])
            ->all();

        return view('tenant.admin-weekly-timetable', compact(
            'classGroupsActive', 'selectedClassGroupId', 'selectedClassGroup', 'classSessions',
            'subjectTeacherOptions', 'currentTermLabel', 'currentTermCode'
        ));
    }

    public function adminAssignClassSessionTeacher(Request $request, int $session): RedirectResponse
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values()
            ->all();
        abort_unless(count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0, 403);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $payload = $request->validate([
            'teacher_user_id' => ['nullable', 'integer'],
        ]);

        $teacherUserId = isset($payload['teacher_user_id']) && (int) $payload['teacher_user_id'] > 0
            ? (int) $payload['teacher_user_id']
            : null;

        try {
            $this->classesSchedulingService->assignSessionTeacher($schoolId, $session, $teacherUserId);
            $classGroupId = (int) (ClassSession::query()
                ->where('school_id', $schoolId)
                ->whereKey($session)
                ->value('class_group_id') ?? 0);
        } catch (\RuntimeException $exception) {
            return $this->redirectToWeeklyTimetable($request, 0)
                ->withErrors(['timetable' => $exception->getMessage()]);
        }

        return $this->redirectToWeeklyTimetable($request, $classGroupId)
            ->with('status', 'Teacher assignment updated.');
    }

    public function adminMoveClassSession(Request $request, int $session): RedirectResponse
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values()
            ->all();
        abort_unless(count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0, 403);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $payload = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
        ]);

        try {
            $this->classesSchedulingService->moveSession(
                schoolId: $schoolId,
                sessionId: $session,
                dayOfWeek: (int) $payload['day_of_week'],
                startTime: (string) $payload['start_time'],
            );
            $classGroupId = (int) (ClassSession::query()
                ->where('school_id', $schoolId)
                ->whereKey($session)
                ->value('class_group_id') ?? 0);
        } catch (\RuntimeException $exception) {
            return $this->redirectToWeeklyTimetable($request, 0)
                ->withErrors(['timetable' => $exception->getMessage()]);
        }

        return $this->redirectToWeeklyTimetable($request, $classGroupId)
            ->with('status', 'Session moved.');
    }

    private function redirectToWeeklyTimetable(Request $request, int $classGroupId): RedirectResponse
    {
        $resolvedGroupId = $classGroupId > 0
            ? $classGroupId
            : max((int) $request->input('class_group_id', 0), (int) $request->query('class_group_id', 0));

        $query = [];
        if ($resolvedGroupId > 0) {
            $query['class_group_id'] = $resolvedGroupId;
        }
        $termCode = $request->input('term_code') ?? $request->query('term_code');
        if ($termCode) {
            $query['term_code'] = $termCode;
        }

        $url = '/tenant/admin/classes/timetable';
        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return redirect($url);
    }

    public function adminTeacherSchedulePage(Request $request): View
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values()
            ->all();
        $canAccessAdminPage = count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0;
        abort_unless($canAccessAdminPage, 403);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $currentTermCode = strtoupper((string) (
            $request->query('term_code')
            ?? $request->session()->get('tenant_current_term_code')
            ?? '1ST'
        ));
        $currentTermCode = $this->normalizeTermCode($currentTermCode, '1ST');
        $currentTermLabel = $this->termLabel($currentTermCode);

        $teachers = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'teacher')
            ->select('users.id', 'users.full_name', 'users.email')
            ->distinct()
            ->orderBy('users.full_name')
            ->get();

        $selectedTeacherUserId = max((int) $request->query('teacher_user_id', 0), 0);
        $selectedTeacher = $selectedTeacherUserId > 0
            ? $teachers->first(fn ($t): bool => (int) ($t->id ?? 0) === $selectedTeacherUserId)
            : null;
        $selectedClassGroupId = max((int) $request->query('class_group_id', 0), 0);

        $teacherWeeklySessions = $selectedTeacher
            ? ClassSession::query()
                ->with(['subject', 'classGroup.program', 'classGroup.semester', 'semester'])
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $selectedTeacherUserId)
                ->when(
                    $selectedClassGroupId > 0,
                    fn ($query) => $query->where('class_group_id', $selectedClassGroupId)
                )
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        return view('tenant.admin-teacher-schedule', compact(
            'teachers', 'selectedTeacherUserId', 'selectedTeacher',
            'selectedClassGroupId', 'teacherWeeklySessions', 'currentTermLabel', 'currentTermCode'
        ));
    }

    public function adminSetCurrentTerm(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'school_year' => ['required', 'regex:/^\d{4}\s*-\s*\d{4}$/'],
            'term_code' => ['required', Rule::in($this->allowedTermCodes())],
        ]);

        preg_match('/^(\d{4})\s*-\s*(\d{4})$/', $payload['school_year'], $matches);
        $startYear = isset($matches[1]) ? (int) $matches[1] : null;
        $endYear = isset($matches[2]) ? (int) $matches[2] : null;

        if (! $startYear || ! $endYear || ($endYear - $startYear) !== 1) {
            return back()->withErrors(['school_year' => 'School year must be exactly 1 year (e.g. 2026-2027).']);
        }

        $schoolYearName = $startYear.'-'.$endYear;

        $academicYear = AcademicYear::query()->firstOrCreate(
            [
                'school_id' => $schoolId,
                'name' => $schoolYearName,
            ],
            [
                'start_date' => sprintf('%04d-06-01', $startYear),
                'end_date' => sprintf('%04d-05-31', $endYear),
                'status' => 'planned',
            ]
        );

        $termCode = $payload['term_code'];

        $school = School::findOrFail($schoolId);
        $this->applyClassesActiveTerm($school, $academicYear, $termCode);

        $request->session()->put('tenant_current_term_code', $termCode);

        return redirect('/tenant/admin?tab=classes&term_code='.$termCode)
            ->with('status', 'Current term updated.');
    }

    public function adminAdvanceCurrentTerm(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $payload = $request->validate([
            'direction' => ['required', 'in:next,previous'],
        ]);
        $school = School::findOrFail($schoolId);

        $slots = $this->buildOrderedClassesTermSlots($schoolId, $school);
        if ($slots->isEmpty()) {
            return back()->withErrors(['term' => 'Add at least one academic year before changing the current term.']);
        }

        $activeAy = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->first();
        $classesCanonicalAyDisplayNames = $this->canonicalAcademicYearDisplayNamesById($schoolId);
        $currentSchoolYearName = $activeAy !== null
            ? (string) ($classesCanonicalAyDisplayNames[(int) $activeAy->id] ?? trim((string) $activeAy->name))
            : '';
        $sessionTerm = strtoupper((string) ($request->session()->get('tenant_current_term_code') ?? '1ST'));
        $currentTermCode = $this->normalizeTermCode($sessionTerm, '1ST');

        $idx = $this->findClassesTermSlotIndex(
            $schoolId,
            $school,
            $currentSchoolYearName,
            $currentTermCode,
            $activeAy
        );
        if ($idx === null) {
            $idx = 0;
        }

        if ($payload['direction'] === 'previous') {
            if ($idx <= 0) {
                return back()->withErrors(['term' => 'Already at the first term.']);
            }
            $targetIdx = $idx - 1;
        } else {
            if ($idx >= $slots->count() - 1) {
                $this->appendFollowingSchoolYearForClasses($schoolId, $school);
                $slots = $this->buildOrderedClassesTermSlots($schoolId, $school);
            }
            $targetIdx = $idx + 1;
            if ($targetIdx >= $slots->count()) {
                return back()->withErrors(['term' => 'Could not advance to the next term. Create the next school year in Academic Years if this persists.']);
            }
        }

        $target = $slots->get($targetIdx);
        $academicYear = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $target['academic_year_id'])
            ->first();
        if ($academicYear === null) {
            return back()->withErrors(['term' => 'Invalid academic year for the selected term.']);
        }
        $termCode = (string) $target['term_code'];
        $this->applyClassesActiveTerm($school, $academicYear, $termCode);
        $request->session()->put('tenant_current_term_code', $termCode);

        return redirect('/tenant/admin?tab=classes&term_code='.$termCode)
            ->with('status', 'Current term updated.');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\AcademicYear>  $yearsAscendingId
     * @return array<int, string> academic_year_id => label
     */
    private function canonicalSchoolYearLabelsForOrderedAcademicYears(\Illuminate\Support\Collection $yearsAscendingId): array
    {
        if ($yearsAscendingId->isEmpty()) {
            return [];
        }

        $first = $yearsAscendingId->first();
        $startDate = $first->start_date;
        $anchor = $this->inferSchoolYearStartYearForClassesDisplay(
            $startDate instanceof \DateTimeInterface ? $startDate : null,
            (string) ($first->name ?? ''),
        );

        $out = [];
        foreach ($yearsAscendingId->values() as $i => $year) {
            $y0 = $anchor + (int) $i;
            $out[(int) $year->id] = $y0.'-'.($y0 + 1);
        }

        return $out;
    }

    /**
     * Canonical school-year labels for the Classes term navigator: consecutive YYYY-(Y+1)
     * by academic year row order (id), anchored from the first row's start_date (June rule) or name prefix.
     * Stored {@link AcademicYear::$name} is ignored for display so mis-typed ranges (e.g. 2026-2029) do not appear in the hero.
     *
     * @return array<int, string> academic_year_id => label
     */
    private function canonicalAcademicYearDisplayNamesById(int $schoolId): array
    {
        $years = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->orderBy('id')
            ->get(['id', 'name', 'start_date']);

        return $this->canonicalSchoolYearLabelsForOrderedAcademicYears($years);
    }

    /**
     * Infer the starting calendar year of a school-year label (e.g. 2026 for 2026-2027) for Classes UI.
     * June–December starts map to that calendar year; Jan–May map to the previous year (typical PH June–May cycle).
     */
    private function inferSchoolYearStartYearForClassesDisplay(?\DateTimeInterface $startDate, string $dbName): int
    {
        if ($startDate !== null) {
            $y = (int) $startDate->format('Y');
            $m = (int) $startDate->format('n');

            return $m >= 6 ? $y : $y - 1;
        }

        $trim = trim($dbName);
        if (preg_match('/^(\d{4})\b/', $trim, $m)) {
            return (int) $m[1];
        }

        return (int) now()->format('Y');
    }

    /**
     * All academic years × school term slots in chronological order (AY id, then term order).
     *
     * @return \Illuminate\Support\Collection<int, array{academic_year_id: int, academic_year_name: string, term_code: string}>
     */
    private function buildOrderedClassesTermSlots(int $schoolId, School $school): \Illuminate\Support\Collection
    {
        $years = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->orderBy('id')
            ->get();

        $displayById = $this->canonicalSchoolYearLabelsForOrderedAcademicYears($years);

        $slots = collect();
        foreach ($years as $year) {
            foreach ($school->term_codes as $termCode) {
                $tc = $this->normalizeTermCode((string) $termCode, '1ST');
                $slots->push([
                    'academic_year_id' => (int) $year->id,
                    'academic_year_name' => (string) ($displayById[(int) $year->id] ?? $year->name),
                    'term_code' => $tc,
                ]);
            }
        }

        return $slots;
    }

    private function findClassesTermSlotIndex(
        int $schoolId,
        School $school,
        string $currentSchoolYearName,
        string $currentTermCode,
        ?AcademicYear $activeAcademicYear,
    ): ?int {
        $slots = $this->buildOrderedClassesTermSlots($schoolId, $school);
        if ($slots->isEmpty()) {
            return null;
        }

        $termCode = $this->normalizeTermCode($currentTermCode, '1ST');

        if ($activeAcademicYear !== null) {
            $inProgress = Semester::query()
                ->where('school_id', $schoolId)
                ->where('academic_year_id', (int) $activeAcademicYear->id)
                ->where('status', 'in_progress')
                ->get()
                ->sortBy(fn (Semester $s): int => $this->curriculumSequenceStatusService->termSlotSortOrder((string) ($s->term_code ?? '')))
                ->first();
            if ($inProgress !== null) {
                $termCode = $this->normalizeTermCode((string) $inProgress->term_code, $termCode);
            }
        }

        foreach ($slots as $i => $slot) {
            if ((int) $slot['academic_year_id'] === (int) ($activeAcademicYear?->id ?? 0)
                && strtoupper((string) $slot['term_code']) === $termCode) {
                return (int) $i;
            }
        }

        foreach ($slots as $i => $slot) {
            if (trim((string) $slot['academic_year_name']) === trim($currentSchoolYearName)
                && strtoupper((string) $slot['term_code']) === $termCode) {
                return (int) $i;
            }
        }

        return null;
    }

    /**
     * Mark one academic year active and one semester in_progress for the Classes dashboard / scheduling context.
     */
    private function applyClassesActiveTerm(School $school, AcademicYear $academicYear, string $termCode): void
    {
        $schoolId = (int) $school->id;
        $termCode = $this->normalizeTermCode($termCode, '1ST');

        AcademicYear::query()
            ->where('school_id', $schoolId)
            ->where('id', '!=', (int) $academicYear->id)
            ->where('status', 'active')
            ->update(['status' => 'planned']);

        $academicYear->status = 'active';
        $academicYear->save();

        $termLabels = $school->term_labels;
        $termCodes = $school->term_codes;
        $labelIndex = array_search($termCode, $termCodes, true);
        $defaultName = $labelIndex !== false && isset($termLabels[$labelIndex])
            ? (string) $termLabels[$labelIndex]
            : $this->termLabel($termCode);

        Semester::firstOrCreate(
            [
                'school_id' => $schoolId,
                'academic_year_id' => (int) $academicYear->id,
                'term_code' => $termCode,
            ],
            [
                'name' => $defaultName,
                'start_date' => $academicYear->start_date ?? now(),
                'end_date' => $academicYear->end_date ?? now()->addMonths(5),
                'status' => 'planned',
            ]
        );

        Semester::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', (int) $academicYear->id)
            ->where('term_code', '!=', $termCode)
            ->whereIn('status', ['in_progress', 'active'])
            ->update(['status' => 'planned']);

        Semester::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', (int) $academicYear->id)
            ->where('term_code', $termCode)
            ->update(['status' => 'in_progress']);
    }

    private function appendFollowingSchoolYearForClasses(int $schoolId, School $school): void
    {
        $last = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->first();
        if ($last === null) {
            return;
        }

        $displayById = $this->canonicalAcademicYearDisplayNamesById($schoolId);
        $lastLabel = $displayById[(int) $last->id] ?? null;
        if ($lastLabel === null || ! preg_match('/^(\d{4})-(\d{4})$/', $lastLabel, $matches)) {
            return;
        }

        $startYear = (int) $matches[1] + 1;
        $schoolYearName = $startYear.'-'.($startYear + 1);

        $academicYear = AcademicYear::query()->firstOrCreate(
            [
                'school_id' => $schoolId,
                'name' => $schoolYearName,
            ],
            [
                'start_date' => sprintf('%04d-06-01', $startYear),
                'end_date' => sprintf('%04d-05-31', $startYear + 1),
                'status' => 'planned',
            ]
        );

        $termCodes = $school->term_codes;
        $termLabels = $school->term_labels;
        foreach ($termCodes as $i => $tc) {
            $tcNorm = $this->normalizeTermCode((string) $tc, '1ST');
            $label = isset($termLabels[$i]) ? (string) $termLabels[$i] : $this->termLabel($tcNorm);
            Semester::firstOrCreate(
                [
                    'school_id' => $schoolId,
                    'academic_year_id' => (int) $academicYear->id,
                    'term_code' => $tcNorm,
                ],
                [
                    'name' => $label,
                    'start_date' => $academicYear->start_date ?? now(),
                    'end_date' => $academicYear->end_date ?? now()->addMonths(5),
                    'status' => 'planned',
                ]
            );
        }
    }

    /**
     * Ensure an academic year exists and each term slot from the school's term system has a semester row.
     * Curriculum planner and forms require real semester IDs; saving "Semester system" alone does not create rows.
     */
    private function ensureSemesterRowsForSchoolTermConfiguration(int $schoolId, School $school): void
    {
        $academicYear = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'planned' THEN 1 WHEN 'closed' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->first();

        if ($academicYear === null) {
            $now = now();
            $month = (int) $now->format('n');
            $startYear = (int) $now->format('Y');
            if ($month < 6) {
                $startYear--;
            }
            $name = $startYear.'-'.($startYear + 1);
            $academicYear = AcademicYear::query()->firstOrCreate(
                [
                    'school_id' => $schoolId,
                    'name' => $name,
                ],
                [
                    'start_date' => sprintf('%04d-06-01', $startYear),
                    'end_date' => sprintf('%04d-05-31', $startYear + 1),
                    'status' => 'planned',
                ]
            );
        }

        $termCodes = (array) $school->term_codes;
        $termLabels = (array) $school->term_labels;

        foreach ($termCodes as $i => $tc) {
            $tcNorm = $this->normalizeTermCode((string) $tc, '1ST');
            $label = isset($termLabels[$i]) ? (string) $termLabels[$i] : $this->termLabel($tcNorm);

            Semester::firstOrCreate(
                [
                    'school_id' => $schoolId,
                    'academic_year_id' => (int) $academicYear->id,
                    'term_code' => $tcNorm,
                ],
                [
                    'name' => $label,
                    'start_date' => $academicYear->start_date,
                    'end_date' => $academicYear->end_date,
                    'status' => 'planned',
                ]
            );
        }
    }

    public function updateTermSystem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'term_system' => 'required|in:semester,trimester,quarter',
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::findOrFail($schoolId);

        $hadSemesters = Semester::query()->where('school_id', $schoolId)->exists();
        $systemChanged = ($school->term_system ?? 'semester') !== $validated['term_system'];

        $school->update($validated);
        $school->refresh();
        $this->ensureSemesterRowsForSchoolTermConfiguration($schoolId, $school);

        if ($hadSemesters && $systemChanged) {
            return back()->with('warning',
                'Term system updated. Please review your existing semesters to ensure they align with the new system.');
        }

        return back()->with('success', 'Term system updated successfully.');
    }

    public function adminGenerateSemesterSchedules(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        $semester = Semester::query()
            ->where('school_id', $schoolId)
            ->find((int) $payload['semester_id']);
        if ($semester === null) {
            return back()->withErrors(['semester_id' => 'Selected semester does not belong to your school.']);
        }

        try {
            $report = $this->classesSchedulingService->generateForSemester(
                schoolId: $schoolId,
                semesterId: (int) $semester->id,
                actorUserId: $actorUserId,
            );

            return redirect('/tenant/admin?tab=classes&term_code='.strtoupper((string) $semester->term_code))
                ->with('status', 'Schedules generated for semester.')
                ->with('classes_generate_report', $report);
        } catch (\RuntimeException $exception) {
            return redirect('/tenant/admin?tab=classes&term_code='.strtoupper((string) $semester->term_code))
                ->withErrors(['classes_generate' => $exception->getMessage()]);
        }
    }

    public function adminClearAllGeneratedSchedules(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $deletedDraftSessions = ClassSession::query()
            ->where('school_id', $schoolId)
            ->where('status', 'draft')
            ->delete();

        ClassGenerationRun::query()
            ->where('school_id', $schoolId)
            ->delete();

        return redirect('/tenant/admin?tab=classes')
            ->with('status', 'Cleared generated schedules. Removed '.(int) $deletedDraftSessions.' draft sessions.');
    }

    public function adminAssignRole(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $roleCode = (string) (Role::query()->whereKey((int) $payload['role_id'])->value('code') ?? '');
        $departmentId = isset($payload['department_id']) ? (int) $payload['department_id'] : null;

        if ($roleCode === 'dean') {
            if (! $departmentId || $departmentId <= 0) {
                return back()->withErrors(['department_id' => 'Department is required when assigning dean role.'])->withInput();
            }

            $departmentBelongsToSchool = Department::query()
                ->where('school_id', $schoolId)
                ->whereKey($departmentId)
                ->exists();
            if (! $departmentBelongsToSchool) {
                return back()->withErrors(['department_id' => 'Department does not belong to your school.'])->withInput();
            }
        } else {
            $departmentId = null;
        }

        UserRole::query()->updateOrCreate(
            [
                'user_id' => (int) $payload['user_id'],
                'school_id' => $schoolId,
                'role_id' => (int) $payload['role_id'],
            ],
            [
                'department_id' => $departmentId,
                'is_active' => true,
                'assigned_by_user_id' => $actorUserId,
                'assigned_at' => now(),
            ]
        );
        if ($roleCode === 'school_admin') {
            $this->assignAllNonStudentRolesForSchoolAdmin(
                schoolId: $schoolId,
                userId: (int) $payload['user_id'],
                actorUserId: $actorUserId,
            );
        }

        return back()->with('status', 'Role assigned.');
    }

    public function adminAssignRolesBulk(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'dean_department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $selectedRoleIds = collect($payload['role_ids'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $selectedRoleCodes = Role::query()
            ->whereIn('id', $selectedRoleIds->all())
            ->pluck('code')
            ->map(fn ($code): string => (string) $code)
            ->all();
        $deanDepartmentId = isset($payload['dean_department_id']) ? (int) $payload['dean_department_id'] : null;

        if (in_array('dean', $selectedRoleCodes, true)) {
            if (! $deanDepartmentId || $deanDepartmentId <= 0) {
                return back()->withErrors([
                    'dean_department_id' => 'Please choose a department when assigning dean role.',
                ])->withInput();
            }

            $departmentBelongsToSchool = Department::query()
                ->where('school_id', $schoolId)
                ->whereKey($deanDepartmentId)
                ->exists();
            if (! $departmentBelongsToSchool) {
                return back()->withErrors([
                    'dean_department_id' => 'Selected department does not belong to your school.',
                ])->withInput();
            }
        }

        if (in_array('school_admin', $selectedRoleCodes, true)) {
            $this->assignAllNonStudentRolesForSchoolAdmin(
                schoolId: $schoolId,
                userId: (int) $payload['user_id'],
                actorUserId: $actorUserId,
            );

            return back()->with('status', 'School admin defaults applied: all non-student roles activated.');
        }

        foreach ($selectedRoleIds as $roleId) {
            $roleCode = (string) (Role::query()->whereKey($roleId)->value('code') ?? '');
            UserRole::query()->updateOrCreate(
                [
                    'user_id' => (int) $payload['user_id'],
                    'school_id' => $schoolId,
                    'role_id' => $roleId,
                ],
                [
                    'department_id' => $roleCode === 'dean' ? $deanDepartmentId : null,
                    'is_active' => true,
                    'assigned_by_user_id' => $actorUserId,
                    'assigned_at' => now(),
                ]
            );
        }

        $deactivateQuery = UserRole::query()
            ->where('user_id', (int) $payload['user_id'])
            ->where('school_id', $schoolId);

        if ($selectedRoleIds->isNotEmpty()) {
            $deactivateQuery->whereNotIn('role_id', $selectedRoleIds->all());
        }

        $deactivateQuery->update(['is_active' => false]);

        return back()->with('status', 'School staffs updated.');
    }

    public function adminSyncTeacherSubjects(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['integer', 'distinct', 'exists:subjects,id'],
        ]);

        $teacherUserId = (int) $payload['user_id'];
        $selectedSubjectIds = collect($payload['subject_ids'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $belongsToSchool = UserRole::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $teacherUserId)
            ->exists();
        if (! $belongsToSchool) {
            return back()->withErrors(['teacher_subjects' => 'Selected user does not belong to your school.']);
        }

        $isActiveTeacher = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', $teacherUserId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'teacher')
            ->exists();
        if (! $isActiveTeacher) {
            return back()->withErrors(['teacher_subjects' => 'Selected user must have an active teacher role.']);
        }

        $ownedSubjectIds = Subject::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $selectedSubjectIds->all())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values();
        if ($ownedSubjectIds->count() !== $selectedSubjectIds->count()) {
            return back()->withErrors(['teacher_subjects' => 'One or more selected subjects do not belong to this school.']);
        }

        DB::transaction(function () use ($schoolId, $actorUserId, $teacherUserId, $selectedSubjectIds): void {
            DB::table('teacher_subjects')
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $teacherUserId)
                ->when(
                    $selectedSubjectIds->isNotEmpty(),
                    fn ($query) => $query->whereNotIn('subject_id', $selectedSubjectIds->all())
                )
                ->delete();

            if ($selectedSubjectIds->isEmpty()) {
                return;
            }

            $now = now();
            $rows = $selectedSubjectIds
                ->map(fn (int $subjectId): array => [
                    'school_id' => $schoolId,
                    'teacher_user_id' => $teacherUserId,
                    'subject_id' => $subjectId,
                    'assigned_by_user_id' => $actorUserId,
                    'assigned_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all();

            DB::table('teacher_subjects')->upsert(
                $rows,
                ['school_id', 'teacher_user_id', 'subject_id'],
                ['assigned_by_user_id', 'assigned_at', 'updated_at']
            );
        });

        return back()->with('status', 'Teachable subjects updated.');
    }

    public function adminCreateStudent(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'first_name'     => ['required', 'string', 'max:60'],
            'middle_name'    => ['nullable', 'string', 'max:60'],
            'last_name'      => ['required', 'string', 'max:60'],
            'suffix'         => ['nullable', 'string', 'max:20'],
            'applicant_type' => ['required', 'in:new_applicant,transferee'],
            'email'          => ['required', 'email', 'max:190', 'unique:users,email'],
            'password'       => ['required', 'string', 'min:8', 'confirmed'],
            'phone'          => ['nullable', 'string', 'max:40'],
            'birth_date'     => ['nullable', 'date'],
            'gender'         => ['nullable', 'in:male,female,other'],
            'address'        => ['nullable', 'string', 'max:255'],
            'student_no'     => ['nullable', 'string', 'max:60'],
            'program_id'     => ['nullable', 'integer', 'exists:programs,id'],
            'year_level'     => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $firstName = trim((string) $payload['first_name']);
        $middleName = trim((string) ($payload['middle_name'] ?? ''));
        $lastName = trim((string) $payload['last_name']);
        $suffix = trim((string) ($payload['suffix'] ?? ''));
        $nameParts = array_values(array_filter([$firstName, $middleName, $lastName, $suffix], fn (string $v): bool => $v !== ''));
        $fullName = trim(implode(' ', $nameParts));

        $user = User::query()->create([
            'full_name'      => $fullName,
            'email'          => $payload['email'],
            'password_hash'  => Hash::make($payload['password']),
            'status'         => 'active',
            'applicant_type' => (string) $payload['applicant_type'],
            'phone'          => $payload['phone'] ?? null,
            'birth_date'     => $payload['birth_date'] ?? null,
            'gender'         => $payload['gender'] ?? null,
            'address'        => $payload['address'] ?? null,
        ]);

        $studentRole = Role::query()->where('code', 'student')->first();
        if ($studentRole !== null) {
            UserRole::query()->updateOrCreate(
                [
                    'user_id'   => (int) $user->id,
                    'school_id' => $schoolId,
                    'role_id'   => (int) $studentRole->id,
                ],
                [
                    'is_active'            => true,
                    'assigned_by_user_id'  => $actorUserId,
                    'assigned_at'          => now(),
                ]
            );
        }

        StudentProfile::query()->updateOrCreate(
            ['school_id' => $schoolId, 'user_id' => (int) $user->id],
            [
                'student_no' => filled($payload['student_no'] ?? null) ? trim((string) $payload['student_no']) : null,
                'program_id' => filled($payload['program_id'] ?? null) ? (int) $payload['program_id'] : null,
                'year_level' => filled($payload['year_level'] ?? null) ? (int) $payload['year_level'] : null,
            ]
        );

        return redirect(url('/tenant/admin?tab=students'))
            ->with('status', 'Student account created successfully.');
    }

    public function adminUpdateStudentPersonal(Request $request, User $user): \Illuminate\Http\JsonResponse
    {
        $this->assertStaffStudentPersonalMutation($request, $user);

        $payload = $request->validate([
            'admin_password' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,'.(int) $user->id],
            'phone' => ['nullable', 'string', 'max:40'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $this->verifyActorPassword($request, (string) $payload['admin_password']);

        $user->email = (string) $payload['email'];
        $user->phone = filled($payload['phone'] ?? null) ? trim((string) $payload['phone']) : null;
        $user->birth_date = $payload['birth_date'] ?? null;
        $user->gender = filled($payload['gender'] ?? null) ? (string) $payload['gender'] : null;
        $user->address = filled($payload['address'] ?? null) ? trim((string) $payload['address']) : null;
        $user->save();

        $genderLabel = $user->gender === 'other'
            ? "I'd rather not say"
            : ($user->gender ? ucfirst((string) $user->gender) : 'N/A');
        $birthDateLabel = $user->birth_date
            ? $user->birth_date->format('M d, Y').($user->age ? ' ('.$user->age.' years)' : '')
            : null;

        return response()->json([
            'message' => 'Student personal information updated.',
            'student' => [
                'email' => (string) $user->email,
                'phone' => (string) ($user->phone ?? ''),
                'birth_date' => $birthDateLabel,
                'birth_date_value' => $user->birth_date ? $user->birth_date->format('Y-m-d') : '',
                'gender' => $genderLabel,
                'gender_value' => (string) ($user->gender ?? ''),
                'address' => (string) ($user->address ?? ''),
            ],
        ]);
    }

    public function adminResetStudentPassword(Request $request, User $user): \Illuminate\Http\JsonResponse
    {
        $this->assertStaffStudentPersonalMutation($request, $user);

        $payload = $request->validate([
            'admin_password' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'min:8', 'max:200', 'confirmed'],
        ]);

        $roleCodes = array_map('strtolower', (array) $request->attributes->get('role_codes', []));
        if (! in_array('school_admin', $roleCodes, true)) {
            abort(403, 'Only school administrators can reset student passwords.');
        }

        $this->verifyActorPassword($request, (string) $payload['admin_password']);

        $user->password_hash = Hash::make((string) $payload['password']);
        $user->save();

        return response()->json([
            'message' => 'Student password has been reset.',
        ]);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    private function assertStaffStudentPersonalMutation(Request $request, User $user): void
    {
        $roleCodes = array_map('strtolower', (array) $request->attributes->get('role_codes', []));
        $canEdit = in_array('school_admin', $roleCodes, true) || in_array('registrar', $roleCodes, true);
        if (! $canEdit) {
            abort(403, 'You do not have permission to edit student personal information.');
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        $isStudent = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', (int) $user->id)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->exists();
        if (! $isStudent) {
            abort(422, 'User is not an active student in this school.');
        }
    }

    private function verifyActorPassword(Request $request, string $password): void
    {
        $actorId = (int) $request->attributes->get('actor_user_id');
        $actor = User::query()->find($actorId);
        if ($actor === null || ! Hash::check($password, (string) $actor->password_hash)) {
            throw ValidationException::withMessages([
                'admin_password' => 'Your password is incorrect.',
            ]);
        }
    }

    public function adminCreateUser(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
        ]);

        $user = User::query()->create([
            'full_name' => $payload['full_name'],
            'email' => $payload['email'],
            'password_hash' => Hash::make($payload['password']),
            'status' => 'active',
            'phone' => $payload['phone'] ?? null,
        ]);

        if (isset($payload['role_id'])) {
            $initialRoleCode = (string) (Role::query()->whereKey((int) $payload['role_id'])->value('code') ?? '');
            if ($initialRoleCode === 'dean') {
                return back()->withErrors([
                    'role_id' => 'Dean role must be assigned with a department via "Assign School Staff to User".',
                ])->withInput();
            }

            UserRole::query()->updateOrCreate(
                [
                    'user_id' => (int) $user->id,
                    'school_id' => $schoolId,
                    'role_id' => (int) $payload['role_id'],
                ],
                [
                    'is_active' => true,
                    'assigned_by_user_id' => $actorUserId,
                    'assigned_at' => now(),
                ]
            );

            $roleCode = Role::query()->whereKey((int) $payload['role_id'])->value('code');
            if ($roleCode === 'school_admin') {
                $this->assignAllNonStudentRolesForSchoolAdmin(
                    schoolId: $schoolId,
                    userId: (int) $user->id,
                    actorUserId: $actorUserId,
                );
            }
        }

        return back()->with('status', 'User account created'.(isset($payload['role_id']) ? ' and role assigned.' : '.'));
    }

    public function adminUpdateUserStatus(Request $request, User $user): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $roleCodes = (array) ($request->attributes->get('role_codes') ?? []);

        $isSchoolAdmin = in_array('school_admin', $roleCodes, true);
        $isRegistrar = in_array('registrar_staff', $roleCodes, true) || in_array('registrar', $roleCodes, true);
        if (! $isSchoolAdmin && ! $isRegistrar) {
            return back()->withErrors(['permission' => 'Only registrar or school admin can update account status.']);
        }

        $belongsToSchool = UserRole::query()
            ->where('school_id', $schoolId)
            ->where('user_id', (int) $user->id)
            ->exists();
        if (! $belongsToSchool) {
            return back()->withErrors(['user' => 'User does not belong to your school.']);
        }

        $isStudentAccount = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', (int) $user->id)
            ->where('roles.code', 'student')
            ->exists();
        if ($isRegistrar && ! $isStudentAccount) {
            return back()->withErrors(['user' => 'Registrar can only activate/deactivate student accounts.']);
        }

        $payload = $request->validate([
            'status' => ['required', 'in:active,disabled,inactive'],
        ]);

        $targetStatus = (string) $payload['status'];
        if ($targetStatus === 'inactive') {
            $targetStatus = 'disabled';
        }

        $user->status = $targetStatus;
        $user->save();

        if ($targetStatus === 'active') {
            $request->session()->forget('pending_student_activation');
        }

        return back()->with('status', 'Account status updated to '.$targetStatus.'.');
    }

    public function adminUpdateUserRoleStatus(Request $request, UserRole $userRole): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        if ((int) $userRole->school_id !== $schoolId) {
            abort(404);
        }

        $payload = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $userRole->loadMissing('role');
        $roleCode = (string) ($userRole->role?->code ?? '');
        if ($roleCode === 'dean' && (bool) $payload['is_active'] && ! $userRole->department_id) {
            return back()->withErrors([
                'role_status' => 'Dean role requires a department. Please assign the dean with a department first.',
            ]);
        }

        $userRole->is_active = (bool) $payload['is_active'];
        $userRole->assigned_by_user_id = $actorUserId > 0 ? $actorUserId : $userRole->assigned_by_user_id;
        $userRole->assigned_at = now();
        $userRole->save();

        return back()->with('status', 'School staff role updated.');
    }

    public function schoolPage(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::query()->with('profile')->where('id', $schoolId)->firstOrFail();
        $appearance = $school->adminAppearanceConfig();

        return view('tenant.school-page', [
            'school' => $school,
            'active' => 'school-page',
            'appearance' => $appearance,
        ]);
    }

    public function updateSchoolPage(Request $request): RedirectResponse|JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::query()->where('id', $schoolId)->firstOrFail();

        $allowedThemes = ['blue', 'green', 'indigo', 'slate', 'teal', 'amber', 'rose', 'purple', 'emerald', 'sky'];
        $payload = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'theme' => ['nullable', 'string', 'max:40', Rule::in($allowedThemes)],
            // Cropped data (from Cropper.js)
            'logo_data' => ['nullable', 'string', 'max:10485760'],
            'cover_data' => ['nullable', 'string', 'max:10485760'],
            // Fallback: direct file uploads if cropping is unavailable
            'logo' => ['nullable', 'image', 'max:5120'],
            'footer_logo_data' => ['nullable', 'string', 'max:10485760'],
            'footer_logo' => ['nullable', 'image', 'max:5120'],
            'remove_footer_logo' => ['nullable', 'in:1,yes,true'],
            'cover' => ['nullable', 'image', 'max:10240'],
            'remove_logo' => ['nullable', 'in:1,yes,true'],
            'remove_cover' => ['nullable', 'in:1,yes,true'],
            // Public page content
            'intro' => ['nullable', 'string', 'max:2000'],
            'tag_primary' => ['nullable', 'string', 'max:120'],
            'tag_neutral' => ['nullable', 'string', 'max:120'],
            'tag_accent' => ['nullable', 'string', 'max:120'],
            'fact1_label' => ['nullable', 'string', 'max:80'],
            'fact1_value' => ['nullable', 'string', 'max:80'],
            'fact1_caption' => ['nullable', 'string', 'max:160'],
            'fact2_label' => ['nullable', 'string', 'max:80'],
            'fact2_value' => ['nullable', 'string', 'max:80'],
            'fact2_caption' => ['nullable', 'string', 'max:160'],
            'fact3_label' => ['nullable', 'string', 'max:80'],
            'fact3_value' => ['nullable', 'string', 'max:80'],
            'fact3_caption' => ['nullable', 'string', 'max:160'],
            'campus_title' => ['nullable', 'string', 'max:160'],
            'campus_bullet1' => ['nullable', 'string', 'max:255'],
            'campus_bullet2' => ['nullable', 'string', 'max:255'],
            'campus_bullet3' => ['nullable', 'string', 'max:255'],
            'campus_bullet4' => ['nullable', 'string', 'max:255'],
            // Public footer
            'footer_title' => ['nullable', 'string', 'max:255'],
            'footer_description' => ['nullable', 'string', 'max:1000'],
            'footer_address' => ['nullable', 'string', 'max:1500'],
            'footer_email' => ['nullable', 'email', 'max:255'],
            'footer_phone' => ['nullable', 'string', 'max:80'],
            'footer_copyright' => ['nullable', 'string', 'max:500'],
            'footer_link_labels' => ['nullable', 'array', 'max:12'],
            'footer_link_labels.*' => ['nullable', 'string', 'max:120'],
            'footer_link_urls' => ['nullable', 'array', 'max:12'],
            'footer_link_urls.*' => ['nullable', 'string', 'max:500'],
            'footer_social_facebook' => ['nullable', 'string', 'max:500'],
            'footer_social_instagram' => ['nullable', 'string', 'max:500'],
            'footer_social_x' => ['nullable', 'string', 'max:500'],
            'footer_social_youtube' => ['nullable', 'string', 'max:500'],
            'footer_social_website' => ['nullable', 'string', 'max:500'],
        ]);

        $dir = "schools/{$schoolId}";

        $removeSchoolMedia = function (?string $path) use ($schoolId): void {
            $normalized = ltrim((string) $path, '/');

            // Delete the DB-stored path from storage disk.
            if ($normalized !== '' && Storage::disk('public')->exists($normalized)) {
                Storage::disk('public')->delete($normalized);
            }

            // Also delete from public paths if stored there.
            if ($normalized !== '') {
                $publicCandidates = [
                    public_path(str_replace('/', DIRECTORY_SEPARATOR, $normalized)),
                    dirname(base_path()).DIRECTORY_SEPARATOR.'public_html'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $normalized),
                ];
                foreach ($publicCandidates as $candidate) {
                    if (is_file($candidate)) {
                        @unlink($candidate);
                    }
                }
            }

            // Delete ALL files matching the base name (e.g. logo.*) from all known directories,
            // so media.php won't find stale copies with different extensions.
            $baseName = pathinfo($normalized, PATHINFO_FILENAME);
            if ($baseName === '') {
                return;
            }
            $searchDirs = [
                storage_path('app/public/schools/'.$schoolId),
                public_path('storage/schools/'.$schoolId),
                public_path('images/schools/'.$schoolId),
                dirname(base_path()).'/public_html/storage/schools/'.$schoolId,
                dirname(base_path()).'/public_html/images/schools/'.$schoolId,
            ];
            foreach ($searchDirs as $dir) {
                if (! is_dir($dir)) {
                    continue;
                }
                $files = @scandir($dir);
                if (! is_array($files)) {
                    continue;
                }
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') {
                        continue;
                    }
                    if (strtolower(pathinfo($file, PATHINFO_FILENAME)) === strtolower($baseName)) {
                        @unlink($dir.'/'.$file);
                    }
                }
            }
        };

        $storeSchoolMediaBinary = function (string $baseName, string $ext, string $binary) use ($dir): ?string {
            if ($binary === '') {
                return null;
            }

            $safeExt = strtolower(trim($ext));
            if (! in_array($safeExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $safeExt = 'jpg';
            }

            // Always write to Laravel storage disk — this is where media.php looks first.
            $storagePath = "{$dir}/{$baseName}.{$safeExt}";
            Storage::disk('public')->put($storagePath, $binary);

            return $storagePath;
        };

        if (! empty($payload['remove_logo'])) {
            $removeSchoolMedia($school->logo_path);
            $school->logo_path = null;
        } elseif (! empty($payload['logo_data']) && preg_match('/^data:image\/(jpeg|jpg|jfif|pjpeg|png|gif|webp);base64,/i', $payload['logo_data'], $m)) {
            $removeSchoolMedia($school->logo_path);
            $data = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $payload['logo_data']), true);
            if ($data !== false && strlen($data) > 0 && strlen($data) <= 10 * 1024 * 1024) {
                $ext = in_array(strtolower($m[1]), ['jpeg', 'jpg', 'jfif', 'pjpeg'], true) ? 'jpg' : strtolower($m[1]);
                $path = $storeSchoolMediaBinary('logo', $ext, $data);
                if ($path) {
                    $school->logo_path = $path;
                }
            }
        } elseif ($request->hasFile('logo')) {
            $removeSchoolMedia($school->logo_path);
            $file = $request->file('logo');
            $ext = $file ? ($file->getClientOriginalExtension() ?: 'jpg') : 'jpg';
            $binary = ($file && $file->getRealPath()) ? @file_get_contents($file->getRealPath()) : false;
            $path = is_string($binary) ? $storeSchoolMediaBinary('logo', $ext, $binary) : null;
            if ($path) {
                $school->logo_path = $path;
            }
        }

        if (! empty($payload['remove_footer_logo'])) {
            $removeSchoolMedia($school->footer_logo_path);
            $school->footer_logo_path = null;
        } elseif (! empty($payload['footer_logo_data']) && preg_match('/^data:image\/(jpeg|jpg|jfif|pjpeg|png|gif|webp);base64,/i', $payload['footer_logo_data'], $m)) {
            $removeSchoolMedia($school->footer_logo_path);
            $data = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $payload['footer_logo_data']), true);
            if ($data !== false && strlen($data) > 0 && strlen($data) <= 10 * 1024 * 1024) {
                $ext = in_array(strtolower($m[1]), ['jpeg', 'jpg', 'jfif', 'pjpeg'], true) ? 'jpg' : strtolower($m[1]);
                $path = $storeSchoolMediaBinary('footer-logo', $ext, $data);
                if ($path) {
                    $school->footer_logo_path = $path;
                }
            }
        } elseif ($request->hasFile('footer_logo')) {
            $removeSchoolMedia($school->footer_logo_path);
            $file = $request->file('footer_logo');
            $ext = $file ? ($file->getClientOriginalExtension() ?: 'jpg') : 'jpg';
            $binary = ($file && $file->getRealPath()) ? @file_get_contents($file->getRealPath()) : false;
            $path = is_string($binary) ? $storeSchoolMediaBinary('footer-logo', $ext, $binary) : null;
            if ($path) {
                $school->footer_logo_path = $path;
            }
        }

        if (! empty($payload['remove_cover'])) {
            $removeSchoolMedia($school->cover_image_path);
            $school->cover_image_path = null;
        } elseif (! empty($payload['cover_data']) && preg_match('/^data:image\/(jpeg|jpg|jfif|pjpeg|png|gif|webp);base64,/i', $payload['cover_data'], $m)) {
            $removeSchoolMedia($school->cover_image_path);
            $data = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $payload['cover_data']), true);
            if ($data !== false && strlen($data) > 0 && strlen($data) <= 10 * 1024 * 1024) {
                $ext = in_array(strtolower($m[1]), ['jpeg', 'jpg', 'jfif', 'pjpeg'], true) ? 'jpg' : strtolower($m[1]);
                $path = $storeSchoolMediaBinary('cover', $ext, $data);
                if ($path) {
                    $school->cover_image_path = $path;
                }
            }
        } elseif ($request->hasFile('cover')) {
            $removeSchoolMedia($school->cover_image_path);
            $file = $request->file('cover');
            $ext = $file ? ($file->getClientOriginalExtension() ?: 'jpg') : 'jpg';
            $binary = ($file && $file->getRealPath()) ? @file_get_contents($file->getRealPath()) : false;
            $path = is_string($binary) ? $storeSchoolMediaBinary('cover', $ext, $binary) : null;
            if ($path) {
                $school->cover_image_path = $path;
            }
        }

        if (array_key_exists('theme', $payload)) {
            $school->theme = $payload['theme'] ?: null;
        }
        if (array_key_exists('name', $payload) && $payload['name'] !== null) {
            $school->name = $payload['name'];
        }
        if (array_key_exists('short_description', $payload)) {
            $school->short_description = $payload['short_description'] ?? '';
        }

        $school->save();

        // Update or create public profile content
        $profile = $school->profile ?: new SchoolProfile(['school_id' => $schoolId]);
        $profile->intro = $payload['intro'] ?? $profile->intro;
        $profile->tag_primary = $payload['tag_primary'] ?? $profile->tag_primary;
        $profile->tag_neutral = $payload['tag_neutral'] ?? $profile->tag_neutral;
        $profile->tag_accent = $payload['tag_accent'] ?? $profile->tag_accent;
        $profile->fact1_label = $payload['fact1_label'] ?? $profile->fact1_label;
        $profile->fact1_value = $payload['fact1_value'] ?? $profile->fact1_value;
        $profile->fact1_caption = $payload['fact1_caption'] ?? $profile->fact1_caption;
        $profile->fact2_label = $payload['fact2_label'] ?? $profile->fact2_label;
        $profile->fact2_value = $payload['fact2_value'] ?? $profile->fact2_value;
        $profile->fact2_caption = $payload['fact2_caption'] ?? $profile->fact2_caption;
        $profile->fact3_label = $payload['fact3_label'] ?? $profile->fact3_label;
        $profile->fact3_value = $payload['fact3_value'] ?? $profile->fact3_value;
        $profile->fact3_caption = $payload['fact3_caption'] ?? $profile->fact3_caption;
        $profile->campus_title = $payload['campus_title'] ?? $profile->campus_title;
        $profile->campus_bullet1 = $payload['campus_bullet1'] ?? $profile->campus_bullet1;
        $profile->campus_bullet2 = $payload['campus_bullet2'] ?? $profile->campus_bullet2;
        $profile->campus_bullet3 = $payload['campus_bullet3'] ?? $profile->campus_bullet3;
        $profile->campus_bullet4 = $payload['campus_bullet4'] ?? $profile->campus_bullet4;

        $profile->footer_title = $payload['footer_title'] ?? $profile->footer_title;
        $profile->footer_description = $payload['footer_description'] ?? $profile->footer_description;
        $profile->footer_address = $payload['footer_address'] ?? $profile->footer_address;
        $profile->footer_email = $payload['footer_email'] ?? $profile->footer_email;
        $profile->footer_phone = $payload['footer_phone'] ?? $profile->footer_phone;
        $profile->footer_copyright = $payload['footer_copyright'] ?? $profile->footer_copyright;
        $profile->footer_quick_links = $this->buildFooterQuickLinksFromRequest($request);
        $profile->footer_social_facebook = $this->normalizeOptionalHttpUrl($request->input('footer_social_facebook'), 'footer_social_facebook');
        $profile->footer_social_instagram = $this->normalizeOptionalHttpUrl($request->input('footer_social_instagram'), 'footer_social_instagram');
        $profile->footer_social_x = $this->normalizeOptionalHttpUrl($request->input('footer_social_x'), 'footer_social_x');
        $profile->footer_social_youtube = $this->normalizeOptionalHttpUrl($request->input('footer_social_youtube'), 'footer_social_youtube');
        $profile->footer_social_website = $this->normalizeOptionalHttpUrl($request->input('footer_social_website'), 'footer_social_website');
        $profile->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'message' => 'School page updated.']);
        }

        return redirect('/tenant/school-page')->with('status', 'School page updated.');
    }

    /**
     * Start AI page builder conversation
     */
    public function aiPageBuilderStart(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::query()->where('id', $schoolId)->firstOrFail();

        $service = new \App\Services\GroqPageBuilderService;
        $response = $service->startConversation($school->name);

        // Initialize conversation with FULL system prompt from service
        $conversation = [
            ['role' => 'system', 'content' => $service->getSystemPrompt()],
            ['role' => 'assistant', 'content' => $response['message']],
        ];

        session(['ai_page_builder_conversation' => $conversation]);

        return response()->json($response);
    }

    /**
     * Continue AI page builder conversation
     */
    public function aiPageBuilderChat(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'mode' => ['nullable', 'string', Rule::in(['assisted', 'autosave'])],
        ]);

        $conversation = session('ai_page_builder_conversation', []);

        if (empty($conversation)) {
            return response()->json([
                'error' => true,
                'message' => 'Conversation not found. Please start a new conversation.',
            ], 400);
        }

        $service = new \App\Services\GroqPageBuilderService;
        $response = $service->continueConversation($conversation, $payload['message']);

        // Update conversation history
        $conversation[] = ['role' => 'user', 'content' => $payload['message']];
        $conversation[] = ['role' => 'assistant', 'content' => $response['message']];
        session(['ai_page_builder_conversation' => $conversation]);

        // Automatically extract and normalize page data from AI response.
        $rawPageData = $service->extractPageData($response['message']);
        $pageData = $this->normalizeAiPageBuilderData($rawPageData);
        $saved = false;
        if (($payload['mode'] ?? 'assisted') === 'autosave' && ! empty($pageData)) {
            $saved = $this->applyAiPageBuilderData($request, $pageData);
        }

        return response()->json([
            'message' => $response['message'],
            'data' => $pageData,
            'saved' => $saved,
            'error' => $response['error'],
        ]);
    }

    /**
     * Extract page data from AI conversation
     */
    public function aiPageBuilderExtract(Request $request): JsonResponse
    {
        $conversation = session('ai_page_builder_conversation', []);

        if (empty($conversation)) {
            return response()->json([
                'error' => true,
                'message' => 'No conversation found.',
            ], 400);
        }

        $service = new \App\Services\GroqPageBuilderService;
        $latestAssistant = collect($conversation)
            ->reverse()
            ->first(static fn ($row): bool => (string) ($row['role'] ?? '') === 'assistant');
        $raw = (string) ($latestAssistant['content'] ?? '');
        $pageData = $this->normalizeAiPageBuilderData($service->extractPageData($raw));

        // Clear conversation from session
        session()->forget('ai_page_builder_conversation');

        return response()->json([
            'data' => $pageData,
            'error' => false,
        ]);
    }

    /**
     * Apply normalized AI payload to school/profile content.
     */
    public function aiPageBuilderApply(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'data' => ['required', 'array'],
        ]);
        $normalized = $this->normalizeAiPageBuilderData($payload['data']);
        if (empty($normalized)) {
            return response()->json([
                'error' => true,
                'message' => 'No valid school page fields were provided.',
            ], 422);
        }
        $this->applyAiPageBuilderData($request, $normalized);

        return response()->json([
            'error' => false,
            'data' => $normalized,
            'message' => 'AI suggestions applied and saved.',
        ]);
    }

    /**
     * @param  array<string,mixed>  $incoming
     * @return array<string,string>
     */
    private function normalizeAiPageBuilderData(array $incoming): array
    {
        $mapped = [];
        $copy = static function (array $keys) use ($incoming): ?string {
            foreach ($keys as $key) {
                if (array_key_exists($key, $incoming)) {
                    $value = trim((string) $incoming[$key]);
                    if ($value !== '') {
                        return $value;
                    }
                }
            }

            return null;
        };

        $rules = [
            'name' => ['name', 'school_name'],
            'short_description' => ['short_description', 'location', 'school_location'],
            'theme' => ['theme'],
            'intro' => ['intro'],
            'tag_primary' => ['tag_primary'],
            'tag_neutral' => ['tag_neutral'],
            'tag_accent' => ['tag_accent'],
            'fact1_label' => ['fact1_label', 'fact_1_label'],
            'fact1_value' => ['fact1_value', 'fact_1_value'],
            'fact1_caption' => ['fact1_caption', 'fact_1_caption'],
            'fact2_label' => ['fact2_label', 'fact_2_label'],
            'fact2_value' => ['fact2_value', 'fact_2_value'],
            'fact2_caption' => ['fact2_caption', 'fact_2_caption'],
            'fact3_label' => ['fact3_label', 'fact_3_label'],
            'fact3_value' => ['fact3_value', 'fact_3_value'],
            'fact3_caption' => ['fact3_caption', 'fact_3_caption'],
            'campus_title' => ['campus_title', 'campus_life_title'],
            'campus_bullet1' => ['campus_bullet1', 'bullet_1'],
            'campus_bullet2' => ['campus_bullet2', 'bullet_2'],
            'campus_bullet3' => ['campus_bullet3', 'bullet_3'],
            'campus_bullet4' => ['campus_bullet4', 'bullet_4'],
            'footer_title' => ['footer_title'],
            'footer_description' => ['footer_description'],
            'footer_address' => ['footer_address', 'contact_address'],
            'footer_email' => ['footer_email', 'contact_email'],
            'footer_phone' => ['footer_phone', 'contact_phone'],
            'footer_copyright' => ['footer_copyright'],
            'footer_social_facebook' => ['footer_social_facebook'],
            'footer_social_instagram' => ['footer_social_instagram'],
            'footer_social_x' => ['footer_social_x'],
            'footer_social_youtube' => ['footer_social_youtube'],
            'footer_social_website' => ['footer_social_website'],
        ];

        foreach ($rules as $target => $keys) {
            $value = $copy($keys);
            if ($value !== null) {
                $mapped[$target] = $value;
            }
        }

        if (isset($incoming['footer_quick_links']) && is_array($incoming['footer_quick_links'])) {
            $links = [];
            foreach ($incoming['footer_quick_links'] as $link) {
                if (! is_array($link)) {
                    continue;
                }
                $label = trim((string) ($link['label'] ?? ''));
                $url = trim((string) ($link['url'] ?? ''));
                if ($url === '') {
                    continue;
                }
                $links[] = ['label' => $label !== '' ? $label : 'Link', 'url' => $url];
                if (count($links) >= 8) {
                    break;
                }
            }
            if ($links !== []) {
                $mapped['footer_quick_links'] = json_encode($links, JSON_UNESCAPED_UNICODE);
            }
        }

        return $mapped;
    }

    /**
     * @param  array<string,string>  $payload
     */
    private function applyAiPageBuilderData(Request $request, array $payload): bool
    {
        if ($payload === []) {
            return false;
        }
        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::query()->where('id', $schoolId)->firstOrFail();
        $allowedThemes = ['blue', 'green', 'indigo', 'slate', 'teal', 'amber', 'rose', 'purple', 'emerald', 'sky'];
        $theme = strtolower(trim((string) ($payload['theme'] ?? '')));
        if ($theme !== '' && in_array($theme, $allowedThemes, true)) {
            $school->theme = $theme;
        }
        if (isset($payload['name'])) {
            $school->name = mb_substr($payload['name'], 0, 150);
        }
        if (isset($payload['short_description'])) {
            $school->short_description = mb_substr($payload['short_description'], 0, 255);
        }
        $school->save();

        $profile = $school->profile ?: new SchoolProfile(['school_id' => $schoolId]);
        foreach ([
            'intro', 'tag_primary', 'tag_neutral', 'tag_accent',
            'fact1_label', 'fact1_value', 'fact1_caption',
            'fact2_label', 'fact2_value', 'fact2_caption',
            'fact3_label', 'fact3_value', 'fact3_caption',
            'campus_title', 'campus_bullet1', 'campus_bullet2', 'campus_bullet3', 'campus_bullet4',
            'footer_title', 'footer_description', 'footer_address', 'footer_email', 'footer_phone', 'footer_copyright',
        ] as $field) {
            if (isset($payload[$field])) {
                $profile->{$field} = $payload[$field];
            }
        }
        foreach (['footer_social_facebook', 'footer_social_instagram', 'footer_social_x', 'footer_social_youtube', 'footer_social_website'] as $field) {
            if (isset($payload[$field])) {
                $profile->{$field} = $this->normalizeOptionalHttpUrl($payload[$field], $field);
            }
        }
        if (isset($payload['footer_quick_links'])) {
            $decoded = json_decode($payload['footer_quick_links'], true);
            if (is_array($decoded)) {
                $profile->footer_quick_links = $decoded;
            }
        }
        $profile->save();

        return true;
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private function buildFooterQuickLinksFromRequest(Request $request): array
    {
        $labels = (array) $request->input('footer_link_labels', []);
        $urls = (array) $request->input('footer_link_urls', []);
        $out = [];
        $n = min(12, max(count($labels), count($urls)));
        for ($i = 0; $i < $n; $i++) {
            $label = trim((string) ($labels[$i] ?? ''));
            $urlRaw = trim((string) ($urls[$i] ?? ''));
            if ($urlRaw === '') {
                continue;
            }
            if ($label === '') {
                $label = 'Link';
            }
            $u = $this->normalizeOptionalHttpUrl($urlRaw, "footer_link_urls.{$i}");
            if ($u === null) {
                continue;
            }
            $out[] = ['label' => $label, 'url' => $u];
        }

        return $out;
    }

    private function normalizeOptionalHttpUrl(?string $input, string $fieldName): ?string
    {
        $t = trim((string) $input);
        if ($t === '') {
            return null;
        }
        if (! preg_match('#^https?://#i', $t)) {
            $t = 'https://'.$t;
        }
        if (! filter_var($t, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages([$fieldName => 'Enter a valid URL (e.g. https://example.com).']);
        }

        return $t;
    }

    /**
     * Same visibility as School / Settings sidebar: school_admin role or school admin permissions.
     */
    private function authorizeSchoolHubAccess(Request $request): void
    {
        $permissionCodes = (array) session('permission_codes', []);
        $hasAnyPermission = static function (array $required) use ($permissionCodes): bool {
            foreach ($required as $code) {
                if (in_array($code, $permissionCodes, true)) {
                    return true;
                }
            }

            return false;
        };
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($role): string => strtolower((string) $role))
            ->filter(fn ($role): bool => $role !== '')
            ->values();
        $isSchoolAdmin = $roleCodes->contains('school_admin');
        $hasSchoolHubPermission = $hasAnyPermission([
            'school_admin.manage_staff',
            'school_admin.assign_roles',
            'school_admin.manage_curriculum',
        ]);
        abort_unless($isSchoolAdmin || $hasSchoolHubPermission, 403);
    }

    /**
     * Account email/password self-service: any tenant user in an active school session may update their own record.
     * (School hub authorization is not required — see {@link self::authorizeSchoolHubAccess} for appearance / school page.)
     */
    private function authorizeTenantSettingsAccountAccess(Request $request): User
    {
        if (! $request->session()->has('active_school_id')) {
            abort(403);
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            $userId = (int) $request->session()->get('user_id', 0);
            $user = $userId > 0 ? User::query()->find($userId) : null;
        }
        abort_unless($user instanceof User, 403);

        return $user;
    }

    public function settingsAppearancePage(Request $request): View
    {
        $this->authorizeSchoolHubAccess($request);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::query()->where('id', $schoolId)->firstOrFail();
        $appearance = $school->adminAppearanceConfig();

        return view('tenant.settings-appearance', [
            'school' => $school,
            'active' => 'settings-appearance',
            'appearance' => $appearance,
        ]);
    }

    public function updateSettingsAppearance(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeSchoolHubAccess($request);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::query()->where('id', $schoolId)->firstOrFail();

        if ($request->boolean('reset_admin_appearance')) {
            $school->admin_appearance = null;
            $school->save();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['ok' => true, 'message' => 'Dashboard appearance reset to default.']);
            }

            return redirect('/tenant/school-page')->with('status', 'Dashboard appearance reset to default.');
        }

        $allowedPresets = ['default', 'green', 'blue', 'purple', 'dark'];
        $payload = $request->validate([
            'preset' => ['required', 'string', 'max:40', Rule::in($allowedPresets)],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sidebar_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $school->admin_appearance = [
            'preset' => $payload['preset'],
            'primary' => strtolower($payload['primary_color']),
            'sidebar' => strtolower($payload['sidebar_color']),
            'accent' => strtolower($payload['accent_color']),
        ];
        $school->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'message' => 'Dashboard appearance updated.']);
        }

        return redirect('/tenant/school-page')->with('status', 'Dashboard appearance updated.');
    }

    public function settingsAccountPage(Request $request): View
    {
        $user = $this->authorizeTenantSettingsAccountAccess($request);

        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? session('role_codes', [])))
            ->map(fn ($r) => strtolower((string) $r))
            ->filter(fn ($r) => $r !== '')
            ->values()
            ->all();

        return view('tenant.settings-account', [
            'active' => 'settings-account',
            'accountUser' => $user,
            'accountRoleCodes' => $roleCodes,
        ]);
    }

    public function updateSettingsAccountPassword(Request $request): RedirectResponse
    {
        $user = $this->authorizeTenantSettingsAccountAccess($request);

        $payload = $request->validate([
            'current_password' => ['required', 'string', 'max:200'],
            'new_password' => ['required', 'string', 'min:8', 'max:200'],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ]);

        if (! Hash::check($payload['current_password'], (string) $user->password_hash)) {
            return redirect('/tenant/settings/account')->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->password_hash = Hash::make($payload['new_password']);
        $user->save();

        return redirect('/tenant/settings/account')->with('status', 'Password updated.');
    }

    public function updateSettingsAccountAvatar(Request $request): RedirectResponse
    {
        // Student profile-avatar upload is self-service and should work
        // for any authenticated tenant user (including student role).
        if (! $request->session()->has('active_school_id')) {
            abort(403);
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            $userId = (int) $request->session()->get('user_id', 0);
            $user = $userId > 0 ? User::query()->find($userId) : null;
        }
        if (! $user instanceof User) {
            return redirect()->back()->with('error', 'Could not load your account.');
        }

        $payload = $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $file = $payload['profile_photo'];
        $oldPath = trim((string) ($user->profile_photo_path ?? ''));
        if ($oldPath !== '') {
            $oldPath = ltrim($oldPath, '/');
            if (str_starts_with($oldPath, 'images/')) {
                $oldPublicFile = public_path($oldPath);
                if (is_file($oldPublicFile)) {
                    @unlink($oldPublicFile);
                }
            } elseif (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        // Prefer direct public path so Hostinger/public_html setups work
        // even when storage symlink is missing.
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if ($extension === '') {
            $extension = $file->extension() ?: 'jpg';
        }
        $filename = 'avatar-'.$user->id.'-'.time().'-'.bin2hex(random_bytes(4)).'.'.$extension;
        $relativePublicPath = 'images/profile-photos/'.$filename;
        $targetDir = public_path('images/profile-photos');

        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        try {
            $file->move($targetDir, $filename);
            $user->profile_photo_path = $relativePublicPath;
        } catch (\Throwable $e) {
            // Fallback for restrictive filesystem environments.
            $path = $file->store('users/profile-photos', 'public');
            $user->profile_photo_path = $path;
        }

        $user->save();

        return redirect()->back()->with('status', 'Profile photo updated.');
    }

    public function viewSettingsAccountAvatar(Request $request)
    {
        if (! $request->session()->has('active_school_id')) {
            abort(403);
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            $userId = (int) $request->session()->get('user_id', 0);
            $user = $userId > 0 ? User::query()->find($userId) : null;
        }
        if (! $user instanceof User) {
            abort(404);
        }

        $path = trim((string) ($user->profile_photo_path ?? ''));
        if ($path === '') {
            abort(404);
        }

        $normalized = ltrim($path, '/');
        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return redirect()->away($normalized);
        }

        // Direct public path (works for Hostinger/public_html deployments).
        $publicCandidates = [];
        if (str_starts_with($normalized, 'images/')) {
            $publicCandidates[] = public_path($normalized);
            $publicCandidates[] = dirname(base_path()).DIRECTORY_SEPARATOR.'public_html'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }
        foreach ($publicCandidates as $candidate) {
            if (is_file($candidate)) {
                return response()->file($candidate, [
                    'Cache-Control' => 'private, max-age=1200',
                ]);
            }
        }

        // Storage fallback (with and without accidental "storage/" prefix).
        $storageRelative = str_starts_with($normalized, 'storage/')
            ? ltrim(substr($normalized, 8), '/')
            : $normalized;
        if ($storageRelative !== '' && Storage::disk('public')->exists($storageRelative)) {
            return response()->file(Storage::disk('public')->path($storageRelative), [
                'Cache-Control' => 'private, max-age=1200',
            ]);
        }

        abort(404);
    }

    /**
     * School "current" term for curriculum sequence and student-profile enrollments: use the
     * latest academic year that has any open/in-progress term, then the earliest term slot
     * (1ST before 2ND) among in_progress semesters in that year (else earliest enrollment_open).
     */
    private function resolveCurriculumReferenceSemester(int $schoolId): ?Semester
    {
        $semesters = Semester::query()
            ->where('school_id', $schoolId)
            ->whereIn('status', ['enrollment_open', 'in_progress'])
            ->get();

        if ($semesters->isEmpty()) {
            return null;
        }

        $latestAyId = (int) $semesters->max('academic_year_id');
        $inAy = $semesters->where('academic_year_id', $latestAyId);
        $inProgress = $inAy->where('status', 'in_progress');
        $pool = $inProgress->isNotEmpty() ? $inProgress : $inAy;

        return $pool->sortBy(function (Semester $s): int {
            return $this->curriculumSequenceStatusService->termSlotSortOrder((string) ($s->term_code ?? ''));
        })->first();
    }

    /**
     * Semester used for student self-service enrollment (subject selection, billing hooks).
     * Matches {@see resources/views/tenant/partials/mock-topbar.blade.php}: prefer session
     * {@code tenant_current_term_code}, then the same in_progress/enrollment_open pool + tie-breakers
     * so the Enrollments card term badge aligns with the header term label.
     */
    private function resolveEnrollmentSemester(int $schoolId): ?Semester
    {
        $sessionTermCode = strtoupper(trim((string) Session::get('tenant_current_term_code', '')));

        $semesterScope = Semester::query()->where('school_id', $schoolId);

        if ($sessionTermCode !== '' && in_array($sessionTermCode, $this->allowedTermCodes(), true)) {
            $scoped = (clone $semesterScope)
                ->whereRaw('UPPER(TRIM(term_code)) = ?', [$sessionTermCode])
                ->whereIn('status', ['in_progress', 'enrollment_open'])
                ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 WHEN status = 'enrollment_open' THEN 1 ELSE 9 END")
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();
            if ($scoped !== null) {
                return $scoped;
            }

            $scoped = (clone $semesterScope)
                ->whereRaw('UPPER(TRIM(term_code)) = ?', [$sessionTermCode])
                ->where('status', '!=', 'closed')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();
            if ($scoped !== null) {
                return $scoped;
            }
        }

        $currentSemester = (clone $semesterScope)
            ->whereIn('status', ['in_progress', 'enrollment_open'])
            ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 WHEN status = 'enrollment_open' THEN 1 ELSE 9 END")
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if ($currentSemester === null) {
            $currentSemester = (clone $semesterScope)
                ->whereIn('status', ['in_progress', 'enrollment_open', 'planned'])
                ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 WHEN status = 'enrollment_open' THEN 1 WHEN status = 'planned' THEN 2 ELSE 9 END")
                ->orderByRaw("CASE UPPER(TRIM(term_code)) WHEN '1ST' THEN 1 WHEN '2ND' THEN 2 WHEN '3RD' THEN 3 WHEN '4TH' THEN 4 WHEN 'SUMMER' THEN 5 ELSE 99 END")
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();
        }

        return $currentSemester;
    }

    /**
     * @return array<int, string>
     */
    private function allowedTermCodes(): array
    {
        return ['1ST', '2ND', '3RD', '4TH', 'SUMMER'];
    }

    private function termOrder(string $termCode): int
    {
        return match (strtoupper(trim($termCode))) {
            '1ST' => 1,
            '2ND' => 2,
            '3RD' => 3,
            '4TH' => 4,
            'SUMMER' => 5,
            default => 99,
        };
    }

    /**
     * @return array<int, string>
     */
    private function fixedTermCodes(): array
    {
        return ['1ST', '2ND', '3RD', '4TH', 'SUMMER'];
    }

    private function normalizeTermCode(string $termCode, string $default = '1ST'): string
    {
        $normalized = strtoupper(trim($termCode));

        if (! in_array($normalized, $this->allowedTermCodes(), true)) {
            return $default;
        }

        return $normalized;
    }

    /**
     * Active prospectus items, else program curriculum items.
     *
     * @return Collection<int, ProgramProspectusItem|ProgramCurriculumItem>
     */
    private function loadActiveCurriculumItemsCollectionForProgram(int $schoolId, int $programId): Collection
    {
        $prospectus = ProgramProspectus::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $curriculumItems = collect();
        if ($prospectus !== null) {
            $curriculumItems = ProgramProspectusItem::query()
                ->with(['subject', 'semester'])
                ->where('program_prospectus_id', (int) $prospectus->id)
                ->where('status', 'active')
                ->get()
                ->sort(function ($a, $b) {
                    if ((int) $a->year_level !== (int) $b->year_level) {
                        return (int) $a->year_level <=> (int) $b->year_level;
                    }
                    $orderA = $this->termOrder($a->semester->term_code ?? '');
                    $orderB = $this->termOrder($b->semester->term_code ?? '');
                    if ($orderA !== $orderB) {
                        return $orderA <=> $orderB;
                    }

                    return (int) $a->id <=> (int) $b->id;
                })
                ->values();
        }

        if ($curriculumItems->isEmpty()) {
            $curriculumItems = ProgramCurriculumItem::query()
                ->with(['subject', 'semester'])
                ->where('school_id', $schoolId)
                ->where('program_id', $programId)
                ->where('status', 'active')
                ->get()
                ->sort(function ($a, $b) {
                    if ((int) $a->year_level !== (int) $b->year_level) {
                        return (int) $a->year_level <=> (int) $b->year_level;
                    }
                    $orderA = $this->termOrder($a->semester->term_code ?? '');
                    $orderB = $this->termOrder($b->semester->term_code ?? '');
                    if ($orderA !== $orderB) {
                        return $orderA <=> $orderB;
                    }

                    return (int) $a->id <=> (int) $b->id;
                })
                ->values();
        }

        return $curriculumItems;
    }

    /**
     * Program year for schedule selection once all subjects in the first curriculum term of the current
     * program year are credited (released/registrar grades, transcript credit, or registrar override).
     */
    /**
     * Infer a regular (non-transferee) student's enrollment standing year from their
     * official enrollment history for the program.
     *
     * Rule: if the student has been officially enrolled in Year Y's last curriculum term
     * (e.g. the 2ND semester of a 2-term-per-year program), the school has already
     * advanced them past Year Y. Their standing for the NEXT enrollment should be Year Y+1,
     * even if they still have a failed/INC subject from an earlier term in Year Y.
     *
     * This allows students who fail (e.g.) a 1ST-sem subject to be shown Year Y+1
     * subjects when enrolling for the next 1ST sem, with the failed subject appearing
     * as a backlog retake via {@see collectEnrollmentBacklogSubjectIds}.
     */
    private function resolveRegularStudentEnrollmentStandingYear(
        int $schoolId,
        int $studentUserId,
        int $programId,
        int $excludeEnrollmentSemesterId,
    ): int {
        $curriculumItems = $this->loadActiveCurriculumItemsCollectionForProgram($schoolId, $programId);
        if ($curriculumItems->isEmpty()) {
            return 1;
        }

        $slotOrder = $this->curriculumSequenceStatusService->buildSlotOrder($curriculumItems);
        if ($slotOrder === []) {
            return 1;
        }

        // Collect (year_level → sorted term_codes) from curriculum slots
        $yearTermsInCurriculum = [];
        foreach ($slotOrder as $slot) {
            $y = (int) $slot['year_level'];
            $tc = (string) $slot['term_code'];
            $yearTermsInCurriculum[$y][$tc] = true;
        }
        ksort($yearTermsInCurriculum);

        // Map subject_id → {year, term} from curriculum
        $subjectYearTerm = [];
        foreach ($curriculumItems as $item) {
            $sid = (int) ($item->subject_id ?? 0);
            if ($sid > 0) {
                $subjectYearTerm[$sid] = [
                    'year' => (int) ($item->year_level ?? 1),
                    'term' => strtoupper(trim((string) ($item->semester?->term_code ?? '1ST'))),
                ];
            }
        }

        // Exclude all semesters in the same term-slot as the current enrollment semester
        // (don't count subjects the student is currently trying to enroll in)
        $excludeTermSlotIds = Semester::idsForSameTermSlot($schoolId, $excludeEnrollmentSemesterId);

        $allOfficialStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];

        // Build: [year][term] → count of subjects officially enrolled
        $enrolledPerYearTerm = [];
        Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('status', $allOfficialStatuses)
            ->whereNotIn('semester_id', $excludeTermSlotIds)
            ->with('offering:id,subject_id')
            ->get()
            ->each(function (Enrollment $e) use (&$enrolledPerYearTerm, $subjectYearTerm): void {
                $sid = (int) ($e->offering?->subject_id ?? 0);
                if ($sid > 0 && isset($subjectYearTerm[$sid])) {
                    $y  = $subjectYearTerm[$sid]['year'];
                    $tc = $subjectYearTerm[$sid]['term'];
                    $enrolledPerYearTerm[$y][$tc] = ($enrolledPerYearTerm[$y][$tc] ?? 0) + 1;
                }
            });

        $maxCurriculumYear = (int) max(array_keys($yearTermsInCurriculum));
        $standingYear = 1;

        foreach ($yearTermsInCurriculum as $year => $termsMap) {
            $year = (int) $year;
            $termCodes = array_keys($termsMap);
            usort($termCodes, fn (string $a, string $b): int => $this->termOrder($a) <=> $this->termOrder($b));
            $lastTermForYear = end($termCodes);

            // Has the student enrolled in at least one subject in the last term of this year?
            if (($enrolledPerYearTerm[$year][$lastTermForYear] ?? 0) > 0) {
                // Student was advanced past Year $year — their standing is Year $year + 1
                $standingYear = max($standingYear, min($year + 1, $maxCurriculumYear));
            }
        }

        return $standingYear;
    }

    private function suggestEnrollmentYearLevelFromFirstSemesterGate(
        int $schoolId,
        int $studentUserId,
        int $programId,
        Semester $semester,
    ): int {
        $curriculumItems = $this->loadActiveCurriculumItemsCollectionForProgram($schoolId, $programId);
        if ($curriculumItems->isEmpty()) {
            return 0;
        }

        $termCode = $this->normalizeTermCode(
            strtoupper((string) ($semester->term_code ?? '1ST')),
            '1ST'
        );

        $grades = Grade::query()
            ->with(['enrollment.offering.subject', 'enrollment.section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('status', Grade::STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT)
            ->orderByDesc('id')
            ->get();

        $failedGradeValues = ['5.0', '5.00', 'F', 'INC', 'DRP', 'W', 'NG'];
        $passedSubjectIds = $grades
            ->filter(function (Grade $grade) use ($failedGradeValues): bool {
                return ! in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true);
            })
            ->map(fn (Grade $grade): int => (int) ($grade->enrollment?->offering?->subject_id ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $trcCreditedSubjectIdSet = [];
        $transcriptGradeBySubjectId = [];
        foreach ($grades as $g) {
            $sid = (int) ($g->enrollment?->offering?->subject_id ?? 0);
            $idf = (string) ($g->enrollment?->section?->identifier ?? '');
            if ($sid > 0 && str_starts_with($idf, 'TRC-')) {
                $trcCreditedSubjectIdSet[$sid] = true;
                $tg = trim((string) ($g->transcript_grade_value ?? ''));
                if ($tg !== '') {
                    $transcriptGradeBySubjectId[$sid] = $tg;
                }
            }
        }

        $manualCompletedSubjectIdSet = [];
        $manualFailedSubjectIdSet = [];
        if (Schema::hasTable('student_course_status_overrides')) {
            $ovRows = StudentCourseStatusOverride::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentUserId)
                ->get(['subject_id', 'status']);
            foreach ($ovRows as $row) {
                $sid = (int) ($row->subject_id ?? 0);
                if ($sid <= 0) {
                    continue;
                }
                $st = strtolower(trim((string) ($row->status ?? '')));
                if ($st === 'completed') {
                    $manualCompletedSubjectIdSet[$sid] = true;
                }
                if ($st === 'failed') {
                    $manualFailedSubjectIdSet[$sid] = true;
                }
            }
        }

        $slotOrder = $this->curriculumSequenceStatusService->buildSlotOrder($curriculumItems);
        $slotIdx = $this->curriculumSequenceStatusService->resolveFirstSemesterGatedProgressSlot(
            $slotOrder,
            $curriculumItems,
            $passedSubjectIds,
            $trcCreditedSubjectIdSet,
            $transcriptGradeBySubjectId,
            $termCode,
            $manualCompletedSubjectIdSet,
            $manualFailedSubjectIdSet,
        );
        if ($slotIdx === null || ! isset($slotOrder[$slotIdx])) {
            return 0;
        }

        return (int) $slotOrder[$slotIdx]['year_level'];
    }

    /**
     * Calendar program year (first enrolled AY through current enrollment semester AY), clamped to
     * curriculum max year — same basis as Program Progress, for transferee self-service schedules.
     */
    private function resolveCalendarStandingYearLevelForEnrollment(
        int $schoolId,
        int $studentUserId,
        int $programId,
        Semester $enrollmentSemester,
    ): ?int {
        $firstEnrollment = Enrollment::query()
            ->select('enrollments.*')
            ->join('semesters', 'semesters.id', '=', 'enrollments.semester_id')
            ->where('enrollments.school_id', $schoolId)
            ->where('enrollments.student_user_id', $studentUserId)
            ->whereIn('enrollments.status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
            ->orderByRaw('COALESCE(semesters.start_date, semesters.created_at)')
            ->orderBy('semesters.academic_year_id')
            ->orderBy('semesters.id')
            ->first();

        $firstEnrolledAcademicYearId = null;
        if ($firstEnrollment && $firstEnrollment->semester_id) {
            $firstSem = Semester::query()->whereKey((int) $firstEnrollment->semester_id)->first();
            if ($firstSem && $firstSem->academic_year_id) {
                $firstEnrolledAcademicYearId = (int) $firstSem->academic_year_id;
            }
        }

        $currentAcademicYearId = $enrollmentSemester->academic_year_id ? (int) $enrollmentSemester->academic_year_id : null;
        if ($firstEnrolledAcademicYearId === null || $currentAcademicYearId === null) {
            return null;
        }

        $distinctYearIds = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->whereBetween('id', [
                min($firstEnrolledAcademicYearId, $currentAcademicYearId),
                max($firstEnrolledAcademicYearId, $currentAcademicYearId),
            ])
            ->orderBy('id')
            ->pluck('id')
            ->values();

        $computedYearLevel = max(1, $distinctYearIds->count());
        $calendarYear = min(8, max(1, $computedYearLevel));

        $curriculumItems = $this->loadActiveCurriculumItemsCollectionForProgram($schoolId, $programId);
        if ($curriculumItems->isNotEmpty()) {
            $maxChartYear = (int) $curriculumItems->pluck('year_level')->map(fn ($yl): int => (int) $yl)->max();
            if ($maxChartYear > 0) {
                $calendarYear = min($calendarYear, $maxChartYear);
            }
        }

        return $calendarYear;
    }

    /**
     * Class-group year for transferee self-service schedules: calendar standing (Program Progress),
     * else registrar placement year.
     */
    private function resolveTransfereeSelfServiceScheduleYearLevel(
        int $schoolId,
        int $studentUserId,
        int $programId,
        int $profilePlacementYearLevel,
        Semester $semester,
    ): int {
        $calendarYear = $this->resolveCalendarStandingYearLevelForEnrollment(
            $schoolId,
            $studentUserId,
            $programId,
            $semester,
        );
        if ($calendarYear !== null && $calendarYear > 0) {
            return $calendarYear;
        }

        return max(1, $profilePlacementYearLevel);
    }

    private function termLabel(string $termCode): string
    {
        return match (strtoupper($termCode)) {
            '1ST' => 'First Semester',
            '2ND' => 'Second Semester',
            '3RD' => 'Third Term',
            '4TH' => 'Fourth Term',
            'SUMMER' => 'Summer',
            default => '',
        };
    }

    private function shortTermLabel(string $termCode): string
    {
        return match (strtoupper($termCode)) {
            '1ST' => '1st Term',
            '2ND' => '2nd Term',
            '3RD' => '3rd Term',
            '4TH' => '4th Term',
            'SUMMER' => 'Summer',
            default => strtoupper($termCode),
        };
    }

    /**
     * Curriculum subjects for a program/year that belong to the enrollment term (by semester id or term code).
     * Used when class schedules are not published yet.
     *
     * @param  ?int  $prerequisiteFilterStudentUserId  When set, subjects whose prerequisites are not met are omitted.
     * @return array<int, array{subject_id: int, subject_code: string, subject_title: string, units: float}>
     */
    private function curriculumSubjectRowsForProgramYearAndEnrollmentTerm(
        int $schoolId,
        Semester $enrollmentSemester,
        int $programId,
        int $yearLevel,
        ?int $prerequisiteFilterStudentUserId = null,
    ): array {
        $enrollmentSemesterId = (int) $enrollmentSemester->id;
        $targetTerm = $this->normalizeTermCode((string) ($enrollmentSemester->term_code ?? '1ST'));

        $prospectus = ProgramProspectus::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $rawItems = collect();
        if ($prospectus !== null) {
            $rawItems = ProgramProspectusItem::query()
                ->with(['subject', 'semester'])
                ->where('program_prospectus_id', (int) $prospectus->id)
                ->where('status', 'active')
                ->where('year_level', $yearLevel)
                ->get();
        }

        if ($rawItems->isEmpty()) {
            $rawItems = ProgramCurriculumItem::query()
                ->with(['subject', 'semester'])
                ->where('school_id', $schoolId)
                ->where('program_id', $programId)
                ->where('status', 'active')
                ->where('year_level', $yearLevel)
                ->get();
        }

        $filtered = $rawItems->filter(function ($item) use ($enrollmentSemesterId, $targetTerm): bool {
            if ((int) ($item->semester_id ?? 0) === $enrollmentSemesterId) {
                return true;
            }
            $linked = $item->semester;
            if ($linked === null) {
                return false;
            }
            $itemTermRaw = strtoupper(trim((string) ($linked->term_code ?? '')));

            return $itemTermRaw !== ''
                && $this->normalizeTermCode($itemTermRaw) === $targetTerm;
        });

        $rows = $filtered
            ->unique(fn ($item): int => (int) ($item->subject_id ?? 0))
            ->map(function ($item): array {
                $subject = $item->subject;

                return [
                    'subject_id' => (int) ($item->subject_id ?? 0),
                    'subject_code' => (string) ($subject?->code ?? ''),
                    'subject_title' => (string) ($subject?->title ?? ''),
                    'units' => (float) ($subject?->units ?? 0),
                ];
            })
            ->filter(fn (array $row): bool => $row['subject_id'] > 0 && $row['subject_code'] !== '')
            ->sortBy('subject_code')
            ->values()
            ->all();

        if ($prerequisiteFilterStudentUserId !== null && $prerequisiteFilterStudentUserId > 0) {
            $rows = array_values(array_filter(
                $rows,
                fn (array $row): bool => ! $this->enrollmentWorkflowService->subjectAlreadyCompleted(
                    $schoolId,
                    $prerequisiteFilterStudentUserId,
                    (int) ($row['subject_id'] ?? 0)
                )
            ));
            $rows = array_values(array_filter(
                $rows,
                function (array $row) use ($schoolId, $prerequisiteFilterStudentUserId, $programId, $yearLevel, $enrollmentSemesterId): bool {
                    try {
                        $this->enrollmentWorkflowService->assertPrerequisitesMetForSubject(
                            $schoolId,
                            $prerequisiteFilterStudentUserId,
                            (int) ($row['subject_id'] ?? 0),
                            $programId,
                            $yearLevel,
                            $enrollmentSemesterId,
                        );

                        return true;
                    } catch (\RuntimeException) {
                        return false;
                    }
                }
            ));
        }

        return $rows;
    }

    /**
     * Curriculum subjects for this program/year/term that the student has not completed but cannot take yet
     * because {@see EnrollmentWorkflowService::assertPrerequisitesMetForSubject} fails.
     *
     * @return array<int, array{subject_id: int, subject_code: string, subject_title: string, units: float, block_reason: string}>
     */
    private function buildPrerequisiteBlockedSubjectsForStandingTerm(
        int $schoolId,
        int $studentUserId,
        Semester $enrollmentSemester,
        int $programId,
        int $yearLevel,
    ): array {
        if ($studentUserId <= 0 || $programId <= 0 || $yearLevel <= 0) {
            return [];
        }

        $candidates = $this->curriculumSubjectRowsForProgramYearAndEnrollmentTerm(
            $schoolId,
            $enrollmentSemester,
            $programId,
            $yearLevel,
            null,
        );

        $blocked = [];
        $enrollmentSemesterId = (int) $enrollmentSemester->id;
        foreach ($candidates as $row) {
            $subjectId = (int) ($row['subject_id'] ?? 0);
            if ($subjectId <= 0) {
                continue;
            }
            if ($this->enrollmentWorkflowService->subjectAlreadyCompleted($schoolId, $studentUserId, $subjectId)) {
                continue;
            }
            try {
                $this->enrollmentWorkflowService->assertPrerequisitesMetForSubject(
                    $schoolId,
                    $studentUserId,
                    $subjectId,
                    $programId,
                    $yearLevel,
                    $enrollmentSemesterId,
                );
            } catch (\RuntimeException $exception) {
                $blocked[] = [
                    'subject_id' => $subjectId,
                    'subject_code' => (string) ($row['subject_code'] ?? ''),
                    'subject_title' => (string) ($row['subject_title'] ?? ''),
                    'units' => (float) ($row['units'] ?? 0),
                    'block_reason' => $exception->getMessage(),
                ];
            }
        }

        return $blocked;
    }

    /**
     * Standing cohort rows plus backlog (failed) subjects for the same enrollment term when sections exist.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildMergedStudentPlanScheduleRows(
        int $schoolId,
        int $semesterId,
        int $programId,
        int $standingYearLevel,
        int $studentUserId,
        bool $isTransfereeStudent,
    ): array {
        $primary = $this->buildSubjectScheduleRows(
            $schoolId,
            $semesterId,
            $programId,
            $standingYearLevel,
            $studentUserId,
        );

        $sem = Semester::query()->where('school_id', $schoolId)->whereKey($semesterId)->first();
        if ($sem === null) {
            return array_map(function (array $row): array {
                $row['enrollment_row_kind'] = $row['enrollment_row_kind'] ?? 'standing';

                return $row;
            }, $primary);
        }

        // Use calendar-based slot for backlog detection so that prior-term unpassed
        // subjects (e.g. an INC/un-graded FIL101 from a previous year) are properly
        // flagged as "failed" relative to the student's current standing slot and
        // appended as retake rows when the subject is offered in the enrollment term.
        // The gate-based slot is only used for the primary subject list (above).
        $backlogIds = $this->collectEnrollmentBacklogSubjectIds(
            $schoolId,
            $studentUserId,
            $programId,
            $sem,
            $standingYearLevel,
            true,
        );
        $primaryIds = [];
        foreach ($primary as $row) {
            $sid = (int) ($row['subject_id'] ?? 0);
            if ($sid > 0) {
                $primaryIds[$sid] = true;
            }
        }
        $backlogIds = array_values(array_filter(
            $backlogIds,
            fn (int $id): bool => $id > 0 && ! isset($primaryIds[$id])
        ));

        $yearBySubject = [];
        foreach ($this->loadActiveCurriculumItemsCollectionForProgram($schoolId, $programId) as $item) {
            $sid = (int) ($item->subject_id ?? 0);
            if ($sid > 0) {
                $yearBySubject[$sid] = (int) ($item->year_level ?? 1);
            }
        }

        $backlogRows = $this->buildSubjectScheduleRowsForProgramSubjectsInTermSlot(
            $schoolId,
            $semesterId,
            $programId,
            $backlogIds,
            $studentUserId,
            $yearBySubject,
        );

        $primaryTagged = array_map(function (array $row): array {
            $row['enrollment_row_kind'] = $row['enrollment_row_kind'] ?? 'standing';

            return $row;
        }, $primary);

        return array_merge($primaryTagged, $backlogRows);
    }

    /**
     * Failed (or registrar-failed) curriculum subjects in the enrollment term that are not yet completed.
     *
     * @return list<int>
     */
    private function collectEnrollmentBacklogSubjectIds(
        int $schoolId,
        int $studentUserId,
        int $programId,
        Semester $enrollmentSemester,
        int $curriculumStandingYear,
        bool $useCalendarProgressSlot = false,
    ): array {
        $curriculumItems = $this->loadActiveCurriculumItemsCollectionForProgram($schoolId, $programId);
        if ($curriculumItems->isEmpty()) {
            return [];
        }

        $enrollmentSemesterId = (int) $enrollmentSemester->id;
        $targetTerm = $this->normalizeTermCode(
            strtoupper((string) ($enrollmentSemester->term_code ?? '1ST')),
            '1ST'
        );
        $termSemesterIds = Semester::idsForSameTermSlot($schoolId, $enrollmentSemesterId);

        $failedGradeValues = ['5.0', '5.00', 'F', 'INC', 'DRP', 'W', 'NG'];
        $grades = Grade::query()
            ->with(['enrollment.offering.subject', 'enrollment.offering.semester', 'enrollment.section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('status', Grade::STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT)
            ->orderByDesc('id')
            ->get();

        $passedSubjectIds = $grades
            ->filter(function (Grade $grade) use ($failedGradeValues): bool {
                return ! in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true);
            })
            ->map(fn (Grade $grade): int => (int) ($grade->enrollment?->offering?->subject_id ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $droppedGradeValues = ['DRP', 'W', 'DROPPED'];
        $droppedSubjectIds = $grades
            ->filter(function (Grade $grade) use ($droppedGradeValues): bool {
                return in_array(strtoupper((string) ($grade->grade_value ?? '')), $droppedGradeValues, true);
            })
            ->map(fn (Grade $grade): int => (int) ($grade->enrollment?->offering?->subject_id ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $trcCreditedSubjectIdSet = [];
        $transcriptGradeBySubjectId = [];
        foreach ($grades as $g) {
            $sid = (int) ($g->enrollment?->offering?->subject_id ?? 0);
            $idf = (string) ($g->enrollment?->section?->identifier ?? '');
            if ($sid > 0 && str_starts_with($idf, 'TRC-')) {
                $trcCreditedSubjectIdSet[$sid] = true;
                $tg = trim((string) ($g->transcript_grade_value ?? ''));
                if ($tg !== '') {
                    $transcriptGradeBySubjectId[$sid] = $tg;
                }
            }
        }

        $manualCourseStatusBySubjectId = [];
        if (Schema::hasTable('student_course_status_overrides')) {
            $manualCourseStatusBySubjectId = StudentCourseStatusOverride::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentUserId)
                ->pluck('status', 'subject_id')
                ->mapWithKeys(fn ($status, $subjectId): array => [(int) $subjectId => strtolower(trim((string) $status))])
                ->all();
        }

        $manualCompletedForGate = [];
        $manualFailedForGate = [];
        foreach ($manualCourseStatusBySubjectId as $sid => $st) {
            $sid = (int) $sid;
            if ($sid <= 0) {
                continue;
            }
            if ($st === 'completed') {
                $manualCompletedForGate[$sid] = true;
            }
            if ($st === 'failed') {
                $manualFailedForGate[$sid] = true;
            }
        }

        $slotOrder = $this->curriculumSequenceStatusService->buildSlotOrder($curriculumItems);
        if ($useCalendarProgressSlot) {
            $currentSlotIndex = $this->curriculumSequenceStatusService->currentSlotIndex(
                $slotOrder,
                $curriculumStandingYear,
                $targetTerm
            );
        } else {
            $currentSlotIndex = $this->curriculumSequenceStatusService->resolveFirstSemesterGatedProgressSlot(
                $slotOrder,
                $curriculumItems,
                $passedSubjectIds,
                $trcCreditedSubjectIdSet,
                $transcriptGradeBySubjectId,
                $targetTerm,
                $manualCompletedForGate,
                $manualFailedForGate,
            );
            if ($currentSlotIndex === null) {
                $currentSlotIndex = $this->curriculumSequenceStatusService->currentSlotIndex(
                    $slotOrder,
                    $curriculumStandingYear,
                    $targetTerm
                );
            }
        }

        $officialProgressStatuses = CurriculumSequenceStatusService::OFFICIAL_ENROLLMENT_STATUSES_FOR_PROGRESS;
        $currentlyEnrolledSubjectIds = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $enrollmentSemesterId)
            ->whereIn('status', $officialProgressStatuses)
            ->with('offering:id,subject_id')
            ->get()
            ->map(fn (Enrollment $e): int => (int) ($e->offering?->subject_id ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $backlog = [];
        foreach ($curriculumItems as $item) {
            $subjectId = (int) ($item->subject_id ?? 0);
            if ($subjectId <= 0) {
                continue;
            }

            $inTerm = false;
            $itemSemId = (int) ($item->semester_id ?? 0);
            if ($itemSemId > 0 && in_array($itemSemId, $termSemesterIds, true)) {
                $inTerm = true;
            } else {
                $linked = $item->semester;
                $itemTermRaw = strtoupper(trim((string) ($linked->term_code ?? '')));
                if ($itemTermRaw !== '' && $this->normalizeTermCode($itemTermRaw, '1ST') === $targetTerm) {
                    $inTerm = true;
                }
            }
            if (! $inTerm) {
                continue;
            }

            $itemYearLevel = (int) ($item->year_level ?? 0);
            $itemTermCodeRaw = strtoupper(trim((string) ($item->semester?->term_code ?? '1ST')));
            $itemSlotIndex = $this->curriculumSequenceStatusService->slotIndexFor(
                $slotOrder,
                $itemYearLevel,
                $itemTermCodeRaw !== '' ? $itemTermCodeRaw : '1ST'
            );

            $status = $this->curriculumSequenceStatusService->resolveStatus(
                $slotOrder,
                $currentSlotIndex,
                $itemSlotIndex,
                $subjectId,
                $passedSubjectIds,
                $droppedSubjectIds,
                $currentlyEnrolledSubjectIds,
                $trcCreditedSubjectIdSet,
                $transcriptGradeBySubjectId,
                $itemYearLevel > 0 ? $itemYearLevel : null,
                $curriculumStandingYear,
                false,
            );

            $manualStatus = (string) ($manualCourseStatusBySubjectId[$subjectId] ?? '');
            if (in_array($manualStatus, ['not_started', 'ongoing', 'completed', 'dropped', 'failed'], true)) {
                $status = $manualStatus;
            }

            if ($status !== 'failed') {
                continue;
            }

            if ($this->enrollmentWorkflowService->subjectAlreadyCompleted($schoolId, $studentUserId, $subjectId)) {
                continue;
            }

            try {
                $this->enrollmentWorkflowService->assertPrerequisitesMetForSubject(
                    $schoolId,
                    $studentUserId,
                    $subjectId,
                    $programId,
                    $itemYearLevel > 0 ? $itemYearLevel : $curriculumStandingYear,
                    $enrollmentSemesterId,
                );
            } catch (\RuntimeException) {
                continue;
            }

            $backlog[$subjectId] = true;
        }

        return array_map('intval', array_keys($backlog));
    }

    /**
     * @param  list<int>  $subjectIdWhitelist
     * @param  array<int, int>  $prerequisiteYearBySubjectId
     * @return array<int, array<string, mixed>>
     */
    private function buildSubjectScheduleRowsForProgramSubjectsInTermSlot(
        int $schoolId,
        int $semesterId,
        int $programId,
        array $subjectIdWhitelist,
        ?int $prerequisiteFilterStudentUserId,
        array $prerequisiteYearBySubjectId,
    ): array {
        if ($subjectIdWhitelist === []) {
            return [];
        }
        $whitelist = array_fill_keys($subjectIdWhitelist, true);
        $termSemesterIds = Semester::idsForSameTermSlot($schoolId, $semesterId);

        $classGroups = ClassGroup::query()
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($termSemesterIds): void {
                $q->whereNull('semester_id')->orWhereIn('semester_id', $termSemesterIds);
            })
            ->where('program_id', $programId)
            ->where('status', '!=', 'archived')
            ->orderBy('name')
            ->get();

        if ($classGroups->isEmpty()) {
            return [];
        }

        $classGroupById = $classGroups->keyBy('id');
        $classGroupIds = $classGroups->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $sessionsQuery = ClassSession::query()
            ->with(['subject:id,code,title,units', 'teacher:id,full_name'])
            ->where('school_id', $schoolId)
            ->whereIn('class_group_id', $classGroupIds)
            ->whereIn('status', ['draft', 'locked'])
            ->whereIn('subject_id', $subjectIdWhitelist);

        if (Schema::hasColumn('class_sessions', 'semester_id')) {
            $sessionsQuery->where(function ($q) use ($termSemesterIds): void {
                $q->whereIn('semester_id', $termSemesterIds)->orWhereNull('semester_id');
            });
        }

        $sessions = $sessionsQuery
            ->orderBy('subject_id')
            ->orderBy('class_group_id')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        if ($sessions->isEmpty()) {
            return [];
        }

        $subjectIds = $sessions
            ->pluck('subject_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0 && isset($whitelist[$id]))
            ->unique()
            ->values()
            ->all();

        $offerings = SubjectOffering::query()
            ->where('school_id', $schoolId)
            ->whereIn('semester_id', $termSemesterIds)
            ->whereIn('subject_id', $subjectIds)
            ->orderByRaw('CASE WHEN semester_id = ? THEN 0 ELSE 1 END', [$semesterId])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'draft' THEN 1 ELSE 9 END")
            ->orderBy('id')
            ->get()
            ->groupBy('subject_id')
            ->map(fn ($rows) => $rows->first());

        $sections = Section::query()
            ->where('school_id', $schoolId)
            ->whereIn('subject_offering_id', $offerings->pluck('id')->filter()->all())
            ->get();
        $sectionsByOfferingAndIdentifier = [];
        foreach ($sections as $section) {
            $sectionsByOfferingAndIdentifier[(int) $section->subject_offering_id.'|'.(string) $section->identifier] = $section;
        }

        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $enrollmentCountsBySectionId = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', $activeStatuses)
            ->whereIn('section_id', $sections->pluck('id')->all())
            ->select('section_id', DB::raw('COUNT(*) as total'))
            ->groupBy('section_id')
            ->pluck('total', 'section_id')
            ->map(fn ($total): int => (int) $total)
            ->all();

        $rowsBySubject = [];
        foreach ($sessions->groupBy('subject_id') as $subjectId => $subjectSessions) {
            $subjectId = (int) $subjectId;
            if (! isset($whitelist[$subjectId])) {
                continue;
            }
            $subject = $subjectSessions->first()?->subject;
            if (! $subject) {
                continue;
            }

            $cohortYear = (int) ($prerequisiteYearBySubjectId[$subjectId] ?? 1);
            if ($prerequisiteFilterStudentUserId !== null && $prerequisiteFilterStudentUserId > 0) {
                try {
                    $this->enrollmentWorkflowService->assertPrerequisitesMetForSubject(
                        $schoolId,
                        $prerequisiteFilterStudentUserId,
                        $subjectId,
                        $programId,
                        $cohortYear,
                        $semesterId,
                    );
                } catch (\RuntimeException) {
                    continue;
                }
                if ($this->enrollmentWorkflowService->subjectAlreadyCompleted(
                    $schoolId,
                    $prerequisiteFilterStudentUserId,
                    $subjectId
                )) {
                    continue;
                }
            }

            $row = [
                'subject_id' => $subjectId,
                'subject_code' => (string) $subject->code,
                'subject_title' => (string) $subject->title,
                'units' => (float) $subject->units,
                'enrollment_row_kind' => 'backlog',
                'options' => [],
            ];

            foreach ($subjectSessions->groupBy('class_group_id') as $classGroupId => $groupSessions) {
                $classGroupId = (int) $classGroupId;
                /** @var ClassGroup|null $classGroup */
                $classGroup = $classGroupById->get($classGroupId);
                if (! $classGroup) {
                    continue;
                }

                $offering = $offerings->get($subjectId);
                $sectionIdentifier = $this->buildSectionIdentifierForClassGroup($classGroupId);
                $section = $offering
                    ? ($sectionsByOfferingAndIdentifier[(int) $offering->id.'|'.$sectionIdentifier] ?? null)
                    : null;
                $isEnrollmentOpen = (bool) $classGroup->is_enrollment_open
                    && (! $section || (string) $section->status === 'open');
                $enrolledCount = $section ? (int) ($enrollmentCountsBySectionId[(int) $section->id] ?? 0) : 0;
                $capacity = max((int) ($classGroup->student_capacity ?? 0), 1);
                $remaining = $isEnrollmentOpen ? max($capacity - $enrolledCount, 0) : 0;

                $sessionBlocks = $groupSessions->map(function (ClassSession $session): array {
                    $start = (string) substr((string) $session->start_time, 0, 5);
                    $end = (string) substr((string) $session->end_time, 0, 5);
                    $dayOfWeek = (int) $session->day_of_week;
                    $dayLabel = match ($dayOfWeek) {
                        1 => 'Mon',
                        2 => 'Tue',
                        3 => 'Wed',
                        4 => 'Thu',
                        5 => 'Fri',
                        6 => 'Sat',
                        7 => 'Sun',
                        default => 'Day '.$dayOfWeek,
                    };

                    return [
                        'day_of_week' => $dayOfWeek,
                        'day' => $dayLabel,
                        'start_time' => $start,
                        'end_time' => $end,
                        'start_min' => ((int) substr($start, 0, 2) * 60) + (int) substr($start, 3, 2),
                        'end_min' => ((int) substr($end, 0, 2) * 60) + (int) substr($end, 3, 2),
                        'teacher_name' => (string) ($session->teacher?->full_name ?? 'TBA'),
                    ];
                })->values()->all();

                $row['options'][] = [
                    'subject_id' => $subjectId,
                    'subject_code' => (string) $subject->code,
                    'subject_title' => (string) $subject->title,
                    'class_group_id' => $classGroupId,
                    'class_group_name' => (string) $classGroup->name,
                    'year_level' => (int) $classGroup->year_level,
                    'is_open' => $isEnrollmentOpen,
                    'capacity' => $capacity,
                    'enrolled_count' => $enrolledCount,
                    'remaining' => $remaining,
                    'sessions' => $sessionBlocks,
                ];
            }

            $row['options'] = collect($row['options'])
                ->sortBy(fn (array $option): string => (string) ($option['class_group_name'] ?? ''))
                ->values()
                ->all();

            if ($row['options'] !== []) {
                $rowsBySubject[$subjectId] = $row;
            }
        }

        return collect($rowsBySubject)
            ->sortBy(fn (array $row): string => (string) ($row['subject_code'] ?? ''))
            ->values()
            ->all();
    }

    /**
     * Build selectable schedule options by subject for a specific program/year/semester.
     *
     * @param  ?int  $prerequisiteFilterStudentUserId  When set, subjects whose {@see subject_prerequisites} are not met (no passing released grade) are omitted.
     * @return array<int, array<string, mixed>>
     */
    private function buildSubjectScheduleRows(
        int $schoolId,
        int $semesterId,
        int $programId,
        int $yearLevel,
        ?int $prerequisiteFilterStudentUserId = null,
    ): array {
        $termSemesterIds = Semester::idsForSameTermSlot($schoolId, $semesterId);

        $classGroups = ClassGroup::query()
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($termSemesterIds): void {
                $q->whereNull('semester_id')->orWhereIn('semester_id', $termSemesterIds);
            })
            ->where('program_id', $programId)
            ->where('year_level', $yearLevel)
            ->where('status', '!=', 'archived')
            ->orderBy('name')
            ->get();

        if ($classGroups->isEmpty()) {
            return [];
        }

        $classGroupById = $classGroups->keyBy('id');
        $classGroupIds = $classGroups->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $sessionsQuery = ClassSession::query()
            ->with(['subject:id,code,title,units', 'teacher:id,full_name'])
            ->where('school_id', $schoolId)
            ->whereIn('class_group_id', $classGroupIds)
            ->whereIn('status', ['draft', 'locked']);

        if (Schema::hasColumn('class_sessions', 'semester_id')) {
            $sessionsQuery->where(function ($q) use ($termSemesterIds): void {
                $q->whereIn('semester_id', $termSemesterIds)->orWhereNull('semester_id');
            });
        }

        $sessions = $sessionsQuery
            ->orderBy('subject_id')
            ->orderBy('class_group_id')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        if ($sessions->isEmpty()) {
            return [];
        }

        $subjectIds = $sessions
            ->pluck('subject_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $offerings = SubjectOffering::query()
            ->where('school_id', $schoolId)
            ->whereIn('semester_id', $termSemesterIds)
            ->whereIn('subject_id', $subjectIds)
            ->orderByRaw('CASE WHEN semester_id = ? THEN 0 ELSE 1 END', [$semesterId])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'draft' THEN 1 ELSE 9 END")
            ->orderBy('id')
            ->get()
            ->groupBy('subject_id')
            ->map(fn ($rows) => $rows->first());

        $sections = Section::query()
            ->where('school_id', $schoolId)
            ->whereIn('subject_offering_id', $offerings->pluck('id')->filter()->all())
            ->get();
        $sectionsByOfferingAndIdentifier = [];
        foreach ($sections as $section) {
            $sectionsByOfferingAndIdentifier[(int) $section->subject_offering_id.'|'.(string) $section->identifier] = $section;
        }

        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $enrollmentCountsBySectionId = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', $activeStatuses)
            ->whereIn('section_id', $sections->pluck('id')->all())
            ->select('section_id', DB::raw('COUNT(*) as total'))
            ->groupBy('section_id')
            ->pluck('total', 'section_id')
            ->map(fn ($total): int => (int) $total)
            ->all();

        $rowsBySubject = [];
        foreach ($sessions->groupBy('subject_id') as $subjectId => $subjectSessions) {
            $subjectId = (int) $subjectId;
            $subject = $subjectSessions->first()?->subject;
            if (! $subject) {
                continue;
            }

            if ($prerequisiteFilterStudentUserId !== null && $prerequisiteFilterStudentUserId > 0) {
                try {
                    $this->enrollmentWorkflowService->assertPrerequisitesMetForSubject(
                        $schoolId,
                        $prerequisiteFilterStudentUserId,
                        $subjectId,
                        $programId,
                        $yearLevel,
                        $semesterId,
                    );
                } catch (\RuntimeException) {
                    continue;
                }
                if ($this->enrollmentWorkflowService->subjectAlreadyCompleted(
                    $schoolId,
                    $prerequisiteFilterStudentUserId,
                    $subjectId
                )) {
                    $rowsBySubject[$subjectId] = [
                        'subject_id' => $subjectId,
                        'subject_code' => (string) $subject->code,
                        'subject_title' => (string) $subject->title,
                        'units' => (float) $subject->units,
                        'already_completed' => true,
                        'options' => [],
                    ];

                    continue;
                }
            }

            $row = [
                'subject_id' => $subjectId,
                'subject_code' => (string) $subject->code,
                'subject_title' => (string) $subject->title,
                'units' => (float) $subject->units,
                'options' => [],
            ];

            foreach ($subjectSessions->groupBy('class_group_id') as $classGroupId => $groupSessions) {
                $classGroupId = (int) $classGroupId;
                /** @var ClassGroup|null $classGroup */
                $classGroup = $classGroupById->get($classGroupId);
                if (! $classGroup) {
                    continue;
                }

                $offering = $offerings->get($subjectId);
                $sectionIdentifier = $this->buildSectionIdentifierForClassGroup($classGroupId);
                $section = $offering
                ? ($sectionsByOfferingAndIdentifier[(int) $offering->id.'|'.$sectionIdentifier] ?? null)
                    : null;
                $isEnrollmentOpen = (bool) $classGroup->is_enrollment_open
                    && (! $section || (string) $section->status === 'open');
                $enrolledCount = $section ? (int) ($enrollmentCountsBySectionId[(int) $section->id] ?? 0) : 0;
                $capacity = max((int) ($classGroup->student_capacity ?? 0), 1);
                $remaining = $isEnrollmentOpen ? max($capacity - $enrolledCount, 0) : 0;

                $sessionBlocks = $groupSessions->map(function (ClassSession $session): array {
                    $start = (string) substr((string) $session->start_time, 0, 5);
                    $end = (string) substr((string) $session->end_time, 0, 5);
                    $dayOfWeek = (int) $session->day_of_week;
                    $dayLabel = match ($dayOfWeek) {
                        1 => 'Mon',
                        2 => 'Tue',
                        3 => 'Wed',
                        4 => 'Thu',
                        5 => 'Fri',
                        6 => 'Sat',
                        7 => 'Sun',
                        default => 'Day '.$dayOfWeek,
                    };

                    return [
                        'day_of_week' => $dayOfWeek,
                        'day' => $dayLabel,
                        'start_time' => $start,
                        'end_time' => $end,
                        'start_min' => ((int) substr($start, 0, 2) * 60) + (int) substr($start, 3, 2),
                        'end_min' => ((int) substr($end, 0, 2) * 60) + (int) substr($end, 3, 2),
                        'teacher_name' => (string) ($session->teacher?->full_name ?? 'TBA'),
                    ];
                })->values()->all();

                $row['options'][] = [
                    'subject_id' => $subjectId,
                    'subject_code' => (string) $subject->code,
                    'subject_title' => (string) $subject->title,
                    'class_group_id' => $classGroupId,
                    'class_group_name' => (string) $classGroup->name,
                    'year_level' => (int) $classGroup->year_level,
                    'is_open' => $isEnrollmentOpen,
                    'capacity' => $capacity,
                    'enrolled_count' => $enrolledCount,
                    'remaining' => $remaining,
                    'sessions' => $sessionBlocks,
                ];
            }

            $row['options'] = collect($row['options'])
                ->sortBy(fn (array $option): string => (string) ($option['class_group_name'] ?? ''))
                ->values()
                ->all();

            if ($row['options'] !== [] || ! empty($row['already_completed'])) {
                $rowsBySubject[$subjectId] = $row;
            }
        }

        return collect($rowsBySubject)
            ->sortBy(fn (array $row): string => (string) ($row['subject_code'] ?? ''))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $selectedOptions
     */
    private function detectScheduleConflictMessage(array $selectedOptions): ?string
    {
        return $this->detectScheduleConflictMessageWithBaseline($selectedOptions, []);
    }

    /**
     * Same as {@see detectScheduleConflictMessage}, but time slots in $baselinePlaced are treated as
     * already occupied (e.g. current-term enrollments).
     *
     * @param  array<int, array<string, mixed>>  $selectedOptions
     * @param  array<int, array{subject_code: string, class_group_name: string, day_of_week: int, day: string, start_time: string, end_time: string, start_min: int, end_min: int}>  $baselinePlaced
     */
    private function detectScheduleConflictMessageWithBaseline(array $selectedOptions, array $baselinePlaced): ?string
    {
        $placed = array_values($baselinePlaced);
        foreach ($selectedOptions as $option) {
            $subjectCode = (string) ($option['subject_code'] ?? 'SUBJ');
            $classGroupName = (string) ($option['class_group_name'] ?? '?');
            foreach ((array) ($option['sessions'] ?? []) as $session) {
                $day = (int) ($session['day_of_week'] ?? 0);
                $startMin = (int) ($session['start_min'] ?? 0);
                $endMin = (int) ($session['end_min'] ?? 0);
                foreach ($placed as $existing) {
                    if ($day !== (int) $existing['day_of_week']) {
                        continue;
                    }
                    if ($startMin < (int) $existing['end_min'] && $endMin > (int) $existing['start_min']) {
                        return 'Schedule conflict between '
                        .$subjectCode.' ('.($session['day'] ?? 'Day').' '.($session['start_time'] ?? '').'-'.($session['end_time'] ?? '').', Group '.$classGroupName.') and '
                        .$existing['subject_code'].' ('.$existing['day'].' '.$existing['start_time'].'-'.$existing['end_time'].', Group '.$existing['class_group_name'].').';
                    }
                }

                $placed[] = [
                    'subject_code' => $subjectCode,
                    'class_group_name' => $classGroupName,
                    'day_of_week' => $day,
                    'day' => (string) ($session['day'] ?? 'Day'),
                    'start_time' => (string) ($session['start_time'] ?? ''),
                    'end_time' => (string) ($session['end_time'] ?? ''),
                    'start_min' => $startMin,
                    'end_min' => $endMin,
                ];
            }
        }

        return null;
    }

    /**
     * Weekly class sessions for active non-TRC enrollments in the semester, as conflict-detection blocks.
     *
     * @return array<int, array{subject_code: string, class_group_name: string, day_of_week: int, day: string, start_time: string, end_time: string, start_min: int, end_min: int}>
     */
    private function buildScheduleConflictBaselinePlacedForStudentSemester(
        int $schoolId,
        int $studentUserId,
        int $semesterId,
    ): array {
        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $activeStudentEnrollments = Enrollment::query()
            ->with(['offering.subject', 'section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', $activeStatuses)
            ->get()
            ->filter(fn (Enrollment $e): bool => ! str_starts_with((string) ($e->section?->identifier ?? ''), 'TRC-'))
            ->values();

        if ($activeStudentEnrollments->isEmpty()) {
            return [];
        }

        $weeklyClassGroupIds = $activeStudentEnrollments
            ->map(fn (Enrollment $e): int => $this->extractClassGroupIdFromSectionIdentifier((string) ($e->section?->identifier ?? '')))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $weeklySubjectIds = $activeStudentEnrollments
            ->pluck('offering.subject_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $weeklyEnrollmentPairs = $activeStudentEnrollments
            ->map(function (Enrollment $enrollment): string {
                $classGroupId = $this->extractClassGroupIdFromSectionIdentifier((string) ($enrollment->section?->identifier ?? ''));
                $subjectId = (int) ($enrollment->offering?->subject_id ?? 0);
                if ($classGroupId <= 0 || $subjectId <= 0) {
                    return '';
                }

                return $classGroupId.'|'.$subjectId;
            })
            ->filter(fn (string $pair): bool => $pair !== '')
            ->unique()
            ->values()
            ->all();

        if ($weeklyClassGroupIds === [] || $weeklySubjectIds === []) {
            return [];
        }

        $termSemesterIds = Semester::idsForSameTermSlot($schoolId, $semesterId);
        $sessionsQuery = ClassSession::query()
            ->with(['subject:id,code', 'classGroup:id,name'])
            ->where('school_id', $schoolId)
            ->whereIn('class_group_id', $weeklyClassGroupIds)
            ->whereIn('subject_id', $weeklySubjectIds)
            ->whereIn('status', ['draft', 'locked']);

        if (Schema::hasColumn('class_sessions', 'semester_id')) {
            $sessionsQuery->where(function ($q) use ($termSemesterIds): void {
                $q->whereIn('semester_id', $termSemesterIds)->orWhereNull('semester_id');
            });
        }

        $placed = [];
        foreach ($sessionsQuery->orderBy('day_of_week')->orderBy('start_time')->get() as $session) {
            if (! $session instanceof ClassSession) {
                continue;
            }
            if (! in_array((int) $session->class_group_id.'|'.(int) $session->subject_id, $weeklyEnrollmentPairs, true)) {
                continue;
            }

            $start = (string) substr((string) $session->start_time, 0, 5);
            $end = (string) substr((string) $session->end_time, 0, 5);
            $dayOfWeek = (int) $session->day_of_week;
            $dayLabel = match ($dayOfWeek) {
                1 => 'Mon',
                2 => 'Tue',
                3 => 'Wed',
                4 => 'Thu',
                5 => 'Fri',
                6 => 'Sat',
                7 => 'Sun',
                default => 'Day '.$dayOfWeek,
            };

            $placed[] = [
                'subject_code' => (string) ($session->subject?->code ?? 'SUBJ'),
                'class_group_name' => (string) ($session->classGroup?->name ?? '?'),
                'day_of_week' => $dayOfWeek,
                'day' => $dayLabel,
                'start_time' => $start,
                'end_time' => $end,
                'start_min' => ((int) substr($start, 0, 2) * 60) + (int) substr($start, 3, 2),
                'end_min' => ((int) substr($end, 0, 2) * 60) + (int) substr($end, 3, 2),
            ];
        }

        return $placed;
    }

    private function buildSectionIdentifierForClassGroup(int $classGroupId): string
    {
        return 'CG-'.$classGroupId;
    }

    /**
     * @param  array<int, string>  $sectionIdentifiers
     * @return array<int, string>
     */
    private function classGroupNamesForSectionIdentifiers(int $schoolId, array $sectionIdentifiers): array
    {
        $classGroupIds = collect($sectionIdentifiers)
            ->map(fn ($identifier): int => $this->extractClassGroupIdFromSectionIdentifier((string) $identifier))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($classGroupIds === []) {
            return [];
        }

        return ClassGroup::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $classGroupIds)
            ->pluck('name', 'id')
            ->map(fn ($name): string => (string) $name)
            ->all();
    }

    /**
     * @param  array<int, string>  $classGroupNameById
     */
    private function resolveClassGroupLabelFromSectionIdentifier(?string $sectionIdentifier, array $classGroupNameById): string
    {
        $identifier = trim((string) $sectionIdentifier);
        if ($identifier === '') {
            return 'N/A';
        }

        $classGroupId = $this->extractClassGroupIdFromSectionIdentifier($identifier);
        if ($classGroupId > 0 && isset($classGroupNameById[$classGroupId])) {
            return (string) $classGroupNameById[$classGroupId];
        }

        return $identifier;
    }

    private function extractClassGroupIdFromSectionIdentifier(string $identifier): int
    {
        if (preg_match('/^CG-(\d+)$/i', trim($identifier), $matches) === 1) {
            return (int) ($matches[1] ?? 0);
        }

        return 0;
    }

    /**
     * @return array{program_id:?int,department_id:?int,section_id:?int,scope_student_user_id:?int}
     */
    private function resolveScopeColumns(int $schoolId, string $scopeType, ?int $scopeId): array
    {
        $columns = [
            'program_id' => null,
            'department_id' => null,
            'section_id' => null,
            'scope_student_user_id' => null,
        ];

        if ($scopeType === 'all') {
            return $columns;
        }

        if ($scopeId === null || $scopeId <= 0) {
            throw ValidationException::withMessages([
                'scope_id' => 'Scope ID is required for the selected scope type.',
            ]);
        }

        $scopeExists = match ($scopeType) {
            'program' => Program::query()
                ->where('school_id', $schoolId)
                ->where('id', $scopeId)
                ->exists(),
            'department' => Department::query()
                ->where('school_id', $schoolId)
                ->where('id', $scopeId)
                ->exists(),
            'section' => Section::query()
                ->where('school_id', $schoolId)
                ->where('id', $scopeId)
                ->exists(),
            'student' => UserRole::query()
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.school_id', $schoolId)
                ->where('user_roles.user_id', $scopeId)
                ->where('user_roles.is_active', true)
                ->where('roles.code', 'student')
                ->exists(),
            default => false,
        };

        if (! $scopeExists) {
            throw ValidationException::withMessages([
                'scope_id' => 'Scope record does not belong to the active school.',
            ]);
        }

        return match ($scopeType) {
            'program' => [...$columns, 'program_id' => $scopeId],
            'department' => [...$columns, 'department_id' => $scopeId],
            'section' => [...$columns, 'section_id' => $scopeId],
            'student' => [...$columns, 'scope_student_user_id' => $scopeId],
            default => $columns,
        };
    }

    private function resolveSystemActorUserId(int $schoolId, int $fallbackUserId): int
    {
        $candidate = (int) DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->whereIn('roles.code', ['school_admin', 'registrar_staff', 'dean', 'finance_staff', 'teacher'])
            ->orderByRaw("CASE roles.code
                    WHEN 'school_admin' THEN 0
                    WHEN 'registrar_staff' THEN 1
                    WHEN 'dean' THEN 2
                    WHEN 'finance_staff' THEN 3
                    WHEN 'teacher' THEN 4
                    ELSE 9 END")
            ->orderBy('user_roles.id')
            ->value('user_roles.user_id');

        return $candidate > 0 ? $candidate : $fallbackUserId;
    }

    private function generateStudentNo(int $schoolId): string
    {
        $prefix = 'S'.now()->format('ym');
        for ($i = 0; $i < 5; $i++) {
            $candidate = $prefix.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            $exists = DB::table('student_profiles')
                ->where('school_id', $schoolId)
                ->where('student_no', $candidate)
                ->exists();
            if (! $exists) {
                return $candidate;
            }
        }

        return $prefix.now()->format('His');
    }

    private function assignAllNonStudentRolesForSchoolAdmin(int $schoolId, int $userId, int $actorUserId): void
    {
        $nonStudentRoleIds = Role::query()
            ->where('code', '!=', 'student')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        foreach ($nonStudentRoleIds as $roleId) {
            UserRole::query()->updateOrCreate(
                [
                    'user_id' => $userId,
                    'school_id' => $schoolId,
                    'role_id' => $roleId,
                ],
                [
                    'is_active' => true,
                    'assigned_by_user_id' => $actorUserId,
                    'assigned_at' => now(),
                ]
            );
        }

        $studentRoleId = Role::query()->where('code', 'student')->value('id');
        if ($studentRoleId !== null) {
            UserRole::query()
                ->where('user_id', $userId)
                ->where('school_id', $schoolId)
                ->where('role_id', (int) $studentRoleId)
                ->update(['is_active' => false]);
        }
    }

    public function adminCreateAcademicYear(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'name' => [
                'required',
                'string',
                'max:20',
                'regex:/^\d{4}\s*-\s*\d{4}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trim = trim((string) $value);
                    if (! preg_match('/^(\d{4})\s*-\s*(\d{4})$/', $trim, $m)) {
                        return;
                    }
                    $start = (int) $m[1];
                    $end = (int) $m[2];
                    if (($end - $start) !== 1) {
                        $fail('School year name must span exactly one year (e.g. 2026-2027), not a multi-year range.');
                    }
                },
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', 'in:planned,active,closed'],
        ]);

        AcademicYear::query()->create([
            'school_id' => (int) $request->attributes->get('active_school_id'),
            'name' => $payload['name'],
            'start_date' => $payload['start_date'],
            'end_date' => $payload['end_date'],
            'status' => $payload['status'],
        ]);

        return back()->with('status', 'Academic year created.');
    }

    public function adminCreateCollege(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        College::query()->create([
            'school_id' => (int) $request->attributes->get('active_school_id'),
            'code' => $payload['code'],
            'name' => $payload['name'],
            'status' => 'active',
        ]);

        return back()->with('status', 'College created.');
    }

    public function adminCreateDepartment(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'college_id' => ['nullable', 'integer', 'exists:colleges,id'],
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $collegeId = null;
        if (isset($payload['college_id'])) {
            $collegeId = College::query()
                ->where('school_id', $schoolId)
                ->whereKey((int) $payload['college_id'])
                ->value('id');
        } else {
            $collegeId = College::query()
                ->where('school_id', $schoolId)
                ->orderBy('id')
                ->value('id');
        }

        if ($collegeId === null) {
            return back()->withErrors(['department' => 'No college found for this school.']);
        }

        Department::query()->create([
            'school_id' => $schoolId,
            'college_id' => (int) $collegeId,
            'code' => $payload['code'],
            'name' => $payload['name'],
            'status' => 'active',
        ]);

        return back()->with('status', 'Department created.');
    }

    public function adminCreateProgram(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'degree_level' => ['required', 'in:certificate,diploma,bachelor,master,doctorate'],
            'curriculum_year_count' => ['nullable', 'integer', 'min:1', 'max:8'],
            'max_units_per_semester' => ['nullable', 'numeric', 'min:1', 'max:99'],
        ]);

        $departmentBelongsToSchool = Department::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $payload['department_id'])
            ->exists();
        if (! $departmentBelongsToSchool) {
            return back()->withErrors(['department_id' => 'Department does not belong to your school.'])->withInput();
        }

        Program::query()->create([
            'school_id' => $schoolId,
            'department_id' => (int) $payload['department_id'],
            'code' => $payload['code'],
            'name' => $payload['name'],
            'degree_level' => $payload['degree_level'],
            'curriculum_year_count' => $payload['curriculum_year_count'] ?? 4,
            'max_units_per_semester' => $payload['max_units_per_semester'] ?? 24.0,
            'status' => 'active',
        ]);

        return back()->with('status', 'Program created.');
    }

    public function adminCreateSubject(Request $request): RedirectResponse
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
            'prerequisite_subject_ids' => ['nullable', 'array'],
            'prerequisite_subject_ids.*' => ['nullable', 'integer', 'distinct', 'exists:subjects,id'],
        ]);

        if (isset($payload['department_id'])) {
            $departmentBelongsToSchool = Department::query()
                ->where('school_id', $schoolId)
                ->whereKey((int) $payload['department_id'])
                ->exists();
            if (! $departmentBelongsToSchool) {
                return back()->withErrors(['department_id' => 'Department does not belong to your school.'])->withInput();
            }
        }

        $rawPrerequisiteIds = collect($payload['prerequisite_subject_ids'] ?? [])
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $financeRate = $this->resolveGeneralPricePerCourseUnit($schoolId);
        $unitOverride = $this->subjectUnitOverrideFromEffectiveInput(
            $payload['price_per_course_unit_effective'] ?? null,
            $financeRate
        );

        $subjectPrice = $this->resolveSubjectPriceForSchool(
            schoolId: $schoolId,
            units: (float) $payload['units'],
            fallbackPrice: (float) ($payload['price_per_subject'] ?? 0),
            pricePerCourseUnitOverride: $unitOverride
        );

        if ($rawPrerequisiteIds->isNotEmpty()) {
            $ownedPrerequisiteIds = Subject::query()
                ->where('school_id', $schoolId)
                ->whereIn('id', $rawPrerequisiteIds->all())
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if (count($ownedPrerequisiteIds) !== $rawPrerequisiteIds->count()) {
                return back()->withErrors(['prerequisite_subject_ids' => 'Prerequisites must belong to your school.'])->withInput();
            }
        }

        $subject = Subject::query()->create([
            'school_id' => $schoolId,
            'department_id' => isset($payload['department_id']) ? (int) $payload['department_id'] : null,
            'code' => $payload['code'],
            'title' => $payload['title'],
            'units' => $payload['units'],
            'price_per_course_unit_override' => $unitOverride,
            'price_per_subject' => $subjectPrice,
            'weekly_hours' => $payload['weekly_hours'],
            'duration_weeks' => $payload['duration_weeks'],
            'status' => 'active',
        ]);

        $prerequisiteIds = $rawPrerequisiteIds
            ->reject(fn (int $id): bool => $id === (int) $subject->id)
            ->unique()
            ->values();

        if ($prerequisiteIds->isNotEmpty()) {
            $rows = $prerequisiteIds
                ->map(fn (int $prerequisiteId): array => [
                    'school_id' => $schoolId,
                    'subject_id' => (int) $subject->id,
                    'prerequisite_subject_id' => $prerequisiteId,
                ])
                ->all();

            DB::table('subject_prerequisites')->upsert(
                $rows,
                ['school_id', 'subject_id', 'prerequisite_subject_id'],
                []
            );
        }

        return back()->with('status', 'Subject created.');
    }

    public function adminUpdateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $subject->school_id !== $schoolId) {
            return back()->withErrors(['subject' => 'Subject does not belong to your school.']);
        }

        $request->merge([
            'title' => trim((string) $request->input('title', '')),
        ]);

        $payload = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('subjects', 'code')
                    ->where(
                        fn ($query) => $query->where('school_id', $schoolId)->where('title', (string) $request->input('title', ''))
                    )
                    ->ignore((int) $subject->id),
            ],
            'title' => ['required', 'string', 'max:200'],
            'units' => ['required', 'numeric', 'min:0.1'],
            'price_per_subject' => ['nullable', 'numeric', 'min:0'],
            'price_per_course_unit_effective' => ['nullable', 'numeric', 'min:0'],
            'weekly_hours' => ['required', 'numeric', 'min:0.1'],
            'duration_weeks' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:active,inactive'],
            'prerequisite_subject_ids' => ['nullable', 'array'],
            'prerequisite_subject_ids.*' => ['nullable', 'integer', 'distinct', 'exists:subjects,id'],
        ]);

        if (isset($payload['department_id'])) {
            $departmentBelongsToSchool = Department::query()
                ->where('school_id', $schoolId)
                ->whereKey((int) $payload['department_id'])
                ->exists();
            if (! $departmentBelongsToSchool) {
                return back()->withErrors(['department_id' => 'Department does not belong to your school.'])->withInput();
            }
        }

        $financeRate = $this->resolveGeneralPricePerCourseUnit($schoolId);
        $unitOverride = $this->subjectUnitOverrideFromEffectiveInput(
            $payload['price_per_course_unit_effective'] ?? null,
            $financeRate
        );

        $subjectPrice = $this->resolveSubjectPriceForSchool(
            schoolId: $schoolId,
            units: (float) $payload['units'],
            fallbackPrice: (float) ($payload['price_per_subject'] ?? 0),
            pricePerCourseUnitOverride: $unitOverride
        );

        $subject->department_id = isset($payload['department_id']) ? (int) $payload['department_id'] : null;
        $subject->code = $payload['code'];
        $subject->title = $payload['title'];
        $subject->units = $payload['units'];
        $subject->price_per_course_unit_override = $unitOverride;
        $subject->price_per_subject = $subjectPrice;
        $subject->weekly_hours = $payload['weekly_hours'];
        $subject->duration_weeks = (int) $payload['duration_weeks'];
        $subject->status = $payload['status'];
        $subject->save();

        $prerequisiteIds = collect($payload['prerequisite_subject_ids'] ?? [])
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0 && $id !== (int) $subject->id)
            ->unique()
            ->values();

        if ($prerequisiteIds->isNotEmpty()) {
            $ownedPrerequisiteIds = Subject::query()
                ->where('school_id', $schoolId)
                ->whereIn('id', $prerequisiteIds->all())
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if (count($ownedPrerequisiteIds) !== $prerequisiteIds->count()) {
                return back()->withErrors(['prerequisite_subject_ids' => 'Prerequisites must belong to your school.'])->withInput();
            }
        }

        DB::table('subject_prerequisites')
            ->where('school_id', $schoolId)
            ->where('subject_id', (int) $subject->id)
            ->delete();

        if ($prerequisiteIds->isNotEmpty()) {
            $rows = $prerequisiteIds
                ->map(fn (int $prerequisiteId): array => [
                    'school_id' => $schoolId,
                    'subject_id' => (int) $subject->id,
                    'prerequisite_subject_id' => $prerequisiteId,
                ])
                ->all();

            DB::table('subject_prerequisites')->insert($rows);
        }

        return back()->with('status', 'Subject updated.');
    }

    public function adminAddCurriculumItem(Request $request)
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'year_level' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $program = Program::query()->where('school_id', $schoolId)->find((int) $payload['program_id']);
        $semester = Semester::query()->where('school_id', $schoolId)->find((int) $payload['semester_id']);
        $subject = Subject::query()->where('school_id', $schoolId)->find((int) $payload['subject_id']);
        if ($program === null || $semester === null || $subject === null) {
            $msg = 'Selected program/semester/subject must belong to your school.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => $msg, 'errors' => ['curriculum' => [$msg]]], 422);
            }

            return back()->withErrors(['curriculum' => $msg]);
        }

        $subjectId = (int) $payload['subject_id'];
        $yearLevel = (int) $payload['year_level'];
        $semesterId = (int) $payload['semester_id'];

        $duplicateElsewhere = ProgramCurriculumItem::query()
            ->where('school_id', $schoolId)
            ->where('program_id', (int) $payload['program_id'])
            ->where('subject_id', $subjectId)
            ->where(function ($q) use ($yearLevel, $semesterId): void {
                $q->where('year_level', '!=', $yearLevel)
                    ->orWhere('semester_id', '!=', $semesterId);
            })
            ->exists();

        if ($duplicateElsewhere) {
            $message = 'This subject is already in the curriculum for this program (another year or term). Remove it there first, or choose a different subject.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['curriculum' => [$message]],
                ], 422);
            }

            return back()->withErrors(['curriculum' => $message]);
        }

        ProgramCurriculumItem::query()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'program_id' => (int) $payload['program_id'],
                'semester_id' => $semesterId,
                'subject_id' => $subjectId,
                'year_level' => $yearLevel,
            ],
            [
                'status' => 'active',
                'created_by_user_id' => $actorUserId,
            ]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Subject added to curriculum plan.']);
        }

        return back()->with('status', 'Subject added to curriculum plan.');
    }

    public function adminRemoveCurriculumItem(Request $request, ProgramCurriculumItem $curriculumItem)
    {
        if ((int) $curriculumItem->school_id !== (int) $request->attributes->get('active_school_id')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Curriculum item does not belong to your school.'], 422);
            }

            return back()->withErrors(['curriculum' => 'Curriculum item does not belong to your school.']);
        }

        $curriculumItem->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Curriculum item removed.']);
        }

        return back()->with('status', 'Curriculum item removed.');
    }

    public function adminSaveProgramProspectus(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'prospectus_name' => ['required', 'string', 'max:180'],
            'year_count' => ['nullable', 'integer', 'min:1', 'max:8'],
            'status' => ['nullable', 'in:draft,active,archived'],
        ]);

        $programId = (int) $payload['program_id'];
        $program = Program::query()->where('school_id', $schoolId)->find($programId);
        if ($program === null) {
            return back()->withErrors(['prospectus' => 'Selected program does not belong to your school.'])->withInput();
        }

        $yearCount = (int) ($payload['year_count'] ?? $program->curriculum_year_count ?? 4);
        $yearCount = max(1, min(8, $yearCount));

        $program->forceFill([
            'curriculum_year_count' => $yearCount,
        ])->save();

        $prospectus = ProgramProspectus::query()->create([
            'school_id' => $schoolId,
            'program_id' => $programId,
            'name' => (string) $payload['prospectus_name'],
            'year_count' => $yearCount,
            'status' => $payload['status'] ?? 'draft',
            'created_by_user_id' => $actorUserId,
        ]);

        $rows = ProgramCurriculumItem::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('status', 'active')
            ->get(['semester_id', 'subject_id', 'year_level'])
            ->map(function (ProgramCurriculumItem $item) use ($prospectus, $actorUserId): array {
                return [
                    'program_prospectus_id' => (int) $prospectus->id,
                    'semester_id' => (int) $item->semester_id,
                    'subject_id' => (int) $item->subject_id,
                    'year_level' => (int) $item->year_level,
                    'status' => 'active',
                    'created_by_user_id' => $actorUserId,
                ];
            })
            ->values()
            ->all();

        if (! empty($rows)) {
            ProgramProspectusItem::query()->insert($rows);
        }

        return back()->with('status', 'Prospectus saved for this curriculum.');
    }

    public function adminLoadProgramProspectusById(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'program_prospectus_id' => ['required', 'integer', 'exists:program_prospectuses,id'],
        ]);

        $prospectusId = (int) $payload['program_prospectus_id'];
        $prospectus = ProgramProspectus::query()->find($prospectusId);
        if ($prospectus === null || (int) $prospectus->school_id !== $schoolId) {
            return back()->withErrors(['prospectus' => 'Prospectus does not belong to your school.'])->withInput();
        }

        $programId = (int) $prospectus->program_id;

        Program::query()
            ->where('school_id', $schoolId)
            ->whereKey($programId)
            ->update([
                'curriculum_year_count' => max(1, min(8, (int) ($prospectus->year_count ?? 4))),
            ]);

        // Replace the working curriculum with the snapshot items.
        ProgramCurriculumItem::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->delete();

        $items = ProgramProspectusItem::query()
            ->where('program_prospectus_id', $prospectusId)
            ->where('status', 'active')
            ->get(['semester_id', 'subject_id', 'year_level']);

        if ($items->isNotEmpty()) {
            $rows = $items->map(function (ProgramProspectusItem $item) use ($schoolId, $programId, $actorUserId): array {
                return [
                    'school_id' => $schoolId,
                    'program_id' => $programId,
                    'semester_id' => (int) $item->semester_id,
                    'subject_id' => (int) $item->subject_id,
                    'year_level' => (int) $item->year_level,
                    'status' => 'active',
                    'created_by_user_id' => $actorUserId,
                ];
            })->values()->all();

            ProgramCurriculumItem::query()->insert($rows);
        }

        return back()->with('status', 'Prospectus loaded into the current working curriculum.');
    }

    public function adminUpdateProgramCurriculumSettings(Request $request, Program $program): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        if ((int) $program->school_id !== $schoolId) {
            return back()->withErrors(['curriculum' => 'Program does not belong to your school.'])->withInput();
        }

        $payload = $request->validate([
            'curriculum_year_count' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $program->forceFill([
            'curriculum_year_count' => (int) $payload['curriculum_year_count'],
        ])->save();

        return back()->with('status', 'Curriculum settings updated.');
    }

    public function adminResetProgramCurriculum(Request $request, Program $program): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        if ((int) $program->school_id !== $schoolId) {
            return back()->withErrors(['curriculum' => 'Program does not belong to your school.'])->withInput();
        }

        ProgramCurriculumItem::query()
            ->where('school_id', $schoolId)
            ->where('program_id', (int) $program->id)
            ->delete();

        return back()->with('status', 'Working curriculum cleared. Add subjects again, then save changes.');
    }

    public function adminCreateSemester(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_code' => ['required', Rule::in($this->allowedTermCodes())],
            'name' => ['required', 'string', 'max:30'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', 'in:planned,enrollment_open,in_progress,closed'],
        ]);

        $academicYearBelongsToSchool = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $payload['academic_year_id'])
            ->exists();
        if (! $academicYearBelongsToSchool) {
            return back()->withErrors(['academic_year_id' => 'Academic year does not belong to your school.'])->withInput();
        }

        $school = School::find($schoolId);
        $validTermCodes = $school->term_codes;

        if (! in_array($payload['term_code'], $validTermCodes)) {
            return back()->withErrors([
                'term_code' => 'Invalid term code for this school\'s term system.',
            ])->withInput();
        }

        Semester::query()->create([
            'school_id' => $schoolId,
            'academic_year_id' => (int) $payload['academic_year_id'],
            'term_code' => $payload['term_code'],
            'name' => $payload['name'],
            'start_date' => $payload['start_date'],
            'end_date' => $payload['end_date'],
            'status' => $payload['status'],
        ]);

        return back()->with('status', 'Semester created.');
    }

    public function adminCreateOffering(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'teacher_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'schedule_summary' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,open,closed,cancelled'],
        ]);

        $subject = Subject::query()
            ->where('school_id', $schoolId)
            ->find((int) $payload['subject_id']);
        if ($subject === null) {
            return back()->withErrors(['subject_id' => 'Subject does not belong to your school.'])->withInput();
        }

        $semester = Semester::query()
            ->where('school_id', $schoolId)
            ->find((int) $payload['semester_id']);
        if ($semester === null) {
            return back()->withErrors(['semester_id' => 'Semester does not belong to your school.'])->withInput();
        }

        $teacherUserId = isset($payload['teacher_user_id']) ? (int) $payload['teacher_user_id'] : null;
        if ($teacherUserId !== null) {
            $isActiveTeacher = UserRole::query()
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.school_id', $schoolId)
                ->where('user_roles.user_id', $teacherUserId)
                ->where('user_roles.is_active', true)
                ->where('roles.code', 'teacher')
                ->exists();
            if (! $isActiveTeacher) {
                return back()->withErrors(['teacher_user_id' => 'Selected teacher has no active teacher role in this school.'])->withInput();
            }

            $teacherCanTeachSubject = DB::table('teacher_subjects')
                ->where('school_id', $schoolId)
                ->where('teacher_user_id', $teacherUserId)
                ->where('subject_id', (int) $subject->id)
                ->exists();
            if (! $teacherCanTeachSubject) {
                return back()->withErrors(['teacher_user_id' => 'Selected teacher is not assigned to this subject.'])->withInput();
            }
        }

        SubjectOffering::query()->create([
            'school_id' => $schoolId,
            'subject_id' => (int) $subject->id,
            'semester_id' => (int) $semester->id,
            'assigned_teacher_user_id' => $teacherUserId,
            'schedule_summary' => $payload['schedule_summary'] ?? null,
            'status' => $payload['status'],
            'created_by_user_id' => (int) $request->attributes->get('actor_user_id'),
        ]);

        return back()->with('status', 'Subject offering created.');
    }

    public function adminCreateSection(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'subject_offering_id' => ['required', 'integer', 'exists:subject_offerings,id'],
            'identifier' => ['required', 'string', 'max:20'],
            'max_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', 'in:open,closed,cancelled'],
        ]);

        $offeringBelongsToSchool = SubjectOffering::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $payload['subject_offering_id'])
            ->exists();
        if (! $offeringBelongsToSchool) {
            return back()->withErrors(['subject_offering_id' => 'Subject offering does not belong to your school.'])->withInput();
        }

        Section::query()->create([
            'school_id' => $schoolId,
            'subject_offering_id' => (int) $payload['subject_offering_id'],
            'identifier' => $payload['identifier'],
            'max_capacity' => (int) $payload['max_capacity'],
            'status' => $payload['status'],
        ]);

        return back()->with('status', 'Section created.');
    }

    public function deanAssignTeacher(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'subject_offering_id' => ['required', 'integer', 'exists:subject_offerings,id'],
            'teacher_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $subjectOffering = SubjectOffering::query()->findOrFail((int) $payload['subject_offering_id']);

        if ((int) $subjectOffering->school_id !== $schoolId) {
            return back()->withErrors(['admin' => 'Offering does not belong to your school.']);
        }

        $teacherUserId = (int) $payload['teacher_user_id'];
        $isActiveTeacher = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.user_id', $teacherUserId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'teacher')
            ->exists();
        if (! $isActiveTeacher) {
            return back()->withErrors(['teacher_user_id' => 'Selected user has no active teacher role in this school.'])->withInput();
        }

        $teacherCanTeachSubject = DB::table('teacher_subjects')
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $teacherUserId)
            ->where('subject_id', (int) $subjectOffering->subject_id)
            ->exists();
        if (! $teacherCanTeachSubject) {
            return back()->withErrors(['teacher_user_id' => 'Selected teacher is not assigned to this subject.'])->withInput();
        }

        $subjectOffering->assigned_teacher_user_id = (int) $payload['teacher_user_id'];
        $subjectOffering->save();

        return back()->with('status', 'Teacher assigned to offering.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $selectedOptions
     * @return array{0: array<int, int>, 1: array<int, int>}
     */
    private function commitScheduleSelectionsToEnrollments(
        int $schoolId,
        int $studentUserId,
        Semester $semester,
        Program $program,
        int $yearLevel,
        array $selectedOptions,
    ): array {
        $systemActorUserId = $this->resolveSystemActorUserId($schoolId, $studentUserId);
        $termSemesterIds = Semester::idsForSameTermSlot($schoolId, (int) $semester->id);
        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $selectedOfferingIds = [];
        $selectedSubjectIds = [];

        foreach ($selectedOptions as $option) {
            $subjectId = (int) ($option['subject_id'] ?? 0);
            $classGroupId = (int) ($option['class_group_id'] ?? 0);
            if ($subjectId <= 0 || $classGroupId <= 0) {
                throw new \RuntimeException('Invalid schedule option payload.');
            }

            $optionYearLevel = (int) ($option['year_level'] ?? 0);
            $effectiveYearLevel = $optionYearLevel > 0 ? $optionYearLevel : $yearLevel;

            $this->enrollmentWorkflowService->assertPrerequisitesMetForSubject(
                $schoolId,
                $studentUserId,
                $subjectId,
                (int) $program->id,
                $effectiveYearLevel,
                (int) $semester->id,
            );
            $this->enrollmentWorkflowService->assertSubjectNotAlreadyCompleted($schoolId, $studentUserId, $subjectId);

            $classGroup = ClassGroup::query()
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($termSemesterIds): void {
                    $q->whereNull('semester_id')->orWhereIn('semester_id', $termSemesterIds);
                })
                ->where('program_id', (int) $program->id)
                ->where('year_level', $effectiveYearLevel)
                ->where('id', $classGroupId)
                ->where('status', '!=', 'archived')
                ->lockForUpdate()
                ->first();
            if ($classGroup === null) {
                throw new \RuntimeException('One or more selected class schedules is no longer available.');
            }
            if (! (bool) $classGroup->is_enrollment_open) {
                throw new \RuntimeException('Enrollment is closed for class group '.($classGroup->name ?? '?').'.');
            }

            $offering = SubjectOffering::query()
                ->where('school_id', $schoolId)
                ->where('semester_id', (int) $semester->id)
                ->where('subject_id', $subjectId)
                ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'draft' THEN 1 ELSE 9 END")
                ->lockForUpdate()
                ->first();

            if ($offering === null) {
                $offering = SubjectOffering::query()->create([
                    'school_id' => $schoolId,
                    'subject_id' => $subjectId,
                    'semester_id' => (int) $semester->id,
                    'assigned_teacher_user_id' => null,
                    'schedule_summary' => 'Auto-created from student schedule preference.',
                    'status' => 'open',
                    'created_by_user_id' => $systemActorUserId,
                ]);
            }

            $sectionIdentifier = $this->buildSectionIdentifierForClassGroup($classGroupId);
            $section = Section::query()
                ->where('school_id', $schoolId)
                ->where('subject_offering_id', (int) $offering->id)
                ->where('identifier', $sectionIdentifier)
                ->lockForUpdate()
                ->first();

            if ($section === null) {
                $section = Section::query()->create([
                    'school_id' => $schoolId,
                    'subject_offering_id' => (int) $offering->id,
                    'identifier' => $sectionIdentifier,
                    'max_capacity' => max((int) ($classGroup->student_capacity ?? 0), 1),
                    'status' => 'open',
                ]);
            } elseif ((int) $section->max_capacity !== (int) $classGroup->student_capacity) {
                $section->max_capacity = max((int) ($classGroup->student_capacity ?? 0), 1);
                $section->save();
            }

            if ($section !== null && in_array((string) $section->status, ['closed', 'cancelled'], true)) {
                throw new \RuntimeException('Enrollment is closed for subject '.($option['subject_code'] ?? ('#'.$subjectId)).' in class group '.($option['class_group_name'] ?? '?').'.');
            }

            $currentEnrolled = Enrollment::query()
                ->where('school_id', $schoolId)
                ->where('semester_id', (int) $semester->id)
                ->where('subject_offering_id', (int) $offering->id)
                ->where('section_id', (int) $section->id)
                ->whereIn('status', $activeStatuses)
                ->count();

            if ($currentEnrolled >= (int) $section->max_capacity) {
                throw new \RuntimeException('Schedule slot is full for subject '.($option['subject_code'] ?? ('#'.$subjectId)).'. Please choose another time slot.');
            }

            Enrollment::query()->updateOrCreate(
                [
                    'school_id' => $schoolId,
                    'semester_id' => (int) $semester->id,
                    'student_user_id' => $studentUserId,
                    'subject_offering_id' => (int) $offering->id,
                ],
                [
                    'section_id' => (int) $section->id,
                    'status' => 'billing_pending',
                    'validation_remarks' => null,
                ]
            );

            $selectedOfferingIds[] = (int) $offering->id;
            $selectedSubjectIds[] = $subjectId;
        }

        return [
            array_values(array_unique($selectedOfferingIds)),
            array_values(array_unique($selectedSubjectIds)),
        ];
    }

    /**
     * Enrollments that still owe on the aggregate term-tuition bill (excludes financially cleared / official enrollments).
     *
     * @return array<int, string>
     */
    private function tuitionBillableEnrollmentStatuses(): array
    {
        return ['selected', 'validated', 'billing_pending'];
    }

    /**
     * Per-subject (or single-line) price breakdown for student payment history.
     *
     * @return array<int, array{code: string, title: string, units: float|null, amount: float}>
     */
    private function studentBillingLineBreakdown(Billing $billing, int $schoolId, int $studentUserId): array
    {
        if ((string) $billing->charge_type !== 'tuition' || $billing->semester_id === null) {
            $desc = trim((string) ($billing->description ?? ''));
            if ($desc === '') {
                $desc = ucfirst(str_replace('_', ' ', (string) $billing->charge_type));
            }

            return [[
                'code' => strtoupper(str_replace('_', ' ', (string) $billing->charge_type)),
                'title' => $desc,
                'units' => null,
                'amount' => (float) $billing->amount_due,
            ]];
        }

        $enrollments = Enrollment::query()
            ->with(['offering.subject', 'section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', (int) $billing->semester_id)
            ->whereIn('status', [
                'selected',
                'validated',
                'billing_pending',
                'payment_verified',
                'registrar_confirmed',
                'enrolled',
            ])
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => ! str_starts_with((string) ($enrollment->section?->identifier ?? ''), 'TRC-'))
            ->values();

        if ($enrollments->isEmpty()) {
            return [[
                'code' => 'TUITION',
                'title' => trim((string) ($billing->description ?? 'Tuition fee for selected subjects')) ?: 'Tuition fee for selected subjects',
                'units' => null,
                'amount' => (float) $billing->amount_due,
            ]];
        }

        return $enrollments->map(function (Enrollment $enrollment) use ($schoolId): array {
            $subject = $enrollment->offering?->subject;
            $units = (float) ($subject?->units ?? 0);
            $fallback = (float) ($subject?->price_per_subject ?? 0);
            $override = $subject !== null && $subject->price_per_course_unit_override !== null
                ? (float) $subject->price_per_course_unit_override
                : null;

            return [
                'code' => (string) ($subject?->code ?? 'N/A'),
                'title' => (string) ($subject?->title ?? 'Untitled'),
                'units' => $units,
                'amount' => $this->resolveSubjectPriceForSchool($schoolId, $units, $fallback, $override),
            ];
        })->values()->all();
    }

    /**
     * Year-1, first-term-slot undo: all active enrollments for the term are billing_pending, no blocking payments.
     *
     * @return array{semester_id: int, enrollment_ids: array<int, int>, billings: Collection<int, Billing>}|null
     */
    private function evaluateUndoFirstPlanEligibility(
        int $schoolId,
        int $studentUserId,
        ?Semester $semesterForStudentEnrollment,
        bool $canRegistrarViewAllRecords,
    ): ?array {
        if ($canRegistrarViewAllRecords || $semesterForStudentEnrollment === null) {
            return null;
        }

        $profile = StudentProfile::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $studentUserId)
            ->first();

        if ($profile === null || (int) $profile->year_level !== 1) {
            return null;
        }

        $termKey = strtoupper(trim((string) ($semesterForStudentEnrollment->term_code ?? '')));
        if ($termKey === '') {
            $termKey = '1ST';
        }

        if ($this->curriculumSequenceStatusService->termSlotSortOrder($termKey) !== 1) {
            return null;
        }

        $semesterId = (int) $semesterForStudentEnrollment->id;

        $enrollments = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->get();

        $active = $enrollments->filter(
            fn (Enrollment $e): bool => ! in_array((string) $e->status, ['dropped', 'cancelled', 'rejected'], true)
        );

        if ($active->isEmpty() || ! $active->every(fn (Enrollment $e): bool => (string) $e->status === 'billing_pending')) {
            return null;
        }

        $tuition = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->where('charge_type', 'tuition')
            ->where('payment_status', '!=', 'void')
            ->orderByDesc('id')
            ->first();

        $billings = $tuition !== null
            ? $this->billingWorkflowService->billingsSharingTermPaymentContext($tuition)
            : Billing::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentUserId)
                ->where('semester_id', $semesterId)
                ->where('payment_status', '!=', 'void')
                ->orderBy('id')
                ->get();

        foreach ($billings as $b) {
            if (in_array((string) $b->payment_status, ['verified', 'waived'], true)) {
                return null;
            }

            if (Payment::query()
                ->where('billing_id', (int) $b->id)
                ->whereIn('status', ['submitted', 'verified'])
                ->exists()) {
                return null;
            }

            if (Schema::hasTable('registrar_document_requests')) {
                if (DB::table('registrar_document_requests')->where('billing_id', (int) $b->id)->exists()) {
                    return null;
                }
            }

            if (Schema::hasTable('billing_queue_items')) {
                if (DB::table('billing_queue_items')->where('billing_id', (int) $b->id)->exists()) {
                    return null;
                }
            }
        }

        return [
            'semester_id' => $semesterId,
            'enrollment_ids' => $active->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
            'billings' => $billings,
        ];
    }

    /**
     * Create/update billings from active billing groups for this semester (same as visiting the Payments page).
     * Without this, students who open “Pay tuition” from Enrollments never run generation and only see the tuition row.
     */
    private function ensureBillingGroupBillingsForStudentSemester(int $schoolId, int $studentUserId, int $semesterId): void
    {
        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $seedEnrollment = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', $activeStatuses)
            ->orderByDesc('id')
            ->first();

        if ($seedEnrollment !== null) {
            $this->billingWorkflowService->generateForEnrollment($seedEnrollment);
        }
    }

    /**
     * Orphan cleanup, billing-group generation from active enrollments, and the same unpaid-billings
     * query used on the Payments page — shared with Billing for students.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Billing>
     */
    private function refreshStudentOpenBillings(int $schoolId, int $studentUserId): \Illuminate\Database\Eloquent\Collection
    {
        $orphanBillsQuery = Billing::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereNull('billing_rule_id')
            ->whereIn('payment_status', ['unpaid', 'partial', 'paid_unverified'])
            ->where('charge_type', '!=', 'tuition');

        if (Schema::hasTable('registrar_document_requests')) {
            $orphanBillsQuery->whereNotIn('id', function ($query): void {
                $query->select('billing_id')
                    ->from('registrar_document_requests')
                    ->whereNotNull('billing_id');
            });
        }

        if (Schema::hasTable('billing_queue_items')) {
            $orphanBillsQuery->whereNotIn('id', function ($query): void {
                $query->select('billing_id')
                    ->from('billing_queue_items')
                    ->whereNotNull('billing_id');
            });
        }

        foreach ($orphanBillsQuery->get() as $bill) {
            $hasPayments = Payment::query()
                ->where('billing_id', (int) $bill->id)
                ->exists();
            if (! $hasPayments) {
                $bill->delete();
            }
        }

        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $enrollments = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('status', $activeStatuses)
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (Enrollment $e) => (int) $e->semester_id)
            ->map(fn ($g) => $g->first())
            ->values();

        foreach ($enrollments as $enrollment) {
            $this->billingWorkflowService->generateForEnrollment($enrollment);
        }

        return Billing::query()
            ->with(['payments', 'rule'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where(function ($q): void {
                $q->whereNull('billing_rule_id')
                    ->orWhereHas('rule', fn ($r) => $r->where('status', 'active'));
            })
            ->whereIn('payment_status', ['unpaid', 'partial', 'paid_unverified'])
            ->whereColumn('amount_paid', '<', 'amount_due')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<int, int>
     */
    private function resolveStudentCheckoutIncludedBillingIds(Request $request, Billing $anchor): array
    {
        $context = $this->billingWorkflowService->billingsSharingTermPaymentContext($anchor);
        $allowedIds = $context->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if (! $request->boolean('checkout_billings_specified')) {
            return $allowedIds;
        }

        $fromRequest = $request->input('included_billing_ids', []);
        if (! is_array($fromRequest)) {
            $fromRequest = [];
        }

        $ids = array_values(array_unique(array_map(intval(...), $fromRequest)));
        $ids[] = (int) $anchor->id;

        return array_values(array_intersect(array_unique($ids), $allowedIds));
    }

    /**
     * @return array{intent_id: string, included_billing_ids: array<int, int>}|null
     */
    private function pullPaymongoCheckoutSession(Request $request, int $billingId): ?array
    {
        $sessionKey = 'paymongo_checkout_'.$billingId;
        $stored = $request->session()->pull($sessionKey);

        if (is_array($stored) && ! empty($stored['intent_id'])) {
            $included = $stored['included_billing_ids'] ?? [];
            if (! is_array($included)) {
                $included = [];
            }

            return [
                'intent_id' => (string) $stored['intent_id'],
                'included_billing_ids' => array_values(array_unique(array_map(intval(...), $included))),
                'checkout_billings_specified' => (bool) ($stored['checkout_billings_specified'] ?? false),
            ];
        }

        $legacyIntent = is_string($stored) ? trim($stored) : '';
        if ($legacyIntent !== '') {
            return [
                'intent_id' => $legacyIntent,
                'included_billing_ids' => [],
                'checkout_billings_specified' => false,
            ];
        }

        $legacyOnly = $request->session()->pull('paymongo_intent_'.$billingId);
        if (is_string($legacyOnly) && trim($legacyOnly) !== '') {
            return [
                'intent_id' => trim($legacyOnly),
                'included_billing_ids' => [],
                'checkout_billings_specified' => false,
            ];
        }

        return null;
    }

    private function redirectToStudentTermPaymentReview(
        int $schoolId,
        int $studentUserId,
        int $semesterId,
        ?string $fallbackStatus = null,
    ): RedirectResponse {
        $this->syncStudentSemesterTuitionBilling($schoolId, $studentUserId, $semesterId);
        $this->ensureBillingGroupBillingsForStudentSemester($schoolId, $studentUserId, $semesterId);

        $unsettledStatuses = ['unpaid', 'partial', 'paid_unverified'];

        $tuitionBilling = Billing::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->where('student_user_id', $studentUserId)
            ->where('charge_type', 'tuition')
            ->whereIn('payment_status', $unsettledStatuses)
            ->orderByDesc('id')
            ->first();

        if ($tuitionBilling !== null) {
            return redirect('/tenant/billing/'.(int) $tuitionBilling->id.'/review');
        }

        $anyUnpaidBilling = Billing::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('payment_status', $unsettledStatuses)
            ->orderBy('id')
            ->first();

        if ($anyUnpaidBilling !== null) {
            return redirect('/tenant/billing/'.(int) $anyUnpaidBilling->id.'/review');
        }

        return redirect('/tenant/payments')->with(
            'status',
            $fallbackStatus ?? 'No payment is due for this term.',
        );
    }

    private function syncStudentSemesterTuitionBilling(int $schoolId, int $studentUserId, int $semesterId): void
    {
        $billableEnrollments = Enrollment::query()
            ->with(['section', 'offering'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', $this->tuitionBillableEnrollmentStatuses())
            ->get()
            ->filter(fn (Enrollment $e): bool => ! str_starts_with((string) ($e->section?->identifier ?? ''), 'TRC-'));

        $subjectIds = $billableEnrollments
            ->pluck('offering.subject_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $newDue = 0.0;
        if ($subjectIds !== []) {
            $subjectsById = Subject::query()
                ->where('school_id', $schoolId)
                ->whereIn('id', $subjectIds)
                ->get()
                ->keyBy('id');

            // Use the same pricing logic as the payment-review page: prefer per-course-unit rate from
            // finance settings, fall back to the subject's stored price_per_subject.
            $pricePerCourseUnit = $this->resolveGeneralPricePerCourseUnit($schoolId);

            foreach ($billableEnrollments as $enrollment) {
                $sid = (int) ($enrollment->offering?->subject_id ?? 0);
                if ($sid <= 0) {
                    continue;
                }
                $subject = $subjectsById->get($sid);
                if ($subject === null) {
                    continue;
                }
                $units = (float) ($subject->units ?? 0);
                $fallback = (float) ($subject->price_per_subject ?? 0);
                $override = $subject->price_per_course_unit_override !== null
                    ? (float) $subject->price_per_course_unit_override
                    : null;
                $newDue += $this->resolveSubjectPriceForSchool($schoolId, $units, $fallback, $override);
            }
        }

        $financeUserId = (int) DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'finance_staff')
            ->orderBy('user_roles.id')
            ->value('user_roles.user_id');
        if ($financeUserId <= 0) {
            $financeUserId = $studentUserId;
        }

        $billing = Billing::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $semesterId)
            ->where('student_user_id', $studentUserId)
            ->where('charge_type', 'tuition')
            ->orderByDesc('id')
            ->first();

        if ($newDue <= 0) {
            if ($billing !== null && (float) $billing->amount_paid <= 0.0) {
                $billing->delete();
            }

            $this->billingWorkflowService->advanceEnrollmentsWhenSemesterBillingSettled(
                $schoolId,
                $studentUserId,
                $semesterId,
            );

            return;
        }

        if ($billing === null) {
            Billing::query()->create([
                'school_id' => $schoolId,
                'semester_id' => $semesterId,
                'student_user_id' => $studentUserId,
                'enrollment_id' => null,
                'billing_rule_id' => null,
                'charge_type' => 'tuition',
                'description' => 'Tuition fee for selected subjects',
                'amount_due' => $newDue,
                'amount_paid' => 0,
                'payment_status' => 'unpaid',
                'clearance_status' => 'not_cleared',
                'generated_by_finance_user_id' => $financeUserId,
            ]);

            return;
        }

        $billing->amount_due = $newDue;
        $billing->save();
    }

    /**
     * @return array{0: \Illuminate\Database\Eloquent\Collection<int, Enrollment>, 1: \Illuminate\Support\Collection<int, array<string, mixed>>}
     */
    private function loadStudentEnrollmentsAndWeeklyClassSessions(int $schoolId, int $userId, ?int $restrictSemesterId = null): array
    {
        $query = Enrollment::query()
            ->with(['offering.subject', 'section'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $userId)
            ->orderByDesc('id');
        if ($restrictSemesterId !== null && $restrictSemesterId > 0) {
            $query->where('semester_id', $restrictSemesterId);
        }
        $myEnrollments = $query->get();

        $classGroupNameById = $this->classGroupNamesForSectionIdentifiers(
            $schoolId,
            $myEnrollments->pluck('section.identifier')->all()
        );
        $myEnrollments->each(function (Enrollment $enrollment) use ($classGroupNameById): void {
            $enrollment->setAttribute(
                'class_group_label',
                $this->resolveClassGroupLabelFromSectionIdentifier(
                    $enrollment->section?->identifier,
                    $classGroupNameById
                )
            );
        });

        $activeEnrollmentStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $activeStudentEnrollments = $myEnrollments
            ->filter(fn (Enrollment $enrollment): bool => in_array((string) $enrollment->status, $activeEnrollmentStatuses, true))
            ->values();

        $weeklyClassGroupIds = $activeStudentEnrollments
            ->pluck('section.identifier')
            ->map(fn ($identifier): int => $this->extractClassGroupIdFromSectionIdentifier((string) $identifier))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $weeklySubjectIds = $activeStudentEnrollments
            ->pluck('offering.subject_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $weeklyEnrollmentPairs = $activeStudentEnrollments
            ->map(function (Enrollment $enrollment): string {
                $classGroupId = $this->extractClassGroupIdFromSectionIdentifier((string) ($enrollment->section?->identifier ?? ''));
                $subjectId = (int) ($enrollment->offering?->subject_id ?? 0);
                if ($classGroupId <= 0 || $subjectId <= 0) {
                    return '';
                }

                return $classGroupId.'|'.$subjectId;
            })
            ->filter(fn (string $pair): bool => $pair !== '')
            ->unique()
            ->values()
            ->all();

        $studentWeeklyScheduleRows = collect();
        if ($weeklyClassGroupIds !== [] && $weeklySubjectIds !== []) {
            $studentWeeklyScheduleRows = ClassSession::query()
                ->with(['subject:id,code,title', 'teacher:id,full_name', 'classGroup:id,name'])
                ->where('school_id', $schoolId)
                ->whereIn('class_group_id', $weeklyClassGroupIds)
                ->whereIn('subject_id', $weeklySubjectIds)
                ->whereIn('status', ['draft', 'locked'])
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->filter(fn (ClassSession $session): bool => in_array(
                    (int) $session->class_group_id.'|'.(int) $session->subject_id,
                    $weeklyEnrollmentPairs,
                    true
                ))
                ->map(function (ClassSession $session): array {
                    $dayLabel = match ((int) $session->day_of_week) {
                        1 => 'Monday',
                        2 => 'Tuesday',
                        3 => 'Wednesday',
                        4 => 'Thursday',
                        5 => 'Friday',
                        6 => 'Saturday',
                        7 => 'Sunday',
                        default => 'Day '.(int) $session->day_of_week,
                    };

                    $startTime = substr((string) $session->start_time, 0, 5);
                    $endTime = substr((string) $session->end_time, 0, 5);
                    $startMin = ((int) substr((string) $session->start_time, 0, 2) * 60) + (int) substr((string) $session->start_time, 3, 2);
                    $endMin = ((int) substr((string) $session->end_time, 0, 2) * 60) + (int) substr((string) $session->end_time, 3, 2);

                    return [
                        'day_order' => (int) $session->day_of_week,
                        'day_label' => $dayLabel,
                        'time_label' => $startTime.' - '.$endTime,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'start_min' => $startMin,
                        'end_min' => $endMin,
                        'subject_code' => (string) ($session->subject?->code ?? 'N/A'),
                        'subject_title' => (string) ($session->subject?->title ?? 'Untitled Subject'),
                        'class_group' => (string) ($session->classGroup?->name ?? 'N/A'),
                        'session_type' => strtoupper((string) ($session->session_type ?? 'CLASS')),
                        'teacher_name' => (string) ($session->teacher?->full_name ?? 'TBA'),
                    ];
                })
                ->values();
        }

        return [$myEnrollments, $studentWeeklyScheduleRows];
    }

    /**
     * Subjects the transferee may still add in the given semester only: candidates come from
     * {@see buildMergedStudentPlanScheduleRows} (standing cohort plus backlog retakes). Coverage uses
     * passing grades (dean-approved, registrar-finalized, or released) plus non-TRC enrollments in this semester only.
     *
     * @return array<int, int>
     */
    private function resolveTransfereeSelfServiceMissingSubjectIds(
        int $schoolId,
        int $studentUserId,
        int $programId,
        int $yearLevel,
        Semester $semester,
    ): array {
        $scheduleRows = $this->buildMergedStudentPlanScheduleRows(
            $schoolId,
            (int) $semester->id,
            $programId,
            $yearLevel,
            $studentUserId,
            true,
        );
        $candidateIds = collect($scheduleRows)
            ->filter(function (array $r): bool {
                if (! empty($r['already_completed'])) {
                    return false;
                }
                $options = (array) ($r['options'] ?? []);

                return $options !== [];
            })
            ->pluck('subject_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($candidateIds === []) {
            return [];
        }

        $failedGradeValues = ['5.0', '5.00', 'F', 'INC', 'DRP', 'W', 'NG'];
        $passedSubjectIds = Grade::query()
            ->with(['enrollment.offering'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('status', Grade::STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT)
            ->get()
            ->filter(fn (Grade $grade): bool => ! in_array(strtoupper((string) ($grade->grade_value ?? '')), $failedGradeValues, true))
            ->map(fn (Grade $grade): int => (int) ($grade->enrollment?->offering?->subject_id ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];
        $enrolledNonTrcSubjectIds = Enrollment::query()
            ->with(['section', 'offering'])
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->where('semester_id', (int) $semester->id)
            ->whereIn('status', $activeStatuses)
            ->get()
            ->filter(fn (Enrollment $e): bool => ! str_starts_with((string) ($e->section?->identifier ?? ''), 'TRC-'))
            ->map(fn (Enrollment $e): int => (int) ($e->offering?->subject_id ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $covered = array_values(array_unique(array_merge($passedSubjectIds, $enrolledNonTrcSubjectIds)));

        return array_values(array_diff($candidateIds, $covered));
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{subject_id:int,subject_code:string,subject_title:string,year_level:int}>
     */
    private function resolveProgramCurriculumSubjects(int $schoolId, int $programId): \Illuminate\Support\Collection
    {
        $prospectus = ProgramProspectus::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $curriculumItems = collect();
        if ($prospectus) {
            $curriculumItems = ProgramProspectusItem::query()
                ->with('subject:id,code,title')
                ->where('program_prospectus_id', (int) $prospectus->id)
                ->where('status', 'active')
                ->get()
                ->sort(function ($a, $b) {
                    if ((int) $a->year_level !== (int) $b->year_level) {
                        return (int) $a->year_level <=> (int) $b->year_level;
                    }
                    $orderA = $this->termOrder($a->semester->term_code ?? '');
                    $orderB = $this->termOrder($b->semester->term_code ?? '');
                    if ($orderA !== $orderB) {
                        return $orderA <=> $orderB;
                    }

                    return (int) $a->id <=> (int) $b->id;
                })
                ->values();
        }

        if ($curriculumItems->isEmpty()) {
            $curriculumItems = ProgramCurriculumItem::query()
                ->with('subject:id,code,title')
                ->where('school_id', $schoolId)
                ->where('program_id', $programId)
                ->where('status', 'active')
                ->get()
                ->sort(function ($a, $b) {
                    if ((int) $a->year_level !== (int) $b->year_level) {
                        return (int) $a->year_level <=> (int) $b->year_level;
                    }
                    $orderA = $this->termOrder($a->semester->term_code ?? '');
                    $orderB = $this->termOrder($b->semester->term_code ?? '');
                    if ($orderA !== $orderB) {
                        return $orderA <=> $orderB;
                    }

                    return (int) $a->id <=> (int) $b->id;
                })
                ->values();
        }

        return $curriculumItems
            ->map(function ($item): array {
                return [
                    'subject_id' => (int) ($item->subject_id ?? 0),
                    'subject_code' => (string) ($item->subject?->code ?? 'N/A'),
                    'subject_title' => (string) ($item->subject?->title ?? 'Untitled Subject'),
                    'year_level' => (int) ($item->year_level ?? 0),
                ];
            })
            ->filter(fn (array $row): bool => $row['subject_id'] > 0)
            ->unique('subject_id')
            ->values();
    }

    private function sendBrevoStudentActivationEmail(int $schoolId, User $student): void
    {
        $apiKey = trim((string) config('services.brevo.api_key', ''));
        if ($apiKey === '') {
            return;
        }

        $email = trim((string) ($student->email ?? ''));
        if ($email === '') {
            return;
        }

        $studentName = trim((string) ($student->full_name ?? 'Student'));
        $school = School::query()->find($schoolId);
        if (! $school) {
            return;
        }
        $schoolName = (string) $school->name;
        $senderEmail = (string) config('services.brevo.sender_email', 'no-reply@example.com');
        $senderName = (string) config('services.brevo.sender_name', 'Enrollment Desk');

        $subject = 'Your student account is now active';
        $portalUrl = route('school.login', ['school_code' => (string) $school->school_code]);
        $text = "Hello {$studentName},\n\n"
            ."Your student account in {$schoolName} is now active.\n"
            ."You may now sign in to your portal and continue your enrollment workflow.\n\n"
            ."Login: {$portalUrl}\n\n"
            .'If you did not expect this update, please contact the registrar immediately.';
        $html = view('emails.student-account-activated', [
            'school' => $school,
            'studentName' => $studentName,
            'portalUrl' => $portalUrl,
        ])->render();

        $payload = [
            'sender' => ['email' => $senderEmail, 'name' => $senderName],
            'to' => [['email' => $email, 'name' => $studentName]],
            'subject' => $subject,
            'textContent' => $text,
            'htmlContent' => $html,
        ];

        try {
            $response = Http::withHeaders(['api-key' => $apiKey])
                ->post('https://api.brevo.com/v3/smtp/email', $payload);

            if (! $response->successful()) {
                Log::warning('Failed to send student activation email.', [
                    'school_id' => $schoolId,
                    'student_user_id' => (int) $student->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $exception) {
            Log::warning('Exception while sending student activation email.', [
                'school_id' => $schoolId,
                'student_user_id' => (int) $student->id,
                'message' => $exception->getMessage(),
            ]);
        }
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

    private function recalculateCoursePricesByUnitRate(int $schoolId, float $pricePerCourseUnit): void
    {
        $pricePerCourseUnitSql = number_format($pricePerCourseUnit, 4, '.', '');

        Subject::query()
            ->where('school_id', $schoolId)
            ->whereNull('price_per_course_unit_override')
            ->update([
                'price_per_subject' => DB::raw('ROUND(units * '.$pricePerCourseUnitSql.', 2)'),
            ]);
    }
}
