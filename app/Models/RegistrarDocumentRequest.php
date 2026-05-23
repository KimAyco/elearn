<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrarDocumentRequest extends Model
{
    /**
     * Default document type catalog seeded for new schools.
     * Schools can edit / disable / extend their own catalog
     * via the Registrar > Document Types management UI.
     */
    public const DEFAULT_DOCUMENT_TYPES = [
        ['code' => 'transcript', 'label' => 'Transcript of Records'],
        ['code' => 'certificate', 'label' => 'Certificate'],
        ['code' => 'good_moral', 'label' => 'Good Moral Certificate'],
        ['code' => 'diploma_copy', 'label' => 'Diploma Copy'],
    ];

    /**
     * Legacy fallback labels used when an old request references a code
     * that no longer exists in the school's editable catalog.
     */
    public const LEGACY_DOCUMENT_TYPE_LABELS = [
        'transcript' => 'Transcript of Records',
        'certificate' => 'Certificate',
        'good_moral' => 'Good Moral Certificate',
        'diploma_copy' => 'Diploma Copy',
        'other' => 'Other',
    ];

    protected $table = 'registrar_document_requests';

    protected $fillable = [
        'school_id',
        'student_user_id',
        'semester_id',
        'document_type',
        'document_type_label',
        'student_notes',
        'status',
        'fee_amount',
        'document_path',
        'document_original_name',
        'billing_id',
        'prepared_by_registrar_user_id',
        'forwarded_to_cashier_at',
    ];

    protected function casts(): array
    {
        return [
            'fee_amount' => 'decimal:2',
            'forwarded_to_cashier_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function preparedByRegistrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by_registrar_user_id');
    }

    public function displayDocumentLabel(): string
    {
        if ($this->document_type === 'other' && $this->document_type_label) {
            return (string) $this->document_type_label;
        }

        $school = $this->school_id ? RegistrarDocumentType::query()
            ->where('school_id', (int) $this->school_id)
            ->where('code', (string) $this->document_type)
            ->value('label') : null;

        if (is_string($school) && $school !== '') {
            return $school;
        }

        return self::LEGACY_DOCUMENT_TYPE_LABELS[$this->document_type] ?? (string) $this->document_type;
    }

    public function isPaid(): bool
    {
        if ($this->billing_id === null) {
            return false;
        }

        $billing = $this->relationLoaded('billing') ? $this->billing : $this->billing()->first();

        if ($billing === null) {
            return false;
        }

        return in_array((string) $billing->payment_status, ['verified', 'waived'], true);
    }
}
