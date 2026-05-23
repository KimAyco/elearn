<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingQueueItem extends Model
{
    public const SOURCE_TRANSFEREE_CREDIT_PROCESSING = 'transferee_credit_processing';

    public const STATUS_PENDING = 'pending';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_VOID = 'void';

    protected $fillable = [
        'school_id',
        'student_user_id',
        'semester_id',
        'source',
        'amount',
        'description',
        'status',
        'billing_id',
        'prepared_by_registrar_user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function preparedByRegistrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by_registrar_user_id');
    }
}
