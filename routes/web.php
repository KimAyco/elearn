<?php

use App\Http\Controllers\ApplicantEnrollmentController;
use App\Http\Controllers\PublicSchoolController;
use App\Http\Controllers\SchoolRegistrationController;
use App\Http\Controllers\SuperAdmin\AuthController as SuperAdminAuthController;
use App\Http\Controllers\SuperAdmin\SchoolController as SuperAdminSchoolController;
use App\Http\Controllers\Tenant\AdminController;
use App\Http\Controllers\Tenant\AiSetupController;
use App\Http\Controllers\Tenant\AuthController as TenantAuthController;
use App\Http\Controllers\Tenant\ClearanceController;
use App\Http\Controllers\Tenant\DocumentRequestController;
use App\Http\Controllers\Tenant\GradeApprovalRouteController;
use App\Http\Controllers\Tenant\GradeChainApprovalController;
use App\Http\Controllers\Tenant\OfferingGradeSchemeController;
use App\Http\Controllers\Tenant\PortalController as TenantPortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSchoolController::class, 'index']);
Route::get('/public-media/{path}', [PublicSchoolController::class, 'publicMediaAsset'])->where('path', '.*');
Route::get('/schools/{school}/media/{kind}', [PublicSchoolController::class, 'schoolMedia'])->where('kind', 'logo|cover|footer-logo|footer_logo|footer|seal');
Route::get('/schools/{school}/media-debug', [PublicSchoolController::class, 'schoolMediaDebug'])->middleware('local.only');
Route::get('/register/school', [SchoolRegistrationController::class, 'showForm'])->name('register.school.form');
Route::post('/register/school', [SchoolRegistrationController::class, 'submit'])->name('register.school.submit');
Route::get('/register/school/{registration}/verify-email', [SchoolRegistrationController::class, 'verifyEmailForm'])->name('register.school.verify');
Route::post('/register/school/{registration}/verify-email', [SchoolRegistrationController::class, 'verifyEmailSubmit'])->name('register.school.verify.submit');
Route::post('/register/school/{registration}/verify-email/resend', [SchoolRegistrationController::class, 'resendEmailCode'])->name('register.school.verify.resend');
Route::get('/register/school/{registration}/payment', [SchoolRegistrationController::class, 'payment'])->name('register.school.payment');
Route::post('/register/school/{registration}/payment', [SchoolRegistrationController::class, 'confirmPayment'])->name('register.school.payment.confirm');
Route::get('/register/school/{registration}/payment/paymongo/return', [SchoolRegistrationController::class, 'paymongoReturn'])->name('register.school.paymongo.return');
Route::get('/schools/{school_code}/login', [PublicSchoolController::class, 'schoolLogin'])->name('school.login');
Route::get('/schools/{school_code}/enroll', [PublicSchoolController::class, 'schoolEnroll'])->name('school.enroll');

// Applicant Enrollment Wizard Routes
Route::prefix('enroll/{school_code}')->group(function (): void {
    Route::get('/step1', [ApplicantEnrollmentController::class, 'step1'])->name('enroll.step1');
    Route::post('/step1', [ApplicantEnrollmentController::class, 'processStep1']);
    Route::get('/verify-email', [ApplicantEnrollmentController::class, 'verifyEmailForm'])->name('enroll.verify');
    Route::post('/verify-email', [ApplicantEnrollmentController::class, 'verifyEmailSubmit'])->name('enroll.verify.submit');
    Route::post('/verify-email/resend', [ApplicantEnrollmentController::class, 'resendEmailCode'])->name('enroll.verify.resend');
    Route::get('/step2', [ApplicantEnrollmentController::class, 'step2'])->name('enroll.step2');
    Route::post('/step2', [ApplicantEnrollmentController::class, 'processStep2']);
    Route::get('/step3', [ApplicantEnrollmentController::class, 'step3'])->name('enroll.step3');
    Route::post('/step3', [ApplicantEnrollmentController::class, 'processStep3']);
    Route::get('/step4', [ApplicantEnrollmentController::class, 'step4'])->name('enroll.step4');
    Route::post('/complete', [ApplicantEnrollmentController::class, 'complete'])->name('enroll.complete');
    Route::post('/pay/paymongo', [ApplicantEnrollmentController::class, 'initiatePayMongoEnrollment'])->name('enroll.paymongo.initiate');
    Route::get('/paymongo/success', [ApplicantEnrollmentController::class, 'paymongoEnrollmentSuccess'])->name('enroll.paymongo.success');
    Route::get('/stripe/success', [ApplicantEnrollmentController::class, 'stripeSuccess'])->name('enroll.stripe.success');
    Route::get('/success', [ApplicantEnrollmentController::class, 'success'])->name('enroll.success');
});

