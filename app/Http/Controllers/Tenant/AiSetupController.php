<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\Department;
use App\Models\Program;
use App\Models\ProgramCurriculumItem;
use App\Models\ProgramProspectus;
use App\Models\ProgramProspectusItem;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\GroqAcademicSetupService;
use App\Services\GroqQuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiSetupController extends Controller
{
    private const ALLOWED_COMMIT_SCOPES = ['departments', 'programs', 'subjects', 'curriculum'];

    private const ALLOWED_GENERATE_SCOPES = ['departments', 'programs', 'subjects', 'curriculum', 'auto'];

    private const MAX_AUTO_PHASES = 4;

    private const ALLOWED_DEGREE_LEVELS = ['certificate', 'diploma', 'bachelor', 'master', 'doctorate'];

    private const DOCUMENT_TEXT_MAX = 60000;

    public function __construct(
        private readonly GroqAcademicSetupService $aiService,
        private readonly GroqQuizService $documentExtractor,
    ) {}

    public function wizard(Request $request): RedirectResponse
    {
        $this->authorizeAdminAccess($request);

        return redirect()->to(url('/tenant/admin?tab=structure&ai_setup=1'));
    }

    public function generate(Request $request): JsonResponse
    {
        $this->authorizeAdminAccess($request);

        $payload = $request->validate([
            'scope' => ['required', 'string', 'in:'.implode(',', self::ALLOWED_GENERATE_SCOPES)],
            'school_type' => ['nullable', 'string', 'max:120'],
            'level' => ['nullable', 'string', 'max:120'],
            'focus_areas' => ['nullable', 'string', 'max:500'],
            'desired_count' => ['nullable', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:8000'],
            'document_text' => ['nullable', 'string', 'max:'.self::DOCUMENT_TEXT_MAX],
            'document_name' => ['nullable', 'string', 'max:255'],
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $school = School::findOrFail($schoolId);

        $scope = $payload['scope'];

        $context = [
            'generation_step' => $scope === 'auto' ? '' : $scope,
            'school_name' => (string) $school->name,
            'school_type' => $payload['school_type'] ?? null,
            'level' => $payload['level'] ?? null,
            'focus_areas' => $payload['focus_areas'] ?? null,
            'desired_count' => $payload['desired_count'] ?? null,
            'term_system' => (string) ($school->term_system ?? 'semester'),
            'notes' => $payload['notes'] ?? null,
            'document_text' => $payload['document_text'] ?? null,
            'document_name' => $payload['document_name'] ?? null,
        ];

        if (! $this->aiService->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'AI service is not configured. Please set GROQ_API_KEY in your environment.',
                'items' => [],
                'phases' => [],
            ], 503);
        }

        if ($scope === 'auto') {
            return $this->generateAutoPhases($schoolId, $context);
        }

        $phaseContext = array_merge($context, ['generation_step' => $scope]);

        $result = match ($scope) {
            'departments' => $this->aiService->generateDepartments($phaseContext),
            'programs' => $this->aiService->generatePrograms(
                $phaseContext,
                $this->existingDepartmentsForAi($schoolId)
            ),
            'subjects' => $this->aiService->generateSubjects(
                $phaseContext,
                $this->existingProgramsForAi($schoolId)
            ),
            'curriculum' => $this->aiService->generateCurriculum(
                $phaseContext,
                $this->existingProgramsForAi($schoolId),
                $this->existingSubjectsForAi($schoolId)
            ),
        };

        $items = $this->normalizeItems($scope, $result['items']);
        if ($scope === 'programs') {
            $items = $this->maybeCollapseProgramItemsToOne($items, (string) ($context['notes'] ?? ''));
        }

        return response()->json([
            'ok' => $result['ok'],
            'scope' => $scope,
            'items' => $items,
            'mode' => 'single',
            'inferred_scopes' => null,
            'phases' => [
                ['scope' => $scope, 'items' => $items],
            ],
            'message' => $result['message'],
        ]);
    }

    /**
     * Chained generation for scope=auto (multiple Groq calls; capped phases).
     */
    private function generateAutoPhases(int $schoolId, array $context): JsonResponse
    {
        $existingDepartments = $this->existingDepartmentsForAi($schoolId);
        $existingPrograms = $this->existingProgramsForAi($schoolId);
        $existingSubjects = $this->existingSubjectsForAi($schoolId);

        $inferContext = [
            'school_name' => $context['school_name'],
            'school_type' => $context['school_type'],
            'level' => $context['level'],
            'focus_areas' => $context['focus_areas'],
            'desired_count' => $context['desired_count'],
            'term_system' => $context['term_system'],
            'notes' => $context['notes'],
            'document_text' => $context['document_text'],
            'document_name' => $context['document_name'],
        ];

        $plan = $this->aiService->inferGenerationPlan(
            $inferContext,
            $existingDepartments,
            $existingPrograms,
            $existingSubjects
        );

        $rawScopes = ($plan['ok'] ?? false) ? ($plan['scopes'] ?? []) : [];
        $orderedScopes = $this->finalizeAutoScopes($rawScopes, $schoolId);

        if ($orderedScopes === []) {
            $notes = (string) ($context['notes'] ?? '');
            $doc = (string) ($context['document_text'] ?? '');
            $deptCount = Department::query()->where('school_id', $schoolId)->count();
            $progCount = Program::query()->where('school_id', $schoolId)->count();
            $orderedScopes = $this->finalizeAutoScopes(
                $this->heuristicScopes($notes, $doc, $deptCount, $progCount),
                $schoolId
            );
        }

        if ($orderedScopes === []) {
            $deptCount = Department::query()->where('school_id', $schoolId)->count();
            $orderedScopes = $deptCount === 0 ? ['departments'] : ['programs'];
        }

        $orderedScopes = array_slice($orderedScopes, 0, self::MAX_AUTO_PHASES);

        $phases = [];
        $deptCtx = $existingDepartments;
        $progCtx = $existingPrograms;
        $subjCtx = $existingSubjects;

        foreach ($orderedScopes as $stepScope) {
            $phaseContext = array_merge($context, ['generation_step' => $stepScope]);

            $result = match ($stepScope) {
                'departments' => $this->aiService->generateDepartments($phaseContext),
                'programs' => $this->aiService->generatePrograms($phaseContext, $deptCtx),
                'subjects' => $this->aiService->generateSubjects($phaseContext, $progCtx),
                'curriculum' => $this->aiService->generateCurriculum($phaseContext, $progCtx, $subjCtx),
                default => ['ok' => false, 'items' => [], 'message' => 'Invalid step.'],
            };

            if (! ($result['ok'] ?? false)) {
                return response()->json([
                    'ok' => false,
                    'scope' => $stepScope,
                    'items' => [],
                    'mode' => 'multi',
                    'inferred_scopes' => $orderedScopes,
                    'phases' => $phases,
                    'message' => $result['message'] ?? 'AI generation failed.',
                ], 422);
            }

            $items = $this->normalizeItems($stepScope, $result['items']);
            if ($stepScope === 'programs') {
                $items = $this->maybeCollapseProgramItemsToOne($items, (string) ($context['notes'] ?? ''));
            }
            if ($items === []) {
                return response()->json([
                    'ok' => false,
                    'scope' => $stepScope,
                    'items' => [],
                    'mode' => 'multi',
                    'inferred_scopes' => $orderedScopes,
                    'phases' => $phases,
                    'message' => $result['message'] ?: 'AI returned no items for '.$stepScope.'.',
                ], 422);
            }

            $phases[] = ['scope' => $stepScope, 'items' => $items];

            if ($stepScope === 'departments') {
                $deptCtx = $this->mergeDraftDepartments($deptCtx, $items);
            }
            if ($stepScope === 'programs') {
                $progCtx = $this->mergeDraftPrograms($progCtx, $items);
            }
            if ($stepScope === 'subjects') {
                $subjCtx = $this->mergeDraftSubjects($subjCtx, $items);
            }
        }

        $first = $phases[0] ?? null;
        $firstScope = is_array($first) ? (string) ($first['scope'] ?? 'auto') : 'auto';
        $firstItems = is_array($first) ? ($first['items'] ?? []) : [];

        return response()->json([
            'ok' => true,
            'scope' => $firstScope,
            'items' => $firstItems,
            'mode' => count($phases) > 1 ? 'multi' : 'single',
            'inferred_scopes' => $orderedScopes,
            'phases' => $phases,
            'message' => '',
        ]);
    }

    /**
     * @param  array<int, string>  $rawScopes  values from classifier or heuristic (subset, any order)
     * @return array<int, string> ordered departments → programs → subjects → curriculum
     */
    private function finalizeAutoScopes(array $rawScopes, int $schoolId): array
    {
        $allowed = ['departments', 'programs', 'subjects', 'curriculum'];
        $want = [];
        foreach ($rawScopes as $s) {
            $v = strtolower(trim((string) $s));
            if (in_array($v, $allowed, true)) {
                $want[$v] = true;
            }
        }

        $deptCount = Department::query()->where('school_id', $schoolId)->count();
        $progCount = Program::query()->where('school_id', $schoolId)->count();

        if (isset($want['programs']) && $deptCount === 0) {
            $want['departments'] = true;
        }
        if (isset($want['subjects']) && $progCount === 0) {
            $want['programs'] = true;
            if ($deptCount === 0) {
                $want['departments'] = true;
            }
        }
        if (isset($want['curriculum'])) {
            $want['subjects'] = true;
            $want['programs'] = true;
            if ($deptCount === 0) {
                $want['departments'] = true;
            }
        }

        $ordered = [];
        foreach ($allowed as $s) {
            if (isset($want[$s])) {
                $ordered[] = $s;
            }
        }

        return array_slice($ordered, 0, self::MAX_AUTO_PHASES);
    }

    /**
     * @return array<int, string>
     */
    private function heuristicScopes(string $notes, string $documentText, int $deptCount, int $progCount): array
    {
        $blob = strtolower($notes.' '.substr($documentText, 0, 4000));
        $hits = [];
        if (preg_match('/\b(curriculum|prospectus|course\s+map|program\s+map|mapping)\b/', $blob)) {
            $hits[] = 'curriculum';
        }
        if (preg_match('/\b(subject|subjects|syllabus|course\s+list|courses\s+under)\b/', $blob)) {
            $hits[] = 'subjects';
        }
        if (preg_match('/\b(program|programs|degree|bachelor|master|doctorate|diploma|certificate|\bbs|\bbe|\bms|\bphd)\b/', $blob)) {
            $hits[] = 'programs';
        }
        if (preg_match('/\b(department|departments|institute|college\s+of)\b/', $blob)) {
            $hits[] = 'departments';
        }
        if ($hits !== []) {
            return array_values(array_unique($hits));
        }
        if ($blob !== '') {
            if ($progCount > 0) {
                return ['subjects'];
            }
            if ($deptCount > 0) {
                return ['programs'];
            }

            return ['departments'];
        }

        return $deptCount === 0 ? ['departments'] : ($progCount === 0 ? ['programs'] : ['subjects']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $base
     * @param  array<int, array<string, mixed>>  $normalizedItems
     * @return array<int, array<string, mixed>>
     */
    private function mergeDraftDepartments(array $base, array $normalizedItems): array
    {
        $byCode = [];
        foreach ($base as $row) {
            $c = $this->cleanCode($row['code'] ?? '', 20);
            if ($c !== '') {
                $byCode[$c] = ['code' => $c, 'name' => (string) ($row['name'] ?? '')];
            }
        }
        foreach ($normalizedItems as $row) {
            $c = $this->cleanCode($row['code'] ?? '', 20);
            if ($c !== '') {
                $byCode[$c] = ['code' => $c, 'name' => (string) ($row['name'] ?? '')];
            }
        }

        return array_values($byCode);
    }

    /**
     * @param  array<int, array<string, mixed>>  $base
     * @param  array<int, array<string, mixed>>  $normalizedItems
     * @return array<int, array<string, mixed>>
     */
    private function mergeDraftPrograms(array $base, array $normalizedItems): array
    {
        $byCode = [];
        foreach ($base as $row) {
            $c = $this->cleanCode($row['code'] ?? '', 20);
            if ($c !== '') {
                $byCode[$c] = [
                    'code' => $c,
                    'name' => (string) ($row['name'] ?? ''),
                    'department_code' => $this->cleanCode($row['department_code'] ?? '', 20),
                ];
            }
        }
        foreach ($normalizedItems as $row) {
            $c = $this->cleanCode($row['code'] ?? '', 20);
            if ($c !== '') {
                $byCode[$c] = [
                    'code' => $c,
                    'name' => (string) ($row['name'] ?? ''),
                    'department_code' => $this->cleanCode($row['department_code'] ?? '', 20),
                ];
            }
        }

        return array_values($byCode);
    }

    /**
     * @param  array<int, array<string, mixed>>  $base
     * @param  array<int, array<string, mixed>>  $normalizedItems
     * @return array<int, array<string, mixed>>
     */
    private function mergeDraftSubjects(array $base, array $normalizedItems): array
    {
        $byCode = [];
        foreach ($base as $row) {
            $c = $this->cleanCode($row['code'] ?? '', 20);
            if ($c !== '') {
                $byCode[$c] = [
                    'code' => $c,
                    'title' => (string) ($row['title'] ?? ''),
                    'units' => (float) ($row['units'] ?? 3),
                ];
            }
        }
        foreach ($normalizedItems as $row) {
            $c = $this->cleanCode($row['code'] ?? '', 20);
            if ($c !== '') {
                $byCode[$c] = [
                    'code' => $c,
                    'title' => (string) ($row['title'] ?? ''),
                    'units' => (float) ($row['units'] ?? 3),
                ];
            }
        }

        return array_values($byCode);
    }

    /**
     * When the admin clearly asked for one degree but the model returned several program rows,
     * keep the single row that best matches their wording (safety net on top of prompt rules).
     *
     * @param  array<int, array<string, mixed>>  $items  normalized program rows
     * @return array<int, array<string, mixed>>
     */
    private function maybeCollapseProgramItemsToOne(array $items, string $notes): array
    {
        if (count($items) <= 1) {
            return $items;
        }
        $n = strtolower($notes);
        if ($this->notesClearlyRequestMultiplePrograms($n)) {
            return $items;
        }
        if (! $this->notesSuggestSingleProgramDegree($n)) {
            return $items;
        }

        return [$this->pickBestProgramRowForNotes($items, $notes)];
    }

    private function notesClearlyRequestMultiplePrograms(string $n): bool
    {
        if (preg_match('/\b(two|three|four|five|six|seven|eight|nine|ten|\d+)\s+(programs?|degrees?|courses\s+of\s+study)\b/', $n)) {
            return true;
        }
        if (preg_match('/\b(multiple|several|various|all|each|every)\s+(programs?|degrees?)\b/', $n)) {
            return true;
        }
        if (preg_match('/\b(programs?|degrees?)\s+for\s+(each|every|all)\b/', $n)) {
            return true;
        }

        return false;
    }

    private function notesSuggestSingleProgramDegree(string $n): bool
    {
        if (preg_match('/\b(two|three|four|\d+)\s+programs?\b/', $n)) {
            return false;
        }
        if (preg_match('/\b(a|an|one|single|just)\s+(bsed|beed|bscs|bsit|bsba|bshm|bs\s|ba\s|bachelor|master|diploma|certificate)\b/i', $n)) {
            return true;
        }
        if (preg_match('/\bcreate\s+(a|an|one)\s+/i', $n)) {
            return true;
        }
        if (preg_match('/\bonly\s+(a|an|the|my|this)\s+(bsed|beed|program|degree|course)\b/i', $n)) {
            return true;
        }
        if (preg_match('/\bbsed\s+math\b/', $n)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function pickBestProgramRowForNotes(array $items, string $notes): array
    {
        $tokens = $this->significantTokensFromNotes($notes);
        $best = $items[0];
        $bestScore = -1;
        foreach ($items as $row) {
            $hay = strtolower(
                (string) ($row['name'] ?? '').
                ' '.(string) ($row['code'] ?? '').
                ' '.(string) ($row['department_code'] ?? '')
            );
            $score = 0;
            foreach ($tokens as $t) {
                if ($t !== '' && str_contains($hay, $t)) {
                    $score++;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $row;
            }
        }

        return $best;
    }

    /**
     * @return array<int, string>
     */
    private function significantTokensFromNotes(string $notes): array
    {
        $s = strtolower($notes);
        $s = preg_replace('/[^a-z0-9\s]/', ' ', $s) ?? $s;
        $words = preg_split('/\s+/', trim($s), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stop = [
            'the', 'and', 'for', 'with', 'add', 'onto', 'its', 'into', 'this', 'that', 'them', 'then', 'also',
            'create', 'course', 'courses', 'subject', 'subjects', 'minor', 'general', 'education', 'under',
            'only', 'just', 'please', 'want', 'need', 'make', 'new', 'some', 'other', 'well',
        ];
        $out = [];
        foreach ($words as $w) {
            if (strlen($w) < 2 || in_array($w, $stop, true)) {
                continue;
            }
            $out[] = $w;
        }

        return array_values(array_unique($out));
    }

    public function extract(Request $request): JsonResponse
    {
        $this->authorizeAdminAccess($request);

        $docMaxKb = (int) config('uploads.document_upload_max_kb');

        $payload = $request->validate([
            'document' => [
                'required',
                'file',
                'max:'.$docMaxKb,
                'mimes:pdf,doc,docx,txt,jpg,jpeg,png,webp,gif',
            ],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        $file = $request->file('document');
        if ($file === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No file received.',
            ], 422);
        }

        $instructions = trim((string) ($payload['instructions'] ?? ''));

        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();
        $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
            || str_starts_with($mime, 'image/');

        if ($isImage) {
            $result = $this->extractFromImage($file, $mime, $instructions);
            $type = 'image';
        } else {
            $result = $this->documentExtractor->extractTextFromFile($file);
            $type = (string) ($result['type'] ?? '');
        }

        if (empty($result['success'])) {
            return response()->json([
                'ok' => false,
                'message' => (string) ($result['error'] ?? 'Failed to extract text from this file.'),
            ], 422);
        }

        $text = $this->cleanExtractedText((string) ($result['text'] ?? ''));
        if ($text === '') {
            return response()->json([
                'ok' => false,
                'message' => 'No readable text was found in the uploaded file.',
            ], 422);
        }

        if (! $isImage && $instructions !== '') {
            $text = "Admin instructions for this document:\n".$instructions."\n\n--- Document content ---\n".$text;
        }

        if (strlen($text) > self::DOCUMENT_TEXT_MAX) {
            $text = substr($text, 0, self::DOCUMENT_TEXT_MAX);
        }

        return response()->json([
            'ok' => true,
            'message' => $isImage
                ? 'Image read successfully. Text extracted from it will be sent with your next AI request.'
                : 'Document text extracted. It will be sent with your next AI request.',
            'document_name' => $file->getClientOriginalName(),
            'document_size' => $file->getSize(),
            'document_type' => $type,
            'document_text' => $text,
            'character_count' => strlen($text),
            'instructions_applied' => $instructions !== '',
        ]);
    }

    /**
     * @return array{success: bool, text?: string, error?: string}
     */
    private function extractFromImage(\Illuminate\Http\UploadedFile $file, string $mime, string $instructions = ''): array
    {
        $maxBytes = (int) config('uploads.document_upload_max_bytes');
        $maxMb = (int) config('uploads.document_upload_max_mb');
        if ($file->getSize() !== false && $file->getSize() > $maxBytes) {
            return [
                'success' => false,
                'error' => 'Image is too large. Please upload an image under '.$maxMb.' MB.',
            ];
        }

        $bytes = @file_get_contents($file->getRealPath());
        if ($bytes === false || $bytes === '') {
            return [
                'success' => false,
                'error' => 'Could not read the uploaded image.',
            ];
        }

        $effectiveMime = $mime !== '' ? $mime : 'image/png';
        $dataUrl = 'data:'.$effectiveMime.';base64,'.base64_encode($bytes);

        return $this->aiService->extractTextFromImage($dataUrl, $instructions);
    }

    public function commit(Request $request): JsonResponse
    {
        $this->authorizeAdminAccess($request);

        $payload = $request->validate([
            'scope' => ['required', 'string', 'in:'.implode(',', self::ALLOWED_COMMIT_SCOPES)],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['array'],
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $results = [
            'created' => 0,
            'skipped' => 0,
            'failed' => 0,
            'rows' => [],
        ];

        try {
            DB::transaction(function () use ($payload, $schoolId, $actorUserId, &$results): void {
                $scope = $payload['scope'];
                $items = $payload['items'];

                match ($scope) {
                    'departments' => $this->commitDepartments($schoolId, $items, $results),
                    'programs' => $this->commitPrograms($schoolId, $items, $results),
                    'subjects' => $this->commitSubjects($schoolId, $actorUserId, $items, $results),
                    'curriculum' => $this->commitCurriculum($schoolId, $actorUserId, $items, $results),
                };
            });
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Failed to save items: '.$e->getMessage(),
                'results' => $results,
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => sprintf(
                '%d created, %d skipped, %d failed.',
                $results['created'],
                $results['skipped'],
                $results['failed']
            ),
            'results' => $results,
        ]);
    }

    public function commitBatch(Request $request): JsonResponse
    {
        $this->authorizeAdminAccess($request);

        $payload = $request->validate([
            'phases' => ['required', 'array', 'min:1', 'max:'.self::MAX_AUTO_PHASES],
            'phases.*.scope' => ['required', 'string', 'in:'.implode(',', self::ALLOWED_COMMIT_SCOPES)],
            'phases.*.items' => ['required', 'array', 'min:1'],
            'phases.*.items.*' => ['array'],
        ]);

        $schoolId = (int) $request->attributes->get('active_school_id');
        $actorUserId = (int) $request->attributes->get('actor_user_id');

        $results = [
            'created' => 0,
            'skipped' => 0,
            'failed' => 0,
            'rows' => [],
        ];

        try {
            DB::transaction(function () use ($payload, $schoolId, $actorUserId, &$results): void {
                foreach ($payload['phases'] as $phase) {
                    $scope = (string) $phase['scope'];
                    $items = $phase['items'];
                    match ($scope) {
                        'departments' => $this->commitDepartments($schoolId, $items, $results),
                        'programs' => $this->commitPrograms($schoolId, $items, $results),
                        'subjects' => $this->commitSubjects($schoolId, $actorUserId, $items, $results),
                        'curriculum' => $this->commitCurriculum($schoolId, $actorUserId, $items, $results),
                    };
                }
            });
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Failed to save items: '.$e->getMessage(),
                'results' => $results,
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => sprintf(
                '%d created, %d skipped, %d failed.',
                $results['created'],
                $results['skipped'],
                $results['failed']
            ),
            'results' => $results,
        ]);
    }

    private function authorizeAdminAccess(Request $request): void
    {
        $roleCodes = collect((array) ($request->attributes->get('role_codes') ?? []))
            ->map(fn ($r): string => strtolower((string) $r))
            ->all();

        $allowed = count(array_intersect($roleCodes, ['school_admin', 'registrar', 'registrar_staff', 'dean'])) > 0;
        abort_unless($allowed, 403);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function existingDepartmentsForAi(int $schoolId): array
    {
        return Department::query()
            ->where('school_id', $schoolId)
            ->orderBy('code')
            ->get(['code', 'name'])
            ->map(fn (Department $d): array => [
                'code' => (string) $d->code,
                'name' => (string) $d->name,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function existingProgramsForAi(int $schoolId): array
    {
        return Program::query()
            ->with('department:id,code,name')
            ->where('school_id', $schoolId)
            ->orderBy('code')
            ->get()
            ->map(fn (Program $p): array => [
                'code' => (string) $p->code,
                'name' => (string) $p->name,
                'department_code' => (string) ($p->department->code ?? ''),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function existingSubjectsForAi(int $schoolId): array
    {
        return Subject::query()
            ->where('school_id', $schoolId)
            ->orderBy('code')
            ->limit(200)
            ->get(['code', 'title', 'units'])
            ->map(fn (Subject $s): array => [
                'code' => (string) $s->code,
                'title' => (string) $s->title,
                'units' => (float) $s->units,
            ])
            ->all();
    }

    /**
     * Normalize AI items to ensure consistent shape and clamp values.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function normalizeItems(string $scope, array $items): array
    {
        return array_values(array_map(function (array $item) use ($scope): array {
            return match ($scope) {
                'departments' => [
                    'code' => $this->cleanCode($item['code'] ?? '', 20),
                    'name' => $this->cleanString($item['name'] ?? '', 150),
                    'description' => $this->cleanString($item['description'] ?? '', 250),
                ],
                'programs' => [
                    'department_code' => $this->cleanCode($item['department_code'] ?? '', 20),
                    'code' => $this->cleanCode($item['code'] ?? '', 20),
                    'name' => $this->cleanString($item['name'] ?? '', 150),
                    'degree_level' => $this->cleanDegreeLevel($item['degree_level'] ?? 'bachelor'),
                ],
                'subjects' => [
                    'code' => $this->cleanCode($item['code'] ?? '', 20),
                    'title' => $this->cleanString($item['title'] ?? '', 200),
                    'units' => $this->clampFloat($item['units'] ?? 3, 0.5, 9),
                    'weekly_hours' => $this->clampFloat($item['weekly_hours'] ?? 3, 0.5, 12),
                    'duration_weeks' => (int) $this->clampFloat($item['duration_weeks'] ?? 18, 1, 26),
                    'program_codes' => $this->cleanCodeList($item['program_codes'] ?? []),
                    'year_level' => (int) $this->clampFloat($item['year_level'] ?? 1, 1, 8),
                    'term_index' => (int) $this->clampFloat($item['term_index'] ?? 1, 1, 4),
                ],
                'curriculum' => [
                    'program_code' => $this->cleanCode($item['program_code'] ?? '', 20),
                    'subject_code' => $this->cleanCode($item['subject_code'] ?? '', 20),
                    'year_level' => (int) $this->clampFloat($item['year_level'] ?? 1, 1, 8),
                    'term_index' => (int) $this->clampFloat($item['term_index'] ?? 1, 1, 4),
                ],
            };
        }, $items));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     */
    private function commitDepartments(int $schoolId, array $items, array &$results): void
    {
        $collegeId = $this->resolveDefaultCollegeId($schoolId);

        foreach ($items as $row) {
            $code = $this->cleanCode($row['code'] ?? '', 20);
            $name = $this->cleanString($row['name'] ?? '', 150);

            if ($code === '' || $name === '') {
                $this->recordFailure($results, 'department', $row, 'Code and name are required.');

                continue;
            }

            if ($collegeId === null) {
                $this->recordFailure($results, 'department', $row, 'No college found. Please create a college first.');

                continue;
            }

            $exists = Department::query()
                ->where('school_id', $schoolId)
                ->where('code', $code)
                ->exists();

            if ($exists) {
                $this->recordSkip($results, 'department', $row, 'Department code already exists.');

                continue;
            }

            try {
                Department::query()->create([
                    'school_id' => $schoolId,
                    'college_id' => $collegeId,
                    'code' => $code,
                    'name' => $name,
                    'status' => 'active',
                ]);
                $results['created']++;
                $results['rows'][] = ['kind' => 'department', 'status' => 'created', 'code' => $code, 'name' => $name];
            } catch (\Throwable $e) {
                $this->recordFailure($results, 'department', $row, $e->getMessage());
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     */
    private function commitPrograms(int $schoolId, array $items, array &$results): void
    {
        $departmentIdByCode = Department::query()
            ->where('school_id', $schoolId)
            ->pluck('id', 'code')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($items as $row) {
            $code = $this->cleanCode($row['code'] ?? '', 20);
            $name = $this->cleanString($row['name'] ?? '', 150);
            $deptCode = $this->cleanCode($row['department_code'] ?? '', 20);
            $degree = $this->cleanDegreeLevel($row['degree_level'] ?? 'bachelor');

            if ($code === '' || $name === '' || $deptCode === '') {
                $this->recordFailure($results, 'program', $row, 'Code, name, and department code are required.');

                continue;
            }

            $departmentId = $departmentIdByCode[$deptCode] ?? null;
            if ($departmentId === null) {
                $this->recordFailure($results, 'program', $row, "Department '{$deptCode}' does not exist.");

                continue;
            }

            $exists = Program::query()
                ->where('school_id', $schoolId)
                ->where('code', $code)
                ->exists();

            if ($exists) {
                $this->recordSkip($results, 'program', $row, 'Program code already exists.');

                continue;
            }

            try {
                Program::query()->create([
                    'school_id' => $schoolId,
                    'department_id' => $departmentId,
                    'code' => $code,
                    'name' => $name,
                    'degree_level' => $degree,
                    'max_units_per_semester' => 24.0,
                    'status' => 'active',
                ]);
                $results['created']++;
                $results['rows'][] = ['kind' => 'program', 'status' => 'created', 'code' => $code, 'name' => $name];
            } catch (\Throwable $e) {
                $this->recordFailure($results, 'program', $row, $e->getMessage());
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     */
    private function commitSubjects(int $schoolId, int $actorUserId, array $items, array &$results): void
    {
        $programDeptByCode = Program::query()
            ->where('school_id', $schoolId)
            ->pluck('department_id', 'code')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($items as $row) {
            $code = $this->cleanCode($row['code'] ?? '', 20);
            $title = $this->cleanString($row['title'] ?? '', 200);

            if ($code === '' || $title === '') {
                $this->recordFailure($results, 'subject', $row, 'Code and title are required.');

                continue;
            }

            $exists = Subject::query()
                ->where('school_id', $schoolId)
                ->where('code', $code)
                ->where('title', $title)
                ->exists();

            if ($exists) {
                $this->recordSkip($results, 'subject', $row, 'A subject with this code and title already exists.');

                continue;
            }

            $units = $this->clampFloat($row['units'] ?? 3, 0.5, 9);
            $weeklyHours = $this->clampFloat($row['weekly_hours'] ?? $units, 0.5, 12);
            $duration = (int) $this->clampFloat($row['duration_weeks'] ?? 18, 1, 26);

            $programCodes = $this->cleanCodeList($row['program_codes'] ?? []);
            $departmentId = null;
            foreach ($programCodes as $pc) {
                if (isset($programDeptByCode[$pc])) {
                    $departmentId = $programDeptByCode[$pc];
                    break;
                }
            }

            try {
                $subject = Subject::query()->create([
                    'school_id' => $schoolId,
                    'department_id' => $departmentId,
                    'code' => $code,
                    'title' => $title,
                    'units' => $units,
                    'price_per_subject' => 0,
                    'weekly_hours' => $weeklyHours,
                    'duration_weeks' => $duration,
                    'status' => 'active',
                ]);
                $results['created']++;
                $results['rows'][] = ['kind' => 'subject', 'status' => 'created', 'code' => $code, 'title' => $title];

                $this->attachWorkingCurriculumFromAiSubjectRow(
                    $schoolId,
                    $actorUserId,
                    $programCodes,
                    (int) $subject->id,
                    $row,
                    $results
                );
            } catch (\Throwable $e) {
                $this->recordFailure($results, 'subject', $row, $e->getMessage());
            }
        }
    }

    /**
     * After creating a catalog subject from AI, add program_curriculum_items (and prospectus mirror when needed)
     * so courses appear on the program curriculum screen — not only under Subjects.
     *
     * @param  array<int, string>  $programCodes
     * @param  array<string, mixed>  $row
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     */
    private function attachWorkingCurriculumFromAiSubjectRow(
        int $schoolId,
        int $actorUserId,
        array $programCodes,
        int $subjectId,
        array $row,
        array &$results
    ): void {
        if ($programCodes === []) {
            return;
        }

        $programIdByCode = [];
        foreach (Program::query()->where('school_id', $schoolId)->get(['id', 'code']) as $p) {
            $k = strtoupper(trim((string) $p->code));
            if ($k !== '') {
                $programIdByCode[$k] = (int) $p->id;
            }
        }

        $semesterIdByTermIndex = $this->buildSemesterIndexMap($schoolId);
        if ($semesterIdByTermIndex === []) {
            return;
        }

        $year = (int) $this->clampFloat($row['year_level'] ?? 1, 1, 8);
        $termIndex = (int) $this->clampFloat($row['term_index'] ?? 1, 1, 4);
        $subjectCodeUpper = $this->cleanCode($row['code'] ?? '', 20);

        foreach ($programCodes as $pcRaw) {
            $pc = $this->cleanCode($pcRaw, 20);
            if ($pc === '') {
                continue;
            }
            $programId = $programIdByCode[$pc] ?? null;
            if ($programId === null) {
                continue;
            }
            $semesterId = $semesterIdByTermIndex[$termIndex] ?? ($semesterIdByTermIndex[1] ?? null);
            if ($semesterId === null) {
                continue;
            }

            $this->attachOneProgramCurriculumAndProspectusMirror(
                $schoolId,
                $actorUserId,
                $programId,
                $pc,
                $subjectId,
                $subjectCodeUpper,
                $semesterId,
                $year,
                $termIndex,
                $results
            );
        }
    }

    /**
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     */
    private function attachOneProgramCurriculumAndProspectusMirror(
        int $schoolId,
        int $actorUserId,
        int $programId,
        string $programCodeUpper,
        int $subjectId,
        string $subjectCodeUpper,
        int $semesterId,
        int $year,
        int $termIndex,
        array &$results
    ): void {
        $rowStub = [
            'program_code' => $programCodeUpper,
            'subject_code' => $subjectCodeUpper,
            'year_level' => $year,
            'term_index' => $termIndex,
        ];

        $exists = ProgramCurriculumItem::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('semester_id', $semesterId)
            ->where('subject_id', $subjectId)
            ->where('year_level', $year)
            ->exists();

        if ($exists) {
            $this->recordSkip($results, 'curriculum', $rowStub, 'Curriculum item already exists.');

            return;
        }

        try {
            ProgramCurriculumItem::query()->create([
                'school_id' => $schoolId,
                'program_id' => $programId,
                'semester_id' => $semesterId,
                'subject_id' => $subjectId,
                'year_level' => $year,
                'status' => 'active',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            ]);
            $results['created']++;
            $results['rows'][] = [
                'kind' => 'curriculum',
                'status' => 'created',
                'program_code' => $programCodeUpper,
                'subject_code' => $subjectCodeUpper,
                'year_level' => $year,
                'term_index' => $termIndex,
                'source' => 'ai_subject_auto_link',
            ];
        } catch (\Throwable $e) {
            $this->recordFailure($results, 'curriculum', $rowStub, $e->getMessage());

            return;
        }

        $prospectus = ProgramProspectus::query()
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if ($prospectus === null) {
            return;
        }

        $prospectusItemCount = ProgramProspectusItem::query()
            ->where('program_prospectus_id', (int) $prospectus->id)
            ->where('status', 'active')
            ->count();

        if ($prospectusItemCount === 0) {
            return;
        }

        $existsProspectus = ProgramProspectusItem::query()
            ->where('program_prospectus_id', (int) $prospectus->id)
            ->where('semester_id', $semesterId)
            ->where('subject_id', $subjectId)
            ->where('year_level', $year)
            ->exists();

        if ($existsProspectus) {
            return;
        }

        try {
            ProgramProspectusItem::query()->create([
                'program_prospectus_id' => (int) $prospectus->id,
                'semester_id' => $semesterId,
                'subject_id' => $subjectId,
                'year_level' => $year,
                'status' => 'active',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            ]);
            $results['created']++;
            $results['rows'][] = [
                'kind' => 'prospectus_item',
                'status' => 'created',
                'program_code' => $programCodeUpper,
                'subject_code' => $subjectCodeUpper,
                'year_level' => $year,
                'source' => 'ai_subject_auto_link',
            ];
        } catch (\Throwable $e) {
            $this->recordFailure($results, 'curriculum', $rowStub, 'Prospectus mirror: '.$e->getMessage());
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     */
    private function commitCurriculum(int $schoolId, int $actorUserId, array $items, array &$results): void
    {
        $programIdByCode = Program::query()
            ->where('school_id', $schoolId)
            ->pluck('id', 'code')
            ->map(fn ($id) => (int) $id)
            ->all();

        $subjectIdByCode = [];
        foreach (Subject::query()->where('school_id', $schoolId)->orderBy('id')->get(['id', 'code']) as $subRow) {
            $key = strtoupper(trim((string) $subRow->code));
            if ($key !== '' && ! array_key_exists($key, $subjectIdByCode)) {
                $subjectIdByCode[$key] = (int) $subRow->id;
            }
        }

        $semesterIdByTermIndex = $this->buildSemesterIndexMap($schoolId);

        if ($semesterIdByTermIndex === []) {
            foreach ($items as $row) {
                $this->recordFailure($results, 'curriculum', $row, 'No semesters found for this school. Create a semester first.');
            }

            return;
        }

        foreach ($items as $row) {
            $programCode = $this->cleanCode($row['program_code'] ?? '', 20);
            $subjectCode = $this->cleanCode($row['subject_code'] ?? '', 20);
            $year = (int) $this->clampFloat($row['year_level'] ?? 1, 1, 8);
            $termIndex = (int) $this->clampFloat($row['term_index'] ?? 1, 1, 4);

            $programId = $programIdByCode[$programCode] ?? null;
            $subjectId = $subjectIdByCode[$subjectCode] ?? null;
            $semesterId = $semesterIdByTermIndex[$termIndex] ?? ($semesterIdByTermIndex[1] ?? null);

            if ($programId === null || $subjectId === null || $semesterId === null) {
                $this->recordFailure($results, 'curriculum', $row, 'Program, subject, or semester not found.');

                continue;
            }

            $exists = ProgramCurriculumItem::query()
                ->where('school_id', $schoolId)
                ->where('program_id', $programId)
                ->where('semester_id', $semesterId)
                ->where('subject_id', $subjectId)
                ->where('year_level', $year)
                ->exists();

            if ($exists) {
                $this->recordSkip($results, 'curriculum', $row, 'Curriculum item already exists.');

                continue;
            }

            try {
                ProgramCurriculumItem::query()->create([
                    'school_id' => $schoolId,
                    'program_id' => $programId,
                    'semester_id' => $semesterId,
                    'subject_id' => $subjectId,
                    'year_level' => $year,
                    'status' => 'active',
                    'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                ]);
                $results['created']++;
                $results['rows'][] = [
                    'kind' => 'curriculum',
                    'status' => 'created',
                    'program_code' => $programCode,
                    'subject_code' => $subjectCode,
                    'year_level' => $year,
                    'term_index' => $termIndex,
                ];
            } catch (\Throwable $e) {
                $this->recordFailure($results, 'curriculum', $row, $e->getMessage());
            }
        }
    }

    private function resolveDefaultCollegeId(int $schoolId): ?int
    {
        $id = College::query()
            ->where('school_id', $schoolId)
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Map term_index (1, 2, 3) -> semester_id, picking the earliest matching semester.
     *
     * @return array<int, int>
     */
    private function buildSemesterIndexMap(int $schoolId): array
    {
        $semesters = Semester::query()
            ->where('school_id', $schoolId)
            ->orderBy('id')
            ->get(['id', 'term_code']);

        $termOrder = ['1ST' => 1, '2ND' => 2, '3RD' => 3, '4TH' => 4, 'SUMMER' => 5];

        $map = [];
        foreach ($semesters as $sem) {
            $code = strtoupper((string) $sem->term_code);
            $idx = $termOrder[$code] ?? null;
            if ($idx === null) {
                continue;
            }
            if (! isset($map[$idx])) {
                $map[$idx] = (int) $sem->id;
            }
        }

        return $map;
    }

    private function cleanCode(mixed $value, int $max): string
    {
        $s = strtoupper(trim((string) $value));
        $s = preg_replace('/[^A-Z0-9_-]/', '', $s) ?? '';

        return substr($s, 0, $max);
    }

    /**
     * @param  mixed  $values
     * @return array<int, string>
     */
    private function cleanCodeList($values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $cleaned = [];
        foreach ($values as $v) {
            $code = $this->cleanCode($v, 20);
            if ($code !== '') {
                $cleaned[] = $code;
            }
        }

        return array_values(array_unique($cleaned));
    }

    private function cleanString(mixed $value, int $max): string
    {
        $s = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($s, 0, $max);
        }

        return substr($s, 0, $max);
    }

    private function cleanDegreeLevel(mixed $value): string
    {
        $v = strtolower(trim((string) $value));

        return in_array($v, self::ALLOWED_DEGREE_LEVELS, true) ? $v : 'bachelor';
    }

    private function clampFloat(mixed $value, float $min, float $max): float
    {
        $f = is_numeric($value) ? (float) $value : $min;

        return max($min, min($max, $f));
    }

    private function cleanExtractedText(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
        $text = preg_replace("/\r\n?/", "\n", $text) ?? $text;
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     * @param  array<string, mixed>  $row
     */
    private function recordFailure(array &$results, string $kind, array $row, string $message): void
    {
        $results['failed']++;
        $results['rows'][] = [
            'kind' => $kind,
            'status' => 'failed',
            'reason' => $message,
            'data' => $row,
        ];
    }

    /**
     * @param  array{created:int,skipped:int,failed:int,rows:array<int,array<string,mixed>>}  $results
     * @param  array<string, mixed>  $row
     */
    private function recordSkip(array &$results, string $kind, array $row, string $message): void
    {
        $results['skipped']++;
        $results['rows'][] = [
            'kind' => $kind,
            'status' => 'skipped',
            'reason' => $message,
            'data' => $row,
        ];
    }
}
