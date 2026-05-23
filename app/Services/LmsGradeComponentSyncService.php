<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeSchemeItemScore;
use App\Models\LmsQuizAttempt;
use App\Models\SubjectOfferingGradeSchemeItem;

class LmsGradeComponentSyncService
{
    public function __construct(
        private readonly GradeSchemeService $gradeSchemeService,
    ) {}

    public function syncItem(Grade $grade, int $schemeItemId): GradeSchemeItemScore
    {
        $grade->loadMissing('enrollment');
        $item = SubjectOfferingGradeSchemeItem::query()
            ->where('id', $schemeItemId)
            ->whereHas('scheme', function ($q) use ($grade): void {
                $q->where('school_id', (int) $grade->school_id)
                    ->where('subject_offering_id', (int) $grade->subject_offering_id);
            })
            ->first();

        if ($item === null) {
            throw new \RuntimeException('Grade component not found for this enrollment.');
        }

        if ($item->lms_quiz_id === null) {
            throw new \RuntimeException('This component is not linked to an LMS quiz.');
        }

        $this->gradeSchemeService->validateLmsQuizForOffering(
            (int) $grade->school_id,
            (int) $grade->subject_offering_id,
            (int) $item->lms_quiz_id,
        );

        $studentUserId = (int) $grade->student_user_id;
        $quizId = (int) $item->lms_quiz_id;

        $attempts = LmsQuizAttempt::query()
            ->where('quiz_id', $quizId)
            ->where('student_user_id', $studentUserId)
            ->where('status', 'graded')
            ->whereNotNull('submitted_at')
            ->get();

        if ($attempts->isEmpty()) {
            throw new \RuntimeException('No graded LMS attempt found for this student on the linked quiz.');
        }

        $best = $attempts->sortByDesc(function (LmsQuizAttempt $a): float {
            $max = (float) $a->max_score;
            if ($max <= 0) {
                return (float) $a->score;
            }

            return (float) $a->score / $max;
        })->first();

        if ($best === null) {
            throw new \RuntimeException('Could not resolve a graded attempt.');
        }

        $scoreRow = GradeSchemeItemScore::query()->updateOrCreate(
            [
                'grade_id' => (int) $grade->id,
                'scheme_item_id' => $schemeItemId,
            ],
            [
                'score' => (float) $best->score,
                'max_score' => (float) $best->max_score,
                'source' => GradeSchemeItemScore::SOURCE_LMS,
                'synced_at' => now(),
            ],
        );

        $this->gradeSchemeService->recomputeFinalGrade($grade->fresh());

        return $scoreRow->fresh();
    }
}
