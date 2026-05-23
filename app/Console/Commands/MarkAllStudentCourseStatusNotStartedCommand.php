<?php

namespace App\Console\Commands;

use App\Models\ProgramCurriculumItem;
use App\Models\ProgramProspectus;
use App\Models\ProgramProspectusItem;
use App\Models\StudentCourseStatusOverride;
use App\Models\StudentProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MarkAllStudentCourseStatusNotStartedCommand extends Command
{
    protected $signature = 'student-course-status:mark-all-not-started {--force : Skip confirmation}';

    protected $description = 'Sets student_course_status_overrides to not_started for every subject in each student\'s program curriculum (resets Program Progress display over automated FAILED/ongoing).';

    public function handle(): int
    {
        if (! Schema::hasTable('student_course_status_overrides')) {
            $this->error('Table student_course_status_overrides does not exist.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Write not_started overrides for all curriculum subjects for all students?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $studentRoleId = DB::table('roles')->where('code', 'student')->value('id');
        if ($studentRoleId === null) {
            $this->error('No `student` role found.');

            return self::FAILURE;
        }

        $pairs = DB::table('user_roles')
            ->where('role_id', (int) $studentRoleId)
            ->where('is_active', true)
            ->select('school_id', 'user_id')
            ->get();

        $n = 0;
        foreach ($pairs as $row) {
            $schoolId = (int) $row->school_id;
            $userId = (int) $row->user_id;

            $profile = StudentProfile::query()
                ->where('school_id', $schoolId)
                ->where('user_id', $userId)
                ->whereNotNull('program_id')
                ->first();
            if ($profile === null || ! $profile->program_id) {
                continue;
            }

            $subjectIds = $this->subjectIdsForProgram($schoolId, (int) $profile->program_id);
            foreach ($subjectIds as $subjectId) {
                StudentCourseStatusOverride::query()->updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'student_user_id' => $userId,
                        'subject_id' => $subjectId,
                    ],
                    [
                        'status' => 'not_started',
                        'set_by_user_id' => null,
                    ]
                );
                $n++;
            }
        }

        $this->info("Applied {$n} not_started override(s). Program Progress will show Not Started until you change or clear overrides.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, int>
     */
    private function subjectIdsForProgram(int $schoolId, int $programId): array
    {
        $prospectus = ProgramProspectus::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $items = collect();
        if ($prospectus !== null) {
            $items = ProgramProspectusItem::query()
                ->where('program_prospectus_id', (int) $prospectus->id)
                ->where('status', 'active')
                ->get();
        }
        if ($items->isEmpty()) {
            $items = ProgramCurriculumItem::query()
                ->where('school_id', $schoolId)
                ->where('program_id', $programId)
                ->where('status', 'active')
                ->get();
        }

        return $items->pluck('subject_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();
    }
}
