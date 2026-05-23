<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Maps curriculum subjects to registrar display status using a global sequence:
 * Year1-Term1 → Year1-Term2 → Year2-Term1 → … compared to the student's
 * computed program year and the school's current term code.
 */
class CurriculumSequenceStatusService
{
    /**
     * Enrollment statuses that count as formally taking a course on Program Progress (tuition path
     * settled and registrar cleared — excludes billing_pending / payment_verified / selection-only rows).
     *
     * @var list<string>
     */
    public const OFFICIAL_ENROLLMENT_STATUSES_FOR_PROGRESS = ['registrar_confirmed', 'enrolled'];

    /**
     * Ordered unique (year_level, term_code) slots from curriculum items.
     *
     * @return array<int, array{year_level: int, term_code: string}>
     */
    public function buildSlotOrder(Collection $curriculumItems): array
    {
        $pairs = [];
        foreach ($curriculumItems as $item) {
            $yl = (int) ($item->year_level ?? 0);
            $tc = strtoupper(trim((string) ($item->semester?->term_code ?? '1ST')));
            if ($tc === '') {
                $tc = '1ST';
            }
            $key = $yl.'|'.$tc;
            if (! isset($pairs[$key])) {
                $pairs[$key] = [
                    'year_level' => $yl,
                    'term_code' => $tc,
                    'term_order' => $this->termSortOrder($tc),
                ];
            }
        }

        $list = array_values($pairs);
        usort($list, function (array $a, array $b): int {
            if ($a['year_level'] !== $b['year_level']) {
                return $a['year_level'] <=> $b['year_level'];
            }

            return $a['term_order'] <=> $b['term_order'];
        });

        return array_map(static fn (array $x): array => [
            'year_level' => $x['year_level'],
            'term_code' => $x['term_code'],
        ], $list);
    }

