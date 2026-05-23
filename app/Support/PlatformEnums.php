<?php

namespace App\Support;

final class PlatformEnums
{
    public const SCHOOL_STATUS_ACTIVE = 'active';

    public const SCHOOL_STATUS_SUSPENDED = 'suspended';

    public const ENROLLMENT_STATUSES = [
        'selected',
        'validated',
        'billing_pending',
        'payment_verified',
        'registrar_confirmed',
        'enrolled',
        'dropped',
        'cancelled',
        'rejected',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid',
        'partial',
        'paid_unverified',
        'verified',
        'waived',
        'void',
    ];

    /**
     * Human-readable billing payment_status for UI (stored values stay enum codes).
     */
    public static function billingPaymentStatusLabel(string $status): string
    {
        return match (strtolower(trim($status))) {
            'unpaid' => 'Unpaid',
            'partial' => 'Partially paid',
            'paid_unverified' => 'Waiting for School Payment Confirmation',
            'verified' => 'Verified',
            'waived' => 'Waived',
            'void' => 'Void',
            default => $status !== '' ? ucfirst(str_replace('_', ' ', $status)) : '—',
        };
    }

    public const GRADE_STATUSES = [
        'draft',
        'submitted',
        'dean_approved',
        'dean_rejected',
        'registrar_finalized',
        'released',
        'pending_custom_approval',
        'chain_rejected',
    ];

    private function __construct() {}
}