Route::get('/superadmin/login', [SuperAdminAuthController::class, 'showLoginForm']);
Route::post('/superadmin/login', [SuperAdminAuthController::class, 'login'])->middleware('throttle:superadmin-login');
Route::post('/superadmin/logout', [SuperAdminAuthController::class, 'logout'])->middleware('superadmin.auth');

Route::middleware('superadmin.auth')->prefix('superadmin')->group(function (): void {
    Route::get('/', [SuperAdminSchoolController::class, 'dashboard'])->name('superadmin.dashboard');
    Route::get('/dashboard', [SuperAdminSchoolController::class, 'dashboard']);
    Route::get('/schools', [SuperAdminSchoolController::class, 'schools'])->name('superadmin.schools');
    Route::get('/pricing', [SuperAdminSchoolController::class, 'pricing'])->name('superadmin.pricing');
    Route::get('/approvals', [SuperAdminSchoolController::class, 'approvals'])->name('superadmin.approvals');
    Route::post('/schools', [SuperAdminSchoolController::class, 'store']);
    Route::post('/pricing/platform', [SuperAdminSchoolController::class, 'updatePlatformPricing']);
    Route::post('/pricing/plans', [SuperAdminSchoolController::class, 'upsertPaymentPlan']);
    Route::patch('/schools/{school}/status', [SuperAdminSchoolController::class, 'updateStatus']);
    Route::post('/registrations/{registration}/approve', [SuperAdminSchoolController::class, 'approveRegistration']);
    Route::get('/schools/{school}/subscription', [SuperAdminSchoolController::class, 'subscription']);
});

