<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeSchemeItemScore;
use App\Models\SubjectOfferingGradeScheme;
use App\Models\SubjectOfferingGradeSchemeItem;
use Illuminate\Support\Collection;

class GradeSchemeService
{
    public function schemeForOffering(int $schoolId, int $subjectOfferingId): ?SubjectOfferingGradeScheme
    {
        return SubjectOfferingGradeScheme::query()
            ->where('school_id', $schoolId)
            ->where('subject_offering_id', $subjectOfferingId)
            ->with([
                'sections' => fn ($q) => $q->orderBy('sort_order'),
                'sections.items' => fn ($q) => $q->orderBy('sort_order'),
                'items' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->first();
    }

    /**
     * @param  Collection<int, SubjectOfferingGradeSchemeItem>|array<array{weight_percent: float|int|string}>  $items
     */
    public function assertWeightsSumToFull(Collection|array $items): void
    {
        $sum = 0.0;
        foreach ($items as $item) {
            $w = is_array($item) ? (float) ($item['weight_percent'] ?? 0) : (float) $item->weight_percent;
            $sum += $w;
        }
        if (abs($sum - 100.0) > 0.02) {
            throw new \InvalidArgumentException('Component weights must sum to 100%. Current sum: '.round($sum, 2));
        }
    }

    /**
     * Section weights sum to 100%; within each section, component weights sum to 100%.
     *
     * @param  array<int, array{label?: string, weight_percent: float|int|string, items: array<int, array{weight_percent: float|int|string}>}>  $sections
     */
    public function assertNestedSchemeWeightsSumToFull(array $sections): void
    {
        if ($sections === []) {
            throw new \InvalidArgumentException('Add at least one grading section.');
        }

        $sumSections = 0.0;
        foreach ($sections as $idx => $sec) {
            $label = isset($sec['label']) ? (string) $sec['label'] : 'Section '.($idx + 1);
            $sumSections += (float) ($sec['weight_percent'] ?? 0);

            $items = $sec['items'] ?? [];
            if ($items === []) {
                throw new \InvalidArgumentException('Section "'.$label.'" needs at least one grade component.');
            }

            $sumItems = 0.0;
            foreach ($items as $row) {
                $sumItems += (float) ($row['weight_percent'] ?? 0);
            }
            if (abs($sumItems - 100.0) > 0.02) {
                throw new \InvalidArgumentException(
                    'Component weights inside "'.$label.'" must sum to 100%. Current sum: '.round($sumItems, 2)
                );
            }
        }

        if (abs($sumSections - 100.0) > 0.02) {
            throw new \InvalidArgumentException('Section weights must sum to 100%. Current sum: '.round($sumSections, 2));
        }
    }

    public function normalizedPercent(?float $score, ?float $maxScore): ?float
    {
        if ($score === null) {
            return null;
        }
        if ($maxScore !== null && (float) $maxScore > 0) {
            return round(((float) $score / (float) $maxScore) * 100, 4);
        }

        return round((float) $score, 4);
    }

    public function recomputeFinalGrade(Grade $grade): void
    {
        $grade->loadMissing(['enrollment', 'schemeItemScores']);
        $offeringId = (int) ($grade->subject_offering_id ?? 0);
        $schoolId = (int) $grade->school_id;
        if ($offeringId <= 0) {
            return;
        }

        $scheme = $this->schemeForOffering($schoolId, $offeringId);
        if ($scheme === null) {
            return;
        }

        $scheme->loadMissing(['sections.items']);
        $scoresByItem = $grade->schemeItemScores->keyBy('scheme_item_id');
        $total = 0.0;

        if ($scheme->sections->isNotEmpty()) {
            foreach ($scheme->sections as $section) {
                if ($section->items->isEmpty()) {
                    continue;
                }
                $sectionSubtotal = 0.0;
                foreach ($section->items as $item) {
                    $row = $scoresByItem->get((int) $item->id);
                    $pct = $this->normalizedPercent(
                        $row !== null && $row->score !== null ? (float) $row->score : null,
                        $row !== null && $row->max_score !== null ? (float) $row->max_score : null,
                    );
                    if ($pct === null) {
                        continue;
                    }
                    $sectionSubtotal += $pct * ((float) $item->weight_percent / 100.0);
                }
                $total += $sectionSubtotal * ((float) $section->weight_percent / 100.0);
            }
        } elseif ($scheme->items->isNotEmpty()) {
            foreach ($scheme->items as $item) {
                $row = $scoresByItem->get((int) $item->id);
                $pct = $this->normalizedPercent(
                    $row !== null && $row->score !== null ? (float) $row->score : null,
                    $row !== null && $row->max_score !== null ? (float) $row->max_score : null,
                );
                if ($pct === null) {
                    continue;
                }
                $w = (float) $item->weight_percent / 100.0;
                $total += $pct * $w;
            }
        } else {
            return;
        }

        $grade->grade_value = number_format(round($total, 2), 2, '.', '');
        $grade->saveQuietly();
    }

    /**
     * Per-section weighted average (0–100), same inner math as {@see recomputeFinalGrade()}
     * before applying the section weight toward the course total.
     * {@see SubjectOfferingGradeSchemeSection::$weight_percent} is the section’s share of the course grade.
     *
     * @return list<array{section_id: int, label: string, percent: float|null, weight_percent: float}>
     */
    public function sectionWeightedPercentsForGrade(Grade $grade): array
    {
        $grade->loadMissing(['schemeItemScores']);
        $offeringId = (int) ($grade->subject_offering_id ?? 0);
        $schoolId = (int) $grade->school_id;
        if ($offeringId <= 0) {
            return [];
        }

        $scheme = $this->schemeForOffering($schoolId, $offeringId);
        if ($scheme === null) {
            return [];
        }

        $scheme->loadMissing(['sections.items']);
        if ($scheme->sections->isEmpty()) {
            return [];
        }

        $scoresByItem = $grade->schemeItemScores->keyBy('scheme_item_id');
        $out = [];

        foreach ($scheme->sections as $section) {
            $label = trim((string) ($section->label ?? ''));
            $sectionCourseWeight = (float) ($section->weight_percent ?? 0);

            if ($section->items->isEmpty()) {
                $out[] = [
                    'section_id' => (int) $section->id,
                    'label' => $label !== '' ? $label : 'Section',
                    'percent' => null,
                    'weight_percent' => $sectionCourseWeight,
                ];

                continue;
            }

            $sectionSubtotal = 0.0;
            $foundAny = false;

            foreach ($section->items as $item) {
                $row = $scoresByItem->get((int) $item->id);
                $pct = $this->normalizedPercent(
                    $row !== null && $row->score !== null ? (float) $row->score : null,
                    $row !== null && $row->max_score !== null ? (float) $row->max_score : null,
                );
                if ($pct === null) {
                    continue;
                }
                $foundAny = true;
                $sectionSubtotal += $pct * ((float) $item->weight_percent / 100.0);
            }

            $out[] = [
                'section_id' => (int) $section->id,
                'label' => $label !== '' ? $label : 'Section',
                'percent' => $foundAny ? round($sectionSubtotal, 2) : null,
                'weight_percent' => $sectionCourseWeight,
            ];
        }

        return $out;
    }

    /**
     * Structures scheme + recorded scores for student-facing summaries (course page, etc.).
     *
     * @return array{
     *   overall_value: ?string,
     *   grade_status: string,
     *   sections: list<array{
     *     label: string,
     *     course_weight_percent: float,
     *     section_average_percent: float|null,
     *     items: list<array{label: string, item_weight_percent: float, score: ?string, max: ?string}>
     *   }>,
     *   flat_components: list<array{label: string, item_weight_percent: float, score: ?string, max: ?string}>
     * }
     */
    public function studentFacingGradeBreakdown(Grade $grade): array
    {
        $grade->loadMissing(['schemeItemScores']);
        $percBySectionId = [];
        foreach ($this->sectionWeightedPercentsForGrade($grade) as $row) {
            $percBySectionId[(int) ($row['section_id'] ?? 0)] = $row['percent'];
        }

        $result = [
            'overall_value' => $grade->grade_value !== null ? (string) $grade->grade_value : null,
            'grade_status' => (string) $grade->status,
            'sections' => [],
            'flat_components' => [],
        ];

        $scheme = $this->schemeForOffering((int) $grade->school_id, (int) $grade->subject_offering_id);
        if ($scheme === null) {
            return $result;
        }

        $scheme->loadMissing(['sections.items', 'items']);
        $scoresByItem = $grade->schemeItemScores->keyBy('scheme_item_id');

        $fmtScore = static function (?float $v): ?string {
            if ($v === null) {
                return null;
            }

            return number_format(round($v, 2), 2, '.', '');
        };

        if ($scheme->sections->isNotEmpty()) {
            foreach ($scheme->sections as $section) {
                $sid = (int) $section->id;
                $items = [];
                foreach ($section->items as $item) {
                    $row = $scoresByItem->get((int) $item->id);
                    $items[] = [
                        'label' => (string) ($item->label ?? 'Component'),
                        'item_weight_percent' => (float) ($item->weight_percent ?? 0),
                        'score' => $fmtScore($row !== null && $row->score !== null ? (float) $row->score : null),
                        'max' => $fmtScore($row !== null && $row->max_score !== null ? (float) $row->max_score : null),
                    ];
                }

                $secPct = $percBySectionId[$sid] ?? null;

                $result['sections'][] = [
                    'label' => trim((string) ($section->label ?? '')) !== '' ? trim((string) $section->label) : 'Section',
                    'course_weight_percent' => (float) ($section->weight_percent ?? 0),
                    'section_average_percent' => $secPct,
                    'items' => $items,
                ];
            }
        } elseif ($scheme->items->isNotEmpty()) {
            foreach ($scheme->items as $item) {
                $row = $scoresByItem->get((int) $item->id);
                $result['flat_components'][] = [
                    'label' => (string) ($item->label ?? 'Component'),
                    'item_weight_percent' => (float) ($item->weight_percent ?? 0),
                    'score' => $fmtScore($row !== null && $row->score !== null ? (float) $row->score : null),
                    'max' => $fmtScore($row !== null && $row->max_score !== null ? (float) $row->max_score : null),
                ];
            }
        }

        return $result;
    }

    /**
     * @param  array<int, array{score?: float|null, max_score?: float|null}>  $componentScores  keyed by scheme_item_id
     */
    public function upsertComponentScores(Grade $grade, array $componentScores, string $source = GradeSchemeItemScore::SOURCE_MANUAL): void
    {
        $scheme = $this->schemeForOffering((int) $grade->school_id, (int) $grade->subject_offering_id);
        if ($scheme === null) {
            throw new \RuntimeException('No grade scheme is configured for this offering.');
        }

        $validIds = $scheme->items->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($componentScores as $itemId => $payload) {
            $itemId = (int) $itemId;
            if (! in_array($itemId, $validIds, true)) {
                throw new \RuntimeException('Invalid grade component for this offering.');
            }
            GradeSchemeItemScore::query()->updateOrCreate(
                [
                    'grade_id' => (int) $grade->id,
                    'scheme_item_id' => $itemId,
                ],
                [
                    'score' => array_key_exists('score', $payload) ? $payload['score'] : null,
                    'max_score' => array_key_exists('max_score', $payload) ? $payload['max_score'] : null,
                    'source' => $source,
                    'synced_at' => $source === GradeSchemeItemScore::SOURCE_LMS ? now() : null,
                ],
            );
        }

        $grade->refresh();
        $this->recomputeFinalGrade($grade->fresh());
    }

    public function assertAllComponentsHaveScores(Grade $grade): void
    {
        $scheme = $this->schemeForOffering((int) $grade->school_id, (int) $grade->subject_offering_id);
        if ($scheme === null) {
            return;
        }

        $grade->loadMissing('schemeItemScores');
        $byItem = $grade->schemeItemScores->keyBy('scheme_item_id');
        foreach ($scheme->items as $item) {
            $row = $byItem->get((int) $item->id);
            if ($row === null || $row->score === null) {
                throw new \RuntimeException('All grade components must have scores before submission: missing "'.$item->label.'".');
            }
        }
    }

    public function validateLmsQuizForOffering(int $schoolId, int $subjectOfferingId, ?int $lmsQuizId): void
    {
        if ($lmsQuizId === null) {
            return;
        }

        $offering = \App\Models\SubjectOffering::query()
            ->where('id', $subjectOfferingId)
            ->where('school_id', $schoolId)
            ->first();
        if ($offering === null) {
            throw new \RuntimeException('Offering not found.');
        }

        $quiz = \App\Models\LmsQuiz::query()
            ->where('id', $lmsQuizId)
            ->where('school_id', $schoolId)
            ->first();
        if ($quiz === null) {
            throw new \RuntimeException('LMS quiz not found in this school.');
        }
        if ((int) $quiz->subject_id !== (int) $offering->subject_id) {
            throw new \RuntimeException('LMS quiz subject must match the offering subject.');
        }
    }
}
