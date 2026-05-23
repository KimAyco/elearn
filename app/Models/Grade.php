<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    use HasFactory;

    /**
     * Statuses that appear on the registrar workflow queue (finalize / release).
     * Teacher submission uses `submitted` and stays with the dean until approved;
     * only post-dean (`dean_approved`) or already-finalized (`registrar_finalized`)
     * grades appear here. Custom-chain “skip dean” sets `dean_approved` directly.
     *
     * @var list<string>
     */
    public const REGISTRAR_QUEUE_STATUSES = ['dean_approved', 'registrar_finalized'];

    /**
     * Grade workflow statuses that count as institutional credit for prerequisites,
     * re-enrollment "already completed" checks, and program-progress style "passed subject" queries.
     * Excludes `submitted` (pre-dean). Aligns with registrar queue post-dean approval.
     *
     * @var list<string>
     */
    public const STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT = [
        'dean_approved',
        'registrar_finalized',
        'released',
    ];

    protected $fillable = [
        'school_id',
        'enrollment_id',
        'student_user_id',
        'subject_offering_id',
        'section_id',
        'midterm_grade',
        'finals_grade',
        'grade_value',
        'transcript_grade_value',
        'status',
        'teacher_user_id',
        'submitted_at',
        'submitted_remarks',
        'dean_user_id',
        'dean_decision_remarks',
        'dean_decided_at',
        'registrar_user_id',
        'finalized_at',
        'released_at',
        'current_chain_step',
        'pending_approver_user_id',
    ];

    protected function casts(): array
    {
        return [
            'midterm_grade' => 'decimal:2',
            'finals_grade' => 'decimal:2',
            'submitted_at' => 'datetime',
            'dean_decided_at' => 'datetime',
            'finalized_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_offering_id');
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(SubjectOffering::class, 'subject_offering_id');
    }

    public function pendingApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pending_approver_user_id');
    }

    public function schemeItemScores(): HasMany
    {
        return $this->hasMany(GradeSchemeItemScore::class, 'grade_id');
    }

    public function deanApprovals(): HasMany
    {
        return $this->hasMany(GradeDeanApproval::class, 'grade_id');
    }
}
