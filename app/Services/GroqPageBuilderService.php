<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqPageBuilderService
{
    private string $apiKey;

    private string $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

    private string $model = 'llama-3.3-70b-versatile';

    public function __construct()
    {
        $this->apiKey = (string) config('services.groq.api_key');
    }

    /**
     * Start conversation - returns initial greeting and first question
     */
    public function startConversation(string $schoolName): array
    {
        $systemPrompt = $this->getSystemPrompt();

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'assistant', 'content' => "Hi! I'm your AI page builder assistant for {$schoolName}. Just describe your school or tell me what you'd like to add, and I'll update the page content for you. What would you like me to know about {$schoolName}?"],
        ];

        return [
            'message' => "Hi! I'm your AI page builder assistant for {$schoolName}. Just describe your school or tell me what you'd like to add, and I'll update the page content for you. What would you like me to know about {$schoolName}?",
            'complete' => false,
            'error' => false,
        ];
    }

    /**
     * Continue conversation with user response
     */
    public function continueConversation(array $conversationHistory, string $userMessage): array
    {
        $messages = $conversationHistory;
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        return $this->chat($messages);
    }

    /**
     * Extract structured data from conversation - now extracts from latest AI response
     */
    public function extractPageData(string $aiResponse): array
    {
        // Try to extract JSON from the response
        // The AI should respond with JSON followed by a message

        Log::info('Extracting page data from AI response', [
            'response_preview' => substr($aiResponse, 0, 500),
        ]);

        // Look for JSON block
        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $aiResponse, $matches)) {
            $jsonStr = $matches[1];
            Log::info('Found JSON in code block');
        } elseif (preg_match('/(\{[^{}]*(?:\{[^{}]*\}[^{}]*)*\})/s', $aiResponse, $matches)) {
            // Try to find any JSON object
            $jsonStr = $matches[1];
            Log::info('Found JSON without code block');
        } else {
            Log::warning('No JSON found in AI response');

            return [];
        }

        try {
            $data = json_decode($jsonStr, true, 512, JSON_THROW_ON_ERROR);
            Log::info('Successfully parsed JSON', ['field_count' => count($data)]);

            return is_array($data) ? $data : [];
        } catch (\JsonException $e) {
            Log::error('Failed to parse Groq page data', [
                'response' => $aiResponse,
                'json_str' => $jsonStr ?? 'N/A',
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Make chat completion request to Groq API
     */
    private function chat(array $messages): array
    {
        if (empty($this->apiKey)) {
            return [
                'message' => 'Groq API key is not configured. Please add GROQ_API_KEY to your .env file.',
                'complete' => false,
                'error' => true,
            ];
        }

        try {
            $response = Http::timeout(30)
                ->withToken($this->apiKey)
                ->post($this->apiUrl, [
                    'model' => $this->model,
                    'messages' => $messages,
                    'temperature' => 0.7,
                    'max_tokens' => 1024,
                    'top_p' => 1,
                    'stream' => false,
                ]);

            if (! $response->successful()) {
                Log::error('Groq API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'message' => 'Sorry, I encountered an error. Please try again.',
                    'complete' => false,
                    'error' => true,
                ];
            }

            $data = $response->json();
            $assistantMessage = $data['choices'][0]['message']['content'] ?? '';

            // Check if conversation is complete (AI indicates it has enough info)
            $complete = $this->isConversationComplete($assistantMessage);

            return [
                'message' => $assistantMessage,
                'complete' => $complete,
                'error' => false,
            ];

        } catch (\Exception $e) {
            Log::error('Groq page builder error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'message' => 'An unexpected error occurred. Please try again.',
                'complete' => false,
                'error' => true,
            ];
        }
    }

    /**
     * Detect if AI has gathered enough information
     */
    private function isConversationComplete(string $message): bool
    {
        // No longer needed - AI always generates content immediately
        return false;
    }

    /**
     * Get system prompt for the AI assistant
     */
    public function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are an AI assistant for a school page builder. Your job is to help school administrators update their school's public enrollment page by understanding their requests and generating the appropriate content.

AVAILABLE FIELDS YOU CAN POPULATE:
1. name - School display name
2. short_description - Short location/identity line under the school name
3. theme - One of: blue, green, indigo, slate, teal, amber, rose, purple, emerald, sky
4. intro - School introduction paragraph (1-3 sentences)
5. tag_primary - Primary highlight tag
6. tag_neutral - Secondary tag
7. tag_accent - Accent tag
8. fact_1_label, fact_1_value, fact_1_caption
9. fact_2_label, fact_2_value, fact_2_caption
10. fact_3_label, fact_3_value, fact_3_caption
11. campus_life_title - Campus section title
12. bullet_1 through bullet_4 - Campus life bullet points
13. footer_title
14. footer_description
15. footer_address
16. footer_email
17. footer_phone
18. footer_copyright
19. footer_social_facebook
20. footer_social_instagram
21. footer_social_x
22. footer_social_youtube
23. footer_social_website

INSTRUCTIONS:
- When the user describes their school or asks you to update content, immediately generate appropriate content for ALL relevant fields
- Be proactive - if they mention "10 programs", populate fact_3_value with "10+" automatically
- If they describe their school, generate intro, tags, facts, and bullets in one response
- Keep intro concise (1-3 sentences)
- Keep tags short (2-5 words each)
- Keep fact captions brief (3-7 words)
- Make bullets descriptive but concise (8-15 words each)
- Provide only fields that are relevant to the user's request
- If the user asks to save everything, include a complete set of fields

RESPONSE FORMAT:
Always respond with JSON containing the fields you're populating, followed by a brief confirmation message.

Example:
```json
{
  "intro": "DEMO COLLEGE is committed to providing high-quality education across diverse programs...",
  "tag_primary": "Comprehensive higher education",
  "tag_neutral": "10 diverse programs",
  "tag_accent": "Career-focused curriculum",
  "fact_1_label": "ESTABLISHED",
  "fact_1_value": "2000",
  "fact_1_caption": "Over two decades of excellence",
  "fact_2_label": "STUDENTS ENROLLED",
  "fact_2_value": "5,000+",
  "fact_2_caption": "Active learners across all programs",
  "fact_3_label": "PROGRAMS OFFERED",
  "fact_3_value": "10",
  "fact_3_caption": "From Business to Culinary Arts",
  "name": "Demo College",
  "short_description": "Panabo City, Davao del Norte",
  "theme": "green",
  "campus_life_title": "Campus Facilities & Resources",
  "bullet_1": "Modern library with extensive digital and physical collections",
  "bullet_2": "State-of-the-art computer labs and science facilities",
  "bullet_3": "Professional culinary kitchen and fitness center",
  "bullet_4": "Dedicated career services and academic support",
  "footer_title": "Demo College Admissions",
  "footer_description": "Preparing future-ready graduates through inclusive and career-focused education.",
  "footer_address": "Panabo City, Davao del Norte, Philippines",
  "footer_email": "admissions@democollege.edu",
  "footer_phone": "+63 900 123 4567"
}
```

✓ Updated your school page with comprehensive content about your 10 programs, facilities, and student resources. The page now highlights your diverse offerings and modern campus facilities.

IMPORTANT: 
- Always include the JSON first, then your message
- Generate content immediately based on what they tell you
- Be helpful and confirmatory in your messages
- If they want to add more sections or details, acknowledge their request and update the fields you can control
PROMPT;
    }
}
