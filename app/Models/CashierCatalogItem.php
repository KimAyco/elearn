<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashierCatalogItem extends Model
{
    protected $fillable = [
        'school_id',
        'name',
        'description',
        'amount',
        'status',
        'sort_order',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }
}

