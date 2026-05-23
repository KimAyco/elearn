<?php

namespace App\Services;

use App\Models\RegistrarDocumentRequest;
use App\Models\RegistrarDocumentType;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\DB;

class StudentEnrollmentGateService
{
    /**
     * Active transferee students who cleared document/enrollment-requirement gates but still need
     * registrar manual program + credited-courses setup (transferee_manual_enrollment_completed_at).
     *
     * @return list<int>
     */
    public function registrarPendingTransfereeManualEnrollmentUserIds(int $schoolId): array
    {
        if ($schoolId <= 0) {
            return [];
        }

        $studentUserIds = UserRole::query()
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.school_id', $schoolId)
            ->where('user_roles.is_active', true)
            ->where('roles.code', 'student')
            ->pluck('user_roles.user_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($studentUserIds->isEmpty()) {
            return [];
        }

        $candidateIds = User::query()
            ->whereIn('id', $studentUserIds->all())
            ->where('status', 'active')
            ->where(function ($q) use ($schoolId): void {
                $q->where('applicant_type', 'transferee')
                    ->orWhereExists(function ($sub) use ($schoolId): void {
                        $sub->select(DB::raw(1))
                            ->from('registrar_document_requests')
                            ->whereColumn('registrar_document_requests.student_user_id', 'users.id')
                            ->where('registrar_document_requests.school_id', $schoolId)
                            ->where('registrar_document_requests.student_notes', 'like', '%transferee enrollment%');
                    });
            })
            ->where(function ($q) use ($schoolId): void {
                $q->whereDoesntHave('studentProfile', function ($p) use ($schoolId): void {
                    $p->where('school_id', $schoolId);
                })->orWhereHas('studentProfile', function ($p) use ($schoolId): void {
                    $p->where('school_id', $schoolId)
                        ->whereNull('transferee_manual_enrollment_completed_at');
                });
            })
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $pending = [];
        foreach ($candidateIds as $uid) {
            $transfereeGate = $this->resolveTransfereeEnrollmentGate($schoolId, $uid);
            if (! (bool) ($transfereeGate['is_transferee'] ?? false) || ! (bool) ($transfereeGate['can_proceed'] ?? true)) {
                continue;
            }
            $reqGate = $this->resolveEnrollmentRequirementGate($schoolId, $uid);
            if (! (bool) ($reqGate['can_proceed'] ?? true)) {
                continue;
            }
            $pending[] = $uid;
        }

        return $pending;
    }

    /**
     * @return array{is_transferee: bool, can_proceed: bool, message: string}
     */
    public function resolveTransfereeEnrollmentGate(int $schoolId, int $studentUserId): array
    {
        if ($schoolId <= 0 || $studentUserId <= 0) {
            return [
                'is_transferee' => false,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        $applicantType = (string) (User::query()
            ->where('id', $studentUserId)
            ->value('applicant_type') ?? '');

        $isTransferee = $applicantType === 'transferee';
        if (! $isTransferee) {
            // Backward compatibility for old transferee records before applicant_type persisted.
            $isTransferee = RegistrarDocumentRequest::query()
                ->where('school_id', $schoolId)
                ->where('student_user_id', $studentUserId)
                ->where('student_notes', 'like', '%transferee enrollment%')
                ->exists();
        }

        if (! $isTransferee) {
            return [
                'is_transferee' => false,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        $requiredCodes = RegistrarDocumentType::query()
            ->where('school_id', $schoolId)
            ->where('used_for_enrollment', true)
            ->where('is_active', true)
            ->whereIn('applicant_type', ['all', 'transferee'])
            ->pluck('code')
            ->map(fn ($code): string => (string) $code)
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        if ($requiredCodes->isEmpty()) {
            return [
                'is_transferee' => true,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        $confirmedCodes = RegistrarDocumentRequest::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('document_type', $requiredCodes->all())
            ->whereIn('status', ['ready_for_billing', 'billing_issued'])
            ->pluck('document_type')
            ->map(fn ($code): string => (string) $code)
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        $missingCount = $requiredCodes->diff($confirmedCodes)->count();
        if ($missingCount <= 0) {
            return [
                'is_transferee' => true,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        return [
            'is_transferee' => true,
            'can_proceed' => false,
            'message' => 'As a transferee, you must submit and wait for school confirmation of required documents before selecting subjects. Please complete your requests in Document Requests.',
        ];
    }

    /**
     * @return array{
     *   applicant_type: string,
     *   applicant_label: string,
     *   is_requirement_applicant: bool,
     *   can_proceed: bool,
     *   message: string
     * }
     */
    public function resolveEnrollmentRequirementGate(int $schoolId, int $studentUserId): array
    {
        if ($schoolId <= 0 || $studentUserId <= 0) {
            return [
                'applicant_type' => '',
                'applicant_label' => '',
                'is_requirement_applicant' => false,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        $applicantType = strtolower((string) (User::query()
            ->where('id', $studentUserId)
            ->value('applicant_type') ?? ''));
        if ($applicantType === '') {
            $applicantType = 'new_applicant';
        }

        $isRequirementApplicant = in_array($applicantType, ['new_applicant', 'transferee'], true);
        if (! $isRequirementApplicant) {
            return [
                'applicant_type' => $applicantType,
                'applicant_label' => '',
                'is_requirement_applicant' => false,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        $requiredCodes = RegistrarDocumentType::query()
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
            ->pluck('code')
            ->map(fn ($code): string => (string) $code)
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        if ($requiredCodes->isEmpty()) {
            return [
                'applicant_type' => $applicantType,
                'applicant_label' => $applicantType === 'transferee' ? 'Transferee' : 'New applicant',
                'is_requirement_applicant' => true,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        $confirmedCodes = RegistrarDocumentRequest::query()
            ->where('school_id', $schoolId)
            ->where('student_user_id', $studentUserId)
            ->whereIn('document_type', $requiredCodes->all())
            ->whereIn('status', ['ready_for_billing', 'billing_issued'])
            ->pluck('document_type')
            ->map(fn ($code): string => (string) $code)
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        $missingCount = $requiredCodes->diff($confirmedCodes)->count();
        if ($missingCount <= 0) {
            return [
                'applicant_type' => $applicantType,
                'applicant_label' => $applicantType === 'transferee' ? 'Transferee' : 'New applicant',
                'is_requirement_applicant' => true,
                'can_proceed' => true,
                'message' => '',
            ];
        }

        return [
            'applicant_type' => $applicantType,
            'applicant_label' => $applicantType === 'transferee' ? 'Transferee' : 'New applicant',
            'is_requirement_applicant' => true,
            'can_proceed' => false,
            'message' => $applicantType === 'transferee'
                ? 'As a transferee, you must submit and wait for school confirmation of required documents before selecting subjects. Please complete your requirements below.'
                : 'As a new applicant, you must submit and wait for school confirmation of required documents before selecting subjects. Please complete your requirements below.',
        ];
    }
}
