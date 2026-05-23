<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeStudentsCommand extends Command
{
    protected $signature = 'students:purge
                            {--school= : Limit to a school ID or exact school name}
                            {--force : Skip confirmation}';

    protected $description = 'Delete student accounts and related records (enrollments, billing, grades, etc.). Staff accounts are kept. Use --school to limit to one school.';

    public function handle(): int
    {
        $schoolId = $this->resolveSchoolId($this->option('school'));
        if ($schoolId === false) {
            return self::FAILURE;
        }

        $schoolLabel = $schoolId !== null
            ? ' at school #'.$schoolId.' ('.(string) DB::table('schools')->where('id', $schoolId)->value('name').')'
            : ' (all schools)';

        if (! $this->option('force') && ! $this->confirm('This permanently deletes every student account'.$schoolLabel.' and related data. Continue?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $studentRoleId = DB::table('roles')->where('code', 'student')->value('id');
        if ($studentRoleId === null) {
            $this->error('No `student` role found in `roles` table.');

            return self::FAILURE;
        }

        $roleQuery = DB::table('user_roles')->where('role_id', (int) $studentRoleId);
        if ($schoolId !== null) {
            $roleQuery->where('school_id', $schoolId);
        }
        $fromRoles = $roleQuery->pluck('user_id');

        $profileQuery = Schema::hasTable('student_profiles')
            ? DB::table('student_profiles')
            : null;
        $fromProfiles = $profileQuery !== null
            ? ($schoolId !== null
                ? $profileQuery->where('school_id', $schoolId)->pluck('user_id')
                : $profileQuery->pluck('user_id'))
            : collect();

        $studentUserIds = $fromRoles
            ->merge($fromProfiles)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($studentUserIds === []) {
            $this->info('No student users to delete.');

            return self::SUCCESS;
        }

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            DB::transaction(function () use ($studentUserIds, $studentRoleId, $schoolId): void {
                $ids = $studentUserIds;
                $roleId = (int) $studentRoleId;

                $scoped = function (string $table) use ($schoolId) {
                    $q = DB::table($table);
                    if ($schoolId !== null && Schema::hasColumn($table, 'school_id')) {
                        $q->where('school_id', $schoolId);
                    }

                    return $q;
                };

                $gradeIds = $scoped('grades')->whereIn('student_user_id', $ids)->pluck('id');
                if ($gradeIds->isNotEmpty()) {
                    if (Schema::hasTable('grade_scheme_item_scores')) {
                        DB::table('grade_scheme_item_scores')->whereIn('grade_id', $gradeIds)->delete();
                    }
                    if (Schema::hasTable('grade_dean_approvals')) {
                        DB::table('grade_dean_approvals')->whereIn('grade_id', $gradeIds)->delete();
                    }
                }

                if (Schema::hasTable('lms_quiz_attempts')) {
                    $attemptIds = DB::table('lms_quiz_attempts')->whereIn('student_user_id', $ids)->pluck('id');
                    if ($attemptIds->isNotEmpty() && Schema::hasTable('lms_quiz_answers')) {
                        DB::table('lms_quiz_answers')->whereIn('attempt_id', $attemptIds)->delete();
                    }
                    DB::table('lms_quiz_attempts')->whereIn('student_user_id', $ids)->delete();
                }

                if (Schema::hasTable('lms_attendance_entries')) {
                    DB::table('lms_attendance_entries')->whereIn('student_user_id', $ids)->delete();
                }

                $scoped('grades')->whereIn('student_user_id', $ids)->delete();

                $billingIds = $scoped('billing')->whereIn('student_user_id', $ids)->pluck('id');
                $paymentsQuery = DB::table('payments')->where(function ($q) use ($ids, $billingIds): void {
                    $q->whereIn('student_user_id', $ids);
                    if ($billingIds->isNotEmpty()) {
                        $q->orWhereIn('billing_id', $billingIds);
                    }
                });
                if ($schoolId !== null && Schema::hasColumn('payments', 'school_id')) {
                    $paymentsQuery->where('school_id', $schoolId);
                }
                $paymentsQuery->delete();

                if (Schema::hasTable('billing_queue_items')) {
                    $bq = DB::table('billing_queue_items')->whereIn('student_user_id', $ids);
                    if ($schoolId !== null && Schema::hasColumn('billing_queue_items', 'school_id')) {
                        $bq->where('school_id', $schoolId);
                    }
                    $bq->delete();
                }

                $scoped('billing')->whereIn('student_user_id', $ids)->delete();

                if (Schema::hasTable('billing_rules')) {
                    if (Schema::hasColumn('billing_rules', 'scope_student_user_id')) {
                        $ruleScope = DB::table('billing_rules')->whereIn('scope_student_user_id', $ids);
                        if ($schoolId !== null && Schema::hasColumn('billing_rules', 'school_id')) {
                            $ruleScope->where('school_id', $schoolId);
                        }
                        $ruleScope->delete();
                    }
                    if (Schema::hasColumn('billing_rules', 'scope_type')
                        && Schema::hasColumn('billing_rules', 'scope_id')) {
                        $legacyRules = DB::table('billing_rules')
                            ->where('scope_type', 'student')
                            ->whereIn('scope_id', $ids);
                        if ($schoolId !== null && Schema::hasColumn('billing_rules', 'school_id')) {
                            $legacyRules->where('school_id', $schoolId);
                        }
                        $legacyRules->delete();
                    }
                }

                $scoped('enrollments')->whereIn('student_user_id', $ids)->delete();

                if (Schema::hasTable('class_group_students')) {
                    DB::table('class_group_students')->whereIn('student_user_id', $ids)->delete();
                }

                if (Schema::hasTable('student_clearances')) {
                    $sc = DB::table('student_clearances')->whereIn('student_user_id', $ids);
                    if ($schoolId !== null && Schema::hasColumn('student_clearances', 'school_id')) {
                        $sc->where('school_id', $schoolId);
                    }
                    $sc->delete();
                }

                if (Schema::hasTable('student_course_status_overrides')) {
                    $sco = DB::table('student_course_status_overrides')->whereIn('student_user_id', $ids);
                    if ($schoolId !== null && Schema::hasColumn('student_course_status_overrides', 'school_id')) {
                        $sco->where('school_id', $schoolId);
                    }
                    $sco->delete();
                }

                if (Schema::hasTable('registrar_document_requests')) {
                    $rdr = DB::table('registrar_document_requests')->whereIn('student_user_id', $ids);
                    if ($schoolId !== null && Schema::hasColumn('registrar_document_requests', 'school_id')) {
                        $rdr->where('school_id', $schoolId);
                    }
                    $rdr->delete();
                }

                if (Schema::hasTable('student_wallets')) {
                    $sw = DB::table('student_wallets')->whereIn('student_user_id', $ids);
                    if ($schoolId !== null && Schema::hasColumn('student_wallets', 'school_id')) {
                        $sw->where('school_id', $schoolId);
                    }
                    $sw->delete();
                }

                if (Schema::hasTable('cashier_payments')) {
                    $cp = DB::table('cashier_payments')->whereIn('student_user_id', $ids);
                    if ($schoolId !== null && Schema::hasColumn('cashier_payments', 'school_id')) {
                        $cp->where('school_id', $schoolId);
                    }
                    $cp->delete();
                }

                $profileDelete = DB::table('student_profiles')->whereIn('user_id', $ids);
                if ($schoolId !== null) {
                    $profileDelete->where('school_id', $schoolId);
                }
                $profileDelete->delete();

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->whereIn('user_id', $ids)->delete();
                }

                $roleDelete = DB::table('user_roles')->whereIn('user_id', $ids)->where('role_id', $roleId);
                if ($schoolId !== null) {
                    $roleDelete->where('school_id', $schoolId);
                }
                $roleDelete->delete();

                foreach ($ids as $userId) {
                    $stillHasRoles = DB::table('user_roles')->where('user_id', $userId)->exists();
                    if (! $stillHasRoles) {
                        DB::table('users')->where('id', $userId)->delete();
                    }
                }
            });
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        $remainingQuery = DB::table('user_roles')->where('role_id', (int) $studentRoleId);
        if ($schoolId !== null) {
            $remainingQuery->where('school_id', $schoolId);
        }
        $remaining = $remainingQuery->count();
        $this->info('Purge finished. Deleted '.count($studentUserIds).' student(s). Student role assignments remaining'.$schoolLabel.': '.$remaining);

        return self::SUCCESS;
    }

    /**
     * @return int|null|false null = all schools, int = school id, false = invalid option
     */
    private function resolveSchoolId(mixed $schoolOption): int|null|false
    {
        if ($schoolOption === null || $schoolOption === '') {
            return null;
        }

        if (is_numeric($schoolOption)) {
            $id = (int) $schoolOption;
            if (! DB::table('schools')->where('id', $id)->exists()) {
                $this->error('School ID '.$id.' not found.');

                return false;
            }

            return $id;
        }

        $name = trim((string) $schoolOption);
        $id = DB::table('schools')->where('name', $name)->value('id');
        if ($id === null) {
            $this->error('School "'.$name.'" not found.');

            return false;
        }

        return (int) $id;
    }
}
