<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeMultiTeacherClassSessionsCommand extends Command
{
    protected $signature = 'class-sessions:purge-multi-teacher
                            {--force : Run without confirmation}
                            {--dry-run : List groups and counts only}';

    protected $description = 'Delete every class_sessions row for any (school, class_group, subject) that has more than one distinct assigned teacher';

    public function handle(): int
    {
        $triples = DB::select(
            'SELECT school_id, class_group_id, subject_id,
                    COUNT(DISTINCT teacher_user_id) AS teacher_count
             FROM class_sessions
             WHERE teacher_user_id IS NOT NULL
             GROUP BY school_id, class_group_id, subject_id
             HAVING COUNT(DISTINCT teacher_user_id) > 1'
        );

        if ($triples === []) {
            $this->info('No class session groups with multiple teachers found.');

            return self::SUCCESS;
        }

        $totalRows = 0;
        foreach ($triples as $t) {
            $n = (int) DB::table('class_sessions')
                ->where('school_id', (int) $t->school_id)
                ->where('class_group_id', (int) $t->class_group_id)
                ->where('subject_id', (int) $t->subject_id)
                ->count();
            $totalRows += $n;
        }

        $this->warn('Found '.count($triples).' (school, class_group, subject) group(s) with multiple teachers ('.$totalRows.' session row(s) total).');

        if ($this->option('dry-run')) {
            foreach ($triples as $t) {
                $n = (int) DB::table('class_sessions')
                    ->where('school_id', (int) $t->school_id)
                    ->where('class_group_id', (int) $t->class_group_id)
                    ->where('subject_id', (int) $t->subject_id)
                    ->count();
                $this->line("  school={$t->school_id} class_group={$t->class_group_id} subject={$t->subject_id} teachers={$t->teacher_count} sessions={$n}");
            }

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Delete ALL session rows for those groups?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $deleted = 0;
        DB::transaction(function () use ($triples, &$deleted): void {
            foreach ($triples as $t) {
                $deleted += DB::table('class_sessions')
                    ->where('school_id', (int) $t->school_id)
                    ->where('class_group_id', (int) $t->class_group_id)
                    ->where('subject_id', (int) $t->subject_id)
                    ->delete();
            }
        });

        $this->info("Deleted {$deleted} class_sessions row(s).");

        return self::SUCCESS;
    }
}
