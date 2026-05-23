<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClearanceRequirement extends Model
{
    protected $fillable = [
        'school_id',
        'code',
        'name',
        'description',
        'requirement_type',
        'responsible_office',
        'blocks_exam',
        'blocks_laboratory',
        'blocks_enrollment',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'blocks_exam' => 'boolean',
        'blocks_laboratory' => 'boolean',
        'blocks_enrollment' => 'boolean',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    public function studentClearances(): HasMany
    {
        return $this->hasMany(StudentClearance::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('name');
    }
}
