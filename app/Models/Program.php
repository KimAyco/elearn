<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Program extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'department_id',
        'code',
        'name',
        'degree_level',
        'curriculum_year_count',
        'max_units_per_semester',
        'status',
    ];

    protected $casts = [
        'curriculum_year_count' => 'integer',
        'max_units_per_semester' => 'decimal:1',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
