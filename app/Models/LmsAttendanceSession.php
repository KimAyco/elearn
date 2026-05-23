<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsAttendanceSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'class_group_id',
        'subject_id',
        'opened_by_user_id',
        'meeting_id',
        'duration_minutes',
        'opened_at',
        'effective_close_at',
        'closed_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'opened_at' => 'datetime',
            'effective_close_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_user_id');
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(LmsClassroomMeeting::class, 'meeting_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LmsAttendanceEntry::class, 'attendance_session_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open' && $this->closed_at === null;
    }
}
