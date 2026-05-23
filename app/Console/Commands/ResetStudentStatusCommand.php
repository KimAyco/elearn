<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetStudentStatusCommand extends Command
{
    protected $signature = 'students:reset-status {--force : Skip confirmation}';

    protected $description = 'Reset all students to unenrolled & unpaid state: delete enrollments, payments, billing, grades, cashier payments, wallet balances, and related records. Student accounts are kept.';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This will delete all enrollments, payments, billing, grades, and reset wallet balances for every student. Continue?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $studentRoleId = DB::table('roles')->where('code', 'student')->value('id');
        if ($studentRoleId === null) {
            $this->error('No `student` role found in `roles` table.');

            return self::FAILURE;
        }

        $studentUserIds = DB::table('user_roles')
            ->where('role_id', (int) $studentRoleId)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($studentUserIds === []) {
            $this->info('No student users found.');

            return self::SUCCESS;
        }

        $this->info('Resetting status for '.count($studentUserIds).' student(s)...');

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            DB::transaction(function () use ($studentUserIds): void {
                $ids = $studentUserIds;

                // Grade-related child tables
                $gradeIds = DB::table('grades')->whereIn('student_user_id', $ids)->pluck('id');
                if ($gradeIds->isNotEmpty()) {
                    if (Schema::hasTable('grade_scheme_item_scores')) {
                        DB::table('grade_scheme_item_scores')->whereIn('grade_id', $gradeIds)->delete();
                    }
                    if (Schema::hasTable('grade_dean_approvals')) {
                        DB::table('grade_dean_approvals')->whereIn('grade_id', $gradeIds)->delete();
                    }
                }

                // Quiz attempts & answers
                if (Schema::hasTable('lms_quiz_attempts')) {
                    $attemptIds = DB::table('lms_quiz_attempts')->whereIn('student_user_id', $ids)->pluck('id');
                    if ($attemptIds->isNotEmpty() && Schema::hasTable('lms_quiz_answers')) {
                        DB::table('lms_quiz_answers')->whereIn('attempt_id', $attemptIds)->delete();
                    }
                    DB::table('lms_quiz_attempts')->whereIn('student_user_id', $ids)->delete();
                }

                // Attendance entries
                if (Schema::hasTable('lms_attendance_entries')) {
                    DB::table('lms_attendance_entries')->whereIn('student_user_id', $ids)->delete();
                }

                // Grades
                DB::table('grades')->whereIn('student_user_id', $ids)->delete();

                // Payments (linked to billing or student)
                $billingIds = DB::table('billing')->whereIn('student_user_id', $ids)->pluck('id');
                DB::table('payments')->where(function ($q) use ($ids, $billingIds): void {
                    $q->whereIn('student_user_id', $ids);
                    if ($billingIds->isNotEmpty()) {
                        $q->orWhereIn('billing_id', $billingIds);
                    }
                })->delete();

                // Billing queue items
                if (Schema::hasTable('billing_queue_items')) {
                    DB::table('billing_queue_items')->whereIn('student_user_id', $ids)->delete();
                }

                // Billing records
                DB::table('billing')->whereIn('student_user_id', $ids)->delete();

                // Enrollments
                DB::table('enrollments')->whereIn('student_user_id', $ids)->delete();

                // Class group memberships
                if (Schema::hasTable('class_group_students')) {
                    DB::table('class_group_students')->whereIn('student_user_id', $ids)->delete();
                }

                // Clearances
                if (Schema::hasTable('student_clearances')) {
                    DB::table('student_clearances')->whereIn('student_user_id', $ids)->delete();
                }

                // Course status overrides
                if (Schema::hasTable('student_course_status_overrides')) {
                    DB::table('student_course_status_overrides')->whereIn('student_user_id', $ids)->delete();
                }

                // Cashier payments
                if (Schema::hasTable('cashier_payments')) {
                    DB::table('cashier_payments')->whereIn('student_user_id', $ids)->delete();
                }

                // Reset wallet balances to zero
                if (Schema::hasTable('student_wallets')) {
                    DB::table('student_wallets')->whereIn('student_user_id', $ids)->update([
                        'balance' => 0,
                        'last_transaction_at' => null,
                    ]);
                }
            });
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        $this->info('Reset complete. All students are now unenrolled with no billing or payment records.');

        return self::SUCCESS;
    }
}
