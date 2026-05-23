<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrarDocumentType extends Model
{
    protected $table = 'registrar_document_types';

    protected $fillable = [
        'school_id',
        'code',
        'label',
        'description',
        'default_fee_amount',
        'is_active',
        'used_for_enrollment',
        'applicant_type',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'default_fee_amount' => 'decimal:2',
            'is_active' => 'boolean',
            'used_for_enrollment' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
