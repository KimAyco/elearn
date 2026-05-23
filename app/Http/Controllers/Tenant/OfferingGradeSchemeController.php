<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\LmsQuiz;
use App\Models\SubjectOffering;
use App\Models\SubjectOfferingGradeScheme;
use App\Services\GradeSchemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OfferingGradeSchemeController extends Controller
{
    public function __construct(
        private readonly GradeSchemeService $gradeSchemeService,
    ) {}

    public function index(Request $request): View
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $offerings = SubjectOffering::query()
            ->with(['subject', 'semester'])
            ->where('school_id', $schoolId)
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $schemes = SubjectOfferingGradeScheme::query()
            ->where('school_id', $schoolId)
            ->with([
                'sections' => fn ($q) => $q->orderBy('sort_order'),
                'sections.items' => fn ($q) => $q->orderBy('sort_order'),
                'items' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->get()
            ->keyBy('subject_offering_id');

        $quizzesBySubject = LmsQuiz::query()
            ->where('school_id', $schoolId)
            ->orderBy('title')
            ->get()
            ->groupBy('subject_id');

        $quizzesBySubjectJson = $quizzesBySubject->mapWithKeys(function ($group, $subjectId) {
            return [
                (string) $subjectId => $group->map(fn (LmsQuiz $q) => [
                    'id' => (int) $q->id,
                    'title' => (string) $q->title,
                ])->values()->all(),
            ];
        })->all();

        $offeringsJson = $offerings->map(function (SubjectOffering $offering) use ($schemes): array {
            $scheme = $schemes->get($offering->id);
            $sectionsPayload = $this->buildSectionsPayloadForJson($scheme);

            return [
                'id' => (int) $offering->id,
                'subject_id' => (int) $offering->subject_id,
                'code' => (string) ($offering->subject?->code ?? ''),
                'title' => (string) ($offering->subject?->title ?? ''),
                'semester' => (string) ($offering->semester?->name ?? ''),
                'sections' => $sectionsPayload,
                'component_count' => $scheme !== null ? (int) $scheme->items->count() : 0,
            ];
        })->values()->all();

        return view('tenant.admin-offering-grade-schemes', [
            'offerings' => $offerings,
            'schemes' => $schemes,
            'quizzesBySubject' => $quizzesBySubject,
            'quizzesBySubjectJson' => $quizzesBySubjectJson,
            'offeringsJson' => $offeringsJson,
        ]);
    }

    /**
     * @return array<int, array{label: string, weight_percent: float, items: array<int, array{label: string, kind: string, weight_percent: float, lms_quiz_id: int|null}>}>
     */
    private function buildSectionsPayloadForJson(?SubjectOfferingGradeScheme $scheme): array
    {
        if ($scheme === null) {
            return [];
        }

        if ($scheme->relationLoaded('sections') && $scheme->sections->isNotEmpty()) {
            return $scheme->sections->map(fn ($s) => [
                'label' => (string) $s->label,
                'weight_percent' => (float) $s->weight_percent,
                'items' => $s->items->map(fn ($it) => [
                    'label' => (string) $it->label,
                    'kind' => (string) $it->kind,
                    'weight_percent' => (float) $it->weight_percent,
                    'lms_quiz_id' => $it->lms_quiz_id !== null ? (int) $it->lms_quiz_id : null,
                ])->values()->all(),
            ])->values()->all();
        }

        if ($scheme->relationLoaded('items') && $scheme->items->isNotEmpty()) {
            return [[
                'label' => 'Grade components',
                'weight_percent' => 100.0,
                'items' => $scheme->items->map(fn ($it) => [
                    'label' => (string) $it->label,
                    'kind' => (string) $it->kind,
                    'weight_percent' => (float) $it->weight_percent,
                    'lms_quiz_id' => $it->lms_quiz_id !== null ? (int) $it->lms_quiz_id : null,
                ])->values()->all(),
            ]];
        }

        return [];
    }

    public function save(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'subject_offering_id' => ['required', 'integer'],
            'remove_scheme' => ['sometimes', 'boolean'],
            'sections' => ['nullable', 'array'],
            'sections.*.label' => ['required_with:sections', 'string', 'max:120'],
            'sections.*.weight_percent' => ['required_with:sections', 'numeric', 'min:0', 'max:100'],
            'sections.*.items' => ['required_with:sections', 'array', 'min:1'],
            'sections.*.items.*.label' => ['required_with:sections.*.items', 'string', 'max:120'],
            'sections.*.items.*.kind' => ['required_with:sections.*.items', 'string', 'max:32'],
            'sections.*.items.*.weight_percent' => ['required_with:sections.*.items', 'numeric', 'min:0', 'max:100'],
            'sections.*.items.*.lms_quiz_id' => [
                'nullable',
                'integer',
                Rule::exists('lms_quizzes', 'id')->whereNull('deleted_at'),
            ],
        ]);

        $offering = SubjectOffering::query()
            ->where('id', (int) $payload['subject_offering_id'])
            ->where('school_id', $schoolId)
            ->first();

        if ($offering === null) {
            return back()->withErrors(['offering' => 'Subject offering not found.']);
        }

        if (! empty($payload['remove_scheme'])) {
            SubjectOfferingGradeScheme::query()
                ->where('school_id', $schoolId)
                ->where('subject_offering_id', (int) $offering->id)
                ->delete();

            return back()->with('status', 'Grade scheme removed for this offering.');
        }

        $sections = $payload['sections'] ?? [];
        if ($sections === []) {
            return back()->withErrors(['sections' => 'Add at least one grading section with components, or check “Remove scheme”.']);
        }

        try {
            $this->gradeSchemeService->assertNestedSchemeWeightsSumToFull($sections);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['sections' => $e->getMessage()]);
        }

        foreach ($sections as $sec) {
            foreach ($sec['items'] ?? [] as $row) {
                $qid = isset($row['lms_quiz_id']) && $row['lms_quiz_id'] !== '' && $row['lms_quiz_id'] !== null
                    ? (int) $row['lms_quiz_id']
                    : null;
                try {
                    $this->gradeSchemeService->validateLmsQuizForOffering($schoolId, (int) $offering->id, $qid);
                } catch (\RuntimeException $e) {
                    return back()->withErrors(['sections' => $e->getMessage()]);
                }
            }
        }

        DB::transaction(function () use ($schoolId, $offering, $sections): void {
            $scheme = SubjectOfferingGradeScheme::query()->updateOrCreate(
                [
                    'school_id' => $schoolId,
                    'subject_offering_id' => (int) $offering->id,
                ],
                [],
            );

            $scheme->items()->delete();
            $scheme->sections()->delete();

            foreach (array_values($sections) as $sIdx => $sec) {
                $section = $scheme->sections()->create([
                    'sort_order' => $sIdx + 1,
                    'label' => (string) $sec['label'],
                    'weight_percent' => (float) $sec['weight_percent'],
                ]);

                foreach (array_values($sec['items']) as $iIdx => $row) {
                    $qid = isset($row['lms_quiz_id']) && $row['lms_quiz_id'] !== '' && $row['lms_quiz_id'] !== null
                        ? (int) $row['lms_quiz_id']
                        : null;

                    $section->items()->create([
                        'grade_scheme_id' => (int) $scheme->id,
                        'sort_order' => $iIdx + 1,
                        'label' => (string) $row['label'],
                        'kind' => (string) $row['kind'],
                        'weight_percent' => (float) $row['weight_percent'],
                        'lms_quiz_id' => $qid,
                    ]);
                }
            }
        });

        return back()->with('status', 'Grade scheme saved for this offering.');
    }
}
