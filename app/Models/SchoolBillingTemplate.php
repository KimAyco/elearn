<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolBillingTemplate extends Model
{
    protected $fillable = [
        'school_id',
        'name',
        'description',
        'created_by_user_id',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(SchoolBillingTemplateGroup::class, 'template_id')->orderBy('sort_order');
    }
}
