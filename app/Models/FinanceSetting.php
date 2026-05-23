<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinanceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'auto_approve_payments',
        'manual_payment_destination_name',
        'manual_payment_destination_account_name',
        'manual_payment_destination_account_number',
        'manual_payment_destination_instructions',
        'manual_payment_channels',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'auto_approve_payments' => 'bool',
            'manual_payment_channels' => 'array',
        ];
    }
}
