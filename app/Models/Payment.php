<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'billing_id',
        'student_user_id',
        'amount',
        'reference_no',
        'official_receipt_no',
        'payment_method',
        'pay_from',
        'manual_receipt_path',
        'force_cashier_review',
        'status',
        'remarks',
        'submitted_at',
        'verified_by_finance_user_id',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'force_cashier_review' => 'bool',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_finance_user_id');
    }
}
