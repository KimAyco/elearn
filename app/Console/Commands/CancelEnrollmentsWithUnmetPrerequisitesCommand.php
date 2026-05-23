<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Services\EnrollmentWorkflowService;
use Illuminate\Console\Command;

class CancelEnrollmentsWithUnmetPrerequisitesCommand extends Command
{
    protected $signature = 'enrollments:cancel-unmet-prerequisites
                            {--school= : Limit to a school id}
                            {--dry-run : List enrollments that would be cancelled without updating}';

    protected $description = 'Set enrollments to cancelled when prerequisite subjects are not satisfied (selected / validated / billing_pending only).';

    public function handle(EnrollmentWorkflowService $enrollmentWorkflowService): int
    {
        $schoolOption = $this->option('school');
        $dryRun = (bool) $this->option('dry-run');

        $statuses = ['selected', 'validated', 'billing_pending'];

        $query = Enrollment::query()
            ->with(['offering:id,subject_id'])
            ->whereIn('status', $statuses);

        if ($schoolOption !== null && $schoolOption !== '') {
            $query->where('school_id', (int) $schoolOption);
        }

        $cancelled = 0;
        $query->orderBy('id')->chunkById(100, function ($enrollments) use ($enrollmentWorkflowService, $dryRun, &$cancelled): void {
            foreach ($enrollments as $enrollment) {
                $schoolId = (int) $enrollment->school_id;
                $studentUserId = (int) $enrollment->student_user_id;
                $subjectId = (int) ($enrollment->offering?->subject_id ?? 0);
                if ($subjectId <= 0) {
                    continue;
                }

                try {
                    $enrollmentWorkflowService->assertPrerequisitesMetForSubject($schoolId, $studentUserId, $subjectId);
                } catch (\RuntimeException $exception) {
                    $msg = trim($exception->getMessage());
                    if ($dryRun) {
                        $this->line("[dry-run] Enrollment #{$enrollment->id} student {$studentUserId} subject {$subjectId}: {$msg}");
                    } else {
                        $enrollment->status = 'cancelled';
                        $enrollment->validation_remarks = 'Cancelled: '.$msg;
                        $enrollment->save();
                        $this->line("Cancelled enrollment #{$enrollment->id} (student {$studentUserId}, subject {$subjectId}).");
                    }
                    $cancelled++;
                }
            }
        });

        if ($dryRun) {
            $this->info("Dry run complete. {$cancelled} enrollment(s) would be cancelled. Run without --dry-run to apply.");
        } else {
            $this->info("Done. {$cancelled} enrollment(s) cancelled.");
        }

        return self::SUCCESS;
    }
}
