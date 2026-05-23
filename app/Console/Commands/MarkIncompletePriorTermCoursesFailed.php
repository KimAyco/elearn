<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\School;
use App\Models\Semester;
use App\Models\StudentCourseStatusOverride;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class MarkIncompletePriorTermCoursesFailed extends Command
{
    /**
     * When a term has ended and a later term has already started, any enrollment in the old term
     * with no terminal grade is marked as registrar "failed" (so the student can be identified
     * and may retake the subject).
     */
    protected $signature = 'enrollments:mark-incomplete-prior-terms-failed {--school= : Optional school id}';

    protected $description = 'Set student_course_status_overrides to failed for prior-term enrollments with no released/finalized grade.';

    private function gradeIsTerminal(?Grade $grade): bool
    {
        if ($grade === null) {
            return false;
        }

        $status = strtolower(trim((string) ($grade->status ?? '')));

        return in_array($status, ['released', 'registrar_finalized', 'dean_approved'], true);
    }

    public function handle(): int
    {
        if (! Schema::hasTable('student_course_status_overrides')) {
            $this->error('Table student_course_status_overrides is missing. Run migrations.');

            return self::FAILURE;
        }

        $schoolOption = $this->option('school');
        $schoolQuery = School::query()->where('status', 'active');
        if ($schoolOption !== null && $schoolOption !== '') {
            $schoolQuery->whereKey((int) $schoolOption);
        }
        $schoolIds = $schoolQuery->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if ($schoolIds === []) {
            $this->info('No active schools to process.');

            return self::SUCCESS;
        }

        $doNotOverwrite = ['completed', 'dropped'];
        $updated = 0;

        foreach ($schoolIds as $schoolId) {
            $endedSemesterIds = Semester::query()
                ->where('school_id', $schoolId)
                ->whereNotNull('end_date')
                ->whereDate('end_date', '<', now()->toDateString())
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            foreach ($endedSemesterIds as $semesterId) {
                $sem = Semester::query()->find($semesterId);
                if ($sem === null || $sem->end_date === null) {
                    continue;
                }

                $laterTermHasStarted = Semester::query()
                    ->where('school_id', $schoolId)
                    ->whereNotNull('start_date')
                    ->whereDate('start_date', '>', $sem->end_date)
                    ->whereDate('start_date', '<=', now()->toDateString())
                    ->exists();

                if (! $laterTermHasStarted) {
                    continue;
                }

                $enrollments = Enrollment::query()
                    ->with('offering')
                    ->where('school_id', $schoolId)
                    ->where('semester_id', $semesterId)
                    ->whereIn('status', ['selected', 'validated', 'billing_pending', 'payment_verified', 'registrar_confirmed', 'enrolled'])
                    ->get();

                foreach ($enrollments as $enrollment) {
                    $subjectId = (int) ($enrollment->offering?->subject_id ?? 0);
                    if ($subjectId <= 0) {
                        continue;
                    }

                    $grade = Grade::query()
                        ->where('school_id', $schoolId)
                        ->where(function ($q) use ($enrollment): void {
                            $q->where('enrollment_id', (int) $enrollment->id);
                            if ((int) $enrollment->student_user_id > 0 && (int) $enrollment->subject_offering_id > 0) {
                                $q->orWhere(function ($q2) use ($enrollment): void {
                                    $q2->where('student_user_id', (int) $enrollment->student_user_id)
                                        ->where('subject_offering_id', (int) $enrollment->subject_offering_id);
                                });
                            }
                        })
                        ->orderByDesc('id')
                        ->first();

                    if ($this->gradeIsTerminal($grade)) {
                        continue;
                    }

                    $existing = StudentCourseStatusOverride::query()
                        ->where('school_id', $schoolId)
                        ->where('student_user_id', (int) $enrollment->student_user_id)
                        ->where('subject_id', $subjectId)
                        ->first();

                    if ($existing !== null && in_array((string) $existing->status, $doNotOverwrite, true)) {
                        continue;
                    }

                    StudentCourseStatusOverride::query()->updateOrCreate(
                        [
                            'school_id' => $schoolId,
                            'student_user_id' => (int) $enrollment->student_user_id,
                            'subject_id' => $subjectId,
                        ],
                        [
                            'status' => 'failed',
                            'set_by_user_id' => null,
                        ]
                    );
                    $updated++;
                }
            }
        }

        $this->info("Applied failed status to {$updated} course override(s).");

        return self::SUCCESS;
    }
}
