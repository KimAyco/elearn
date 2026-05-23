<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Semester extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'term_code',
        'name',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * All semester ids for this school that share the same term slot (1ST, 2ND, …) as the anchor row.
     * Used when curriculum, class groups, or offerings were stored under a previous academic year’s semester id.
     *
     * @return array<int, int>
     */
    public static function idsForSameTermSlot(int $schoolId, int $anchorSemesterId): array
    {
        $anchor = static::query()
            ->where('school_id', $schoolId)
            ->whereKey($anchorSemesterId)
            ->first(['id', 'term_code']);

        if ($anchor === null) {
            return [(int) $anchorSemesterId];
        }

        $termCode = strtoupper(trim((string) ($anchor->term_code ?? '')));
        if ($termCode === '') {
            $termCode = '1ST';
        }

        $ids = static::query()
            ->where('school_id', $schoolId)
            ->whereRaw('UPPER(TRIM(term_code)) = ?', [$termCode])
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        return $ids !== [] ? $ids : [(int) $anchorSemesterId];
    }
}