    /**
     * @param  array<int, array{year_level: int, term_code: string}>  $slotOrder
     */
    public function slotIndexFor(array $slotOrder, int $yearLevel, string $termCode): ?int
    {
        $tc = strtoupper(trim($termCode));
        if ($tc === '') {
            $tc = '1ST';
        }
        foreach ($slotOrder as $i => $slot) {
            if ((int) $slot['year_level'] === $yearLevel
                && strtoupper((string) $slot['term_code']) === $tc) {
                return $i;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{year_level: int, term_code: string}>  $slotOrder
     */
    public function currentSlotIndex(array $slotOrder, int $computedYearLevel, string $currentTermCode): ?int
    {
        return $this->slotIndexFor($slotOrder, $computedYearLevel, $currentTermCode);
    }

    /**
     * Passing grade list, transferee credit, or transcript line counts as "credited" for progression gates.
     *
     * @param  array<int, int>  $passedSubjectIds
     * @param  array<int, true>  $trcCreditedSubjectIdSet
     * @param  array<int, string>  $transcriptGradeBySubjectId
     */
    public function subjectIsCreditedForProgress(
        int $subjectId,
        array $passedSubjectIds,
        array $trcCreditedSubjectIdSet,
        array $transcriptGradeBySubjectId,
    ): bool {
        if (in_array($subjectId, $passedSubjectIds, true)) {
            return true;
        }

        if (isset($trcCreditedSubjectIdSet[$subjectId])) {
            return true;
        }

        return trim((string) ($transcriptGradeBySubjectId[$subjectId] ?? '')) !== '';
    }

    /**
     * Program standing: advance to the next program year once every subject in this year's first curriculum
     * term is credited. Incomplete courses from later terms in earlier years then resolve as failed relative
     * to the returned slot (see {@see resolveStatus}).
     *
     * @param  array<int, array{year_level: int, term_code: string}>  $slotOrder
     * @param  array<int, int>  $passedSubjectIds
     * @param  array<int, true>  $trcCreditedSubjectIdSet
     * @param  array<int, string>  $transcriptGradeBySubjectId
     * @param  array<int, true>  $manualCompletedSubjectIdSet
     * @param  array<int, true>  $manualFailedSubjectIdSet
     */
    public function resolveFirstSemesterGatedProgressSlot(
        array $slotOrder,
        Collection $curriculumItems,
        array $passedSubjectIds,
        array $trcCreditedSubjectIdSet,
        array $transcriptGradeBySubjectId,
        string $enrollmentTermCode,
        array $manualCompletedSubjectIdSet = [],
        array $manualFailedSubjectIdSet = [],
    ): ?int {
        if ($slotOrder === [] || $curriculumItems->isEmpty()) {
            return null;
        }

        $tc = strtoupper(trim($enrollmentTermCode));
        if ($tc === '') {
            $tc = '1ST';
        }

        $itemSlotByObjectId = [];
        foreach ($curriculumItems as $item) {
            $yl = (int) ($item->year_level ?? 0);
            $itemTc = strtoupper(trim((string) ($item->semester?->term_code ?? '1ST')));
            if ($itemTc === '') {
                $itemTc = '1ST';
            }
            $idx = $this->slotIndexFor($slotOrder, $yl, $itemTc);
            if ($idx !== null) {
                $itemSlotByObjectId[spl_object_id($item)] = $idx;
            }
        }

        $years = $curriculumItems
            ->pluck('year_level')
            ->map(fn ($v): int => (int) $v)
            ->filter(fn (int $v): bool => $v > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        foreach ($years as $year) {
            $slotIndicesForYear = [];
            foreach ($curriculumItems as $item) {
                if ((int) ($item->year_level ?? 0) !== $year) {
                    continue;
                }
                $oid = spl_object_id($item);
                if (isset($itemSlotByObjectId[$oid])) {
                    $slotIndicesForYear[] = $itemSlotByObjectId[$oid];
                }
            }
            if ($slotIndicesForYear === []) {
                continue;
            }
            $firstSemSlot = min($slotIndicesForYear);
            $subjectIds = [];
            foreach ($curriculumItems as $item) {
                if ((int) ($item->year_level ?? 0) !== $year) {
                    continue;
                }
                $oid = spl_object_id($item);
                if (($itemSlotByObjectId[$oid] ?? null) !== $firstSemSlot) {
                    continue;
                }
                $sid = (int) ($item->subject_id ?? 0);
                if ($sid > 0) {
                    $subjectIds[] = $sid;
                }
            }
            $subjectIds = array_values(array_unique($subjectIds));
            if ($subjectIds === []) {
                continue;
            }

            foreach ($subjectIds as $subjectId) {
                if (isset($manualFailedSubjectIdSet[$subjectId])) {
                    $aligned = $this->slotIndexFor($slotOrder, $year, $tc);

                    return $aligned !== null ? $aligned : $firstSemSlot;
                }
                if (isset($manualCompletedSubjectIdSet[$subjectId])) {
                    continue;
                }
                if (! $this->subjectIsCreditedForProgress(
                    $subjectId,
                    $passedSubjectIds,
                    $trcCreditedSubjectIdSet,
                    $transcriptGradeBySubjectId,
                )) {
                    $aligned = $this->slotIndexFor($slotOrder, $year, $tc);

                    return $aligned !== null ? $aligned : $firstSemSlot;
                }
            }
        }

        return count($slotOrder) - 1;
    }

    /**
     * @param  array<int, true>  $trcCreditedSubjectIdSet  subject_id => true
     * @param  array<int, string>  $transcriptGradeBySubjectId  subject_id => grade text
     * @param  array<int, int>  $passedSubjectIds
     * @param  array<int, int>  $droppedSubjectIds
     * @param  array<int, int>  $currentlyEnrolledSubjectIds  Subjects with {@see OFFICIAL_ENROLLMENT_STATUSES_FOR_PROGRESS} in the active term
     * @param  ?int  $itemYearLevel  Curriculum chart year for this subject (for transferee placement rule).
     * @param  ?int  $placementYearLevel  Registrar-standing program year (e.g. Year 3 entry).
     * @param  bool  $treatPrePlacementNotCompletedAsNotStarted  When true, slots in curriculum years strictly before placement are not marked failed if not completed (transferee).
     */
    public function resolveStatus(
        array $slotOrder,
        ?int $currentSlotIndex,
        ?int $itemSlotIndex,
        int $subjectId,
        array $passedSubjectIds,
        array $droppedSubjectIds,
        array $currentlyEnrolledSubjectIds,
        array $trcCreditedSubjectIdSet,
        array $transcriptGradeBySubjectId,
        ?int $itemYearLevel = null,
        ?int $placementYearLevel = null,
        bool $treatPrePlacementNotCompletedAsNotStarted = false,
    ): string {
        if ($currentSlotIndex === null || $itemSlotIndex === null) {
            return $this->resolveLegacyStatus(
                $subjectId,
                $passedSubjectIds,
                $droppedSubjectIds,
                $currentlyEnrolledSubjectIds,
                $trcCreditedSubjectIdSet,
                $transcriptGradeBySubjectId,
            );
        }

        if (in_array($subjectId, $droppedSubjectIds, true)) {
            return 'dropped';
        }

        if ($this->subjectIsCreditedForProgress(
            $subjectId,
            $passedSubjectIds,
            $trcCreditedSubjectIdSet,
            $transcriptGradeBySubjectId,
        )) {
            return 'completed';
        }

        if ($itemSlotIndex > $currentSlotIndex) {
            return 'not_started';
        }

        if ($itemSlotIndex === $currentSlotIndex) {
            if (in_array($subjectId, $currentlyEnrolledSubjectIds, true)) {
                return 'ongoing';
            }

            return 'not_started';
        }

        // Past slot vs standing — incomplete courses are failed, unless the student still has an official
        // enrollment row for this subject (e.g. finishing a prior term while standing advanced).
        if (in_array($subjectId, $currentlyEnrolledSubjectIds, true)) {
            return 'ongoing';
        }

        // Past slot vs "current" term slot — default is failed if not completed.
        // Transferees: curriculum years before official placement year are not institutional failures.
        if ($treatPrePlacementNotCompletedAsNotStarted
            && $placementYearLevel !== null
            && $placementYearLevel > 0
            && $itemYearLevel !== null
            && $itemYearLevel > 0
            && $itemYearLevel < $placementYearLevel) {
            return 'not_started';
        }

        return 'failed';
    }

    /**
     * When current/item slot cannot be mapped, match prior behavior: grades + enrollment only.
     *
     * @param  array<int, int>  $passedSubjectIds
     * @param  array<int, int>  $droppedSubjectIds
     * @param  array<int, int>  $currentlyEnrolledSubjectIds
     * @param  array<int, true>  $trcCreditedSubjectIdSet
     * @param  array<int, string>  $transcriptGradeBySubjectId
     */
    public function resolveLegacyStatus(
        int $subjectId,
        array $passedSubjectIds,
        array $droppedSubjectIds,
        array $currentlyEnrolledSubjectIds,
        array $trcCreditedSubjectIdSet,
        array $transcriptGradeBySubjectId,
    ): string {
        if (in_array($subjectId, $droppedSubjectIds, true)) {
            return 'dropped';
        }

        if ($this->subjectIsCreditedForProgress(
            $subjectId,
            $passedSubjectIds,
            $trcCreditedSubjectIdSet,
            $transcriptGradeBySubjectId,
        )) {
            return 'completed';
        }

        if (in_array($subjectId, $currentlyEnrolledSubjectIds, true)) {
            return 'ongoing';
        }

        return 'not_started';
    }

    /**
     * Numeric order for term codes (1ST, then 2ND, then 3RD, …). Used when picking the curriculum "current" term.
     */
    public function termSlotSortOrder(string $termCode): int
    {
        $termKey = strtoupper(trim($termCode));
        preg_match('/\d+/', $termKey, $termNumberMatches);

        return isset($termNumberMatches[0]) ? (int) $termNumberMatches[0] : 99;
    }

    private function termSortOrder(string $termKey): int
    {
        return $this->termSlotSortOrder($termKey);
    }
}
