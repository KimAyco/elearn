<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Billing;
use App\Models\Enrollment;
use App\Models\RegistrarDocumentRequest;
use App\Models\RegistrarDocumentType;
use App\Models\Semester;
use App\Services\RbacService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentRequestController extends Controller
{
    private const TERM_OPTIONS = [
        '1ST' => 'First Semester',
        '2ND' => 'Second Semester',
        '3RD' => 'Third Term',
        '4TH' => 'Fourth Term',
        'SUMMER' => 'Summer',
    ];

    public function __construct(
        private readonly RbacService $rbacService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (! $this->userCanAccessModule($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');
        $permissionCodes = (array) ($request->attributes->get('permission_codes') ?? []);

        $isStudent = in_array('student.document.request', $permissionCodes, true)
            && $this->isStudentActor($request);
        $isRegistrar = in_array('registrar.document.request.manage', $permissionCodes, true);
        $isCashier = in_array('finance.billing.manage', $permissionCodes, true);
        $isSchoolAdmin = in_array('school_admin.manage_curriculum', $permissionCodes, true)
            || in_array('school_admin.manage_staff', $permissionCodes, true);
        $canViewRegistrarQueue = $isRegistrar || $isSchoolAdmin;
        $viewMode = strtolower((string) $request->query('view', ''));
        $registrarQueue = strtolower((string) $request->query('queue', 'all'));
        if (! in_array($registrarQueue, ['all', 'enrollment', 'regular'], true)) {
            $registrarQueue = 'all';
        }
        $enrollmentApplicantFilter = strtolower((string) $request->query('enrollment_applicant', 'all'));
        if (! in_array($enrollmentApplicantFilter, ['all', 'regular', 'transferee'], true)) {
            $enrollmentApplicantFilter = 'all';
        }
        $registrarSearchQuery = trim((string) $request->query('registrar_q', ''));
        $showRegistrarPanel = $canViewRegistrarQueue && ! in_array($viewMode, ['cashier', 'admin'], true);
        $showCashierPanel = $isCashier && $viewMode === 'cashier';
        if (! $isRegistrar && $isCashier) {
            $showCashierPanel = true;
        }
        $showAdminPanel = $isSchoolAdmin && $viewMode === 'admin';

        $this->ensureDefaultDocumentTypes($schoolId);
        $allDocumentTypes = RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $enrollmentRequirementCodes = $allDocumentTypes
            ->where('used_for_enrollment', true)
            ->pluck('code')
            ->map(fn ($code): string => (string) $code)
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values();
        $studentDocumentTypes = $allDocumentTypes
            ->where('is_active', true)
            ->mapWithKeys(fn (RegistrarDocumentType $row) => [(string) $row->code => (string) $row->label])
            ->all();
        $studentDocumentTypes['other'] = 'Other';

        $defaultSemesterId = $this->resolveDefaultSemesterId($schoolId, $userId);

        $studentRequests = collect();
        $registrarRequests = collect();
        $cashierRequests = collect();

        if ($isStudent) {
            $studentRequests = RegistrarDocumentRequest::query()
                ->with(['billing', 'semester'])
                ->where('school_id', $schoolId)
                ->where('student_user_id', $userId)
                ->orderByDesc('id')
                ->get();

            $this->repairMissingBillingLinks($studentRequests);
        }

        if ($canViewRegistrarQueue) {
            $registrarQuery = RegistrarDocumentRequest::query()
                ->with(['billing', 'student', 'semester'])
                ->where('school_id', $schoolId)
                ->whereIn('status', ['submitted', 'ready_for_billing', 'billing_issued'])
                ->orderByDesc('id');
            $registrarRows = $registrarQuery->limit(400)->get();
            $registrarRows = $registrarRows->map(function (RegistrarDocumentRequest $row) use ($schoolId): RegistrarDocumentRequest {
                $row->setAttribute('is_enrollment_requirement', $this->isEnrollmentRequirementRow($schoolId, $row));
                $row->setAttribute('is_transferee_enrollment', $this->isTransfereeEnrollmentRow($row));

                return $row;
            });
            if ($registrarQueue === 'enrollment') {
                $registrarRows = $registrarRows->filter(fn (RegistrarDocumentRequest $row): bool => (bool) $row->getAttribute('is_enrollment_requirement'));
                if ($enrollmentApplicantFilter === 'transferee') {
                    $registrarRows = $registrarRows->filter(fn (RegistrarDocumentRequest $row): bool => (bool) $row->getAttribute('is_transferee_enrollment'));
                } elseif ($enrollmentApplicantFilter === 'regular') {
                    $registrarRows = $registrarRows->filter(fn (RegistrarDocumentRequest $row): bool => ! (bool) $row->getAttribute('is_transferee_enrollment'));
                }
            } elseif ($registrarQueue === 'regular') {
                $registrarRows = $registrarRows->filter(fn (RegistrarDocumentRequest $row): bool => ! (bool) $row->getAttribute('is_enrollment_requirement'));
            }
            if ($registrarSearchQuery !== '') {
                $needle = mb_strtolower($registrarSearchQuery);
                $registrarRows = $registrarRows->filter(function (RegistrarDocumentRequest $row) use ($needle): bool {
                    $studentName = mb_strtolower((string) ($row->student?->full_name ?? $row->student?->name ?? ''));
                    $studentEmail = mb_strtolower((string) ($row->student?->email ?? ''));
                    $documentLabel = mb_strtolower((string) $row->displayDocumentLabel());
                    $status = mb_strtolower((string) ($row->status ?? ''));
                    $requestId = (string) ((int) ($row->id ?? 0));
                    $studentId = (string) ((int) ($row->student_user_id ?? 0));

                    return str_contains($studentName, $needle)
                        || str_contains($studentEmail, $needle)
                        || str_contains($documentLabel, $needle)
                        || str_contains($status, $needle)
                        || str_contains($requestId, $needle)
                        || str_contains($studentId, $needle);
                });
            }
            $registrarRequests = $registrarRows->take(200)->values();
        }

        if ($isCashier) {
            $cashierQuery = RegistrarDocumentRequest::query()
                ->with(['billing', 'student', 'semester'])
                ->where('school_id', $schoolId)
                ->whereIn('status', ['ready_for_billing', 'billing_issued'])
                ->orderByDesc('id');
            $cashierRequests = $cashierQuery
                ->limit(200)
                ->get()
                ->reject(fn (RegistrarDocumentRequest $row): bool => $this->isEnrollmentRequirementRow($schoolId, $row))
                ->values();
        }

        $semestersForSchool = Semester::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->get(['id', 'name', 'term_code', 'academic_year_id']);

        $academicYearNameMap = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->pluck('name', 'id');

        return view('tenant.document-requests', [
            'active' => 'document-requests',
            'defaultSemesterId' => $defaultSemesterId,
            'studentRequests' => $studentRequests,
            'registrarRequests' => $registrarRequests,
            'cashierRequests' => $cashierRequests,
            'documentTypes' => $studentDocumentTypes,
            'manageableDocumentTypes' => $allDocumentTypes,
            'isStudent' => $isStudent,
            'isRegistrar' => $isRegistrar,
            'isCashier' => $isCashier,
            'isSchoolAdmin' => $isSchoolAdmin,
            'showRegistrarPanel' => $showRegistrarPanel,
            'showCashierPanel' => $showCashierPanel,
            'showAdminPanel' => $showAdminPanel,
            'semestersForSchool' => $semestersForSchool,
            'academicYearNameMap' => $academicYearNameMap,
            'academicYearsForSchool' => AcademicYear::query()
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->get(['id', 'name']),
            'termOptions' => self::TERM_OPTIONS,
            'enrollmentRequirementCodes' => $enrollmentRequirementCodes,
            'registrarQueue' => $registrarQueue,
            'enrollmentApplicantFilter' => $enrollmentApplicantFilter,
            'registrarSearchQuery' => $registrarSearchQuery,
        ]);
    }

    public function storeDocumentType(Request $request): RedirectResponse
    {
        if (! $this->userCanManageDocumentTypes($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'used_for_enrollment' => ['nullable', 'boolean'],
            'applicant_type' => ['nullable', 'in:all,new_applicant,transferee'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $code = $this->generateDocumentTypeCode($schoolId, (string) $payload['label']);

        RegistrarDocumentType::query()->create([
            'school_id' => $schoolId,
            'code' => $code,
            'label' => trim((string) $payload['label']),
            'description' => $payload['description'] ?? null,
            'default_fee_amount' => isset($payload['default_fee_amount']) && $payload['default_fee_amount'] !== ''
                ? (float) $payload['default_fee_amount']
                : null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
            'used_for_enrollment' => (bool) ($payload['used_for_enrollment'] ?? false),
            'applicant_type' => (string) ($payload['applicant_type'] ?? 'all'),
            'sort_order' => isset($payload['sort_order'])
                ? (int) $payload['sort_order']
                : (int) (RegistrarDocumentType::query()->where('school_id', $schoolId)->max('sort_order') ?? 0) + 10,
        ]);

        return redirect('/tenant/document-requests?view=admin')
            ->with('status', 'Document type added.');
    }

    public function updateDocumentType(Request $request, RegistrarDocumentType $registrarDocumentType): RedirectResponse
    {
        if (! $this->userCanManageDocumentTypes($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $registrarDocumentType->school_id !== $schoolId) {
            abort(404);
        }

        $payload = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'used_for_enrollment' => ['nullable', 'boolean'],
            'applicant_type' => ['nullable', 'in:all,new_applicant,transferee'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $registrarDocumentType->label = trim((string) $payload['label']);
        $registrarDocumentType->description = $payload['description'] ?? null;
        $registrarDocumentType->default_fee_amount = isset($payload['default_fee_amount']) && $payload['default_fee_amount'] !== ''
            ? (float) $payload['default_fee_amount']
            : null;
        $registrarDocumentType->is_active = (bool) ($payload['is_active'] ?? false);
        $registrarDocumentType->used_for_enrollment = (bool) ($payload['used_for_enrollment'] ?? false);
        $registrarDocumentType->applicant_type = (string) ($payload['applicant_type'] ?? 'all');
        if (isset($payload['sort_order'])) {
            $registrarDocumentType->sort_order = (int) $payload['sort_order'];
        }
        $registrarDocumentType->save();

        return redirect('/tenant/document-requests?view=admin')
            ->with('status', 'Document type updated.');
    }

    public function destroyDocumentType(Request $request, RegistrarDocumentType $registrarDocumentType): RedirectResponse
    {
        if (! $this->userCanManageDocumentTypes($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $registrarDocumentType->school_id !== $schoolId) {
            abort(404);
        }

        $inUse = RegistrarDocumentRequest::query()
            ->where('school_id', $schoolId)
            ->where('document_type', (string) $registrarDocumentType->code)
            ->exists();

        if ($inUse) {
            $registrarDocumentType->is_active = false;
            $registrarDocumentType->save();

            return redirect('/tenant/document-requests?view=admin')
                ->with('status', 'Document type is referenced by existing requests, so it was deactivated instead of deleted.');
        }

        $registrarDocumentType->delete();

        return redirect('/tenant/document-requests?view=admin')
            ->with('status', 'Document type removed.');
    }

    public function enrollmentRequirementsPage(Request $request): View
    {
        if (! $this->userCanManageDocumentTypes($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        $requirements = RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->where('used_for_enrollment', true)
            ->orderBy('applicant_type')
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();

        $newApplicantRequirements = $requirements
            ->whereIn('applicant_type', ['new_applicant', 'all'])
            ->values();
        $transfereeRequirements = $requirements
            ->whereIn('applicant_type', ['transferee', 'all'])
            ->values();

        return view('tenant.enrollment-requirements', [
            'active' => 'enrollment-requirements',
            'requirements' => $requirements,
            'newApplicantRequirements' => $newApplicantRequirements,
            'transfereeRequirements' => $transfereeRequirements,
        ]);
    }

    public function storeEnrollmentRequirement(Request $request): RedirectResponse
    {
        if (! $this->userCanManageDocumentTypes($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        $payload = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'applicant_type' => ['required', 'in:new_applicant,transferee'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $code = $this->generateDocumentTypeCode($schoolId, (string) $payload['label']);
        RegistrarDocumentType::query()->create([
            'school_id' => $schoolId,
            'code' => $code,
            'label' => trim((string) $payload['label']),
            'description' => $payload['description'] ?? null,
            'default_fee_amount' => null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
            'used_for_enrollment' => true,
            'applicant_type' => (string) $payload['applicant_type'],
            'sort_order' => isset($payload['sort_order'])
                ? (int) $payload['sort_order']
                : (int) (RegistrarDocumentType::query()->where('school_id', $schoolId)->max('sort_order') ?? 0) + 10,
        ]);

        return redirect('/tenant/enrollment-requirements')
            ->with('status', 'Enrollment requirement added.');
    }

    public function updateEnrollmentRequirement(Request $request, RegistrarDocumentType $registrarDocumentType): RedirectResponse
    {
        if (! $this->userCanManageDocumentTypes($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $registrarDocumentType->school_id !== $schoolId) {
            abort(404);
        }

        $payload = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'applicant_type' => ['required', 'in:new_applicant,transferee'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $registrarDocumentType->label = trim((string) $payload['label']);
        $registrarDocumentType->description = $payload['description'] ?? null;
        $registrarDocumentType->is_active = (bool) ($payload['is_active'] ?? true);
        $registrarDocumentType->used_for_enrollment = true;
        $registrarDocumentType->applicant_type = (string) $payload['applicant_type'];
        if (isset($payload['sort_order'])) {
            $registrarDocumentType->sort_order = (int) $payload['sort_order'];
        }
        $registrarDocumentType->save();

        return redirect('/tenant/enrollment-requirements')
            ->with('status', 'Enrollment requirement updated.');
    }

    public function destroyEnrollmentRequirement(Request $request, RegistrarDocumentType $registrarDocumentType): RedirectResponse
    {
        if (! $this->userCanManageDocumentTypes($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $registrarDocumentType->school_id !== $schoolId) {
            abort(404);
        }

        $registrarDocumentType->used_for_enrollment = false;
        $registrarDocumentType->save();

        return redirect('/tenant/enrollment-requirements')
            ->with('status', 'Enrollment requirement removed from enrollment flow.');
    }

    public function store(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        $payload = $request->validate([
            'document_type' => ['required', 'string', 'max:64'],
            'document_type_label' => ['nullable', 'string', 'max:120'],
            'student_notes' => ['nullable', 'string', 'max:2000'],
            'semester_id' => ['nullable', 'integer'],
            'school_year' => ['nullable', 'regex:/^\d{4}\s*-\s*\d{4}$/'],
            'term_code' => ['nullable', 'string', 'max:10'],
        ]);

        $allowedCodes = RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->pluck('code')
            ->map(fn ($code) => (string) $code)
            ->all();
        $allowedCodes[] = 'other';

        if (! in_array($payload['document_type'], $allowedCodes, true)) {
            return back()->withErrors(['document_type' => 'Invalid document type.'])->withInput();
        }

        if ($payload['document_type'] === 'other' && empty(trim((string) ($payload['document_type_label'] ?? '')))) {
            return back()->withErrors(['document_type_label' => 'Please specify the document for "Other".'])->withInput();
        }

        $semesterId = 0;
        $schoolYearRaw = trim((string) ($payload['school_year'] ?? ''));
        $schoolYearName = preg_replace('/\s+/', '', $schoolYearRaw);
        $termCode = strtoupper(trim((string) ($payload['term_code'] ?? '')));

        if ($schoolYearName !== '' && $termCode !== '') {
            if (! array_key_exists($termCode, self::TERM_OPTIONS)) {
                return back()->withErrors(['term_code' => 'Invalid term selected.'])->withInput();
            }

            $academicYearId = (int) (AcademicYear::query()
                ->where('school_id', $schoolId)
                ->whereRaw("REPLACE(name, ' ', '') = ?", [$schoolYearName])
                ->value('id') ?? 0);
            if ($academicYearId <= 0) {
                return back()->withErrors(['school_year' => 'School year not found. Please use format YYYY-YYYY and an existing school year.'])->withInput();
            }

            $semesterId = (int) (Semester::query()
                ->where('school_id', $schoolId)
                ->where('academic_year_id', $academicYearId)
                ->where('term_code', $termCode)
                ->orderByDesc('id')
                ->value('id') ?? 0);

            if ($semesterId <= 0) {
                return back()->withErrors([
                    'term_code' => 'No semester found for the selected school year and term.',
                ])->withInput();
            }
        }

        if ($semesterId <= 0) {
            $semesterId = isset($payload['semester_id']) ? (int) $payload['semester_id'] : 0;
        }
        if ($semesterId <= 0) {
            $semesterId = (int) $this->resolveDefaultSemesterId($schoolId, $userId);
        }

        if ($semesterId <= 0) {
            return back()->withErrors(['semester_id' => 'No active semester found. You need an enrollment for this school first.'])->withInput();
        }

        $semesterOk = Semester::query()
            ->where('school_id', $schoolId)
            ->where('id', $semesterId)
            ->exists();
        if (! $semesterOk) {
            return back()->withErrors(['semester_id' => 'Invalid semester for this school.'])->withInput();
        }

        $label = $payload['document_type'] === 'other'
            ? trim((string) $payload['document_type_label'])
            : null;

        RegistrarDocumentRequest::query()->create([
            'school_id' => $schoolId,
            'student_user_id' => $userId,
            'semester_id' => $semesterId,
            'document_type' => $payload['document_type'],
            'document_type_label' => $label,
            'student_notes' => $payload['student_notes'] ?? null,
            'status' => 'submitted',
        ]);

        return back()->with('status', 'Your document request was submitted. The registrar will prepare it and forward it to the cashier for billing.');
    }

    public function registrarPrepare(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        if (! in_array($registrarDocumentRequest->status, ['submitted', 'ready_for_billing'], true)) {
            return back()->withErrors(['document' => 'This request cannot be updated in its current state.']);
        }

        if ($this->isEnrollmentRequirementRow($schoolId, $registrarDocumentRequest)) {
            return back()->withErrors(['document' => 'Enrollment requirements are student uploads. Use the confirm action instead of uploading a registrar file.']);
        }

        if ($registrarDocumentRequest->status === 'ready_for_billing' && $registrarDocumentRequest->billing_id !== null) {
            return back()->withErrors(['document' => 'Billing was already issued for this request.']);
        }

        $docMaxKb = (int) config('uploads.document_upload_max_kb');

        $payload = $request->validate([
            'fee_amount' => ['required', 'numeric', 'min:0.01'],
            'document' => $registrarDocumentRequest->document_path
                ? ['nullable', 'file', 'max:'.$docMaxKb, 'mimes:pdf,doc,docx,jpg,jpeg,png']
                : ['required', 'file', 'max:'.$docMaxKb, 'mimes:pdf,doc,docx,jpg,jpeg,png'],
        ]);

        $path = $registrarDocumentRequest->document_path;
        $orig = $registrarDocumentRequest->document_original_name;

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $orig = $file->getClientOriginalName();
            $dir = 'registrar_documents/'.$schoolId.'/'.$registrarDocumentRequest->id;
            $path = $file->store($dir, 'local');
            if ($registrarDocumentRequest->document_path) {
                Storage::disk('local')->delete($registrarDocumentRequest->document_path);
            }
        }

        if ($path === null || $path === '') {
            return back()->withErrors(['document' => 'Please upload the prepared document file.']);
        }

        $registrarDocumentRequest->fee_amount = $payload['fee_amount'];
        $registrarDocumentRequest->document_path = $path;
        $registrarDocumentRequest->document_original_name = $orig;
        $registrarDocumentRequest->prepared_by_registrar_user_id = $actorUserId > 0 ? $actorUserId : null;
        $registrarDocumentRequest->status = 'ready_for_billing';
        $registrarDocumentRequest->forwarded_to_cashier_at = now();
        $registrarDocumentRequest->save();

        return back()->with('status', 'Document uploaded and forwarded to the cashier for billing.');
    }

    public function confirmEnrollmentRequirement(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): RedirectResponse
    {
        if (! $this->userCanReviewEnrollmentRequirements($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        if (! $this->isEnrollmentRequirementRow($schoolId, $registrarDocumentRequest)) {
            return back()->withErrors(['document' => 'This action is only for enrollment requirements.']);
        }

        if ((string) $registrarDocumentRequest->status !== 'submitted') {
            return back()->withErrors(['document' => 'Only submitted requirements can be confirmed.']);
        }

        $path = (string) ($registrarDocumentRequest->document_path ?? '');
        if ($path === '' || ! Storage::disk('local')->exists($path)) {
            return back()->withErrors(['document' => 'Uploaded requirement file is missing. Ask the student to re-submit.']);
        }

        $registrarDocumentRequest->prepared_by_registrar_user_id = $actorUserId > 0 ? $actorUserId : null;
        $registrarDocumentRequest->forwarded_to_cashier_at = now();
        $registrarDocumentRequest->status = 'ready_for_billing';
        $registrarDocumentRequest->save();

        return back()->with('status', 'Enrollment requirement confirmed. Student can proceed with enrollment.');
    }

    public function staffDownload(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): StreamedResponse|RedirectResponse
    {
        if (! $this->userCanReviewEnrollmentRequirements($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');

        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        $fileMeta = $this->resolveExistingRequestFileMeta($registrarDocumentRequest);
        if ($fileMeta === null) {
            return back()->withErrors(['download' => 'Uploaded file is missing.']);
        }

        return Storage::disk('local')->download($fileMeta['path'], $fileMeta['name']);
    }

    public function staffView(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): View|RedirectResponse
    {
        if (! $this->userCanReviewEnrollmentRequirements($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        $fileMeta = $this->resolveExistingRequestFileMeta($registrarDocumentRequest);
        if ($fileMeta === null) {
            return back()->withErrors(['download' => 'Uploaded file is missing.']);
        }

        $mime = $this->resolveRequestFileMimeType($fileMeta['absolute_path']);
        $canInlinePreview = str_starts_with($mime, 'image/')
            || in_array($mime, ['application/pdf', 'text/plain'], true);

        return view('tenant.document-request-preview', [
            'active' => 'document-requests',
            'requestRow' => $registrarDocumentRequest,
            'fileName' => $fileMeta['name'],
            'mimeType' => $mime,
            'canInlinePreview' => $canInlinePreview,
            'previewUrl' => url('/tenant/document-requests/'.$registrarDocumentRequest->id.'/staff-view/content'),
            'downloadUrl' => url('/tenant/document-requests/'.$registrarDocumentRequest->id.'/staff-download'),
        ]);
    }

    public function staffViewContent(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): \Symfony\Component\HttpFoundation\BinaryFileResponse|RedirectResponse
    {
        if (! $this->userCanReviewEnrollmentRequirements($request)) {
            abort(403);
        }

        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        $fileMeta = $this->resolveExistingRequestFileMeta($registrarDocumentRequest);
        if ($fileMeta === null) {
            return back()->withErrors(['download' => 'Uploaded file is missing.']);
        }

        $mime = $this->resolveRequestFileMimeType($fileMeta['absolute_path']);

        return response()->file($fileMeta['absolute_path'], [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($fileMeta['name']).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function cashierIssueBilling(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        if (! in_array((string) $registrarDocumentRequest->status, ['ready_for_billing', 'billing_issued'], true)) {
            return back()->withErrors(['billing' => 'Cashier billing can only be issued when the request is ready for billing.']);
        }

        if ($registrarDocumentRequest->billing_id !== null) {
            $existingBilling = Billing::query()
                ->where('school_id', $schoolId)
                ->where('id', (int) $registrarDocumentRequest->billing_id)
                ->first();
            if ($existingBilling !== null) {
                return back()->withErrors(['billing' => 'A billing record is already linked to this request.']);
            }

            // Auto-heal stale references (billing row deleted while request still marked as issued).
            $registrarDocumentRequest->billing_id = null;
            $registrarDocumentRequest->save();
        }

        if ($registrarDocumentRequest->document_path === null || $registrarDocumentRequest->fee_amount === null) {
            return back()->withErrors(['billing' => 'Registrar must upload a document and set a fee before billing.']);
        }

        $fee = (float) $registrarDocumentRequest->fee_amount;
        if ($fee <= 0) {
            return back()->withErrors(['billing' => 'Fee amount must be greater than zero.']);
        }

        $desc = 'Document: '.$registrarDocumentRequest->displayDocumentLabel();
        if (strlen($desc) > 240) {
            $desc = substr($desc, 0, 237).'...';
        }

        $generatedBy = $actorUserId > 0
            ? $actorUserId
            : ($this->rbacService->firstFinanceUserId($schoolId) ?? (int) ($registrarDocumentRequest->prepared_by_registrar_user_id ?? 0));

        if ($generatedBy <= 0) {
            return back()->withErrors(['billing' => 'Unable to assign billing to a finance user. Please contact support.']);
        }

        $billing = Billing::query()->create([
            'school_id' => $schoolId,
            'semester_id' => (int) $registrarDocumentRequest->semester_id,
            'student_user_id' => (int) $registrarDocumentRequest->student_user_id,
            'enrollment_id' => null,
            'billing_rule_id' => null,
            'charge_type' => 'other',
            'description' => $desc.' (Req #'.$registrarDocumentRequest->id.')',
            'amount_due' => $fee,
            'amount_paid' => 0,
            'payment_status' => 'unpaid',
            'clearance_status' => 'not_cleared',
            'generated_by_finance_user_id' => $generatedBy,
        ]);

        $registrarDocumentRequest->billing_id = (int) $billing->id;
        $registrarDocumentRequest->status = 'billing_issued';
        $registrarDocumentRequest->save();

        return back()->with('status', 'Billing #'.$billing->id.' created. The student can pay under Payments.');
    }

    public function download(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): StreamedResponse|RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        if ((int) $registrarDocumentRequest->student_user_id !== $userId) {
            abort(403);
        }

        $registrarDocumentRequest->load('billing');

        if (! $registrarDocumentRequest->isPaid()) {
            return redirect('/tenant/document-requests')->withErrors(['download' => 'Pay the related bill first, then download your document.']);
        }

        $path = $registrarDocumentRequest->document_path;
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return redirect('/tenant/document-requests')->withErrors(['download' => 'File is missing. Please contact the registrar.']);
        }

        $name = $registrarDocumentRequest->document_original_name ?: basename($path);

        return Storage::disk('local')->download($path, $name);
    }

    public function cancel(Request $request, RegistrarDocumentRequest $registrarDocumentRequest): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        $userId = (int) $request->attributes->get('actor_user_id');

        if ((int) $registrarDocumentRequest->school_id !== $schoolId) {
            abort(404);
        }

        if ((int) $registrarDocumentRequest->student_user_id !== $userId) {
            abort(403);
        }

        if ($registrarDocumentRequest->status !== 'submitted') {
            return back()->withErrors(['cancel' => 'Only pending requests that the registrar has not yet processed can be cancelled.']);
        }

        $registrarDocumentRequest->status = 'cancelled';
        $registrarDocumentRequest->save();

        return back()->with('status', 'Request cancelled.');
    }

    private function userCanAccessModule(Request $request): bool
    {
        $codes = (array) ($request->attributes->get('permission_codes') ?? []);

        return in_array('student.document.request', $codes, true)
            || in_array('registrar.document.request.manage', $codes, true)
            || in_array('finance.billing.manage', $codes, true)
            || in_array('school_admin.manage_curriculum', $codes, true)
            || in_array('school_admin.manage_staff', $codes, true);
    }

    private function isEnrollmentRequirementRequest(int $schoolId, string $documentTypeCode): bool
    {
        $code = trim($documentTypeCode);
        if ($schoolId <= 0 || $code === '') {
            return false;
        }

        return RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->where('code', $code)
            ->where('used_for_enrollment', true)
            ->exists();
    }

    private function isEnrollmentRequirementRow(int $schoolId, RegistrarDocumentRequest $request): bool
    {
        if ($this->isEnrollmentRequirementRequest($schoolId, (string) $request->document_type)) {
            return true;
        }

        $path = trim((string) ($request->document_path ?? ''));
        if ($path !== '' && str_starts_with($path, 'enrollment_requirements/')) {
            return true;
        }

        $notes = strtolower((string) ($request->student_notes ?? ''));

        return str_contains($notes, 'transferee');
    }

    private function isTransfereeEnrollmentRow(RegistrarDocumentRequest $request): bool
    {
        $notes = strtolower((string) ($request->student_notes ?? ''));

        return str_contains($notes, 'transferee');
    }

    /**
     * @return array{path:string,name:string,absolute_path:string}|null
     */
    private function resolveExistingRequestFileMeta(RegistrarDocumentRequest $request): ?array
    {
        $path = (string) ($request->document_path ?? '');
        if ($path === '' || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $name = $request->document_original_name ?: basename($path);

        return [
            'path' => $path,
            'name' => $name,
            'absolute_path' => Storage::disk('local')->path($path),
        ];
    }

    private function resolveRequestFileMimeType(string $absolutePath): string
    {
        $mime = (string) (mime_content_type($absolutePath) ?: '');
        if ($mime !== '' && $mime !== 'application/octet-stream') {
            return $mime;
        }

        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'txt' => 'text/plain',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            default => 'application/octet-stream',
        };
    }

    private function userCanManageDocumentTypes(Request $request): bool
    {
        $codes = (array) ($request->attributes->get('permission_codes') ?? []);

        return in_array('school_admin.manage_curriculum', $codes, true)
            || in_array('school_admin.manage_staff', $codes, true);
    }

    private function userCanReviewEnrollmentRequirements(Request $request): bool
    {
        $codes = (array) ($request->attributes->get('permission_codes') ?? []);

        return in_array('registrar.document.request.manage', $codes, true)
            || in_array('school_admin.manage_curriculum', $codes, true)
            || in_array('school_admin.manage_staff', $codes, true);
    }

    private function ensureDefaultDocumentTypes(int $schoolId): void
    {
        if ($schoolId <= 0) {
            return;
        }

        $existing = RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->exists();

        if ($existing) {
            return;
        }

        $sortOrder = 10;
        foreach (RegistrarDocumentRequest::DEFAULT_DOCUMENT_TYPES as $row) {
            RegistrarDocumentType::query()->create([
                'school_id' => $schoolId,
                'code' => (string) $row['code'],
                'label' => (string) $row['label'],
                'description' => null,
                'default_fee_amount' => null,
                'is_active' => true,
                'sort_order' => $sortOrder,
            ]);
            $sortOrder += 10;
        }
    }

    private function generateDocumentTypeCode(int $schoolId, string $label): string
    {
        $base = Str::slug($label, '_');
        if ($base === '') {
            $base = 'doc_'.substr((string) Str::uuid(), 0, 8);
        }
        $base = substr($base, 0, 56);

        if ($base === 'other') {
            $base = 'other_doc';
        }

        $candidate = $base;
        $suffix = 2;
        while (RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->where('code', $candidate)
            ->exists()
        ) {
            $candidate = substr($base, 0, 60).'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function isStudentActor(Request $request): bool
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($r) => strtolower((string) $r));

        return $roleCodes->contains('student');
    }

    private function resolveDefaultSemesterId(int $schoolId, int $studentUserId): int
    {
        $activeStatuses = ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'];

        $id = Enrollment::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('status', $activeStatuses)
            ->orderByDesc('id')
            ->value('semester_id');

        return (int) ($id ?? 0);
    }

    private function repairMissingBillingLinks($requests): void
    {
        foreach ($requests as $request) {
            if (! in_array((string) $request->status, ['ready_for_billing', 'billing_issued'], true)) {
                continue;
            }

            if ($request->billing_id !== null && $request->billing !== null) {
                continue;
            }

            $token = '(Req #'.(int) $request->id.')';

            $matched = Billing::query()
                ->where('school_id', (int) $request->school_id)
                ->where('student_user_id', (int) $request->student_user_id)
                ->where('semester_id', (int) $request->semester_id)
                ->where('charge_type', 'other')
                ->where('description', 'like', '%'.$token.'%')
                ->orderByDesc('id')
                ->first();

            if ($matched === null) {
                continue;
            }

            $request->billing_id = (int) $matched->id;
            $request->status = 'billing_issued';
            $request->save();
            $request->setRelation('billing', $matched);
        }
    }
}
