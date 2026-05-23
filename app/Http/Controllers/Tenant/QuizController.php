<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAnswer;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\LmsQuizQuestionChoice;
use App\Models\Subject;
use App\Services\GroqQuizService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class QuizController extends Controller
{
    private function ensureClassSubjectScope(Request $request, ClassGroup $classGroup, Subject $subject): int
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ($schoolId <= 0) {
            abort(403);
        }

        if ((int) $classGroup->school_id !== $schoolId || (int) $subject->school_id !== $schoolId) {
            abort(404);
        }

        return $schoolId;
    }

    private function ensureQuizScope(Request $request, LmsQuiz $quiz): int
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ($schoolId <= 0 || (int) $quiz->school_id !== $schoolId) {
            abort(404);
        }

        return $schoolId;
    }

    private function ensureQuestionScope(Request $request, LmsQuizQuestion $question): LmsQuiz
    {
        $quiz = $question->quiz()->first();
        if (! $quiz instanceof LmsQuiz) {
            abort(404);
        }

        $this->ensureQuizScope($request, $quiz);

        return $quiz;
    }

    private function ensureAttemptScope(Request $request, LmsQuizAttempt $attempt): LmsQuiz
    {
        $quiz = $attempt->quiz()->first();
        if (! $quiz instanceof LmsQuiz) {
            abort(404);
        }

        $this->ensureQuizScope($request, $quiz);

        return $quiz;
    }

    /**
     * Update quiz metadata and schedule (teachers).
     */
    public function update(Request $request, LmsQuiz $quiz)
    {
        $this->ensureQuizScope($request, $quiz);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'lesson_id' => ['nullable', 'integer'],
            'randomize_questions_order' => ['nullable', 'boolean'],
            'show_score_to_students' => ['nullable', 'boolean'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
            'cover_media_url' => ['nullable', 'string', 'max:1024'],
            'cover_image' => ['nullable', 'image', 'max:8192'],
            'clear_cover_image' => ['nullable', 'boolean'],
            'clear_cover_url' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'title' => $validated['title'] ?? $quiz->title,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $quiz->description,
            'time_limit_minutes' => array_key_exists('time_limit_minutes', $validated) ? $validated['time_limit_minutes'] : $quiz->time_limit_minutes,
            'due_date' => array_key_exists('due_date', $validated) ? $validated['due_date'] : $quiz->due_date,
            'lesson_id' => array_key_exists('lesson_id', $validated) ? $validated['lesson_id'] : $quiz->lesson_id,
        ];

        if (Schema::hasColumn('lms_quizzes', 'opens_at')) {
            $updates['opens_at'] = $validated['opens_at'] ?? null;
        }
        if (Schema::hasColumn('lms_quizzes', 'closes_at')) {
            $updates['closes_at'] = $validated['closes_at'] ?? null;
        }

        if (Schema::hasColumn('lms_quizzes', 'randomize_questions_order') && array_key_exists('randomize_questions_order', $validated)) {
            $updates['randomize_questions_order'] = (bool) ($validated['randomize_questions_order'] ?? false);
        }
        if (Schema::hasColumn('lms_quizzes', 'show_score_to_students') && array_key_exists('show_score_to_students', $validated)) {
            $updates['show_score_to_students'] = (bool) ($validated['show_score_to_students'] ?? false);
        }

        if (Schema::hasColumn('lms_quizzes', 'cover_media_url')) {
            $coverUrl = array_key_exists('cover_media_url', $validated) ? ($validated['cover_media_url'] ?? '') : ($quiz->cover_media_url ?? '');
            if (! empty($validated['clear_cover_url'])) {
                $coverUrl = '';
            }
            $updates['cover_media_url'] = $coverUrl !== '' ? $coverUrl : null;

            if (! empty($validated['clear_cover_image']) && $quiz->cover_media_path && Storage::disk('public')->exists((string) $quiz->cover_media_path)) {
                Storage::disk('public')->delete((string) $quiz->cover_media_path);
                $updates['cover_media_path'] = null;
                $updates['cover_media_type'] = null;
            }

            if ($request->hasFile('cover_image')) {
                $disk = Storage::disk('public');
                if ($quiz->cover_media_path && $disk->exists((string) $quiz->cover_media_path)) {
                    $disk->delete((string) $quiz->cover_media_path);
                }
                $dir = 'lms-quizzes/'.(int) $quiz->school_id.'/quiz-'.(int) $quiz->id;
                $path = $disk->putFile($dir, $request->file('cover_image'));
                $updates['cover_media_path'] = $path;
                $updates['cover_media_type'] = 'image';
                $updates['cover_media_url'] = null;
            } elseif (array_key_exists('cover_media_url', $validated) && ($validated['cover_media_url'] ?? '') !== '') {
                if ($quiz->cover_media_path && Storage::disk('public')->exists((string) $quiz->cover_media_path)) {
                    Storage::disk('public')->delete((string) $quiz->cover_media_path);
                }
                $updates['cover_media_path'] = null;
                $updates['cover_media_type'] = 'video_url';
            }
        }

        $quiz->update($updates);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'quiz' => $quiz->fresh()]);
        }

        return redirect()->back()->with('status', 'Quiz updated.');
    }

    /**
     * Store a new quiz.
     */
    public function store(Request $request, ClassGroup $classGroup, Subject $subject)
    {
        $schoolId = $this->ensureClassSubjectScope($request, $classGroup, $subject);
        $userId = (int) $request->attributes->get('actor_user_id');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
            'lesson_id' => ['nullable', 'integer'],
            'randomize_questions_order' => ['nullable', 'boolean'],
            'show_score_to_students' => ['nullable', 'boolean'],
            'cover_media_url' => ['nullable', 'string', 'max:1024'],
            'cover_image' => ['nullable', 'image', 'max:8192'],
        ]);

        $closesAt = $validated['closes_at'] ?? null;
        if ($closesAt === null && ! empty($validated['due_date'])) {
            $closesAt = $validated['due_date'];
        }

        $quizData = [
            'school_id' => $schoolId,
            'class_group_id' => $classGroup->id,
            'subject_id' => $subject->id,
            'lesson_id' => $validated['lesson_id'] ?? null,
            'created_by_user_id' => $userId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
            'due_date' => $validated['due_date'] ?? $closesAt,
            'is_published' => false,
        ];

        if (Schema::hasColumn('lms_quizzes', 'opens_at')) {
            $quizData['opens_at'] = $validated['opens_at'] ?? null;
        }
        if (Schema::hasColumn('lms_quizzes', 'closes_at')) {
            $quizData['closes_at'] = $closesAt;
        }

        // Keep manual quiz creation working even before migration is run.
        if (Schema::hasColumn('lms_quizzes', 'randomize_questions_order')) {
            $quizData['randomize_questions_order'] = (bool) ($validated['randomize_questions_order'] ?? true);
        }
        if (Schema::hasColumn('lms_quizzes', 'show_score_to_students')) {
            $quizData['show_score_to_students'] = (bool) ($validated['show_score_to_students'] ?? true);
        }

        if (Schema::hasColumn('lms_quizzes', 'cover_media_url')) {
            $quizData['cover_media_url'] = $validated['cover_media_url'] ?? null;
            $quizData['cover_media_type'] = ! empty($validated['cover_media_url']) ? 'video_url' : null;
            $quizData['cover_media_path'] = null;
        }

        $quiz = LmsQuiz::create($quizData);

        if ($request->hasFile('cover_image') && Schema::hasColumn('lms_quizzes', 'cover_media_path')) {
            $dir = 'lms-quizzes/'.$schoolId.'/quiz-'.$quiz->id;
            $path = Storage::disk('public')->putFile($dir, $request->file('cover_image'));
            $quiz->update([
                'cover_media_path' => $path,
                'cover_media_type' => 'image',
                'cover_media_url' => null,
            ]);
        }

        $redirectUrl = url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id)
            .'?open_add_question_quiz='.$quiz->id;

        return redirect($redirectUrl)->with('status', 'Quiz created successfully. Now add some questions.');
    }

    /**
     * Add a question to a quiz.
     */
    public function addQuestion(Request $request, LmsQuiz $quiz)
    {
        $schoolId = $this->ensureQuizScope($request, $quiz);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:multiple_choice,essay,true_false,fill_blank,matching,file_response'],
            'question_text' => ['required', 'string'],
            'points' => ['required', 'integer', 'min:1'],
            'choices' => ['required_if:type,multiple_choice', 'array'],
            'choices.*.text' => ['required_if:type,multiple_choice', 'string'],
            'choices.*.is_correct' => ['nullable'],
            'correct_choice_index' => ['required_if:type,multiple_choice', 'integer'],
            'correct_is_true' => ['nullable', 'required_if:type,true_false'],
            'blank_answers_text' => ['nullable', 'string'],
            'matching_left_text' => ['nullable', 'string'],
            'matching_right_text' => ['nullable', 'string'],
            'teacher_attachment' => ['nullable', 'file', 'max:'.(int) config('uploads.document_upload_max_kb'), 'mimes:pdf,doc,docx'],
            'question_media' => ['nullable', 'file', 'max:12288', 'mimes:jpg,jpeg,png,gif,webp'],
            'question_media_url' => ['nullable', 'string', 'max:1024'],
            'media_video_file' => ['nullable', 'file', 'max:51200', 'mimetypes:video/mp4,video/webm,video/quicktime'],
        ]);

        $type = $validated['type'];

        $blankAnswers = $type === 'fill_blank'
            ? $this->linesFromTextarea($validated['blank_answers_text'] ?? '')
            : [];

        if ($type === 'fill_blank') {
            $blankCount = substr_count($validated['question_text'], '___');
            if ($blankCount < 1) {
                return $this->questionValidationError($request, 'Fill-in-the-blank questions must contain at least one ___ placeholder.');
            }
            if (count($blankAnswers) !== $blankCount) {
                return $this->questionValidationError($request, 'Provide exactly '.$blankCount.' correct answer(s) for the blanks.');
            }
        }

        if ($type === 'matching') {
            $leftLines = $this->linesFromTextarea($validated['matching_left_text'] ?? '');
            $rightLines = $this->linesFromTextarea($validated['matching_right_text'] ?? '');
            if (count($leftLines) < 2 || count($leftLines) !== count($rightLines)) {
                return $this->questionValidationError($request, 'Matching requires at least two pairs with the same number of lines on left and right.');
            }
        }

        $question = DB::transaction(function () use ($quiz, $validated, $schoolId, $type, $blankAnswers, $request) {

            $settings = null;
            $mediaType = null;
            $mediaPath = null;
            $mediaUrl = null;

            if ($type === 'fill_blank') {
                $settings = [
                    'blanks' => array_map(function (string $ans): array {
                        return [
                            'answers' => [trim($ans)],
                            'case_insensitive' => true,
                        ];
                    }, $blankAnswers),
                ];
            }

            if ($type === 'matching') {
                $left = $this->linesFromTextarea($validated['matching_left_text'] ?? '');
                $right = $this->linesFromTextarea($validated['matching_right_text'] ?? '');
                $n = count($left);
                $settings = [
                    'matching' => [
                        'left' => $left,
                        'right' => $right,
                        'correct_map' => range(0, $n - 1),
                    ],
                ];
            }

            $disk = Storage::disk('public');
            $dirBase = 'lms-quizzes/'.$schoolId.'/quiz-'.$quiz->id;

            $createdQuestion = $quiz->questions()->create([
                'type' => $type,
                'question_text' => $validated['question_text'],
                'settings' => $settings,
                'teacher_attachment_path' => null,
                'media_type' => null,
                'media_path' => null,
                'media_url' => null,
                'points' => $validated['points'],
                'position' => $quiz->questions()->count(),
            ]);

            if ($request->hasFile('question_media')) {
                $mediaPath = $disk->putFile($dirBase.'/questions/'.$createdQuestion->id, $request->file('question_media'));
                $mediaType = 'image';
            } elseif ($request->hasFile('media_video_file')) {
                $mediaPath = $disk->putFile($dirBase.'/questions/'.$createdQuestion->id, $request->file('media_video_file'));
                $mediaType = 'video_file';
            } elseif (! empty($validated['question_media_url'])) {
                $mediaUrl = trim((string) $validated['question_media_url']);
                $mediaType = 'video_url';
            }

            $teacherPath = null;
            if ($type === 'file_response' && $request->hasFile('teacher_attachment')) {
                $teacherPath = $disk->putFile($dirBase.'/templates/'.$createdQuestion->id, $request->file('teacher_attachment'));
            }

            $createdQuestion->update([
                'media_type' => $mediaType,
                'media_path' => $mediaPath,
                'media_url' => $mediaUrl,
                'teacher_attachment_path' => $teacherPath,
            ]);

            if ($type === 'multiple_choice' && ! empty($validated['choices'])) {
                foreach ($validated['choices'] as $index => $choiceData) {
                    $createdQuestion->choices()->create([
                        'choice_text' => $choiceData['text'],
                        'is_correct' => (isset($validated['correct_choice_index']) && (int) $validated['correct_choice_index'] === $index),
                    ]);
                }
            }

            if ($type === 'true_false') {
                $truthy = filter_var($validated['correct_is_true'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $createdQuestion->choices()->create([
                    'choice_text' => 'True',
                    'is_correct' => $truthy,
                ]);
                $createdQuestion->choices()->create([
                    'choice_text' => 'False',
                    'is_correct' => ! $truthy,
                ]);
            }

            return $createdQuestion->load('choices');
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Question added to quiz.',
                'question' => $question,
            ]);
        }

        return redirect()->back()->with('status', 'Question added to quiz.');
    }

    /**
     * JSON payload for editing a question in the LMS quiz modal.
     */
    public function questionEditData(Request $request, LmsQuizQuestion $question)
    {
        $this->ensureQuestionScope($request, $question);
        $question->load('choices');

        $choices = $question->choices->map(fn ($c) => [
            'choice_text' => $c->choice_text,
            'is_correct' => (bool) $c->is_correct,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'question' => [
                'id' => $question->id,
                'quiz_id' => $question->quiz_id,
                'type' => $question->type,
                'question_text' => $question->question_text,
                'points' => (int) $question->points,
                'settings' => $question->settings ?? [],
                'choices' => $choices,
                'media_type' => $question->media_type,
                'media_url' => $question->media_url,
                'has_media_file' => (bool) $question->media_path,
                'has_teacher_attachment' => (bool) $question->teacher_attachment_path,
            ],
        ]);
    }

    /**
     * Update an existing quiz question (same fields as add question).
     */
    public function updateQuestion(Request $request, LmsQuizQuestion $question)
    {
        $quiz = $this->ensureQuestionScope($request, $question);
        $schoolId = (int) $quiz->school_id;

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:multiple_choice,essay,true_false,fill_blank,matching,file_response'],
            'question_text' => ['required', 'string'],
            'points' => ['required', 'integer', 'min:1'],
            'choices' => ['required_if:type,multiple_choice', 'array'],
            'choices.*.text' => ['required_if:type,multiple_choice', 'string'],
            'choices.*.is_correct' => ['nullable'],
            'correct_choice_index' => ['required_if:type,multiple_choice', 'integer'],
            'correct_is_true' => ['nullable', 'required_if:type,true_false'],
            'blank_answers_text' => ['nullable', 'string'],
            'matching_left_text' => ['nullable', 'string'],
            'matching_right_text' => ['nullable', 'string'],
            'teacher_attachment' => ['nullable', 'file', 'max:'.(int) config('uploads.document_upload_max_kb'), 'mimes:pdf,doc,docx'],
            'question_media' => ['nullable', 'file', 'max:12288', 'mimes:jpg,jpeg,png,gif,webp'],
            'question_media_url' => ['nullable', 'string', 'max:1024'],
            'media_video_file' => ['nullable', 'file', 'max:51200', 'mimetypes:video/mp4,video/webm,video/quicktime'],
            'remove_question_media' => ['nullable'],
            'remove_teacher_attachment' => ['nullable'],
        ]);

        $type = $validated['type'];

        $blankAnswers = $type === 'fill_blank'
            ? $this->linesFromTextarea($validated['blank_answers_text'] ?? '')
            : [];

        if ($type === 'fill_blank') {
            $blankCount = substr_count($validated['question_text'], '___');
            if ($blankCount < 1) {
                return $this->questionValidationError($request, 'Fill-in-the-blank questions must contain at least one ___ placeholder.');
            }
            if (count($blankAnswers) !== $blankCount) {
                return $this->questionValidationError($request, 'Provide exactly '.$blankCount.' correct answer(s) for the blanks.');
            }
        }

        if ($type === 'matching') {
            $leftLines = $this->linesFromTextarea($validated['matching_left_text'] ?? '');
            $rightLines = $this->linesFromTextarea($validated['matching_right_text'] ?? '');
            if (count($leftLines) < 2 || count($leftLines) !== count($rightLines)) {
                return $this->questionValidationError($request, 'Matching requires at least two pairs with the same number of lines on left and right.');
            }
        }

        $updatedQuestion = DB::transaction(function () use ($quiz, $question, $validated, $schoolId, $blankAnswers, $request, $type) {

            $settings = null;

            if ($type === 'fill_blank') {
                $settings = [
                    'blanks' => array_map(function (string $ans): array {
                        return [
                            'answers' => [trim($ans)],
                            'case_insensitive' => true,
                        ];
                    }, $blankAnswers),
                ];
            }

            if ($type === 'matching') {
                $left = $this->linesFromTextarea($validated['matching_left_text'] ?? '');
                $right = $this->linesFromTextarea($validated['matching_right_text'] ?? '');
                $n = count($left);
                $settings = [
                    'matching' => [
                        'left' => $left,
                        'right' => $right,
                        'correct_map' => range(0, $n - 1),
                    ],
                ];
            }

            $disk = Storage::disk('public');
            $dirBase = 'lms-quizzes/'.$schoolId.'/quiz-'.$quiz->id;
            $qid = $question->id;

            $mediaType = $question->media_type;
            $mediaPath = $question->media_path;
            $mediaUrl = $question->media_url;

            if ($request->boolean('remove_question_media')) {
                if ($question->media_path && $disk->exists((string) $question->media_path)) {
                    $disk->delete((string) $question->media_path);
                }
                $mediaType = null;
                $mediaPath = null;
                $mediaUrl = null;
            }

            if ($request->hasFile('question_media')) {
                if ($question->media_path && $disk->exists((string) $question->media_path)) {
                    $disk->delete((string) $question->media_path);
                }
                $mediaPath = $disk->putFile($dirBase.'/questions/'.$qid, $request->file('question_media'));
                $mediaType = 'image';
                $mediaUrl = null;
            } elseif ($request->hasFile('media_video_file')) {
                if ($question->media_path && $disk->exists((string) $question->media_path)) {
                    $disk->delete((string) $question->media_path);
                }
                $mediaPath = $disk->putFile($dirBase.'/questions/'.$qid, $request->file('media_video_file'));
                $mediaType = 'video_file';
                $mediaUrl = null;
            } elseif (! empty($validated['question_media_url'])) {
                if ($question->media_path && $disk->exists((string) $question->media_path)) {
                    $disk->delete((string) $question->media_path);
                }
                $mediaUrl = trim((string) $validated['question_media_url']);
                $mediaType = 'video_url';
                $mediaPath = null;
            }

            $teacherPath = $question->teacher_attachment_path;
            if ($request->boolean('remove_teacher_attachment')) {
                if ($teacherPath && $disk->exists((string) $teacherPath)) {
                    $disk->delete((string) $teacherPath);
                }
                $teacherPath = null;
            }

            if ($type === 'file_response' && $request->hasFile('teacher_attachment')) {
                if ($teacherPath && $disk->exists((string) $teacherPath)) {
                    $disk->delete((string) $teacherPath);
                }
                $teacherPath = $disk->putFile($dirBase.'/templates/'.$qid, $request->file('teacher_attachment'));
            }

            if ($type !== 'file_response' && $teacherPath) {
                if ($disk->exists((string) $teacherPath)) {
                    $disk->delete((string) $teacherPath);
                }
                $teacherPath = null;
            }

            $question->update([
                'type' => $type,
                'question_text' => $validated['question_text'],
                'settings' => $settings,
                'points' => $validated['points'],
                'media_type' => $mediaType,
                'media_path' => $mediaPath,
                'media_url' => $mediaUrl,
                'teacher_attachment_path' => $teacherPath,
            ]);

            $question->choices()->delete();

            if ($type === 'multiple_choice' && ! empty($validated['choices'])) {
                foreach ($validated['choices'] as $index => $choiceData) {
                    $question->choices()->create([
                        'choice_text' => $choiceData['text'],
                        'is_correct' => (isset($validated['correct_choice_index']) && (int) $validated['correct_choice_index'] === $index),
                    ]);
                }
            }

            if ($type === 'true_false') {
                $truthy = filter_var($validated['correct_is_true'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $question->choices()->create([
                    'choice_text' => 'True',
                    'is_correct' => $truthy,
                ]);
                $question->choices()->create([
                    'choice_text' => 'False',
                    'is_correct' => ! $truthy,
                ]);
            }

            return $question->fresh()->load('choices');
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Question updated.',
                'question' => $updatedQuestion,
            ]);
        }

        return redirect()->back()->with('status', 'Question updated.');
    }

    private function questionValidationError(Request $request, string $message)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'error' => $message], 422);
        }

        return redirect()->back()->withErrors(['question' => $message]);
    }

    /**
     * Delete a single question from a quiz.
     */
    public function deleteQuestion(Request $request, LmsQuizQuestion $question)
    {
        $quiz = $this->ensureQuestionScope($request, $question);

        try {
            $disk = Storage::disk('public');
            if ($question->teacher_attachment_path && $disk->exists((string) $question->teacher_attachment_path)) {
                $disk->delete((string) $question->teacher_attachment_path);
            }
            if ($question->media_path && $disk->exists((string) $question->media_path)) {
                $disk->delete((string) $question->media_path);
            }

            $question->choices()->delete();
            $question->delete();
            $quiz->questions()->orderBy('id')->get()->values()->each(function (LmsQuizQuestion $item, int $index): void {
                if ((int) $item->position !== $index) {
                    $item->update(['position' => $index]);
                }
            });

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Question deleted.']);
            }

            return redirect()->back()->with('status', 'Question deleted.');
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            }

            return redirect()->back()->withErrors(['question' => 'Failed to delete question.']);
        }
    }

    /**
     * Publish a quiz.
     */
    public function publish(LmsQuiz $quiz)
    {
        $this->ensureQuizScope(request(), $quiz);

        if ($quiz->questions()->count() === 0) {
            return redirect()->back()->withErrors(['quiz' => 'Cannot publish a quiz with no questions.']);
        }

        $quiz->update(['is_published' => true]);

        return redirect()->back()->with('status', 'Quiz published and visible to students.');
    }

    /**
     * Delete a quiz.
     */
    public function destroy(Request $request, LmsQuiz $quiz)
    {
        $schoolId = (int) $request->attributes->get('active_school_id');
        if ((int) $quiz->school_id !== $schoolId) {
            abort(404);
        }

        $quiz->delete();

        return redirect()->back()->with('status', 'Quiz deleted successfully.');
    }

    /**
     * View quiz results (for teachers).
     */
    public function results(LmsQuiz $quiz)
    {
        $this->ensureQuizScope(request(), $quiz);

        $attempts = $quiz->attempts()
            ->with(['student', 'answers.question.choices'])
            ->orderByDesc('submitted_at')
            ->get();

        return view('tenant.lms.quiz-results', compact('quiz', 'attempts'));
    }

    /**
     * View gradebook for a class and subject.
     */
    public function gradebook(Request $request, ClassGroup $classGroup, Subject $subject)
    {
        $schoolId = $this->ensureClassSubjectScope($request, $classGroup, $subject);

        // Fetch all quizzes for this course
        $quizzes = LmsQuiz::where('school_id', $schoolId)
            ->where('class_group_id', $classGroup->id)
            ->where('subject_id', $subject->id)
            ->where('is_published', true)
            ->orderBy('id')
            ->get();

        // Fetch all enrolled students
        // We look for enrollments where the section identifier matches this ClassGroup
        $enrollments = \App\Models\Enrollment::with('student')
            ->where('school_id', $schoolId)
            ->whereHas('offering', function ($q) use ($subject) {
                $q->where('subject_id', $subject->id);
            })
            ->whereHas('section', function ($q) use ($classGroup) {
                $q->where('identifier', 'CG-'.$classGroup->id);
            })
            ->get();

        $students = $enrollments->map(fn ($e) => $e->student)->filter()->unique('id')->sortBy('full_name');

        // Fetch all attempts for these quizzes and students
        $attempts = LmsQuizAttempt::whereIn('quiz_id', $quizzes->pluck('id'))
            ->whereIn('student_user_id', $students->pluck('id'))
            ->get()
            ->groupBy(fn ($a) => $a->student_user_id.'_'.$a->quiz_id);

        return view('tenant.lms.gradebook', compact('classGroup', 'subject', 'quizzes', 'students', 'attempts'));
    }

    /**
     * Grade an essay (for teachers).
     */
    public function gradeEssay(Request $request, LmsQuizAttempt $attempt)
    {
        $this->ensureAttemptScope($request, $attempt);
        $userId = (int) $request->attributes->get('actor_user_id');

        $validated = $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.answer_id' => ['required', 'integer'],
            'grades.*.points' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($attempt, $validated, $userId) {
            foreach ($validated['grades'] as $grade) {
                $answer = $attempt->answers()->where('id', $grade['answer_id'])->first();
                if ($answer) {
                    $answer->update(['points_awarded' => $grade['points']]);
                }
            }

            // Recalculate total score (treat null as 0 for ungraded rows)
            $totalScore = $attempt->answers()->get()->sum(fn (LmsQuizAnswer $a): float => (float) ($a->points_awarded ?? 0));

            $attempt->update([
                'score' => $totalScore,
                'status' => 'graded',
                'graded_by_user_id' => $userId,
                'graded_at' => now(),
                'teacher_feedback' => $validated['feedback'],
            ]);
        });

        return redirect()->back()->with('status', 'Quiz attempt graded.');
    }

    /**
     * Show quiz for student to attempt.
     */
    public function show(Request $request, LmsQuiz $quiz)
    {
        $this->ensureQuizScope($request, $quiz);

        if (! $quiz->is_published) {
            abort(404);
        }

        $userId = (int) $request->attributes->get('actor_user_id');
        $attempt = $quiz->attempts()->where('student_user_id', $userId)->first();

        if ($attempt && $attempt->status !== 'in_progress') {
            return view('tenant.lms.quiz-result-summary', compact('quiz', 'attempt'));
        }

        if (! $attempt && ! $quiz->isAccessibleByStudentNow()) {
            return view('tenant.lms.quiz-unavailable', ['quiz' => $quiz]);
        }

        $randomize = Schema::hasColumn('lms_quizzes', 'randomize_questions_order')
            ? (bool) $quiz->randomize_questions_order
            : false;

        if ($randomize) {
            $questions = $quiz->questions()->with('choices')->inRandomOrder()->get();
            $questions->each(function ($question) {
                if ($question->relationLoaded('choices')) {
                    $question->setRelation('choices', $question->choices->shuffle()->values());
                }
            });
        } else {
            $questions = $quiz->questions()->with('choices')->orderBy('position')->get();
        }

        $matchingShuffle = [];
        foreach ($questions as $q) {
            if ($q->type === 'matching') {
                $m = $q->settings['matching'] ?? null;
                if ($m && ! empty($m['right'])) {
                    $order = range(0, count($m['right']) - 1);
                    shuffle($order);
                    $matchingShuffle[$q->id] = $order;
                }
            }
        }

        return view('tenant.lms.quiz-attempt', compact('quiz', 'questions', 'attempt', 'matchingShuffle'));
    }

    /**
     * Start a quiz attempt.
     */
    public function start(Request $request, LmsQuiz $quiz)
    {
        $this->ensureQuizScope($request, $quiz);
        $userId = (int) $request->attributes->get('actor_user_id');

        if (! $quiz->isAccessibleByStudentNow()) {
            return redirect()->back()->with('error', 'This quiz is not available right now.');
        }

        // Check if already has an attempt
        $existing = $quiz->attempts()->where('student_user_id', $userId)->first();
        if ($existing) {
            return redirect()->back()->with('error', 'You have already started or submitted this quiz.');
        }

        $totalPoints = $quiz->questions()->sum('points');

        LmsQuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_user_id' => $userId,
            'max_score' => $totalPoints,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return redirect()->back();
    }

    /**
     * Download teacher template for a file-response question (students).
     */
    public function downloadQuestionTemplate(Request $request, LmsQuizQuestion $question)
    {
        $this->ensureQuestionScope($request, $question);
        if ($question->type !== 'file_response' || ! $question->teacher_attachment_path) {
            abort(404);
        }

        if (! Storage::disk('public')->exists((string) $question->teacher_attachment_path)) {
            abort(404);
        }

        return Storage::disk('public')->download((string) $question->teacher_attachment_path);
    }

    /**
     * Download a student's uploaded answer (teachers).
     */
    public function downloadStudentAnswerAttachment(Request $request, LmsQuizAnswer $answer)
    {
        $attempt = $answer->attempt()->first();
        if (! $attempt instanceof LmsQuizAttempt) {
            abort(404);
        }
        $this->ensureAttemptScope($request, $attempt);

        if (! $answer->student_attachment_path) {
            abort(404);
        }

        if (! Storage::disk('public')->exists((string) $answer->student_attachment_path)) {
            abort(404);
        }

        return Storage::disk('public')->download((string) $answer->student_attachment_path);
    }

    /**
     * View a student's uploaded answer inline when browser supports it (teachers).
     */
    public function viewStudentAnswerAttachment(Request $request, LmsQuizAnswer $answer)
    {
        $attempt = $answer->attempt()->first();
        if (! $attempt instanceof LmsQuizAttempt) {
            abort(404);
        }
        $this->ensureAttemptScope($request, $attempt);

        if (! $answer->student_attachment_path) {
            abort(404);
        }

        $disk = Storage::disk('public');
        $relPath = (string) $answer->student_attachment_path;
        if (! $disk->exists($relPath)) {
            abort(404);
        }

        $absPath = $disk->path($relPath);
        $mime = $disk->mimeType($relPath) ?: 'application/octet-stream';

        return response()->file($absPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.basename($absPath).'"',
        ]);
    }

    /**
     * Submit quiz attempt.
     */
    public function submit(Request $request, LmsQuiz $quiz)
    {
        $this->ensureQuizScope($request, $quiz);
        $userId = (int) $request->attributes->get('actor_user_id');

        $questions = $quiz->questions()->with('choices')->orderBy('position')->get();

        $fileRules = [];
        foreach ($questions as $q) {
            if ($q->type === 'file_response') {
                $fileRules['answer_files.'.$q->id] = ['nullable', 'file', 'max:'.(int) config('uploads.document_upload_max_kb'), 'mimes:pdf,doc,docx,jpg,jpeg,png'];
            }
        }

        $validated = $request->validate(array_merge([
            'answers' => ['nullable', 'array'],
        ], $fileRules));

        return DB::transaction(function () use ($quiz, $validated, $userId, $questions, $request) {
            $attempt = $quiz->attempts()
                ->where('student_user_id', $userId)
                ->where('status', 'in_progress')
                ->first();

            if (! $attempt) {
                return redirect()->back()->with('error', 'No active quiz attempt found.');
            }

            $score = 0.0;
            $needsManual = false;

            foreach ($questions as $question) {
                $studentAnswer = $validated['answers'][$question->id] ?? null;

                $answerData = [
                    'attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                ];

                $type = $question->type;

                if ($type === 'multiple_choice' || $type === 'true_false') {
                    $choiceId = is_numeric($studentAnswer) ? (int) $studentAnswer : null;
                    $choice = null;
                    if (! is_null($choiceId) && $choiceId > 0) {
                        $choice = LmsQuizQuestionChoice::where('id', $choiceId)
                            ->where('question_id', $question->id)
                            ->first();
                    }
                    if ($choice) {
                        $answerData['choice_id'] = $choiceId;
                        if ($choice->is_correct) {
                            $score += $question->points;
                            $answerData['points_awarded'] = $question->points;
                        } else {
                            $answerData['points_awarded'] = 0;
                        }
                    } else {
                        $answerData['choice_id'] = null;
                        $answerData['points_awarded'] = 0;
                    }
                } elseif ($type === 'fill_blank') {
                    $blanksIn = is_array($studentAnswer) && isset($studentAnswer['blanks'])
                        ? $studentAnswer['blanks']
                        : (is_array($studentAnswer) ? $studentAnswer : []);
                    $pointsAwarded = $this->scoreFillBlankQuestion($question, $blanksIn);
                    $score += $pointsAwarded;
                    $answerData['response_payload'] = ['blanks' => array_values($blanksIn)];
                    $answerData['points_awarded'] = $pointsAwarded;
                } elseif ($type === 'matching') {
                    $mapIn = [];
                    if (is_array($studentAnswer) && isset($studentAnswer['matching'])) {
                        $mapIn = $studentAnswer['matching'];
                    } elseif (is_array($studentAnswer)) {
                        $mapIn = $studentAnswer;
                    }
                    $pointsAwarded = $this->scoreMatchingQuestion($question, $mapIn);
                    $score += $pointsAwarded;
                    $answerData['response_payload'] = ['matching' => array_values(array_map('intval', $mapIn))];
                    $answerData['points_awarded'] = $pointsAwarded;
                } elseif ($type === 'file_response') {
                    $needsManual = true;
                    $answerData['points_awarded'] = null;
                    $file = $request->file('answer_files.'.$question->id);
                    if ($file) {
                        $schoolId = (int) $quiz->school_id;
                        $dir = 'lms-quizzes/'.$schoolId.'/quiz-'.$quiz->id.'/submissions/'.$attempt->id;
                        $path = Storage::disk('public')->putFile($dir, $file);
                        $answerData['student_attachment_path'] = $path;
                        $answerData['essay_answer'] = $file->getClientOriginalName();
                    } else {
                        $answerData['essay_answer'] = '';
                    }
                } else {
                    // essay
                    $answerData['essay_answer'] = is_string($studentAnswer) ? $studentAnswer : '';
                    $needsManual = true;
                }

                LmsQuizAnswer::create($answerData);
            }

            $attempt->update([
                'score' => round($score, 2),
                'status' => $needsManual ? 'submitted' : 'graded',
                'submitted_at' => now(),
            ]);

            return redirect()->back()->with('status', 'Quiz submitted successfully.');
        });
    }

    /**
     * @param  array<int, mixed>  $blanksIn
     */
    private function scoreFillBlankQuestion(LmsQuizQuestion $question, array $blanksIn): float
    {
        $settings = $question->settings ?? [];
        $defs = $settings['blanks'] ?? [];
        $n = count($defs);
        if ($n === 0) {
            return 0.0;
        }

        $correctPairs = 0;
        for ($i = 0; $i < $n; $i++) {
            $given = isset($blanksIn[$i]) ? trim((string) $blanksIn[$i]) : '';
            $acceptable = $defs[$i]['answers'] ?? [];
            $caseInsensitive = (bool) ($defs[$i]['case_insensitive'] ?? true);
            $matched = false;
            foreach ((array) $acceptable as $acc) {
                $a = trim((string) $acc);
                if ($caseInsensitive) {
                    if (strcasecmp($given, $a) === 0) {
                        $matched = true;
                        break;
                    }
                } elseif ($given === $a) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                $correctPairs++;
            }
        }

        if ($correctPairs === 0) {
            return 0.0;
        }

        return round($question->points * ($correctPairs / $n), 2);
    }

    /**
     * @param  array<int|string, mixed>  $mapIn  Selected right-column index per left row (same order as left).
     */
    private function scoreMatchingQuestion(LmsQuizQuestion $question, array $mapIn): float
    {
        $m = $question->settings['matching'] ?? null;
        if (! $m || empty($m['correct_map'])) {
            return 0.0;
        }

        $correctMap = $m['correct_map'];
        $n = count($correctMap);
        if ($n === 0) {
            return 0.0;
        }

        $correctPairs = 0;
        for ($i = 0; $i < $n; $i++) {
            $selected = isset($mapIn[$i]) ? (int) $mapIn[$i] : -1;
            $expected = (int) ($correctMap[$i] ?? -1);
            if ($selected === $expected) {
                $correctPairs++;
            }
        }

        if ($correctPairs === 0) {
            return 0.0;
        }

        return round($question->points * ($correctPairs / $n), 2);
    }

    /**
     * @return array<int, string>
     */
    private function linesFromTextarea(?string $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $t = trim((string) $line);
            if ($t !== '') {
                $out[] = $t;
            }
        }

        return array_values($out);
    }

    /**
     * AI-generate quiz questions from a topic/prompt.
     */
    public function aiGenerate(Request $request, ClassGroup $classGroup, Subject $subject)
    {
        $this->ensureClassSubjectScope($request, $classGroup, $subject);

        try {
            $groq = new GroqQuizService;

            if (! $groq->isConfigured()) {
                return response()->json([
                    'success' => false,
                    'error' => 'AI quiz generation is not configured. Add GROQ_API_KEY to your .env file.',
                ], 422);
            }

            $validated = $request->validate([
                'topic' => ['required', 'string', 'max:500'],
                'question_count' => ['nullable', 'integer', 'min:1', 'max:50'],
                'difficulty' => ['nullable', 'string', 'in:easy,medium,hard'],
                'question_types' => ['nullable', 'array'],
                'question_types.*' => ['string', 'in:multiple_choice,essay'],
                'additional_instructions' => ['nullable', 'string', 'max:1000'],
                'subject_context' => ['nullable', 'string', 'max:300'],
                'grade_level' => ['nullable', 'string', 'max:100'],
            ]);

            $result = $groq->generateQuiz($validated);

            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload a document and extract its text for AI quiz generation.
     */
    public function aiUploadDocument(Request $request, ClassGroup $classGroup, Subject $subject)
    {
        $this->ensureClassSubjectScope($request, $classGroup, $subject);

        try {
            $request->validate([
                'document' => ['required', 'file', 'max:'.(int) config('uploads.document_upload_max_kb'), 'mimes:pdf,doc,docx,txt'],
            ]);

            $groq = new GroqQuizService;
            $result = $groq->extractTextFromFile($request->file('document'));

            if (! $result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'],
                ], 422);
            }

            return response()->json([
                'success' => true,
                'document_content' => $result['text'],
                'type' => $result['type'] ?? 'unknown',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AI-generate quiz questions from uploaded document content.
     */
    public function aiGenerateFromDocument(Request $request, ClassGroup $classGroup, Subject $subject)
    {
        $this->ensureClassSubjectScope($request, $classGroup, $subject);

        try {
            $groq = new GroqQuizService;

            if (! $groq->isConfigured()) {
                return response()->json([
                    'success' => false,
                    'error' => 'AI quiz generation is not configured. Add GROQ_API_KEY to your .env file.',
                ], 422);
            }

            $validated = $request->validate([
                'document_content' => ['required', 'string'],
                'mode' => ['nullable', 'string', 'in:context,extract_questions'],
                'question_count' => ['nullable', 'integer', 'min:1', 'max:50'],
                'difficulty' => ['nullable', 'string', 'in:easy,medium,hard'],
                'question_types' => ['nullable', 'array'],
                'question_types.*' => ['string', 'in:multiple_choice,essay'],
                'additional_instructions' => ['nullable', 'string', 'max:1000'],
                'subject_context' => ['nullable', 'string', 'max:300'],
            ]);

            $result = $groq->generateQuizFromDocument($validated);

            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save AI-generated questions as a new quiz.
     */
    public function aiSave(Request $request, ClassGroup $classGroup, Subject $subject)
    {
        try {
            $schoolId = $this->ensureClassSubjectScope($request, $classGroup, $subject);
            $userId = (int) $request->attributes->get('actor_user_id');

            $validated = $request->validate([
                'title' => ['required', 'string', 'max:200'],
                'description' => ['nullable', 'string'],
                'time_limit_minutes' => ['nullable', 'integer', 'min:0'],
                'due_date' => ['nullable', 'date'],
                'opens_at' => ['nullable', 'date'],
                'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
                'lesson_id' => ['nullable', 'integer'],
                'randomize_questions_order' => ['nullable'],
                'show_score_to_students' => ['nullable', 'boolean'],
                'questions' => ['required', 'array', 'min:1'],
                'questions.*.type' => ['required', 'string', 'in:multiple_choice,essay'],
                'questions.*.question_text' => ['required', 'string'],
                'questions.*.points' => ['required', 'integer', 'min:1'],
                'questions.*.choices' => ['required_if:questions.*.type,multiple_choice', 'array'],
            ]);

            $closesAt = $validated['closes_at'] ?? null;
            if ($closesAt === null && ! empty($validated['due_date'])) {
                $closesAt = $validated['due_date'];
            }

            $quiz = DB::transaction(function () use ($validated, $schoolId, $userId, $classGroup, $subject, $closesAt) {
                $quizData = [
                    'school_id' => $schoolId,
                    'class_group_id' => $classGroup->id,
                    'subject_id' => $subject->id,
                    'lesson_id' => $validated['lesson_id'] ?? null,
                    'created_by_user_id' => $userId,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
                    'due_date' => $validated['due_date'] ?? $closesAt,
                    'is_published' => false,
                ];

                if (Schema::hasColumn('lms_quizzes', 'opens_at')) {
                    $quizData['opens_at'] = $validated['opens_at'] ?? null;
                }
                if (Schema::hasColumn('lms_quizzes', 'closes_at')) {
                    $quizData['closes_at'] = $closesAt;
                }

                if (Schema::hasColumn('lms_quizzes', 'randomize_questions_order')) {
                    $quizData['randomize_questions_order'] = (bool) ($validated['randomize_questions_order'] ?? true);
                }
                if (Schema::hasColumn('lms_quizzes', 'show_score_to_students')) {
                    $quizData['show_score_to_students'] = (bool) ($validated['show_score_to_students'] ?? true);
                }

                $quiz = LmsQuiz::create($quizData);

                foreach ($validated['questions'] as $index => $qData) {
                    $question = $quiz->questions()->create([
                        'type' => $qData['type'],
                        'question_text' => $qData['question_text'],
                        'points' => $qData['points'],
                        'position' => $index,
                    ]);

                    if ($qData['type'] === 'multiple_choice' && ! empty($qData['choices'])) {
                        foreach ($qData['choices'] as $choice) {
                            $question->choices()->create([
                                'choice_text' => $choice['text'] ?? '',
                                'is_correct' => (bool) ($choice['is_correct'] ?? false),
                            ]);
                        }
                    }
                }

                return $quiz;
            });

            $redirectUrl = url('/tenant/lms/classes/'.$classGroup->id.'/'.$subject->id)
                .'?open_add_question_quiz='.$quiz->id;

            return response()->json([
                'success' => true,
                'message' => 'AI quiz created successfully with '.count($validated['questions']).' questions.',
                'redirect_url' => $redirectUrl,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Groq AI helper: refine the current add-question draft (wording, distractors, matching pairs, etc.).
     */
    public function aiAssistQuestion(Request $request, LmsQuiz $quiz)
    {
        $this->ensureQuizScope($request, $quiz);

        try {
            $groq = new GroqQuizService;

            if (! $groq->isConfigured()) {
                return response()->json([
                    'success' => false,
                    'error' => 'AI assistant is not configured. Add GROQ_API_KEY to your .env file.',
                ], 422);
            }

            $validated = $request->validate([
                'action' => ['required', 'string', 'in:improve,distractors,matching,fill_blank,custom'],
                'question_type' => ['required', 'string', 'in:multiple_choice,essay,true_false,fill_blank,matching,file_response'],
                'question_text' => ['nullable', 'string', 'max:16000'],
                'user_note' => ['nullable', 'string', 'max:2000'],
                'choices' => ['nullable', 'array'],
                'choices.*.text' => ['nullable', 'string', 'max:4000'],
                'choices.*.is_correct' => ['nullable'],
                'correct_choice_index' => ['nullable', 'integer', 'min:0', 'max:15'],
                'correct_is_true' => ['nullable'],
                'blank_answers_text' => ['nullable', 'string', 'max:8000'],
                'matching_left' => ['nullable', 'array'],
                'matching_left.*' => ['nullable', 'string', 'max:2000'],
                'matching_right' => ['nullable', 'array'],
                'matching_right.*' => ['nullable', 'string', 'max:2000'],
            ]);

            $subjectLabel = Subject::query()
                ->where('school_id', (int) $quiz->school_id)
                ->where('id', (int) $quiz->subject_id)
                ->value('title');

            $result = $groq->assistManageQuestion(array_merge($validated, [
                'quiz_title' => $quiz->title,
                'subject_context' => $subjectLabel,
            ]));

            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
