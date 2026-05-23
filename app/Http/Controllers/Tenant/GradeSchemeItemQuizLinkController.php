<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\ClassSession;
use App\Models\LmsQuiz;
use App\Models\Subject;
use App\Models\SubjectOffering;
use App\Models\SubjectOfferingGradeSchemeItem;
use App\Services\GradeSchemeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GradeSchemeItemQuizLinkController extends Controller
{
    public function __construct(
        private readonly GradeSchemeService $gradeSchemeService,
    ) {}

    public function linkOptions(Request $request, ClassGroup $classGroup, Subject $subject): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $this->ensureCanManageClassSubject($request, $schoolId, $classGroup, $subject);

        $offerings = SubjectOffering::query()
            ->where('school_id', $schoolId)
            ->where('subject_id', (int) $subject->id)
            ->where('semester_id', (int) $classGroup->semester_id)
            ->with([
                'semester',
                'gradeScheme.sections' => fn ($q) => $q->orderBy('sort_order'),
                'gradeScheme.sections.items' => fn ($q) => $q->orderBy('sort_order'),
                'gradeScheme.sections.items.lmsQuiz',
                'gradeScheme.items' => fn ($q) => $q->orderBy('sort_order'),
                'gradeScheme.items.lmsQuiz',
            ])
            ->orderByDesc('id')
            ->get();

        $options = [];
        foreach ($offerings as $offering) {
            $scheme = $offering->gradeScheme;
            if ($scheme === null) {
                continue;
            }

            $pushItem = static function (SubjectOfferingGradeSchemeItem $it, string $sectionLabel) use (&$options, $offering): void {
                $options[] = [
                    'scheme_item_id' => (int) $it->id,
                    'label' => (string) $it->label,
                    'kind' => (string) $it->kind,
                    'weight_percent' => (float) $it->weight_percent,
                    'lms_quiz_id' => $it->lms_quiz_id !== null ? (int) $it->lms_quiz_id : null,
                    'linked_quiz_title' => $it->lmsQuiz !== null ? (string) $it->lmsQuiz->title : null,
                    'subject_offering_id' => (int) $offering->id,
                    'semester_name' => (string) ($offering->semester?->name ?? ''),
                    'section_label' => $sectionLabel,
                ];
            };

            if ($scheme->relationLoaded('sections') && $scheme->sections->isNotEmpty()) {
                foreach ($scheme->sections as $sec) {
                    foreach ($sec->items as $it) {
                        $pushItem($it, (string) $sec->label);
                    }
                }
            } else {
                foreach ($scheme->items as $it) {
                    $pushItem($it, '');
                }
            }
        }

        return response()->json(['data' => $options]);
    }

    public function link(Request $request): JsonResponse
    {
        $schoolId = (int) $request->attributes->get('active_school_id');

        $payload = $request->validate([
            'class_group_id' => ['required', 'integer'],
            'scheme_item_id' => ['required', 'integer'],
            'lms_quiz_id' => ['required', 'integer', Rule::exists('lms_quizzes', 'id')->whereNull('deleted_at')],
        ]);

        $classGroup = ClassGroup::query()
            ->where('school_id', $schoolId)
            ->where('id', (int) $payload['class_group_id'])
            ->first();

        if ($classGroup === null) {
            return response()->json(['message' => 'Class not found.'], 404);
        }

        $quiz = LmsQuiz::query()->find((int) $payload['lms_quiz_id']);
        if ($quiz === null) {
            return response()->json(['message' => 'Quiz not found.'], 422);
        }

        $subject = Subject::query()
            ->where('school_id', $schoolId)
            ->where('id', (int) $quiz->subject_id)
            ->first();

        if ($subject === null) {
            return response()->json(['message' => 'Invalid quiz.'], 422);
        }

        $this->ensureCanManageClassSubject($request, $schoolId, $classGroup, $subject);

        if ((int) $quiz->class_group_id !== (int) $classGroup->id) {
            return response()->json(['message' => 'This quiz does not belong to this class group.'], 422);
        }

        /** @var SubjectOfferingGradeSchemeItem|null $item */
        $item = SubjectOfferingGradeSchemeItem::query()
            ->whereHas('scheme', function ($q) use ($schoolId): void {
                $q->where('school_id', $schoolId);
            })
            ->with(['scheme.offering'])
            ->where('id', (int) $payload['scheme_item_id'])
            ->first();

        if ($item === null || $item->scheme === null || $item->scheme->offering === null) {
            return response()->json(['message' => 'Grade component not found.'], 404);
        }

        $offering = $item->scheme->offering;
        if ((int) $offering->subject_id !== (int) $quiz->subject_id) {
            return response()->json(['message' => 'The grade component is for a different subject than this quiz.'], 422);
        }

        if ((int) $offering->semester_id !== (int) $classGroup->semester_id) {
            return response()->json(['message' => 'The grade scheme applies to a different term than this class.'], 422);
        }

        try {
            $this->gradeSchemeService->validateLmsQuizForOffering($schoolId, (int) $offering->id, (int) $quiz->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $item->lms_quiz_id = (int) $quiz->id;
        $item->save();

        return response()->json([
            'message' => 'Quiz linked to grade component. Teachers can use Sync LMS in the gradebook.',
            'data' => [
                'scheme_item_id' => (int) $item->id,
                'lms_quiz_id' => (int) $quiz->id,
            ],
        ]);
    }

    private function ensureCanManageClassSubject(Request $request, int $schoolId, ClassGroup $classGroup, Subject $subject): void
    {
        $roleCodes = (array) $request->attributes->get('role_codes', []);
        if (in_array('school_admin', $roleCodes, true)) {
            return;
        }

        $userId = (int) $request->attributes->get('actor_user_id');
        $ok = ClassSession::query()
            ->where('school_id', $schoolId)
            ->where('teacher_user_id', $userId)
            ->where('class_group_id', (int) $classGroup->id)
            ->where('subject_id', (int) $subject->id)
            ->exists();

        if (! $ok) {
            abort(403, 'You are not assigned to teach this class and subject.');
        }
    }
}
