<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectOfferingGradeScheme extends Model
{
    protected $fillable = [
        'school_id',
        'subject_offering_id',
    ];

    public function offering(): BelongsTo
    {
        return $this->belongsTo(SubjectOffering::class, 'subject_offering_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(SubjectOfferingGradeSchemeSection::class, 'grade_scheme_id')->orderBy('sort_order');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubjectOfferingGradeSchemeItem::class, 'grade_scheme_id')->orderBy('sort_order');
    }
}
