<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SchoolActivationMailService
{
    public function sendRegistrationApproved(string $email, string $schoolName, string $schoolCode): void
    {
        $apiKey = (string) config('services.brevo.api_key', '');
        if ($apiKey === '') {
            Log::warning('School activation email skipped: BREVO_API_KEY / services.brevo.api_key is empty.', [
                'email' => $email,
                'school_code' => $schoolCode,
            ]);

            return;
        }

        $senderEmail = (string) config('services.brevo.sender_email', 'no-reply@example.com');
        $senderName = (string) config('services.brevo.sender_name', 'Enrollment Desk');
        $subject = 'Your school is now active';

        $loginUrl = route('school.login', ['school_code' => $schoolCode]);

        $html = view('emails.school-registration-activated', [
            'schoolName' => $schoolName,
            'schoolCode' => $schoolCode,
            'loginUrl' => $loginUrl,
        ])->render();

        $text = implode("\n", [
            'Hello,',
            '',
            "Good news: {$schoolName} has been activated on the platform.",
            '',
            "School code: {$schoolCode}",
            '',
            'Sign in to your school admin portal:',
            $loginUrl,
            '',
            'Use the email address and password you chose during registration.',
            '',
            'If you did not register a school, you can ignore this email.',
        ]);

        $payload = [
            'sender' => ['email' => $senderEmail, 'name' => $senderName],
            'to' => [['email' => $email, 'name' => $schoolName]],
            'subject' => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ];

        try {
            $response = Http::withHeaders(['api-key' => $apiKey])
                ->timeout(15)
                ->post('https://api.brevo.com/v3/smtp/email', $payload);

            if (! $response->successful()) {
                Log::warning('School activation email: Brevo API error.', [
                    'email' => $email,
                    'school_code' => $schoolCode,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('School activation email: request failed.', [
                'email' => $email,
                'school_code' => $schoolCode,
                'exception' => $e->getMessage(),
            ]);
        }
    }
}
