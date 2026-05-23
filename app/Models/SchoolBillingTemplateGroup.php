<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolBillingTemplateGroup extends Model
{
    protected $fillable = [
        'template_id',
        'name',
        'scope_type',
        'program_id',
        'year_level',
        'applicant_type_scope',
        'billing_frequency',
        'sort_order',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(SchoolBillingTemplate::class, 'template_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SchoolBillingTemplateLine::class, 'template_group_id')->orderBy('sort_order');
    }
}
