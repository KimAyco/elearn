<?php

namespace App\Support;

use App\Models\SubjectGradeApprovalChainStep;
use Illuminate\Http\Request;

/**
 * Who may see /tenant/grade-approval and the "Grade approval" sidebar item.
 * Custom-chain approvers are rows in subject_grade_approval_chain_steps; standard workflow uses the dean role.
 */
final class GradeApprovalVisibility
{
    public static function canAccessGradeApproval(Request $request): bool
    {
        $permissionCodes = (array) $request->session()->get('permission_codes', []);
        if (! in_array('dean.grades.review', $permissionCodes, true)) {
            return false;
        }

        $schoolId = (int) $request->session()->get('active_school_id');
        $userId = (int) $request->session()->get('user_id');
        if ($schoolId <= 0 || $userId <= 0) {
            return false;
        }

        $roleCodes = array_map('strtolower', (array) $request->session()->get('role_codes', []));

        if (in_array('school_admin', $roleCodes, true)) {
            return true;
        }

        if (in_array('dean', $roleCodes, true)) {
            return true;
        }

        return SubjectGradeApprovalChainStep::query()
            ->where('school_id', $schoolId)
            ->where('approver_user_id', $userId)
            ->exists();
    }
}
