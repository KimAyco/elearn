<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetStudentCourseStatusOverridesCommand extends Command
{
    protected $signature = 'student-course-status:reset-overrides {--force : Skip confirmation}';

    protected $description = 'Delete all rows in student_course_status_overrides (registrar manual curriculum statuses). Recomputed status uses grades + term sequence.';

    public function handle(): int
    {
        if (! Schema::hasTable('student_course_status_overrides')) {
            $this->error('Table student_course_status_overrides does not exist.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Delete all course status overrides for all students?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $n = (int) DB::table('student_course_status_overrides')->delete();
        $this->info("Removed {$n} override row(s).");

        return self::SUCCESS;
    }
}
