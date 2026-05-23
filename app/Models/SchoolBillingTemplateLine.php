<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolBillingTemplateLine extends Model
{
    protected $fillable = [
        'template_group_id',
        'charge_type',
        'billing_category_id',
        'description',
        'amount',
        'is_required',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_required' => 'boolean',
        ];
    }

    public function templateGroup(): BelongsTo
    {
        return $this->belongsTo(SchoolBillingTemplateGroup::class, 'template_group_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BillingCategory::class, 'billing_category_id');
    }
}
