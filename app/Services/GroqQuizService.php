<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqQuizService
{
    protected string $apiKey;

    protected string $baseUrl = 'https://api.groq.com/openai/v1/chat/completions';

    protected string $model = 'llama-3.3-70b-versatile';

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key', '');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->apiKey);
    }

    public function extractTextFromFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();

        try {
            if ($extension === 'pdf' || $mimeType === 'application/pdf') {
                return $this->extractTextFromPdf($file);
            }

            if (in_array($extension, ['doc', 'docx']) || str_contains($mimeType, 'word')) {
                return $this->extractTextFromWord($file);
            }

            if ($extension === 'txt' || $mimeType === 'text/plain') {
                return [
                    'success' => true,
                    'text' => file_get_contents($file->getRealPath()),
                    'type' => 'text',
                ];
            }

            return [
                'success' => false,
                'error' => 'Unsupported file type. Please upload PDF, Word document, or text files.',
            ];
        } catch (\Exception $e) {
            Log::error('File extraction error', ['message' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => 'Failed to extract text from file: '.$e->getMessage(),
            ];
        }
    }

    protected function extractTextFromPdf(UploadedFile $file): array
    {
        $text = '';
        $filePath = $file->getRealPath();

        if (function_exists('exec')) {
            $output = [];
            $tempFile = sys_get_temp_dir().'/'.uniqid('pdf_').'.txt';
            @exec("pdftotext -layout \"{$filePath}\" \"{$tempFile}\" 2>&1", $output, $returnCode);

            if ($returnCode === 0 && file_exists($tempFile)) {
                $text = file_get_contents($tempFile);
                @unlink($tempFile);

                if (! empty(trim($text))) {
                    return [
                        'success' => true,
                        'text' => $text,
                        'type' => 'pdf',
                    ];
                }
            }
        }

        $content = file_get_contents($filePath);

        if (preg_match_all('/\((.*?)\)/', $content, $matches)) {
            $extractedParts = [];
            foreach ($matches[1] as $match) {
                $decoded = $this->decodePdfString($match);
                if (! empty(trim($decoded)) && strlen($decoded) > 1) {
                    $extractedParts[] = $decoded;
                }
            }
            $text = implode(' ', $extractedParts);
        }

        if (! empty(trim($text)) && strlen($text) > 50) {
            return [
                'success' => true,
                'text' => $this->cleanExtractedText($text),
                'type' => 'pdf',
            ];
        }

        return [
            'success' => false,
            'error' => 'Could not extract text from this PDF. It may be scanned/image-based. Please try a text-based PDF or Word document.',
        ];
    }

    protected function decodePdfString(string $str): string
    {
        $str = str_replace(['\\n', '\\r', '\\t'], ["\n", "\r", "\t"], $str);
        $str = preg_replace('/\\\\([0-7]{1,3})/', '', $str);
        $str = stripslashes($str);

        return $str;
    }

    protected function extractTextFromWord(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $filePath = $file->getRealPath();

        if ($extension === 'docx') {
            return $this->extractTextFromDocx($filePath);
        }

        if (function_exists('exec')) {
            $output = [];
            @exec("antiword \"{$filePath}\" 2>&1", $output, $returnCode);

            if ($returnCode === 0 && ! empty($output)) {
                return [
                    'success' => true,
                    'text' => implode("\n", $output),
                    'type' => 'word',
                ];
            }
        }

        return [
            'success' => false,
            'error' => 'Could not extract text from .doc file. Please convert it to .docx format and try again.',
        ];
    }

    protected function extractTextFromDocx(string $filePath): array
    {
        if (! class_exists('ZipArchive')) {
            return [
                'success' => false,
                'error' => 'ZIP extension is not available for Word document processing.',
            ];
        }

        $zip = new \ZipArchive;
        if ($zip->open($filePath) === true) {
            $content = $zip->getFromName('word/document.xml');
            $zip->close();

            if ($content !== false) {
                $text = strip_tags($content);
                $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                $text = preg_replace('/\s+/', ' ', $text);
                $text = trim($text);

                return [
                    'success' => true,
                    'text' => $text,
                    'type' => 'word',
                ];
            }
        }

        return [
            'success' => false,
            'error' => 'Could not read the Word document. The file may be corrupted.',
        ];
    }

    protected function cleanExtractedText(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    public function generateQuizFromDocument(array $params): array
    {
        $documentContent = $params['document_content'] ?? '';
        $mode = $params['mode'] ?? 'context';
        $questionCount = (int) ($params['question_count'] ?? 10);
        $difficulty = $params['difficulty'] ?? 'medium';
        $questionTypes = $params['question_types'] ?? ['multiple_choice'];
        $additionalInstructions = $params['additional_instructions'] ?? '';
        $subjectContext = $params['subject_context'] ?? '';

        if (empty($documentContent)) {
            return [
                'success' => false,
                'error' => 'No document content provided.',
            ];
        }

        $questionTypeStr = implode(' and ', $questionTypes);

        if ($mode === 'extract_questions') {
            return $this->extractQuestionsFromContent($documentContent);
        }

        $systemPrompt = 'You are an expert educational quiz creator. Generate quiz questions based on the provided document content.

IMPORTANT: You must respond with ONLY valid JSON. No explanations, no markdown, no code blocks - just the raw JSON object.

The JSON structure must be:
{
"questions": [
    {
    "type": "multiple_choice",
    "question_text": "The question here?",
    "points": 1,
    "choices": [
        {"text": "Option A", "is_correct": false},
        {"text": "Option B", "is_correct": true},
        {"text": "Option C", "is_correct": false},
        {"text": "Option D", "is_correct": false}
    ]
    },
    {
    "type": "essay",
    "question_text": "Essay question here?",
    "points": 5
    }
]
}

Rules:
- For multiple_choice: exactly 4 choices, exactly one is_correct: true
- For essay: no choices field, higher points (3-5)
- All questions must be based on the provided document content
- Questions should test comprehension and understanding of the material
- Questions should match the specified difficulty level
- Use clear, unambiguous language';

        $userPrompt = "Generate a quiz based on the following document content:\n\n";
        $userPrompt .= "--- DOCUMENT CONTENT ---\n{$documentContent}\n--- END DOCUMENT ---\n\n";
        $userPrompt .= "Quiz specifications:\n";
        $userPrompt .= "- Number of questions: {$questionCount}\n";
        $userPrompt .= "- Difficulty level: {$difficulty}\n";
        $userPrompt .= "- Question types: {$questionTypeStr}\n";

        if (! empty($subjectContext)) {
            $userPrompt .= "- Subject/Course context: {$subjectContext}\n";
        }

        if (! empty($additionalInstructions)) {
            $userPrompt .= "- Additional instructions: {$additionalInstructions}\n";
        }

        $userPrompt .= "\nGenerate questions that test understanding of this content. Respond with ONLY the JSON object.";

        return $this->callGroqApi($systemPrompt, $userPrompt);
    }

    protected function extractQuestionsFromContent(string $content): array
    {
        $systemPrompt = 'You are an expert at analyzing educational documents. The user has provided a document that contains quiz/test questions.

Your task:
1. Extract all questions from the document
2. If questions already have answer choices, preserve them and identify the correct answer
3. If questions do not have answers, create appropriate answer choices with correct answers
4. Format everything as a proper quiz

IMPORTANT: You must respond with ONLY valid JSON. No explanations, no markdown, no code blocks.

The JSON structure must be:
{
"questions": [
    {
    "type": "multiple_choice",
    "question_text": "The question here?",
    "points": 1,
    "choices": [
        {"text": "Option A", "is_correct": false},
        {"text": "Option B", "is_correct": true},
        {"text": "Option C", "is_correct": false},
        {"text": "Option D", "is_correct": false}
    ]
    },
    {
    "type": "essay",
    "question_text": "Essay question here?",
    "points": 5
    }
]
}

Rules:
- Extract ALL questions found in the document
- For multiple choice: exactly 4 choices, exactly one is_correct: true
- If original has fewer than 4 choices, add plausible distractors
- If no correct answer is marked, determine the correct answer based on the content
- For open-ended/essay questions, use type "essay"
- Preserve the original question wording as much as possible';

        $userPrompt = "Extract and process all questions from this document:\n\n";
        $userPrompt .= "--- DOCUMENT CONTENT ---\n{$content}\n--- END DOCUMENT ---\n\n";
        $userPrompt .= 'Extract all questions, provide answers where missing, and format as a quiz. Respond with ONLY the JSON object.';

        return $this->callGroqApi($systemPrompt, $userPrompt);
    }

    public function generateQuiz(array $params): array
    {
        $topic = $params['topic'] ?? 'General Knowledge';
        $questionCount = (int) ($params['question_count'] ?? 5);
        $difficulty = $params['difficulty'] ?? 'medium';
        $questionTypes = $params['question_types'] ?? ['multiple_choice'];
        $additionalInstructions = $params['additional_instructions'] ?? '';
        $subjectContext = $params['subject_context'] ?? '';
        $gradeLevel = $params['grade_level'] ?? '';

        $questionTypeStr = implode(' and ', $questionTypes);

        $systemPrompt = 'You are an expert educational quiz creator. Generate quiz questions that are clear, accurate, and educationally valuable.

IMPORTANT: You must respond with ONLY valid JSON. No explanations, no markdown, no code blocks - just the raw JSON object.

The JSON structure must be:
{
"questions": [
    {
    "type": "multiple_choice",
    "question_text": "The question here?",
    "points": 1,
    "choices": [
        {"text": "Option A", "is_correct": false},
        {"text": "Option B", "is_correct": true},
        {"text": "Option C", "is_correct": false},
        {"text": "Option D", "is_correct": false}
    ]
    },
    {
    "type": "essay",
    "question_text": "Essay question here?",
    "points": 5
    }
]
}

Rules:
- For multiple_choice: exactly 4 choices, exactly one is_correct: true
- For essay: no choices field, higher points (3-5)
- All questions must be factually accurate
- Questions should match the specified difficulty level
- Use clear, unambiguous language';

        $userPrompt = "Generate a quiz with the following specifications:\n\n";
        $userPrompt .= "- Topic: {$topic}\n";
        $userPrompt .= "- Number of questions: {$questionCount}\n";
        $userPrompt .= "- Difficulty level: {$difficulty}\n";
        $userPrompt .= "- Question types: {$questionTypeStr}\n";

        if (! empty($subjectContext)) {
            $userPrompt .= "- Subject/Course context: {$subjectContext}\n";
        }

        if (! empty($gradeLevel)) {
            $userPrompt .= "- Grade/Education level: {$gradeLevel}\n";
        }

        if (! empty($additionalInstructions)) {
            $userPrompt .= "- Additional instructions: {$additionalInstructions}\n";
        }

        $userPrompt .= "\nGenerate the quiz now. Remember: respond with ONLY the JSON object, nothing else.";

        $result = $this->callGroqApi($systemPrompt, $userPrompt);

        if ($result['success']) {
            $result['meta'] = [
                'topic' => $topic,
                'difficulty' => $difficulty,
                'question_count' => count($result['questions']),
            ];
        }

        return $result;
    }

    protected function callGroqApi(string $systemPrompt, string $userPrompt): array
    {
        try {
            $maxLength = 40000;
            if (strlen($userPrompt) > $maxLength) {
                $userPrompt = substr($userPrompt, 0, $maxLength)."\n\n[Content truncated due to length...]";
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(90)->post($this->baseUrl, [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.7,
                'max_tokens' => 4096,
            ]);

            if (! $response->successful()) {
                $errorBody = $response->json();
                $errorMessage = $errorBody['error']['message'] ?? 'Unknown API error';

                Log::error('Groq API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                if ($response->status() === 401) {
                    return [
                        'success' => false,
                        'error' => 'Invalid Groq API key. Please check your GROQ_API_KEY in the .env file.',
                    ];
                }

                if ($response->status() === 429) {
                    return [
                        'success' => false,
                        'error' => 'Rate limit exceeded. Please wait a moment and try again.',
                    ];
                }

                return [
                    'success' => false,
                    'error' => 'API Error: '.$errorMessage,
                ];
            }

            $data = $response->json();
            $content = $data['choices'][0]['message']['content'] ?? '';

            return $this->parseQuizResponse($content);

        } catch (\Exception $e) {
            Log::error('Groq API exception', ['message' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => 'Connection error: '.$e->getMessage(),
            ];
        }
    }

    protected function parseQuizResponse(string $content): array
    {
        $content = trim($content);
        if (str_starts_with($content, '```json')) {
            $content = substr($content, 7);
        } elseif (str_starts_with($content, '```')) {
            $content = substr($content, 3);
        }
        if (str_ends_with($content, '```')) {
            $content = substr($content, 0, -3);
        }
        $content = trim($content);

        $quizData = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Failed to parse Groq response as JSON', [
                'content' => $content,
                'error' => json_last_error_msg(),
            ]);

            return [
                'success' => false,
                'error' => 'Failed to parse AI response. Please try again.',
            ];
        }

        if (! isset($quizData['questions']) || ! is_array($quizData['questions'])) {
            return [
                'success' => false,
                'error' => 'Invalid quiz format received from AI.',
            ];
        }

        $validatedQuestions = $this->validateAndCleanQuestions($quizData['questions']);

        if (empty($validatedQuestions)) {
            return [
                'success' => false,
                'error' => 'No valid questions could be generated. Please try again with a different topic.',
            ];
        }

        return [
            'success' => true,
            'questions' => $validatedQuestions,
        ];
    }

    protected function validateAndCleanQuestions(array $questions): array
    {
        $validated = [];

        foreach ($questions as $index => $q) {
            $type = $q['type'] ?? 'multiple_choice';
            $questionText = trim($q['question_text'] ?? '');
            $points = (int) ($q['points'] ?? ($type === 'essay' ? 5 : 1));

            if (empty($questionText)) {
                continue;
            }

            $cleaned = [
                'type' => in_array($type, ['multiple_choice', 'essay']) ? $type : 'multiple_choice',
                'question_text' => $questionText,
                'points' => max(1, $points),
                'position' => $index,
            ];

            if ($cleaned['type'] === 'multiple_choice') {
                $choices = $q['choices'] ?? [];
                $cleanedChoices = [];
                $hasCorrect = false;

                foreach ($choices as $choice) {
                    $choiceText = trim($choice['text'] ?? '');
                    if (empty($choiceText)) {
                        continue;
                    }
                    $isCorrect = (bool) ($choice['is_correct'] ?? false);
                    if ($isCorrect) {
                        $hasCorrect = true;
                    }
                    $cleanedChoices[] = [
                        'text' => $choiceText,
                        'is_correct' => $isCorrect,
                    ];
                }

                if (count($cleanedChoices) < 2) {
                    continue;
                }

                if (! $hasCorrect && count($cleanedChoices) > 0) {
                    $cleanedChoices[0]['is_correct'] = true;
                }

                $cleaned['choices'] = $cleanedChoices;
            }

            $validated[] = $cleaned;
        }

        return $validated;
    }

    /**
     * Help teachers polish or expand the current add-question draft (Groq).
     *
     * @param  array<string, mixed>  $params
     * @return array{success: bool, draft?: array<string, mixed>, error?: string}
     */
    public function assistManageQuestion(array $params): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'AI is not configured. Add GROQ_API_KEY to your .env file.',
            ];
        }

        $questionType = (string) ($params['question_type'] ?? 'multiple_choice');
        $action = (string) ($params['action'] ?? 'improve');

        $systemPrompt = $this->buildAssistSystemPrompt($action, $questionType);
        $payload = $this->compactDraftForAssist($params);
        $userPrompt = "Current question draft as JSON:\n".json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $userPrompt .= "\n\nRespond with ONLY a single JSON object (no markdown) matching the schema in your instructions.";
        if (! empty($params['user_note'])) {
            $userPrompt .= "\n\nAdditional teacher instruction:\n".trim((string) $params['user_note']);
        }

        return $this->callGroqAssistApi($systemPrompt, $userPrompt, $questionType);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function compactDraftForAssist(array $params): array
    {
        $type = (string) ($params['question_type'] ?? 'multiple_choice');
        $out = [
            'question_type' => $type,
            'question_text' => (string) ($params['question_text'] ?? ''),
            'quiz_title' => $params['quiz_title'] ?? null,
            'subject_context' => $params['subject_context'] ?? null,
        ];

        switch ($type) {
            case 'multiple_choice':
                $out['choices'] = $params['choices'] ?? [];
                $out['correct_choice_index'] = isset($params['correct_choice_index']) ? (int) $params['correct_choice_index'] : null;
                break;
            case 'true_false':
                $out['correct_is_true'] = isset($params['correct_is_true'])
                    ? filter_var($params['correct_is_true'], FILTER_VALIDATE_BOOLEAN)
                    : null;
                break;
            case 'fill_blank':
                $out['blank_answers_text'] = (string) ($params['blank_answers_text'] ?? '');
                break;
            case 'matching':
                $out['matching_left'] = $params['matching_left'] ?? [];
                $out['matching_right'] = $params['matching_right'] ?? [];
                break;
            case 'essay':
            case 'file_response':
                break;
            default:
                break;
        }

        return $out;
    }

    protected function buildAssistSystemPrompt(string $action, string $questionType): string
    {
        $schema = <<<'SCHEMA'
You must respond with ONLY valid JSON — no markdown fences, no commentary. Shape depends on question_type:

- multiple_choice: { "question_text": string, "choices": [ {"text": string, "is_correct": boolean}, ... exactly 4 items ], "hint_for_teacher": string|null }
- true_false: { "question_text": string, "correct_is_true": boolean, "hint_for_teacher": string|null }
- fill_blank: { "question_text": string (must contain one or more ___ placeholders), "blank_answers_text": string (one accepted answer per line, same count as ___ ), "hint_for_teacher": string|null }
- matching: { "question_text": string, "matching_left": string[], "matching_right": string[], same length >= 2, line i pairs with line i, "hint_for_teacher": string|null }
- essay | file_response: { "question_text": string, "hint_for_teacher": string|null }

Rules:
- Preserve factual correctness; improve clarity and classroom appropriateness.
- Do not introduce offensive content.
- hint_for_teacher is optional one short sentence (e.g. pedagogy tip).
SCHEMA;

        $actionGuide = match ($action) {
            'improve' => 'Action: IMPROVE — polish wording and structure. Keep the same correct answer(s) and intent.',
            'distractors' => 'Action: DISTRACTORS — for multiple_choice only: replace incorrect options with stronger, plausible distractors. Keep the correct option text and truth unchanged (same is_correct positions).',
            'matching' => 'Action: MATCHING — produce coherent matching_left and matching_right lists (same length). If the draft is sparse, infer sensible pairs from question_text and context.',
            'fill_blank' => 'Action: FILL_BLANK — align ___ placeholders with blank_answers_text lines; fix grammar.',
            'custom' => 'Action: CUSTOM — follow the teacher\'s additional instruction strictly while respecting JSON schema.',
            default => 'Action: IMPROVE — polish wording while preserving correctness.',
        };

        return "You assist teachers editing LMS quiz questions.\n\n".$schema."\n\n".$actionGuide."\n\nQuestion type for this request: {$questionType}.";
    }

    /**
     * @return array{success: bool, draft?: array<string, mixed>, error?: string}
     */
    protected function callGroqAssistApi(string $systemPrompt, string $userPrompt, string $questionType): array
    {
        try {
            $maxLength = 32000;
            if (strlen($userPrompt) > $maxLength) {
                $userPrompt = substr($userPrompt, 0, $maxLength)."\n\n[Truncated]";
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(90)->post($this->baseUrl, [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.45,
                'max_tokens' => 3072,
            ]);

            if (! $response->successful()) {
                $errorBody = $response->json();
                $errorMessage = $errorBody['error']['message'] ?? 'Unknown API error';

                Log::error('Groq assist API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                if ($response->status() === 401) {
                    return [
                        'success' => false,
                        'error' => 'Invalid Groq API key. Check GROQ_API_KEY in .env.',
                    ];
                }

                if ($response->status() === 429) {
                    return [
                        'success' => false,
                        'error' => 'Rate limit exceeded. Wait a moment and try again.',
                    ];
                }

                return [
                    'success' => false,
                    'error' => 'API Error: '.$errorMessage,
                ];
            }

            $data = $response->json();
            $content = $data['choices'][0]['message']['content'] ?? '';

            $parsed = $this->parseAssistJsonObject($content);
            if (! $parsed['success']) {
                return $parsed;
            }

            $normalized = $this->normalizeAssistDraft($questionType, $parsed['data']);

            if ($normalized['question_text'] === '') {
                $pairsOk = $questionType === 'matching'
                    && isset($normalized['matching_left'], $normalized['matching_right'])
                    && count($normalized['matching_left']) >= 2
                    && count($normalized['matching_left']) === count($normalized['matching_right']);

                if (! $pairsOk) {
                    return [
                        'success' => false,
                        'error' => 'AI returned an empty question. Try again or add more context.',
                    ];
                }
            }

            return [
                'success' => true,
                'draft' => $normalized,
            ];
        } catch (\Exception $e) {
            Log::error('Groq assist exception', ['message' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => 'Connection error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array{success: bool, data?: array<string, mixed>, error?: string}
     */
    protected function parseAssistJsonObject(string $content): array
    {
        $content = trim($content);
        if (str_starts_with($content, '```json')) {
            $content = substr($content, 7);
        } elseif (str_starts_with($content, '```')) {
            $content = substr($content, 3);
        }
        if (str_ends_with($content, '```')) {
            $content = substr($content, 0, -3);
        }
        $content = trim($content);

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Failed to parse Groq assist JSON', [
                'content' => $content,
                'error' => json_last_error_msg(),
            ]);

            return [
                'success' => false,
                'error' => 'Could not parse AI response. Try again.',
            ];
        }

        if (! is_array($data)) {
            return [
                'success' => false,
                'error' => 'Invalid AI response format.',
            ];
        }

        return [
            'success' => true,
            'data' => $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected function normalizeAssistDraft(string $questionType, array $raw): array
    {
        $hint = isset($raw['hint_for_teacher']) ? trim((string) $raw['hint_for_teacher']) : null;
        if ($hint === '') {
            $hint = null;
        }

        $text = trim((string) ($raw['question_text'] ?? ''));

        $out = [
            'question_text' => $text,
            'hint_for_teacher' => $hint,
        ];

        switch ($questionType) {
            case 'multiple_choice':
                $choices = $raw['choices'] ?? [];
                $clean = [];
                foreach ($choices as $c) {
                    $clean[] = [
                        'text' => trim((string) ($c['text'] ?? '')),
                        'is_correct' => (bool) ($c['is_correct'] ?? false),
                    ];
                }
                while (count($clean) < 4) {
                    $clean[] = ['text' => '', 'is_correct' => false];
                }
                $clean = array_slice($clean, 0, 4);

                $nCorrect = count(array_filter($clean, fn ($x) => $x['is_correct']));
                if ($nCorrect !== 1) {
                    foreach ($clean as $i => $row) {
                        $clean[$i]['is_correct'] = false;
                    }
                    $idx = isset($raw['correct_choice_index']) ? (int) $raw['correct_choice_index'] : 0;
                    $idx = max(0, min(3, $idx));
                    $clean[$idx]['is_correct'] = true;
                }

                $out['choices'] = $clean;
                $out['correct_choice_index'] = $this->firstCorrectChoiceIndex($clean);
                break;

            case 'true_false':
                $out['correct_is_true'] = array_key_exists('correct_is_true', $raw)
                    ? (bool) $raw['correct_is_true']
                    : true;
                break;

            case 'fill_blank':
                $out['blank_answers_text'] = trim((string) ($raw['blank_answers_text'] ?? ''));
                break;

            case 'matching':
                $left = [];
                $right = [];
                foreach ($raw['matching_left'] ?? [] as $line) {
                    $left[] = trim((string) $line);
                }
                foreach ($raw['matching_right'] ?? [] as $line) {
                    $right[] = trim((string) $line);
                }
                $left = array_values(array_filter($left, fn ($s) => $s !== ''));
                $right = array_values(array_filter($right, fn ($s) => $s !== ''));
                $n = min(count($left), count($right));
                $left = array_slice($left, 0, $n);
                $right = array_slice($right, 0, $n);
                $out['matching_left'] = $left;
                $out['matching_right'] = $right;
                if ($out['question_text'] === '' && count($left) >= 2 && count($left) === count($right)) {
                    $out['question_text'] = 'Match each item in the first column to the correct item in the second column.';
                }
                break;

            default:
                break;
        }

        return $out;
    }

    /**
     * @param  array<int, array<string, mixed>>  $choices
     */
    protected function firstCorrectChoiceIndex(array $choices): int
    {
        foreach ($choices as $i => $c) {
            if (! empty($c['is_correct'])) {
                return $i;
            }
        }

        return 0;
    }
}
