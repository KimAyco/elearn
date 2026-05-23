<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class LmsQuiz extends Model
{
    use SoftDeletes;

    protected $table = 'lms_quizzes';

    protected static function booted(): void
    {
        static::deleting(function (LmsQuiz $quiz): void {
            if ($quiz->isForceDeleting()) {
                return;
            }
            DB::table('subject_offering_grade_scheme_items')
                ->where('lms_quiz_id', (int) $quiz->id)
                ->update(['lms_quiz_id' => null, 'updated_at' => now()]);
        });
    }

    protected $fillable = [
        'school_id',
        'class_group_id',
        'subject_id',
        'lesson_id',
        'created_by_user_id',
        'title',
        'description',
        'time_limit_minutes',
        'due_date',
        'opens_at',
        'closes_at',
        'is_published',
        'show_score_to_students',
        'randomize_questions_order',
        'cover_media_type',
        'cover_media_path',
        'cover_media_url',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'show_score_to_students' => 'boolean',
        'randomize_questions_order' => 'boolean',
        'due_date' => 'datetime',
        'opens_at' => 'datetime',
        'closes_at' => 'datetime',
    ];

    /**
     * Published and within opens_at / closes_at window (null bounds = open-ended).
     */
    public function isAccessibleByStudentNow(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        $now = now();

        if ($this->opens_at && $now->lt($this->opens_at)) {
            return false;
        }

        if ($this->closes_at && $now->gt($this->closes_at)) {
            return false;
        }

        return true;
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LmsLesson::class, 'lesson_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(LmsQuizQuestion::class, 'quiz_id')->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(LmsQuizAttempt::class, 'quiz_id');
    }
}
