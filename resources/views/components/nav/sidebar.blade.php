{{-- Sidebar navigation shared across tenant pages --}}
{{-- Usage: @include('components.nav.sidebar', ['active' => 'dashboard']) --}}
@php $active = $active ?? ''; @endphp
@php
    $permissionCodes = (array) session('permission_codes', []);
    $roleCodes = collect((array) session('role_codes', []))
        ->map(fn ($role) => strtolower((string) $role))
        ->filter(fn ($role) => $role !== '')
        ->values();
    $hasAnyPermission = function (array $required) use ($permissionCodes): bool {
        foreach ($required as $code) {
            if (in_array($code, $permissionCodes, true)) {
                return true;
            }
        }
        return false;
    };
    $hasAnyRole = function (array $required) use ($roleCodes): bool {
        foreach ($required as $role) {
            if ($roleCodes->contains(strtolower((string) $role))) {
                return true;
            }
        }
        return false;
    };
@endphp
@php
    $isSchoolAdmin = $hasAnyRole(['school_admin']);
    $activeSchoolId = (int) session('active_school_id', 0);
    $actorUserId = (int) session('user_id', 0);
    $showClassMenu = false;

    if ($activeSchoolId > 0 && $actorUserId > 0 && $hasAnyRole(['student'])) {
        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];

        $activeSemesterIds = \App\Models\Enrollment::query()
            ->where('school_id', $activeSchoolId)
            ->where('student_user_id', $actorUserId)
            ->whereIn('status', $activeStatuses)
            ->pluck('semester_id')
            ->filter(fn ($id) => (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($activeSemesterIds !== []) {
            $hasPaidTuitionForActiveSubjects = \App\Models\Billing::query()
                ->where('school_id', $activeSchoolId)
                ->where('student_user_id', $actorUserId)
                ->where('charge_type', 'tuition')
                ->whereIn('semester_id', $activeSemesterIds)
                ->where(function ($query): void {
                    $query->whereIn('payment_status', ['verified', 'paid_unverified', 'waived'])
                        ->orWhere(function ($paidInFull): void {
                            $paidInFull->whereColumn('amount_paid', '>=', 'amount_due')
                                ->where('amount_due', '>', 0);
                        });
                })
                ->exists();

            $showClassMenu = $hasPaidTuitionForActiveSubjects;
        }
    }

    // Pre-calc visibility for cleaner, grouped navigation
    $isRegistrarRole = $hasAnyRole(['school_admin', 'registrar_staff', 'registrar']);
    $showRegistrarMenu = $isRegistrarRole;
    $showStudentEnrollmentsLink = (! $isRegistrarRole) && $hasAnyPermission(['student.enrollment.create']);
    $isFinanceRole = $hasAnyRole(['finance_staff', 'school_admin']);
    $showFinanceMenu = $isFinanceRole && $hasAnyPermission(['finance.billing.manage', 'finance.payment.verify', 'finance.clearance.issue']);
    $showStudentPayments = (! $isFinanceRole) && $hasAnyPermission(['student.records.view']);
    $showGradesLink = $hasAnyPermission(['teacher.grades.submit', 'dean.grades.review', 'registrar.grades.finalize', 'registrar.grades.release', 'student.grades.view']);
    $showGradeApprovalLink = \App\Support\GradeApprovalVisibility::canAccessGradeApproval(request());
    $showLmsLink = $hasAnyRole(['teacher']);
    $showSchoolPageLink = $isSchoolAdmin;
    $showAdminLink = $hasAnyPermission(['school_admin.manage_staff', 'school_admin.assign_roles', 'school_admin.manage_curriculum']);
    $showDocumentRequestsStudent = $hasAnyRole(['student']) && $hasAnyPermission(['student.document.request']);
    $studentClassUpdatesNotifyCount = 0;
    if ($showClassMenu && $activeSchoolId > 0 && $actorUserId > 0) {
        $studentSubjectIds = \App\Models\Enrollment::query()
            ->where('school_id', $activeSchoolId)
            ->where('student_user_id', $actorUserId)
            ->whereIn('status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
            ->whereNotNull('subject_offering_id')
            ->pluck('subject_offering_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($studentSubjectIds->isNotEmpty()) {
            $offeringSubjectIds = \App\Models\SubjectOffering::query()
                ->whereIn('id', $studentSubjectIds->all())
                ->pluck('subject_id')
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values();

            if ($offeringSubjectIds->isNotEmpty()) {
                $since = now()->subDays(7);
                $newModulesCount = (int) \App\Models\LmsModule::query()
                    ->where('school_id', $activeSchoolId)
                    ->whereIn('subject_id', $offeringSubjectIds->all())
                    ->where('created_at', '>=', $since)
                    ->count();
                $newQuizzesCount = (int) \App\Models\LmsQuiz::query()
                    ->where('school_id', $activeSchoolId)
                    ->whereIn('subject_id', $offeringSubjectIds->all())
                    ->where('is_published', true)
                    ->where('created_at', '>=', $since)
                    ->count();
                $studentClassUpdatesNotifyCount = $newModulesCount + $newQuizzesCount;
            }
        }
    }
    $documentRequestView = strtolower((string) request()->query('view', ''));
    $documentRequestQueue = strtolower((string) request()->query('queue', ''));
    $isRegistrarDocumentsActive = $active === 'document-requests'
        && ! in_array($documentRequestView, ['cashier', 'admin'], true)
        && $documentRequestQueue !== 'enrollment';
    $isRegistrarEnrollmentUploadsActive = $active === 'document-requests'
        && ! in_array($documentRequestView, ['cashier', 'admin'], true)
        && $documentRequestQueue === 'enrollment';
    $isFinanceDocumentRequestsActive = $active === 'document-requests' && $documentRequestView === 'cashier';
    $isAdminDocumentTypesActive = $active === 'document-requests' && $documentRequestView === 'admin';
    $isRegistrarEnrollmentsActive = $active === 'enrollments';
    $isEnrollmentRequirementsActive = $active === 'enrollment-requirements';
    $isStudentClearancesActive = request()->is('tenant/clearances*');
    $isRegistrarMenuActive = $isRegistrarEnrollmentsActive
        || $isRegistrarDocumentsActive
        || $isRegistrarEnrollmentUploadsActive
        || $isAdminDocumentTypesActive
        || $isEnrollmentRequirementsActive
        || $isStudentClearancesActive
        || in_array($active, ['grade-approval-routes', 'offering-grade-schemes'], true);

    $schoolName = session('active_school_name') ?? session('school_name') ?? null;
    $schoolLogoUrl = session('active_school_logo_url');
    $primaryRole = $roleCodes->first();
    $sidebarClass = $sidebarClass ?? '';
    $isEduMockSidebar = $sidebarClass === 'sidebar--edu-mock';
    $eduMockBrandLogoUrl = null;
    if ($isEduMockSidebar && $activeSchoolId > 0) {
        $schoolForBrand = \App\Models\School::query()->find($activeSchoolId);
        if ($schoolForBrand !== null) {
            $eduMockBrandLogoUrl = $schoolForBrand->logo_url ?? $schoolForBrand->schoolSealLogoUrl();
        }
        if ($eduMockBrandLogoUrl === null && $schoolLogoUrl) {
            $eduMockBrandLogoUrl = $schoolLogoUrl;
        }
    }
    $cashierPendingCount = 0;
    $financePendingClearanceCount = 0;
    if ($showFinanceMenu && $activeSchoolId > 0) {
        $cashierPendingCount = \App\Models\Payment::query()
            ->where('status', 'submitted')
            ->whereHas('billing', function ($query) use ($activeSchoolId): void {
                $query->where('school_id', $activeSchoolId);
            })
            ->count();
        if (\Illuminate\Support\Facades\Schema::hasTable('billing_queue_items')) {
            $cashierPendingCount += \App\Models\BillingQueueItem::query()
                ->where('school_id', $activeSchoolId)
                ->where('status', \App\Models\BillingQueueItem::STATUS_PENDING)
                ->count();
        }
        if ($hasAnyPermission(['finance.billing.manage', 'finance.clearance.issue'])) {
            $financePendingClearanceCount = (int) \App\Models\Billing::query()
                ->where('school_id', $activeSchoolId)
                ->where('payment_status', 'verified')
                ->where('clearance_status', 'not_cleared')
                ->count();
        }
    }
    $financeCashierNotifyCount = $cashierPendingCount + $financePendingClearanceCount;
    $financeMenuNotifyTitle = '';
    if ($financeCashierNotifyCount > 0) {
        $financeMenuTitleParts = [];
        if ($cashierPendingCount > 0) {
            $financeMenuTitleParts[] = $cashierPendingCount.' pending payment or queue item(s)';
        }
        if ($financePendingClearanceCount > 0) {
            $financeMenuTitleParts[] = $financePendingClearanceCount.' billing(s) ready for clearance';
        }
        $financeMenuNotifyTitle = implode('; ', $financeMenuTitleParts);
    }
    $registrarPendingClearanceCount = 0;
    if ($showRegistrarMenu && $activeSchoolId > 0) {
        $registrarPendingClearanceCount = \App\Models\Billing::query()
            ->where('school_id', $activeSchoolId)
            ->where('clearance_status', 'pending_approval')
            ->where('payment_status', 'verified')
            ->count();
    }
    $registrarPendingTransfereeManualCount = 0;
    if ($showRegistrarMenu && $activeSchoolId > 0) {
        $registrarPendingTransfereeManualCount = count(
            app(\App\Services\StudentEnrollmentGateService::class)->registrarPendingTransfereeManualEnrollmentUserIds($activeSchoolId)
        );
    }
    $registrarEnrollmentUploadsPendingCount = 0;
    if ($showRegistrarMenu && $activeSchoolId > 0) {
        $enrollmentRequirementCodes = \App\Models\RegistrarDocumentType::query()
            ->where('school_id', $activeSchoolId)
            ->where('used_for_enrollment', true)
            ->where('is_active', true)
            ->pluck('code')
            ->map(fn ($code): string => (string) $code)
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        if ($enrollmentRequirementCodes->isNotEmpty()) {
            $registrarEnrollmentUploadsPendingCount = \App\Models\RegistrarDocumentRequest::query()
                ->where('school_id', $activeSchoolId)
                ->whereIn('document_type', $enrollmentRequirementCodes->all())
                ->where('status', 'submitted')
                ->count();
        }
    }
    $registrarInactiveAccountsNotifyCount = 0;
    $registrarGradeSubmissionsNotifyCount = 0;
    if ($showRegistrarMenu && $activeSchoolId > 0) {
        $notifyStudentUserIds = \App\Models\UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $activeSchoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->pluck('user_roles.user_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $notifyVerifiedClearedBillingStudentIds = \App\Models\Billing::query()
            ->where('school_id', $activeSchoolId)
            ->where('payment_status', 'verified')
            ->where('clearance_status', 'cleared')
            ->pluck('student_user_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($notifyStudentUserIds->isNotEmpty() && $notifyVerifiedClearedBillingStudentIds->isNotEmpty()) {
            $registrarInactiveAccountsNotifyCount = (int) \App\Models\User::query()
                ->whereIn('id', $notifyStudentUserIds->all())
                ->whereIn('id', $notifyVerifiedClearedBillingStudentIds->all())
                ->where('status', '!=', 'active')
                ->count();
        }

        $registrarGradeSubmissionsNotifyCount = (int) \App\Models\Grade::query()
            ->where('school_id', $activeSchoolId)
            ->whereIn('status', \App\Models\Grade::REGISTRAR_QUEUE_STATUSES)
            ->distinct()
            ->count('student_user_id');
    }
    $registrarSubmenuNotifyCount = $registrarPendingClearanceCount
        + $registrarPendingTransfereeManualCount
        + $registrarEnrollmentUploadsPendingCount
        + $registrarInactiveAccountsNotifyCount
        + $registrarGradeSubmissionsNotifyCount;
    $registrarSubmenuNotifyTitle = '';
    if ($registrarSubmenuNotifyCount > 0) {
        $registrarNotifyTitleParts = [];
        if ($registrarPendingClearanceCount > 0) {
            $registrarNotifyTitleParts[] = $registrarPendingClearanceCount.' clearance(s) awaiting registrar approval';
        }
        if ($registrarInactiveAccountsNotifyCount > 0) {
            $registrarNotifyTitleParts[] = $registrarInactiveAccountsNotifyCount.' inactive student account(s) need activation (Enrollments → Inactive Accounts)';
        }
        if ($registrarPendingTransfereeManualCount > 0) {
            $registrarNotifyTitleParts[] = $registrarPendingTransfereeManualCount.' transferee(s) need manual enrollment setup';
        }
        if ($registrarEnrollmentUploadsPendingCount > 0) {
            $registrarNotifyTitleParts[] = $registrarEnrollmentUploadsPendingCount.' enrollment document upload(s) to review';
        }
        if ($registrarGradeSubmissionsNotifyCount > 0) {
            $registrarNotifyTitleParts[] = $registrarGradeSubmissionsNotifyCount.' student(s) with grades in the registrar queue';
        }
        $registrarSubmenuNotifyTitle = implode('; ', $registrarNotifyTitleParts);
    }
@endphp

<aside class="sidebar {{ $sidebarClass }}">
    <div class="sidebar-brand">
        @if ($isEduMockSidebar)
            <div class="sidebar-brand-mock-mark {{ $eduMockBrandLogoUrl ? 'sidebar-brand-mock-mark--has-logo' : 'sidebar-brand-mock-mark--fallback' }}">
                @if ($eduMockBrandLogoUrl)
                    <img src="{{ $eduMockBrandLogoUrl }}" alt="" width="44" height="44" decoding="async">
                @else
                    <span class="sidebar-brand-mock-fallback" aria-hidden="true">{{ strtoupper(mb_substr((string) ($schoolName ?: 'S'), 0, 1)) }}</span>
                @endif
            </div>
            <div class="sidebar-brand-text-block sidebar-brand-text-block--edu-mock">
                <div class="sidebar-brand-primary sidebar-brand-primary--edu-mock">{{ $schoolName ?? 'School' }}</div>
                @if ($primaryRole)
                    <div class="sidebar-brand-role">
                        <span class="sidebar-brand-role-pill sidebar-brand-role-pill--edu-mock">{{ strtoupper($primaryRole) }}</span>
                    </div>
                @endif
            </div>
        @else
            @if ($schoolLogoUrl)
                <div class="sidebar-brand-logo-wrap">
                    <img src="{{ $schoolLogoUrl }}" alt="{{ $schoolName ?? 'School' }}" class="sidebar-brand-logo" width="44" height="44" decoding="async">
                </div>
            @else
                <div class="sidebar-brand-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </div>
            @endif
            <div class="sidebar-brand-text-block">
                <div class="sidebar-brand-primary">{{ $schoolName ?? 'School' }}</div>
                <div class="sidebar-brand-platform">EduPlatform</div>
                @if($primaryRole)
                    <div class="sidebar-brand-role">
                        <span class="sidebar-brand-role-pill">{{ strtoupper($primaryRole) }}</span>
                    </div>
                @endif
            </div>
        @endif
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Navigation</div>

        <a href="{{ url('/tenant/dashboard') }}" class="sidebar-link {{ $active === 'dashboard' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
            </svg>
            Dashboard
        </a>

        @if ($showRegistrarMenu || $showStudentEnrollmentsLink || $showClassMenu || $showGradesLink || $showGradeApprovalLink || $showLmsLink || $showDocumentRequestsStudent)
            <div class="sidebar-section-label">Academics</div>

            @if ($showRegistrarMenu)
                <button class="sidebar-submenu-toggle {{ $isRegistrarMenuActive ? 'has-active open' : '' }}"
                        type="button"
                        aria-expanded="{{ $isRegistrarMenuActive ? 'true' : 'false' }}"
                        aria-controls="sidebar-registrar-submenu"
                        @if($registrarSubmenuNotifyTitle !== '') title="{{ $registrarSubmenuNotifyTitle }}" @endif>
                    <svg class="icon-main" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                    Registrar
                    <span class="sidebar-submenu-toggle-trailing">
                        @if($registrarSubmenuNotifyCount > 0)
                            <span class="sidebar-submenu-bell" aria-hidden="true">
                                <svg class="sidebar-submenu-bell-svg" viewBox="0 0 24 24" width="16" height="16" focusable="false">
                                    <path fill="currentColor" d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                                </svg>
                            </span>
                        @endif
                        <svg class="sidebar-submenu-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </span>
                </button>

                <div id="sidebar-registrar-submenu" class="sidebar-submenu {{ $isRegistrarMenuActive ? 'open' : '' }}">
                    <div class="sidebar-submenu-inner">
                        @php
                            $verifiedStudentsTitleParts = [];
                            if ($registrarPendingClearanceCount > 0) {
                                $verifiedStudentsTitleParts[] = $registrarPendingClearanceCount.' clearance(s) awaiting registrar approval';
                            }
                            if ($registrarPendingTransfereeManualCount > 0) {
                                $verifiedStudentsTitleParts[] = $registrarPendingTransfereeManualCount.' transferee(s) need manual program and credited-course setup (Enrollments → Students tab)';
                            }
                            if ($registrarGradeSubmissionsNotifyCount > 0) {
                                $verifiedStudentsTitleParts[] = $registrarGradeSubmissionsNotifyCount.' student(s) with grades in the registrar queue (open Enrollments → Grade Submissions tab)';
                            }
                            if ($registrarInactiveAccountsNotifyCount > 0) {
                                $verifiedStudentsTitleParts[] = $registrarInactiveAccountsNotifyCount.' inactive student account(s) — open Enrollments, then the Inactive Accounts tab';
                            }
                        @endphp
                        <a href="{{ url('/tenant/enrollments#tab=reg-verified') }}" class="sidebar-sublink {{ $isRegistrarEnrollmentsActive ? 'active' : '' }}"
                           @if(count($verifiedStudentsTitleParts) > 0) title="{{ implode('; ', $verifiedStudentsTitleParts) }}" @endif>
                            Verified Students
                            @if($registrarPendingClearanceCount > 0 || $registrarPendingTransfereeManualCount > 0 || $registrarGradeSubmissionsNotifyCount > 0 || $registrarInactiveAccountsNotifyCount > 0)
                                <span class="sidebar-sublink-trailing-badges" aria-hidden="true">
                                    @if($registrarPendingClearanceCount > 0)
                                        <span class="sidebar-submenu-notify-badge sidebar-submenu-notify-badge--sublink">{{ $registrarPendingClearanceCount > 99 ? '99+' : $registrarPendingClearanceCount }}</span>
                                    @endif
                                    @if($registrarInactiveAccountsNotifyCount > 0)
                                        <span class="sidebar-submenu-notify-badge sidebar-submenu-notify-badge--sublink sidebar-submenu-notify-badge--orange">{{ $registrarInactiveAccountsNotifyCount > 99 ? '99+' : $registrarInactiveAccountsNotifyCount }}</span>
                                    @endif
                                    @if($registrarPendingTransfereeManualCount > 0)
                                        <span class="sidebar-submenu-notify-badge sidebar-submenu-notify-badge--sublink sidebar-submenu-notify-badge--rose">{{ $registrarPendingTransfereeManualCount > 99 ? '99+' : $registrarPendingTransfereeManualCount }}</span>
                                    @endif
                                    @if($registrarGradeSubmissionsNotifyCount > 0)
                                        <span class="sidebar-submenu-notify-badge sidebar-submenu-notify-badge--sublink sidebar-submenu-notify-badge--blue">{{ $registrarGradeSubmissionsNotifyCount > 99 ? '99+' : $registrarGradeSubmissionsNotifyCount }}</span>
                                    @endif
                                </span>
                            @endif
                        </a>
                        @if ($hasAnyPermission(['school_admin.manage_curriculum']))
                            <a href="{{ url('/tenant/enrollment-requirements') }}" class="sidebar-sublink {{ $isEnrollmentRequirementsActive ? 'active' : '' }}">
                                Enrollment Requirements
                            </a>
                        @endif
                        <a href="{{ url('/tenant/document-requests?view=registrar&queue=regular') }}" class="sidebar-sublink {{ $isRegistrarDocumentsActive ? 'active' : '' }}">
                            Document Requests
                        </a>
                        <a href="{{ url('/tenant/document-requests?view=registrar&queue=enrollment&enrollment_applicant=all') }}" class="sidebar-sublink {{ $isRegistrarEnrollmentUploadsActive ? 'active' : '' }}">
                            Enrollment Uploads
                            @if($registrarEnrollmentUploadsPendingCount > 0)
                                <span class="badge amber" style="margin-left:auto; font-size:0.68rem; line-height:1; padding:3px 7px;">{{ $registrarEnrollmentUploadsPendingCount }}</span>
                            @endif
                        </a>
                        <a href="{{ url('/tenant/document-requests?view=admin') }}" class="sidebar-sublink {{ $isAdminDocumentTypesActive ? 'active' : '' }}">
                            Document Types
                        </a>
                        <a href="{{ url('/tenant/clearances') }}" class="sidebar-sublink {{ $isStudentClearancesActive ? 'active' : '' }}">
                            Student Clearances
                        </a>
                        @if ($hasAnyPermission(['school_admin.manage_curriculum']))
                            <a href="{{ url('/tenant/admin/grade-approval-routes') }}" class="sidebar-sublink {{ $active === 'grade-approval-routes' ? 'active' : '' }}">
                                Grade approval routes
                            </a>
                            <a href="{{ url('/tenant/admin/offering-grade-schemes') }}" class="sidebar-sublink {{ $active === 'offering-grade-schemes' ? 'active' : '' }}">
                                Grade schemes
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            @if ($showStudentEnrollmentsLink)
                <a href="{{ url('/tenant/enrollments') }}" class="sidebar-link {{ $active === 'enrollments' ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                    Enrollments
                </a>
            @endif

            @if ($showClassMenu)
                <a href="{{ url('/tenant/class') }}" class="sidebar-link {{ $active === 'class' ? 'active' : '' }}"
                   @if($studentClassUpdatesNotifyCount > 0) title="{{ $studentClassUpdatesNotifyCount }} new class update(s) in the last 7 days" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                    Classes
                    @if($studentClassUpdatesNotifyCount > 0)
                        <span class="badge amber" style="margin-left:auto; font-size:0.68rem; line-height:1; padding:3px 7px;">{{ $studentClassUpdatesNotifyCount > 99 ? '99+' : $studentClassUpdatesNotifyCount }}</span>
                    @endif
                </a>
            @endif

            @if ($showGradesLink)
                <a href="{{ url('/tenant/grades') }}" class="sidebar-link {{ $active === 'grades' ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                    Grades
                </a>
            @endif

            @if ($showGradeApprovalLink)
                <a href="{{ url('/tenant/grade-approval') }}" class="sidebar-link {{ $active === 'grade-approval' ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="M9 12l2 2 4-4"/>
                    </svg>
                    Grade approval
                </a>
            @endif

            @if ($showLmsLink)
                <a href="{{ url('/tenant/lms') }}" class="sidebar-link {{ $active === 'lms' ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a4 4 0 0 0-4-4H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a4 4 0 0 1 4-4h6z"/>
                    </svg>
                    LMS
                </a>
            @endif

            @if ($showDocumentRequestsStudent)
                <a href="{{ url('/tenant/document-requests') }}" class="sidebar-link {{ $isRegistrarDocumentsActive ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                    Document requests
                </a>
            @endif

        @endif

        @if ($showStudentPayments)
            <div class="sidebar-section-label">Payments</div>

            <a href="{{ url('/tenant/payments') }}" class="sidebar-link {{ $active === 'payments' ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                    <line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
                Payments
            </a>
        @endif

        @if ($showFinanceMenu)
            @php
                $financeActivesPlain = ['billing', 'finance-settings', 'cashier', 'discount', 'scholarship', 'student-wallet'];
                $isFinanceActive = in_array($active, $financeActivesPlain, true)
                    || $isFinanceDocumentRequestsActive;
            @endphp
            <div class="sidebar-section-label">Finance</div>

            <button class="sidebar-submenu-toggle sidebar-submenu-toggle--finance {{ $isFinanceActive ? 'has-active open' : '' }}"
                    type="button"
                    aria-expanded="{{ $isFinanceActive ? 'true' : 'false' }}"
                    @if($financeMenuNotifyTitle !== '') title="{{ $financeMenuNotifyTitle }}" @endif>
                <svg class="icon-main" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                    <line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
                Finance
                <span class="sidebar-submenu-toggle-trailing">
                    @if($financeCashierNotifyCount > 0)
                        <span class="sidebar-submenu-bell" aria-hidden="true">
                            <svg class="sidebar-submenu-bell-svg" viewBox="0 0 24 24" width="16" height="16" focusable="false">
                                <path fill="currentColor" d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                            </svg>
                        </span>
                    @endif
                    <svg class="sidebar-submenu-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </span>
            </button>

            <div class="sidebar-submenu {{ $isFinanceActive ? 'open' : '' }}">
                <div class="sidebar-submenu-inner">
                    <a href="{{ url('/tenant/billing') }}" class="sidebar-sublink {{ $active === 'billing' ? 'active' : '' }}">
                        Billings
                    </a>
                    <a href="{{ url('/tenant/cashier') }}" class="sidebar-sublink {{ $active === 'cashier' ? 'active' : '' }}"
                       @if($financePendingClearanceCount > 0 && $cashierPendingCount > 0) title="{{ $cashierPendingCount }} payment(s) to verify; {{ $financePendingClearanceCount }} ready for clearance" @elseif($financePendingClearanceCount > 0) title="{{ $financePendingClearanceCount }} billing(s) ready for clearance (Cashier)" @elseif($cashierPendingCount > 0) title="{{ $cashierPendingCount }} pending payment / queue item(s)" @endif>
                        Cashier
                        @if($cashierPendingCount > 0 || $financePendingClearanceCount > 0)
                            <span class="sidebar-sublink-trailing-badges" style="margin-left:auto;" aria-hidden="true">
                                @if($cashierPendingCount > 0)
                                    <span class="badge amber" style="font-size:0.68rem; line-height:1; padding:3px 7px;">{{ $cashierPendingCount > 99 ? '99+' : $cashierPendingCount }}</span>
                                @endif
                                @if($financePendingClearanceCount > 0)
                                    <span class="badge green" style="font-size:0.68rem; line-height:1; padding:3px 7px;">{{ $financePendingClearanceCount > 99 ? '99+' : $financePendingClearanceCount }}</span>
                                @endif
                            </span>
                        @endif
                    </a>
                    <a href="{{ url('/tenant/document-requests?view=cashier') }}" class="sidebar-sublink {{ $isFinanceDocumentRequestsActive ? 'active' : '' }}">
                        Document requests
                    </a>
                    <a href="{{ url('/tenant/discount') }}" class="sidebar-sublink {{ $active === 'discount' ? 'active' : '' }}">
                        Discount
                    </a>
                    <a href="{{ url('/tenant/scholarship') }}" class="sidebar-sublink {{ $active === 'scholarship' ? 'active' : '' }}">
                        Scholarship
                    </a>
                    <a href="{{ url('/tenant/student-wallet') }}" class="sidebar-sublink {{ $active === 'student-wallet' ? 'active' : '' }}">
                        Student Wallet
                    </a>
                    <a href="{{ url('/tenant/finance-settings') }}" class="sidebar-sublink {{ $active === 'finance-settings' ? 'active' : '' }}">
                        Finance settings
                    </a>
                </div>
            </div>
        @endif

        @if ($showSchoolPageLink || $showAdminLink)
            <div class="sidebar-section-label">School</div>

            @if ($showAdminLink)
                <a href="{{ url('/tenant/admin') }}" class="sidebar-link {{ $active === 'admin' ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/>
                    </svg>
                    Academic Management
                </a>
            @endif

            @if ($hasAnyPermission(['school_admin.manage_curriculum']))
            @endif

            @php
                $settingsActives = ['settings-account', 'school-page'];
                $isSettingsActive = in_array($active, $settingsActives, true);
            @endphp
            <div class="sidebar-section-label">Settings</div>

            <button class="sidebar-submenu-toggle {{ $isSettingsActive ? 'has-active open' : '' }}"
                    type="button"
                    aria-expanded="{{ $isSettingsActive ? 'true' : 'false' }}"
                    aria-controls="sidebar-settings-submenu">
                <svg class="icon-main" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                </svg>
                Settings
                <svg class="sidebar-submenu-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </button>

            <div id="sidebar-settings-submenu" class="sidebar-submenu {{ $isSettingsActive ? 'open' : '' }}">
                <div class="sidebar-submenu-inner">
                    @if ($showSchoolPageLink)
                        <a href="{{ url('/tenant/school-page') }}" class="sidebar-sublink {{ $active === 'school-page' ? 'active' : '' }}">
                            Branding &amp; Public Page
                        </a>
                    @endif
                    <a href="{{ url('/tenant/settings/account') }}" class="sidebar-sublink {{ $active === 'settings-account' ? 'active' : '' }}">
                        Account
                    </a>
                    <form method="post" action="{{ url('/logout') }}" style="margin-top: 10px;" class="sidebar-logout-form">
                        @csrf
                        <button type="submit" class="sidebar-sublink" style="width:100%; text-align:left; background:transparent; border:0; padding-left: 10px; padding-right: 10px; cursor:pointer;">
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </nav>
</aside>

<div class="sidebar-overlay"></div>