Route::get('/login', [TenantAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [TenantAuthController::class, 'login'])->middleware('throttle:tenant-login');
Route::post('/logout', [TenantAuthController::class, 'logout']);
Route::get('/tenant/session', [TenantAuthController::class, 'sessionInfo'])->middleware('tenant.context');

Route::middleware('tenant.context')->prefix('tenant')->group(function (): void {
    Route::get('/dashboard', [TenantPortalController::class, 'dashboard']);
    Route::get('/lms', [TenantPortalController::class, 'lmsPage']);
    Route::get('/lms/classes/{classGroup}/{subject}', [TenantPortalController::class, 'lmsClassDashboard'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/classes/{classGroup}/{subject}/attendance-record', [TenantPortalController::class, 'lmsAttendanceRecordPage'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/classes/{classGroup}/{subject}/document-editor', [TenantPortalController::class, 'lmsDocumentEditor'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/card-appearance', [TenantPortalController::class, 'saveLmsCourseCardAppearance']);
    Route::post('/lms/classes/{classGroup}/{subject}/lessons', [TenantPortalController::class, 'lmsStoreLesson'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/lessons/reorder', [TenantPortalController::class, 'lmsReorderLessons'])->middleware('tenant.permission:teacher.content.manage');
    Route::patch('/lms/lessons/{lesson}', [TenantPortalController::class, 'lmsUpdateLesson'])->middleware('tenant.permission:teacher.content.manage');
    Route::delete('/lms/lessons/{lesson}', [TenantPortalController::class, 'lmsDestroyLesson'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/modules', [TenantPortalController::class, 'lmsStoreModule'])->middleware('tenant.permission:teacher.content.manage');
    Route::patch('/lms/modules/{module}', [TenantPortalController::class, 'lmsUpdateModule'])->middleware('tenant.permission:teacher.content.manage');
    Route::delete('/lms/modules/{module}', [TenantPortalController::class, 'lmsDestroyModule'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/classroom-meetings', [TenantPortalController::class, 'lmsStoreClassroomMeeting'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/classroom-meetings/google', [TenantPortalController::class, 'lmsCreateClassroomMeetingWithGoogle'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/attendance/open', [TenantPortalController::class, 'lmsOpenAttendance'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/attendance/close', [TenantPortalController::class, 'lmsCloseAttendance'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/classes/{classGroup}/{subject}/attendance/status', [TenantPortalController::class, 'lmsAttendanceStatus'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/google/auth', [TenantPortalController::class, 'lmsGoogleAuth'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/google/callback', [TenantPortalController::class, 'lmsGoogleCallback']);
    Route::get('/lms/google/check', [TenantPortalController::class, 'lmsCheckGoogleConnection']);
    Route::get('/lms/modules/{module}/view', [TenantPortalController::class, 'lmsViewModule']);
    Route::get('/lms/modules/{module}/download', [TenantPortalController::class, 'lmsDownloadModule']);

    // LMS Quizzes
    Route::get('/lms/classes/{classGroup}/{subject}/gradebook', [\App\Http\Controllers\Tenant\QuizController::class, 'gradebook'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/quizzes', [\App\Http\Controllers\Tenant\QuizController::class, 'store'])->middleware('tenant.permission:teacher.content.manage');
    Route::patch('/lms/quizzes/{quiz}', [\App\Http\Controllers\Tenant\QuizController::class, 'update'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/quizzes/ai-generate', [\App\Http\Controllers\Tenant\QuizController::class, 'aiGenerate'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/quizzes/ai-upload', [\App\Http\Controllers\Tenant\QuizController::class, 'aiUploadDocument'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/quizzes/ai-generate-from-doc', [\App\Http\Controllers\Tenant\QuizController::class, 'aiGenerateFromDocument'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/classes/{classGroup}/{subject}/quizzes/ai-save', [\App\Http\Controllers\Tenant\QuizController::class, 'aiSave'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/quizzes/{quiz}/questions', [\App\Http\Controllers\Tenant\QuizController::class, 'addQuestion'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/quizzes/{quiz}/questions/ai-assist', [\App\Http\Controllers\Tenant\QuizController::class, 'aiAssistQuestion'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/quizzes/questions/{question}/edit-data', [\App\Http\Controllers\Tenant\QuizController::class, 'questionEditData'])->middleware('tenant.permission:teacher.content.manage');
    Route::patch('/lms/quizzes/questions/{question}', [\App\Http\Controllers\Tenant\QuizController::class, 'updateQuestion'])->middleware('tenant.permission:teacher.content.manage');
    Route::delete('/lms/quizzes/questions/{question}', [\App\Http\Controllers\Tenant\QuizController::class, 'deleteQuestion'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/quizzes/{quiz}/publish', [\App\Http\Controllers\Tenant\QuizController::class, 'publish'])->middleware('tenant.permission:teacher.content.manage');
    Route::delete('/lms/quizzes/{quiz}', [\App\Http\Controllers\Tenant\QuizController::class, 'destroy'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/quizzes/{quiz}/results', [\App\Http\Controllers\Tenant\QuizController::class, 'results'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/lms/attempts/{attempt}/grade', [\App\Http\Controllers\Tenant\QuizController::class, 'gradeEssay'])->middleware('tenant.permission:teacher.content.manage');

    // Student Quiz Routes
    Route::get('/lms/quiz-questions/{question}/template', [\App\Http\Controllers\Tenant\QuizController::class, 'downloadQuestionTemplate'])->middleware('tenant.permission:student.records.view');
    Route::get('/lms/quizzes/{quiz}', [\App\Http\Controllers\Tenant\QuizController::class, 'show'])->middleware('tenant.permission:student.records.view');
    Route::post('/lms/quizzes/{quiz}/start', [\App\Http\Controllers\Tenant\QuizController::class, 'start'])->middleware('tenant.permission:student.records.view');
    Route::post('/lms/quizzes/{quiz}/submit', [\App\Http\Controllers\Tenant\QuizController::class, 'submit'])->middleware('tenant.permission:student.records.view');
    Route::get('/lms/quiz-answers/{answer}/view', [\App\Http\Controllers\Tenant\QuizController::class, 'viewStudentAnswerAttachment'])->middleware('tenant.permission:teacher.content.manage');
    Route::get('/lms/quiz-answers/{answer}/attachment', [\App\Http\Controllers\Tenant\QuizController::class, 'downloadStudentAnswerAttachment'])->middleware('tenant.permission:teacher.content.manage');
    Route::post('/classes/{classGroup}/{subject}/attendance/mark', [TenantPortalController::class, 'studentMarkAttendance'])->middleware('tenant.permission:student.records.view');
    Route::get('/classes/{classGroup}/{subject}/attendance/status', [TenantPortalController::class, 'lmsAttendanceStatus'])->middleware('tenant.permission:student.records.view');
    Route::get('/classes/{classGroup}/{subject}/meet-join', [TenantPortalController::class, 'studentJoinClassroomMeet']);
    Route::get('/classes/{classGroup}/{subject}', [TenantPortalController::class, 'studentLessonsPage']);
    Route::get('/class', [TenantPortalController::class, 'classPage']);

    Route::get('/enrollments', [TenantPortalController::class, 'enrollmentsPage']);
    Route::get('/students/{user}/profile', [TenantPortalController::class, 'studentProfilePage'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::patch('/students/{user}/personal', [TenantPortalController::class, 'adminUpdateStudentPersonal'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/students/{user}/courses/{subject}/status', [TenantPortalController::class, 'updateStudentCourseStatus'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/students/{user}/manual-enroll-transferee', [TenantPortalController::class, 'manualEnrollTransfereeStudent'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/enrollments/select', [TenantPortalController::class, 'enrollSelect'])->middleware('tenant.permission:student.enrollment.create');
    Route::post('/enrollments/plan', [TenantPortalController::class, 'submitStudentPlan'])->middleware('tenant.permission:student.enrollment.create');
    Route::post('/enrollments/undo-first-plan', [TenantPortalController::class, 'undoFirstEnrollmentPlan'])->middleware('tenant.permission:student.enrollment.create');
    Route::post('/enrollments/transferee-add', [TenantPortalController::class, 'submitTransfereeAdditionalEnrollments'])->middleware('tenant.permission:student.enrollment.create');
    Route::post('/students/{user}/courses/{subject}/transcript-grade', [TenantPortalController::class, 'updateTransfereeTranscriptGrade'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/enrollments/applicant-type', [TenantPortalController::class, 'setStudentApplicantType'])->middleware('tenant.permission:student.records.view');
    Route::post('/enrollments/transferee-requirements', [TenantPortalController::class, 'submitTransfereeRequirement'])->middleware('tenant.permission:student.records.view');
    Route::post('/enrollments/{enrollment}/confirm', [TenantPortalController::class, 'enrollConfirm'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/enrollments/students/{user}/activate', [TenantPortalController::class, 'registrarActivateStudentAccount'])->middleware('tenant.permission:registrar.enrollment.confirm');

    // Finance Module
    Route::get('/billing', [TenantPortalController::class, 'billingPage']);
    Route::post('/billing/fee-settings/enrollment/general', [TenantPortalController::class, 'saveGeneralEnrollmentFee'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/fee-settings/{feeSetting}/enrollment', [TenantPortalController::class, 'updateEnrollmentFee'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/subjects/{subject}/price', [TenantPortalController::class, 'updateCoursePrice'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/categories', [TenantPortalController::class, 'createBillingCategory'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/categories/{billingCategory}/update', [TenantPortalController::class, 'updateBillingCategory'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/groups', [TenantPortalController::class, 'createBillingGroup'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/groups/{group}/update', [TenantPortalController::class, 'updateBillingGroup'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/groups/{group}/delete', [TenantPortalController::class, 'deleteBillingGroup'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/rules', [TenantPortalController::class, 'createBillingRule'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/rules/{rule}/update', [TenantPortalController::class, 'updateBillingRule'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/rules/{rule}/delete', [TenantPortalController::class, 'deleteBillingRule'])->middleware('tenant.permission:finance.billing.manage');
    // Billing setup replication: named templates
    Route::post('/billing/setup/save-template', [TenantPortalController::class, 'saveBillingTemplate'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/templates/{template}/apply', [TenantPortalController::class, 'applyBillingTemplate'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/templates/{template}/update', [TenantPortalController::class, 'updateBillingTemplate'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/templates/{template}/delete', [TenantPortalController::class, 'deleteBillingTemplate'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/other-catalog', [TenantPortalController::class, 'createCashierCatalogItem'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/other-catalog/{cashierCatalogItem}/update', [TenantPortalController::class, 'updateCashierCatalogItem'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/other-catalog/{cashierCatalogItem}/delete', [TenantPortalController::class, 'deleteCashierCatalogItem'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/billing/{billing}/payments', [TenantPortalController::class, 'submitPayment'])->middleware('tenant.permission:student.records.view');
    Route::post('/payments/{payment}/verify', [TenantPortalController::class, 'verifyPayment'])->middleware('tenant.permission:finance.payment.verify');
    Route::post('/payments/bulk-approve', [TenantPortalController::class, 'bulkApprovePayments'])->middleware('tenant.permission:finance.payment.verify');
    Route::post('/billing/{billing}/clearance', [TenantPortalController::class, 'issueClearance'])->middleware('tenant.permission:finance.clearance.issue');
    Route::post('/billing/bulk-clearance', [TenantPortalController::class, 'bulkIssueClearance'])->middleware('tenant.permission:finance.clearance.issue');
    Route::post('/billing/bulk-clearance-ids', [TenantPortalController::class, 'bulkIssueClearanceByBillingIds'])->middleware('tenant.permission:finance.clearance.issue');
    Route::post('/billing/{billing}/clearance/approve', [TenantPortalController::class, 'approveClearance'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/billing/clearance/approve-all-for-student', [TenantPortalController::class, 'approveAllClearancesForStudent'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/billing/clearance/bulk-approve-ids', [TenantPortalController::class, 'bulkApproveClearancesByBillingIds'])->middleware('tenant.permission:registrar.enrollment.confirm');
    Route::post('/billing/clearance/bulk-approve-all', [TenantPortalController::class, 'bulkApproveAllClearances'])->middleware('tenant.permission:registrar.enrollment.confirm');

    // Student payments
    Route::get('/payments', [TenantPortalController::class, 'paymentsPage'])->middleware('tenant.permission:student.records.view');
    Route::get('/payments/statement-of-account', [TenantPortalController::class, 'studentStatementOfAccount'])->middleware('tenant.permission:student.records.view');
    Route::get('/payments/{payment}/official-receipt', [TenantPortalController::class, 'studentOfficialReceipt'])->middleware('tenant.permission:student.records.view');
    Route::get('/billing/{billing}/review', [TenantPortalController::class, 'payBillingReview'])->middleware('tenant.permission:student.records.view');
    Route::get('/billing/{billing}/pay/stripe', [TenantPortalController::class, 'payBillingStripe'])->middleware('tenant.permission:student.records.view');
    Route::get('/payments/stripe/success', [TenantPortalController::class, 'stripePaymentSuccess'])->middleware('tenant.permission:student.records.view');
    Route::post('/billing/{billing}/pay/paymongo', [TenantPortalController::class, 'payBillingPayMongo'])->middleware('tenant.permission:student.records.view');
    Route::get('/payments/paymongo/success', [TenantPortalController::class, 'paymongoPaymentSuccess'])->middleware('tenant.permission:student.records.view');

    Route::get('/finance-settings', [TenantPortalController::class, 'financeSettingsPage'])->middleware('tenant.permission:finance.billing.manage');
    Route::get('/cashier', [TenantPortalController::class, 'cashierPage'])->middleware('tenant.permission:finance.billing.manage');
    Route::get('/cashier/statement-of-account', [TenantPortalController::class, 'cashierStatementOfAccount'])->middleware('tenant.permission:finance.billing.manage');
    Route::get('/cashier/walkin/search', [TenantPortalController::class, 'cashierWalkinSearch'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/cashier/payments', [TenantPortalController::class, 'cashierCreatePayment'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/cashier/other-transactions', [TenantPortalController::class, 'cashierStoreOtherTransaction'])->middleware('tenant.permission:finance.billing.manage');
    Route::get('/cashier/payments/{cashierPayment}/receipt', [TenantPortalController::class, 'cashierReceipt'])->middleware('tenant.permission:finance.billing.manage');

    Route::get('/document-requests', [DocumentRequestController::class, 'index']);
    Route::post('/document-requests', [DocumentRequestController::class, 'store'])->middleware('tenant.permission:student.document.request');
    Route::post('/document-requests/{registrarDocumentRequest}/cancel', [DocumentRequestController::class, 'cancel'])->middleware('tenant.permission:student.document.request');
    Route::post('/document-requests/{registrarDocumentRequest}/registrar-prepare', [DocumentRequestController::class, 'registrarPrepare'])->middleware('tenant.permission:registrar.document.request.manage');
    Route::post('/document-requests/{registrarDocumentRequest}/confirm-enrollment-requirement', [DocumentRequestController::class, 'confirmEnrollmentRequirement']);
    Route::post('/document-requests/{registrarDocumentRequest}/cashier-issue-billing', [DocumentRequestController::class, 'cashierIssueBilling'])->middleware('tenant.permission:finance.billing.manage');
    Route::get('/document-requests/{registrarDocumentRequest}/download', [DocumentRequestController::class, 'download']);
    Route::get('/document-requests/{registrarDocumentRequest}/staff-view', [DocumentRequestController::class, 'staffView']);
    Route::get('/document-requests/{registrarDocumentRequest}/staff-view/content', [DocumentRequestController::class, 'staffViewContent']);
    Route::get('/document-requests/{registrarDocumentRequest}/staff-download', [DocumentRequestController::class, 'staffDownload']);
    Route::post('/document-requests/types', [DocumentRequestController::class, 'storeDocumentType'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/document-requests/types/{registrarDocumentType}/update', [DocumentRequestController::class, 'updateDocumentType'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/document-requests/types/{registrarDocumentType}/delete', [DocumentRequestController::class, 'destroyDocumentType'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::get('/enrollment-requirements', [DocumentRequestController::class, 'enrollmentRequirementsPage'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/enrollment-requirements', [DocumentRequestController::class, 'storeEnrollmentRequirement'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/enrollment-requirements/{registrarDocumentType}/update', [DocumentRequestController::class, 'updateEnrollmentRequirement'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/enrollment-requirements/{registrarDocumentType}/delete', [DocumentRequestController::class, 'destroyEnrollmentRequirement'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/cashier/settings/auto-approve', [TenantPortalController::class, 'cashierToggleAutoApprovePayments'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/cashier/settings/manual-payment-destination', [TenantPortalController::class, 'cashierUpdateManualPaymentDestination'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/cashier/billing-queue/{billingQueueItem}/issue', [TenantPortalController::class, 'cashierIssueBillingQueueItem'])->middleware('tenant.permission:finance.billing.manage');

    Route::get('/discount', [TenantPortalController::class, 'discountPage'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/discount', [TenantPortalController::class, 'createDiscount'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/discount/{discount}/update', [TenantPortalController::class, 'updateDiscount'])->middleware('tenant.permission:finance.billing.manage');

    Route::get('/scholarship', [TenantPortalController::class, 'scholarshipPage'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/scholarship', [TenantPortalController::class, 'createScholarship'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/scholarship/{scholarship}/update', [TenantPortalController::class, 'updateScholarship'])->middleware('tenant.permission:finance.billing.manage');

    Route::get('/student-wallet', [TenantPortalController::class, 'studentWalletPage'])->middleware('tenant.permission:finance.billing.manage');
    Route::post('/student-wallet/{user}/add', [TenantPortalController::class, 'addStudentWallet'])->middleware('tenant.permission:finance.billing.manage');

    Route::get('/grades', [TenantPortalController::class, 'gradesPage']);
    Route::get('/grade-approval', [TenantPortalController::class, 'gradeApprovalPage'])->middleware('tenant.permission:dean.grades.review');
    Route::post('/grades/draft', [TenantPortalController::class, 'gradeDraft'])->middleware('tenant.permission:teacher.grades.submit');
    Route::post('/grades/{grade}/submit', [TenantPortalController::class, 'gradeSubmit'])->middleware('tenant.permission:teacher.grades.submit');
    Route::post('/grades/{grade}/dean-decision', [TenantPortalController::class, 'gradeDeanDecision'])->middleware('tenant.permission:dean.grades.review');
    Route::post('/grades/{grade}/finalize', [TenantPortalController::class, 'gradeFinalize'])->middleware('tenant.permission:registrar.grades.finalize');
    Route::post('/grades/{grade}/release', [TenantPortalController::class, 'gradeRelease'])->middleware('tenant.permission:registrar.grades.release');

    Route::get('/grades/pending-chain', [GradeChainApprovalController::class, 'index']);
    Route::post('/grades/{grade}/chain-decision', [GradeChainApprovalController::class, 'decide']);

    Route::get('/admin/grade-approval-routes', [GradeApprovalRouteController::class, 'index'])
        ->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/grade-approval-routes', [GradeApprovalRouteController::class, 'save'])
        ->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::get('/admin/grade-approval-routes/users/search', [GradeApprovalRouteController::class, 'searchUsers'])
        ->middleware('tenant.permission:school_admin.manage_curriculum');

    Route::get('/admin/offering-grade-schemes', [OfferingGradeSchemeController::class, 'index'])
        ->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/offering-grade-schemes', [OfferingGradeSchemeController::class, 'save'])
        ->middleware('tenant.permission:school_admin.manage_curriculum');

    Route::get('/school-page', [TenantPortalController::class, 'schoolPage'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/school-page', [TenantPortalController::class, 'updateSchoolPage'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/school-page/ai/start', [TenantPortalController::class, 'aiPageBuilderStart'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/school-page/ai/chat', [TenantPortalController::class, 'aiPageBuilderChat'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/school-page/ai/apply', [TenantPortalController::class, 'aiPageBuilderApply'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/school-page/ai/extract', [TenantPortalController::class, 'aiPageBuilderExtract'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::permanentRedirect('school_page', '/tenant/school-page');

    Route::get('/settings/appearance', [TenantPortalController::class, 'settingsAppearancePage']);
    Route::post('/settings/appearance', [TenantPortalController::class, 'updateSettingsAppearance'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::get('/settings/account', [TenantPortalController::class, 'settingsAccountPage']);
    Route::post('/settings/account/password', [TenantPortalController::class, 'updateSettingsAccountPassword']);
    Route::post('/settings/account/avatar', [TenantPortalController::class, 'updateSettingsAccountAvatar']);
    Route::get('/settings/account/avatar/view', [TenantPortalController::class, 'viewSettingsAccountAvatar']);

    Route::get('/admin', [TenantPortalController::class, 'adminPage']);
    Route::get('/admin/structure/add', [TenantPortalController::class, 'adminAddStructurePage']);
    Route::get('/admin/ai-setup', [AiSetupController::class, 'wizard'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/ai-setup/extract', [AiSetupController::class, 'extract'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/ai-setup/generate', [AiSetupController::class, 'generate'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/ai-setup/commit', [AiSetupController::class, 'commit'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/ai-setup/commit-batch', [AiSetupController::class, 'commitBatch'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::get('/admin/subjects', fn () => redirect('/tenant/admin?tab=subjects'));
    Route::get('/admin/classes', function (Request $request) {
        $query = array_merge($request->query(), ['tab' => 'classes']);

        return redirect('/tenant/admin?'.http_build_query($query));
    });
    Route::get('/admin/class-groups', [TenantPortalController::class, 'adminClassGroupsPage']);
    Route::get('/admin/classes/timetable', [TenantPortalController::class, 'adminWeeklyTimetablePage']);
    Route::post('/admin/classes/sessions/{session}/teacher', [TenantPortalController::class, 'adminAssignClassSessionTeacher']);
    Route::post('/admin/classes/sessions/{session}/move', [TenantPortalController::class, 'adminMoveClassSession']);
    Route::get('/admin/classes/teacher-schedule', [TenantPortalController::class, 'adminTeacherSchedulePage']);
    Route::post('/admin/classes/day-profiles', [TenantPortalController::class, 'adminCreateClassDayProfile'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/day-profiles/{profile}', [TenantPortalController::class, 'adminUpdateClassDayProfile'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/day-profiles/{profile}/remove', [TenantPortalController::class, 'adminRemoveClassDayProfile'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/day-profiles/{profile}/breaks', [TenantPortalController::class, 'adminAddClassDayProfileBreak'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/breaks/{breakBlock}/remove', [TenantPortalController::class, 'adminRemoveClassDayProfileBreak'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/groups', [TenantPortalController::class, 'adminCreateClassGroup'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/groups/{group}/settings', [TenantPortalController::class, 'adminUpdateClassGroupSettings'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/groups/{group}/archive', [TenantPortalController::class, 'adminArchiveClassGroup'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::get('/admin/roles', fn () => redirect('/tenant/admin?tab=roles'));
    Route::get('/admin/students', fn () => redirect('/tenant/admin?tab=students'));
    Route::post('/admin/classes/current-term', [TenantPortalController::class, 'adminSetCurrentTerm'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/current-term/advance', [TenantPortalController::class, 'adminAdvanceCurrentTerm'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/current-term/confirm', [TenantPortalController::class, 'adminConfirmClassesTerm'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/settings/term-system', [TenantPortalController::class, 'updateTermSystem'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/generate-semester', [TenantPortalController::class, 'adminGenerateSemesterSchedules'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/classes/schedules/clear-all', [TenantPortalController::class, 'adminClearAllGeneratedSchedules'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/users', [TenantPortalController::class, 'adminCreateUser'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/admin/students', [TenantPortalController::class, 'adminCreateStudent'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::patch('/admin/students/{user}/personal', [TenantPortalController::class, 'adminUpdateStudentPersonal'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::patch('/admin/students/{user}/password', [TenantPortalController::class, 'adminResetStudentPassword'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/admin/users/{user}/status', [TenantPortalController::class, 'adminUpdateUserStatus']);
    Route::post('/admin/user-roles/{userRole}/status', [TenantPortalController::class, 'adminUpdateUserRoleStatus'])->middleware('tenant.permission:school_admin.assign_roles');
    Route::post('/admin/teachers/subjects/sync', [TenantPortalController::class, 'adminSyncTeacherSubjects'])->middleware('tenant.permission:school_admin.manage_staff');
    Route::post('/admin/roles/assign', [TenantPortalController::class, 'adminAssignRole'])->middleware('tenant.permission:school_admin.assign_roles');
    Route::post('/admin/roles/assign-bulk', [TenantPortalController::class, 'adminAssignRolesBulk'])->middleware('tenant.permission:school_admin.assign_roles');
    Route::post('/admin/departments/{department}/set-dean', [AdminController::class, 'setDepartmentDean'])->middleware('tenant.permission:school_admin.assign_roles');

    // Curriculum Management
    Route::post('/admin/academic-years', [TenantPortalController::class, 'adminCreateAcademicYear'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/colleges', [TenantPortalController::class, 'adminCreateCollege'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/departments', [TenantPortalController::class, 'adminCreateDepartment'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/programs', [TenantPortalController::class, 'adminCreateProgram'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/curriculum-items', [TenantPortalController::class, 'adminAddCurriculumItem'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/curriculum-items/{curriculumItem}/remove', [TenantPortalController::class, 'adminRemoveCurriculumItem'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/program-prospectuses', [TenantPortalController::class, 'adminSaveProgramProspectus'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/program-prospectuses/load', [TenantPortalController::class, 'adminLoadProgramProspectusById'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/programs/{program}/curriculum-settings', [TenantPortalController::class, 'adminUpdateProgramCurriculumSettings'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/programs/{program}/curriculum-reset', [TenantPortalController::class, 'adminResetProgramCurriculum'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/subjects', [TenantPortalController::class, 'adminCreateSubject'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/subjects/{subject}/update', [TenantPortalController::class, 'adminUpdateSubject'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/semesters', [TenantPortalController::class, 'adminCreateSemester'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/offerings', [TenantPortalController::class, 'adminCreateOffering'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/admin/sections', [TenantPortalController::class, 'adminCreateSection'])->middleware('tenant.permission:school_admin.manage_curriculum');

    Route::post('/dean/assign-teacher', [TenantPortalController::class, 'deanAssignTeacher'])->middleware('tenant.permission:dean.subject_assign');

    // Clearance Management
    Route::get('/clearances', [ClearanceController::class, 'index'])->middleware('tenant.permission:registrar.manage_clearances');
    Route::get('/clearances/student/{studentUserId}', [ClearanceController::class, 'showStudent'])->middleware('tenant.permission:registrar.manage_clearances');
    Route::post('/clearances/update', [ClearanceController::class, 'updateClearance'])->middleware('tenant.permission:registrar.manage_clearances');
    Route::get('/clearances/check-exam/{studentUserId}', [ClearanceController::class, 'checkExamEligibility']);
    Route::get('/clearances/requirements', [ClearanceController::class, 'manageRequirements'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/clearances/requirements', [ClearanceController::class, 'storeRequirement'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/clearances/requirements/{id}/update', [ClearanceController::class, 'updateRequirement'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/clearances/requirements/{id}/toggle', [ClearanceController::class, 'toggleRequirement'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/clearances/requirements/{id}/delete', [ClearanceController::class, 'deleteRequirement'])->middleware('tenant.permission:school_admin.manage_curriculum');
    Route::post('/clearances/initialize', [ClearanceController::class, 'initializeClearances'])->middleware('tenant.permission:registrar.manage_clearances');

    // Student's own clearance view
    Route::get('/my-clearance', [ClearanceController::class, 'showStudent'])->middleware('tenant.permission:student.view_own');
});
