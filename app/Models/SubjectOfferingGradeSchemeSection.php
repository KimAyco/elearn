<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectOfferingGradeSchemeSection extends Model
{
    protected $fillable = [
        'grade_scheme_id',
        'sort_order',
        'label',
        'weight_percent',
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

    public function items(): HasMany
    {
        return $this->hasMany(SubjectOfferingGradeSchemeItem::class, 'section_id')->orderBy('sort_order');
    }
}
