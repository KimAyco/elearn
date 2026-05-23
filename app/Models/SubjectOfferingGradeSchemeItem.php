<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectOfferingGradeSchemeItem extends Model
{
    protected $fillable = [
        'grade_scheme_id',
        'section_id',
        'sort_order',
        'label',
        'kind',
        'weight_percent',
        'lms_quiz_id',
    ];

    protected function casts(): array
    {
        return [
            'weight_percent' => 'decimal:2',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(SubjectOfferingGradeScheme::class, 'grade_scheme_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(SubjectOfferingGradeSchemeSection::class, 'section_id');
    }

    public function lmsQuiz(): BelongsTo
    {
        return $this->belongsTo(LmsQuiz::class, 'lms_quiz_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(GradeSchemeItemScore::class, 'scheme_item_id');
    }
}
