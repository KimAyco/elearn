<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentClearance extends Model
{
    protected $fillable = [
        'school_id',
        'student_user_id',
        'clearance_requirement_id',
        'semester_id',
        'status',
        'notes',
        'cleared_by_user_id',
        'cleared_at',
        'metadata',
    ];

    protected $casts = [
        'cleared_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(ClearanceRequirement::class, 'clearance_requirement_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function clearedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleared_by_user_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function isCleared(): bool
    {
        return $this->status === 'cleared';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function scopeForStudent($query, int $studentUserId)
    {
        return $query->where('student_user_id', $studentUserId);
    }

    public function scopeForSemester($query, ?int $semesterId)
    {
        if ($semesterId === null) {
            return $query->whereNull('semester_id');
        }

        return $query->where('semester_id', $semesterId);
    }

    public function scopeCleared($query)
    {
        return $query->where('status', 'cleared');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
