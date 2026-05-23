<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqAcademicSetupService
{
    private string $apiKey;

    private string $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

    private string $model = 'llama-3.3-70b-versatile';

    private string $visionModel = 'meta-llama/llama-4-scout-17b-16e-instruct';

    public function __construct()
    {
        $this->apiKey = (string) config('services.groq.api_key');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * Infer ordered generation scopes from admin notes and existing structure (JSON classifier).
     *
     * @param  array<string, mixed>  $context  school_name, notes, document_text, document_name, term_system (no generation_step)
     * @param  array<int, array<string, mixed>>  $existingDepartments
     * @param  array<int, array<string, mixed>>  $existingPrograms
     * @param  array<int, array<string, mixed>>  $existingSubjects
     * @return array{ok: bool, scopes: array<int, string>, rationale: string, message: string}
     */
    public function inferGenerationPlan(
        array $context,
        array $existingDepartments,
        array $existingPrograms,
        array $existingSubjects
    ): array {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'scopes' => [],
                'rationale' => '',
                'message' => 'Groq API key is not configured.',
            ];
        }

        $system = <<<'PROMPT'
You route requests for a school admin "AI curriculum setup" tool. The tool can run one or more
generation steps in dependency order: departments, programs, subjects, curriculum (mapping).

Respond ONLY with valid JSON (no markdown fences):
{
  "scopes": ["programs", "subjects"],
  "rationale": "one short sentence"
}

Allowed values inside "scopes" (use these exact strings only): departments, programs, subjects, curriculum
- departments: academic organizational units (Department of Math, Institute of Computing), not course titles.
- programs: degree programs / courses of study (BSED Math, BSCS).
- subjects: course catalog rows (MATH101, units, linked to program codes).
- curriculum: rows mapping (program_code, subject_code, year_level, term_index).

Rules:
- Return the smallest set (1 to 4 entries) that fulfills the admin's request.
- If the admin describes only ONE new degree (e.g. "a BSED Math", "create one BS Ed program"), use at most "programs" then "subjects" — do not add extra scopes (e.g. curriculum) unless they ask for year/term mapping.
- If they ask for a new program AND subjects under it, include both "programs" then "subjects" in that order.
- If they only ask to reorganize or map existing courses to years/terms, "curriculum" may suffice (still list only what is needed).
- If they ask for curriculum mapping but the message implies brand-new subjects/programs not yet in the school, include those earlier steps too.
- If the school already has departments (see counts/list) and the user only adds programs, do NOT add "departments" unless they explicitly ask for new departments/institutes.
- If they ask for programs but the school has zero departments, include "departments" first.
- Prefer "subjects" over "curriculum" when the user asks for course lists without explicit year/term mapping language.
PROMPT;

        $deptLines = $this->formatDepartmentList($existingDepartments);
        $progLines = $this->formatProgramList($existingPrograms);
        $subjLines = $this->formatSubjectList(array_slice($existingSubjects, 0, 80));

        $user = $this->describeContextWithoutStep($context).
            "\n\nExisting structure summary:\n".
            '- Department count: '.count($existingDepartments)."\n".
            "- Department codes (sample):\n".$deptLines."\n".
            '- Program count: '.count($existingPrograms)."\n".
            "- Program codes (sample):\n".$progLines."\n".
            '- Subject count (capped list): '.count($existingSubjects)."\n".
            "- Subject codes sample:\n".$subjLines;

        $messages = [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ];

        try {
            $response = Http::timeout(45)
                ->withToken($this->apiKey)
                ->post($this->apiUrl, [
                    'model' => $this->model,
                    'messages' => $messages,
                    'temperature' => 0.15,
                    'max_tokens' => 512,
                    'top_p' => 1,
                    'stream' => false,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::error('Groq academic setup infer failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'ok' => false,
                    'scopes' => [],
                    'rationale' => '',
                    'message' => 'AI classifier request failed.',
                ];
            }

            $data = $response->json();
            $assistant = (string) ($data['choices'][0]['message']['content'] ?? '');
            $parsed = $this->extractJson($assistant);
            $scopes = isset($parsed['scopes']) && is_array($parsed['scopes']) ? $parsed['scopes'] : [];
            $clean = [];
            $allowed = ['departments', 'programs', 'subjects', 'curriculum'];
            foreach ($scopes as $s) {
                $v = strtolower(trim((string) $s));
                if (in_array($v, $allowed, true)) {
                    $clean[] = $v;
                }
            }
            $rationale = trim((string) ($parsed['rationale'] ?? ''));

            return [
                'ok' => true,
                'scopes' => array_values($clean),
                'rationale' => $rationale,
                'message' => '',
            ];
        } catch (\Throwable $e) {
            Log::error('Groq academic setup infer error', [
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'scopes' => [],
                'rationale' => '',
                'message' => 'Unexpected error during intent classification.',
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function describeContextWithoutStep(array $context): string
    {
        $lines = [];
        $lines[] = 'School context:';

        $map = [
            'school_name' => 'School name',
            'school_type' => 'School type',
            'level' => 'Education level',
            'focus_areas' => 'Focus areas',
            'desired_count' => 'Approximate number of items',
            'term_system' => 'Term system',
            'notes' => 'Admin message / instructions',
        ];

        foreach ($map as $key => $label) {
            $value = $context[$key] ?? null;
            if (is_array($value)) {
                $value = implode(', ', array_filter(array_map('strval', $value)));
            }
            $value = trim((string) ($value ?? ''));
            if ($value !== '') {
                $lines[] = '- '.$label.': '.$value;
            }
        }

        if (count($lines) === 1) {
            $lines[] = '- (no specific details provided)';
        }

        return implode("\n", $lines).$this->describeDocument($context);
    }

    /**
     * Use a multimodal Groq model to read text and structure off an image
     * (photo, screenshot, scanned page) of a school document.
     *
     * @return array{success: bool, text?: string, error?: string}
     */
    public function extractTextFromImage(string $base64DataUrl, string $userInstructions = ''): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'AI is not configured. Add GROQ_API_KEY to your .env file.',
            ];
        }

        $systemPrompt = <<<'PROMPT'
You are an OCR and document understanding assistant for a school admin tool. The user uploads
an image of an academic document (program list, curriculum/prospectus, course catalog,
department roster, screenshot, photo of a printed page, etc.).

Your job:
- Transcribe ALL readable text from the image faithfully.
- Preserve structure: when the image contains a table, output it as a Markdown table.
- Preserve lists, headings, and code/title/units columns when present.
- Do not invent information. If parts are unreadable, write [unreadable].
- Return plain text or Markdown only. No commentary, no preamble, no JSON.
- If the user provides extra instructions, follow them exactly while staying within the rules above.
PROMPT;

        $userText = 'Transcribe and structure all the text in this image. Use Markdown tables for any tabular data such as program/course lists, curriculum maps, or department rosters.';

        $instructions = trim($userInstructions);
        if ($instructions !== '') {
            if (strlen($instructions) > 2000) {
                $instructions = substr($instructions, 0, 2000);
            }
            $userText .= "\n\nAdditional instructions from the school admin (follow these exactly):\n".$instructions;
        }

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => $userText,
                    ],
                    [
                        'type' => 'image_url',
                        'image_url' => ['url' => $base64DataUrl],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::timeout(90)
                ->withToken($this->apiKey)
                ->post($this->apiUrl, [
                    'model' => $this->visionModel,
                    'messages' => $messages,
                    'temperature' => 0.1,
                    'max_tokens' => 4096,
                    'top_p' => 1,
                    'stream' => false,
                ]);

            if (! $response->successful()) {
                Log::error('Groq vision extraction failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'success' => false,
                    'error' => 'AI vision request failed (HTTP '.$response->status().'). Please try again.',
                ];
            }

            $data = $response->json();
            $text = (string) ($data['choices'][0]['message']['content'] ?? '');
            $text = trim($text);

            if ($text === '') {
                return [
                    'success' => false,
                    'error' => 'AI could not read any text from this image. Try a higher-quality scan.',
                ];
            }

            return [
                'success' => true,
                'text' => $text,
            ];
        } catch (\Throwable $e) {
            Log::error('Groq vision extraction error', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Unexpected error contacting AI vision service.',
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{ok: bool, items: array<int, array<string, mixed>>, message: string}
     */
    public function generateDepartments(array $context): array
    {
        $p = $this->buildDepartmentsPrompt($context);

        return $this->generateList($p['system'], $p['user'], 'departments');
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<int, array<string, mixed>>  $departments
     * @return array{ok: bool, items: array<int, array<string, mixed>>, message: string}
     */
    public function generatePrograms(array $context, array $departments): array
    {
        $p = $this->buildProgramsPrompt($context, $departments);

        return $this->generateList($p['system'], $p['user'], 'programs');
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<int, array<string, mixed>>  $programs
     * @return array{ok: bool, items: array<int, array<string, mixed>>, message: string}
     */
    public function generateSubjects(array $context, array $programs): array
    {
        $p = $this->buildSubjectsPrompt($context, $programs);

        return $this->generateList($p['system'], $p['user'], 'subjects');
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<int, array<string, mixed>>  $programs
     * @param  array<int, array<string, mixed>>  $subjects
     * @return array{ok: bool, items: array<int, array<string, mixed>>, message: string}
     */
    public function generateCurriculum(array $context, array $programs, array $subjects): array
    {
        $p = $this->buildCurriculumPrompt($context, $programs, $subjects);

        return $this->generateList($p['system'], $p['user'], 'curriculum');
    }

    /**
     * @return array{system: string, user: string}
     */
    protected function buildDepartmentsPrompt(array $context): array
    {
        $system = <<<'PROMPT'
You are an academic structure assistant for a Philippine school/college platform.
The user is generating DEPARTMENTS (organizational units only): academic departments, institutes,
schools, or colleges within the university — NOT individual courses or subjects.

Respond ONLY with valid JSON in this exact shape, no extra prose, no markdown fences:
{
  "items": [
    { "code": "CS", "name": "Computer Science", "description": "Short rationale" }
  ]
}

Rules:
- Each item is exactly ONE department/institute/school unit. The "name" is the unit title
  (e.g. "Institute of Computing", "Department of Mathematics"), never a course title like
  "Introduction to Programming" and never a subject code like "CS101" or "MATH 101".
- FORBIDDEN in this response: subject lists, course catalogs, curriculum tables, or any row
  that represents a class students enroll in. If you are unsure, output one institute/department row.
- code: 2-6 uppercase letters/digits, unique within the list (e.g. IOC for Institute of Computing)
- name: 3-120 characters, Title Case
- description: optional, 5-120 characters
- If the user names ONE specific department or institute, return items with exactly ONE object
  for that unit (derive a sensible code from the name), unless they clearly ask for a full set.
- If they ask for a general structure with no single name, return between 3 and 8 departments.
- If a school document is provided, prefer units explicitly named as departments/institutes/schools;
  do not transcribe course tables as if they were departments.
PROMPT;

        $user = $this->describeContext($context, [
            'desired_count' => 'Approximate number of departments to generate',
        ]).$this->describeDocument($context);

        return ['system' => $system, 'user' => $user];
    }

    /**
     * @return array{system: string, user: string}
     */
    protected function buildProgramsPrompt(array $context, array $departments): array
    {
        $system = <<<'PROMPT'
You are an academic structure assistant. Generate degree programs (courses of study)
for the school described, distributed across the provided departments.

Respond ONLY with valid JSON in this exact shape:
{
  "items": [
    {
      "department_code": "CS",
      "code": "BSCS",
      "name": "Bachelor of Science in Computer Science",
      "degree_level": "bachelor"
    }
  ]
}

Rules:
- department_code: must match one of the provided department codes
- code: 2-12 uppercase letters/digits
- name: full degree name
- degree_level: one of certificate, diploma, bachelor, master, doctorate
- If the admin message names or clearly describes ONE specific degree (e.g. "BSED Math", "BS Mathematics Education", "create a BSED math course"), output exactly ONE object in "items" for that program. Do NOT add parallel programs, tracks, cohorts, "typical companion" degrees, or filler programs.
- Only when the user asks for multiple programs, a catalog, "all programs", "programs for each department", or similar, output more than one row (at most 3 per department, 12 total).
- If the school is K-12 or basic ed, use degree_level "certificate"
- If a school document is provided, prefer programs explicitly listed in the document; only invent additional ones when the document lists them or the user asked for a full set
PROMPT;

        $user = $this->describeContext($context).
            "\n\nAvailable department codes (use exactly these):\n".
            $this->formatDepartmentList($departments).
            $this->describeDocument($context);

        return ['system' => $system, 'user' => $user];
    }

    /**
     * @return array{system: string, user: string}
     */
    protected function buildSubjectsPrompt(array $context, array $programs): array
    {
        $system = <<<'PROMPT'
You are an academic structure assistant. Generate subjects (courses) that the
listed programs would typically offer. Subjects are shared across programs in the
school but each subject row maps loosely to one or more programs via program_codes.

Respond ONLY with valid JSON in this exact shape:
{
  "items": [
    {
      "code": "CS101",
      "title": "Introduction to Computing",
      "units": 3,
      "weekly_hours": 3,
      "duration_weeks": 18,
      "program_codes": ["BSCS"],
      "year_level": 1,
      "term_index": 1
    }
  ]
}

Rules:
- code: 2-10 uppercase letters/digits, unique within the list
- title: 3-100 characters
- units: number between 1 and 6
- weekly_hours: number between 1 and 8
- duration_weeks: integer 8-20 (use 18 for semester)
- program_codes: 1+ codes from the provided program list
- year_level: integer 1-4
- term_index: integer 1-3 (which term within a school year)
- If the admin asks for general education / minor / GE plus major-field subjects for one program, put all of those subjects in "items" with program_codes pointing only at the program(s) they named—do not invent a second degree or subjects for unrelated programs.
- If the provided program list has only ONE code, every row's program_codes must reference that code only.
- If multiple program codes are listed and the user only named one degree, still attach GE/major subjects only to the program(s) they explicitly tied to that degree in their message.
- Subject count: prefer 8-22 well-chosen rows when the user asks for both GE and major courses for one program; stay under 35 unless a pasted document lists more.
- If a school document is provided, extract subjects from it whenever possible. Use codes/titles/units from the document. Generate up to 40 subjects if the document lists that many.
PROMPT;

        $user = $this->describeContext($context).
            "\n\nAvailable program codes (use exactly these):\n".
            $this->formatProgramList($programs).
            $this->describeDocument($context);

        if (count($programs) === 1) {
            $only = strtoupper(trim((string) ($programs[0]['code'] ?? '')));
            if ($only !== '') {
                $user .= "\n\nSingle-program mode: only program code {$only} exists in context. Every item's program_codes must be [\"".$only.'"] only. Do not imply other degree programs.';
            }
        }

        return ['system' => $system, 'user' => $user];
    }

    /**
     * @return array{system: string, user: string}
     */
    protected function buildCurriculumPrompt(array $context, array $programs, array $subjects): array
    {
        $system = <<<'PROMPT'
You are an academic structure assistant. Map subjects to programs by year level
and term. Output one curriculum item per (program, subject, year, term).

Respond ONLY with valid JSON in this exact shape:
{
  "items": [
    {
      "program_code": "BSCS",
      "subject_code": "CS101",
      "year_level": 1,
      "term_index": 1
    }
  ]
}

Rules:
- program_code: must match an existing program code
- subject_code: must match an existing subject code
- year_level: integer 1-4
- term_index: integer 1-3
- Cover at least one subject per program/year/term combination where appropriate
- Avoid duplicate (program_code, subject_code, year_level, term_index) tuples
- If a school document is provided, follow the year/term placement from the document where possible
PROMPT;

        $user = $this->describeContext($context).
            "\n\nAvailable program codes:\n".
            $this->formatProgramList($programs).
            "\n\nAvailable subject codes (code - title - units):\n".
            $this->formatSubjectList($subjects).
            $this->describeDocument($context);

        return ['system' => $system, 'user' => $user];
    }

    /**
     * @return array{ok: bool, items: array<int, array<string, mixed>>, message: string}
     */
    private function generateList(string $system, string $user, string $kind): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'items' => [],
                'message' => 'Groq API key is not configured. Add GROQ_API_KEY to your .env file.',
            ];
        }

        $messages = [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ];

        try {
            $response = Http::timeout(90)
                ->withToken($this->apiKey)
                ->post($this->apiUrl, [
                    'model' => $this->model,
                    'messages' => $messages,
                    'temperature' => 0.4,
                    'max_tokens' => 4096,
                    'top_p' => 1,
                    'stream' => false,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::error('Groq academic setup request failed', [
                    'kind' => $kind,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'ok' => false,
                    'items' => [],
                    'message' => 'AI service request failed (HTTP '.$response->status().'). Please try again.',
                ];
            }

            $data = $response->json();
            $assistant = (string) ($data['choices'][0]['message']['content'] ?? '');
            $parsed = $this->extractJson($assistant);

            $items = isset($parsed['items']) && is_array($parsed['items']) ? $parsed['items'] : [];
            $items = array_values(array_filter($items, 'is_array'));

            return [
                'ok' => true,
                'items' => $items,
                'message' => $items === [] ? 'AI returned no items. Try rephrasing your description.' : '',
            ];
        } catch (\Throwable $e) {
            Log::error('Groq academic setup error', [
                'kind' => $kind,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'items' => [],
                'message' => 'Unexpected error contacting AI service. Please try again.',
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function extractJson(string $response): array
    {
        $trimmed = trim($response);

        try {
            $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($decoded)) {
                return $decoded;
            }
        } catch (\JsonException) {
            // fall through to regex extraction
        }

        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $trimmed, $matches)) {
            try {
                $decoded = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    return $decoded;
                }
            } catch (\JsonException) {
                // fall through
            }
        }

        if (preg_match('/(\{[\s\S]*\})/', $trimmed, $matches)) {
            try {
                $decoded = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    return $decoded;
                }
            } catch (\JsonException) {
                // fall through
            }
        }

        Log::warning('Groq academic setup: unable to parse JSON', [
            'response_preview' => substr($trimmed, 0, 400),
        ]);

        return [];
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, string>  $extraHints
     */
    protected function describeContext(array $context, array $extraHints = []): string
    {
        $lines = [];

        $step = trim((string) ($context['generation_step'] ?? ''));
        if ($step !== '') {
            $critical = match ($step) {
                'departments' => 'The app step is DEPARTMENTS ONLY. Output JSON items that are departments/institutes/schools — never subjects or courses.',
                'programs' => 'The app step is PROGRAMS ONLY. Output degree programs (courses of study), not individual subject catalog rows.',
                'subjects' => 'The app step is SUBJECTS ONLY. Output subject/course catalog rows with units and codes.',
                'curriculum' => 'The app step is CURRICULUM ONLY. Output mappings of subject to program by year and term.',
                default => '',
            };
            if ($critical !== '') {
                $lines[] = $critical;
            }
        }

        $lines[] = 'School context:';

        $map = [
            'school_name' => 'School name',
            'school_type' => 'School type',
            'level' => 'Education level',
            'focus_areas' => 'Focus areas',
            'desired_count' => 'Approximate number of items',
            'term_system' => 'Term system',
            'notes' => 'Additional notes',
        ];

        foreach ($map as $key => $label) {
            $value = $context[$key] ?? null;
            if (is_array($value)) {
                $value = implode(', ', array_filter(array_map('strval', $value)));
            }
            $value = trim((string) ($value ?? ''));
            if ($value !== '') {
                $lines[] = '- '.$label.': '.$value;
            }
        }

        foreach ($extraHints as $key => $label) {
            if (! isset($map[$key]) && isset($context[$key]) && $context[$key] !== '') {
                $lines[] = '- '.$label.': '.(is_array($context[$key]) ? implode(', ', $context[$key]) : (string) $context[$key]);
            }
        }

        if (count($lines) === 1) {
            $lines[] = '- (no specific details provided)';
        }

        return implode("\n", $lines);
    }

    /**
     * Append a transcript of the uploaded school document, truncated for token safety.
     *
     * @param  array<string, mixed>  $context
     */
    protected function describeDocument(array $context): string
    {
        $text = trim((string) ($context['document_text'] ?? ''));
        if ($text === '') {
            return '';
        }

        $maxLen = 24000;
        if (strlen($text) > $maxLen) {
            $text = substr($text, 0, $maxLen)."\n\n[Content truncated due to length…]";
        }

        $name = trim((string) ($context['document_name'] ?? ''));
        $header = $name !== ''
            ? "Reference document from the school (\"{$name}\"). Treat this as the authoritative source — extract real names, codes, units, and structure from it whenever possible."
            : 'Reference document from the school. Treat this as the authoritative source — extract real names, codes, units, and structure from it whenever possible.';

        return "\n\n".$header."\n\n--- DOCUMENT START ---\n".$text."\n--- DOCUMENT END ---";
    }

    /**
     * @param  array<int, array<string, mixed>>  $departments
     */
    protected function formatDepartmentList(array $departments): string
    {
        $rows = [];
        foreach ($departments as $d) {
            $code = trim((string) ($d['code'] ?? ''));
            $name = trim((string) ($d['name'] ?? ''));
            if ($code === '') {
                continue;
            }
            $rows[] = '- '.$code.($name !== '' ? ' ('.$name.')' : '');
        }

        return $rows === [] ? '(none)' : implode("\n", $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $programs
     */
    protected function formatProgramList(array $programs): string
    {
        $rows = [];
        foreach ($programs as $p) {
            $code = trim((string) ($p['code'] ?? ''));
            $name = trim((string) ($p['name'] ?? ''));
            $deptCode = trim((string) ($p['department_code'] ?? ''));
            if ($code === '') {
                continue;
            }
            $label = '- '.$code;
            if ($name !== '') {
                $label .= ' ('.$name.')';
            }
            if ($deptCode !== '') {
                $label .= ' [dept: '.$deptCode.']';
            }
            $rows[] = $label;
        }

        return $rows === [] ? '(none)' : implode("\n", $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $subjects
     */
    protected function formatSubjectList(array $subjects): string
    {
        $rows = [];
        foreach ($subjects as $s) {
            $code = trim((string) ($s['code'] ?? ''));
            $title = trim((string) ($s['title'] ?? ''));
            $units = $s['units'] ?? null;
            if ($code === '') {
                continue;
            }
            $rows[] = '- '.$code.' - '.$title.($units !== null ? ' ('.$units.' units)' : '');
        }

        return $rows === [] ? '(none)' : implode("\n", $rows);
    }
}
