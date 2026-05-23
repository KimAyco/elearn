<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeSchemeItemScore extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_LMS = 'lms';

    protected $fillable = [
        'grade_id',
        'scheme_item_id',
        'score',
        'max_score',
        'source',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function schemeItem(): BelongsTo
    {
        return $this->belongsTo(SubjectOfferingGradeSchemeItem::class, 'scheme_item_id');
    }
}
