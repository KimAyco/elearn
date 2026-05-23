<?php

namespace App\Http\Controllers;

use App\Models\SchoolRegistration;
use App\Services\PayMongoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SchoolRegistrationController extends Controller
{
    public function __construct(
        private readonly PayMongoService $payMongoService,
    ) {}

    public function showForm(): View
    {
        return view('register.school_form', [
            'plans' => $this->availablePlans(),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'subdomain' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_months' => ['required', 'integer', 'min:1'],
        ]);

        $emailExistsInUsers = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [Str::lower($payload['email'])])
            ->exists();
        if ($emailExistsInUsers) {
            return back()->withErrors(['email' => 'Email is already used by an existing account.'])->withInput();
        }

        $hasOpenRegistration = SchoolRegistration::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower($payload['email'])])
            ->whereIn('status', ['pending', 'paid'])
            ->exists();
        if ($hasOpenRegistration) {
            return back()->withErrors(['email' => 'A registration for this email is already pending activation.'])->withInput();
        }

        $plans = $this->availablePlans();
        $selectedPlan = $plans->firstWhere('months', (int) $payload['plan_months']);
        if ($selectedPlan === null) {
            return back()->withErrors(['plan_months' => 'Selected subscription plan is not available.'])->withInput();
        }

        $paymentToken = Str::random(48);
        $verificationCode = (string) random_int(100000, 999999);

        $registration = SchoolRegistration::query()->create([
            'name' => $payload['name'],
            'email' => Str::lower($payload['email']),
            'phone' => $payload['phone'] ?? null,
            'address' => $payload['address'] ?? null,
            'subdomain' => isset($payload['subdomain']) && $payload['subdomain'] !== ''
                ? Str::lower($payload['subdomain'])
                : null,
            'plan_months' => (int) $selectedPlan->months,
            'status' => 'pending',
            'auto_approved' => false,
            'metadata' => [
                'admin_password_hash' => Hash::make($payload['password']),
                'plan_name' => $selectedPlan->name,
                'price_per_month' => (float) $selectedPlan->price_per_month,
                'total_price' => (float) $selectedPlan->total_price,
                'payment_token' => $paymentToken,
                'verification_code' => $verificationCode,
                'verification_expires_at' => now()->addMinutes(10)->timestamp,
                'email_verified' => false,
            ],
        ]);

        $this->sendBrevoVerification(
            $payload['email'],
            $payload['name'],
            $verificationCode,
            $registration->id,
            $paymentToken
        );

        return redirect()->route('register.school.verify', [
            'registration' => $registration->id,
            'token' => $paymentToken,
        ])->with('status', 'We sent a verification code to your email.');
    }

    public function verifyEmailForm(Request $request, SchoolRegistration $registration): View
    {
        $this->assertPaymentAccess($request, $registration);

        $meta = (array) ($registration->metadata ?? []);
        $expiresAt = isset($meta['verification_expires_at']) ? \Carbon\Carbon::createFromTimestamp($meta['verification_expires_at']) : null;

        return view('register.verify-email', [
            'registration' => $registration,
            'sent_to' => $registration->email,
            'expires_at' => $expiresAt,
        ]);
    }

    public function verifyEmailSubmit(Request $request, SchoolRegistration $registration): RedirectResponse
    {
        $this->assertPaymentAccess($request, $registration);

        $payload = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $meta = (array) ($registration->metadata ?? []);

        $expired = isset($meta['verification_expires_at']) ? (time() > (int) $meta['verification_expires_at']) : true;
        if ($expired) {
            return back()->withErrors(['code' => 'Code expired. Please resend a new code.'])->withInput();
        }

        if ((string) ($meta['verification_code'] ?? '') !== (string) $payload['code']) {
            return back()->withErrors(['code' => 'Invalid code.'])->withInput();
        }

        $meta['email_verified'] = true;
        $registration->metadata = $meta;
        $registration->save();

        return redirect()->route('register.school.payment', [
            'registration' => $registration->id,
            'token' => $request->query('token', $request->input('token', '')),
        ])->with('status', 'Email verified. You can proceed with payment.');
    }

    public function resendEmailCode(Request $request, SchoolRegistration $registration): RedirectResponse
    {
        $this->assertPaymentAccess($request, $registration);

        $code = (string) random_int(100000, 999999);
        $meta = (array) ($registration->metadata ?? []);
        $meta['verification_code'] = $code;
        $meta['verification_expires_at'] = now()->addMinutes(10)->timestamp;
        $registration->metadata = $meta;
        $registration->save();

        $paymentToken = (string) ($registration->metadata['payment_token'] ?? '');
        $this->sendBrevoVerification($registration->email, $registration->name, $code, $registration->id, $paymentToken);

        return back()->with('status', 'A new code was sent to your email.');
    }

    public function payment(Request $request, SchoolRegistration $registration): View|RedirectResponse
    {
        $this->assertPaymentAccess($request, $registration);

        $meta = (array) ($registration->metadata ?? []);
        $emailVerified = (bool) ($meta['email_verified'] ?? false);

        if (! $emailVerified) {
            return redirect()->route('register.school.verify', [
                'registration' => $registration->id,
                'token' => $request->query('token', ''),
            ]);
        }

        $plan = $this->resolvePlanForRegistration($registration);

        return view('register.payment', [
            'registration' => $registration,
            'plan' => $plan,
            'paymongoConfigured' => (string) config('paymongo.secret_key', '') !== '',
        ]);
    }

    public function confirmPayment(Request $request, SchoolRegistration $registration): RedirectResponse
    {
        $this->assertPaymentAccess($request, $registration);

        $payload = $request->validate([
            'payment_method' => ['required', 'in:gcash,paymaya'],
            'terms_accepted' => ['required', 'accepted'],
        ]);

        if ($registration->status === 'approved') {
            return redirect('/')->with('status', 'This school registration is already approved and active.');
        }

        if ($registration->status === 'paid') {
            return redirect('/')->with('status', 'This registration is already marked as paid.');
        }

        if ((string) config('paymongo.secret_key', '') === '') {
            return back()->withErrors([
                'payment' => 'Online payments are not configured. Set PAYMONGO_SECRET_KEY in the server environment.',
            ])->withInput();
        }

        $plan = $this->resolvePlanForRegistration($registration);
        $totalPrice = (float) $plan->total_price;
        if ($totalPrice <= 0) {
            return back()->withErrors(['payment' => 'Invalid amount for this registration.'])->withInput();
        }

        $wallet = (string) $payload['payment_method'];
        $name = $registration->name;
        $email = $registration->email;
        $phone = $this->normalizePhilippinePhone($registration->phone);

        $token = (string) $request->query('token', $request->input('token', ''));
        $returnUrl = route('register.school.paymongo.return', [
            'registration' => $registration->id,
            'token' => $token,
        ]);

        $sessionIntentKey = 'school_reg_paymongo_intent_'.(int) $registration->id;

        try {
            $amountCentavos = (int) round($totalPrice * 100);
            $description = 'School registration — '.$registration->name;

            $intentResp = $this->payMongoService->createPaymentIntent($amountCentavos, $description);
            $intentId = $intentResp['data']['id'] ?? null;
            if (! $intentId) {
                throw new \RuntimeException('PayMongo did not return a payment intent ID.');
            }

            $request->session()->put($sessionIntentKey, $intentId);
            $request->session()->put($sessionIntentKey.'_wallet', $wallet);
            $request->session()->put($sessionIntentKey.'_amount_centavos', $amountCentavos);

            $pmResp = $this->payMongoService->createEwalletPaymentMethod($wallet, $name, $email, $phone);
            $pmId = $pmResp['data']['id'] ?? null;
            if (! $pmId) {
                throw new \RuntimeException('PayMongo did not return a payment method ID.');
            }

            $attach = $this->payMongoService->attachPaymentMethod($intentId, $pmId, $returnUrl);
            $attrs = $attach['data']['attributes'] ?? [];
            $status = $attrs['status'] ?? '';

            if ($status === 'succeeded') {
                $this->finalizeSchoolRegistrationPayment($registration, $wallet, (string) $intentId, $amountCentavos);
                $request->session()->forget([$sessionIntentKey, $sessionIntentKey.'_wallet', $sessionIntentKey.'_amount_centavos']);

                return redirect('/')
                    ->with('status', 'Payment completed. Your school is now waiting for super admin activation.');
            }

            $redirectUrl = $attrs['next_action']['redirect']['url'] ?? null;
            if ($redirectUrl) {
                return redirect()->away($redirectUrl);
            }

            throw new \RuntimeException('No redirect URL from PayMongo. Status: '.$status);
        } catch (\Throwable $e) {
            report($e);
            $request->session()->forget([$sessionIntentKey, $sessionIntentKey.'_wallet', $sessionIntentKey.'_amount_centavos']);

            return back()->withErrors(['payment' => 'Payment gateway error: '.$e->getMessage()])->withInput();
        }
    }

    public function paymongoReturn(Request $request, SchoolRegistration $registration): RedirectResponse
    {
        $this->assertPaymentAccess($request, $registration);

        if ($registration->status === 'approved') {
            return redirect('/')->with('status', 'This school registration is already approved and active.');
        }

        $sessionIntentKey = 'school_reg_paymongo_intent_'.(int) $registration->id;
        $intentId = (string) $request->session()->get($sessionIntentKey, '');
        $expectedCentavos = (int) $request->session()->get($sessionIntentKey.'_amount_centavos', 0);
        $wallet = (string) $request->session()->get($sessionIntentKey.'_wallet', 'gcash');

        if ($intentId === '') {
            return redirect('/')->with('status', 'Payment session expired or already processed. If you completed payment, contact support with your receipt.');
        }

        try {
            $intent = $this->payMongoService->getPaymentIntent($intentId);
            $status = $intent['data']['attributes']['status'] ?? '';
            if ($status === 'succeeded') {
                $paidCentavos = (int) ($intent['data']['attributes']['amount'] ?? 0);
                if ($expectedCentavos > 0 && $paidCentavos !== $expectedCentavos) {
                    report(new \RuntimeException('PayMongo amount mismatch for school registration '.$registration->id));

                    return redirect('/')->with('error', 'Payment amount did not match. Please contact support.');
                }
                $this->finalizeSchoolRegistrationPayment($registration, $wallet, $intentId, $expectedCentavos ?: $paidCentavos);
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect('/')->with('error', 'Could not verify payment. If you were charged, contact support.');
        } finally {
            $request->session()->forget([$sessionIntentKey, $sessionIntentKey.'_wallet', $sessionIntentKey.'_amount_centavos']);
        }

        if ($registration->fresh()->status !== 'paid') {
            return redirect()->route('register.school.payment', [
                'registration' => $registration->id,
                'token' => (string) $request->query('token', ''),
            ])->with('error', 'Payment was not completed. You can try again.');
        }

        return redirect('/')
            ->with('status', 'Payment completed. Your school is now waiting for super admin activation.');
    }

    private function finalizeSchoolRegistrationPayment(
        SchoolRegistration $registration,
        string $wallet,
        string $intentId,
        int $amountCentavos,
    ): void {
        $meta = (array) ($registration->metadata ?? []);
        $meta['payment_mode'] = 'paymongo';
        $meta['payment_method'] = $wallet;
        $meta['payment_reference'] = $intentId;
        $meta['paid_at'] = now()->toDateTimeString();
        $meta['paid_amount_centavos'] = $amountCentavos;

        $registration->status = 'paid';
        $registration->metadata = $meta;
        $registration->save();
    }

    private function resolvePlanForRegistration(SchoolRegistration $registration): object
    {
        $plans = $this->availablePlans();
        $meta = (array) ($registration->metadata ?? []);
        $plan = $plans->firstWhere('months', (int) $registration->plan_months) ?? (object) [
            'name' => ($meta['plan_name'] ?? 'Custom Plan'),
            'months' => (int) $registration->plan_months,
            'price_per_month' => (float) ($meta['price_per_month'] ?? 0),
            'total_price' => (float) ($meta['total_price'] ?? 0),
        ];

        return $plan;
    }

    private function normalizePhilippinePhone(?string $rawPhone): string
    {
        $rawPhone = (string) $rawPhone;
        $phoneDigits = preg_replace('/\D/', '', $rawPhone);
        if (strlen($phoneDigits) === 10 && str_starts_with($phoneDigits, '9')) {
            return '+63'.$phoneDigits;
        }
        if (strlen($phoneDigits) === 11 && str_starts_with($phoneDigits, '09')) {
            return '+63'.substr($phoneDigits, 1);
        }
        if (strlen($phoneDigits) === 12 && str_starts_with($phoneDigits, '63')) {
            return '+'.$phoneDigits;
        }

        return '+639171234567';
    }

    private function assertPaymentAccess(Request $request, SchoolRegistration $registration): void
    {
        $token = (string) $request->query('token', $request->input('token', ''));
        $expected = (string) ($registration->metadata['payment_token'] ?? '');

        abort_unless($token !== '' && $expected !== '' && hash_equals($expected, $token), 403);
    }

    private function availablePlans(): Collection
    {
        $plans = DB::table('payment_plans')
            ->select(['name', 'months', 'price_per_month', 'total_price'])
            ->orderBy('months')
            ->get()
            ->map(function ($plan) {
                $total = $plan->total_price !== null
                    ? (float) $plan->total_price
                    : ((float) $plan->price_per_month * (int) $plan->months);

                return (object) [
                    'name' => (string) $plan->name,
                    'months' => (int) $plan->months,
                    'price_per_month' => (float) $plan->price_per_month,
                    'total_price' => $total,
                ];
            });

        if ($plans->isNotEmpty()) {
            return $plans->values();
        }

        $pricePerMonth = (float) (DB::table('platform_settings')->value('price_per_month') ?? 1500);

        return collect([3, 6, 12])->map(function (int $months) use ($pricePerMonth): object {
            return (object) [
                'name' => $months.'-Month Plan',
                'months' => $months,
                'price_per_month' => $pricePerMonth,
                'total_price' => $pricePerMonth * $months,
            ];
        });
    }

    private function sendBrevoVerification(string $email, string $name, string $code, int $registrationId, string $paymentToken): void
    {
        $apiKey = (string) config('services.brevo.api_key', '');
        if ($apiKey === '') {
            return;
        }
        $senderEmail = (string) config('services.brevo.sender_email', 'no-reply@example.com');
        $senderName = (string) config('services.brevo.sender_name', 'Enrollment Desk');
        $subject = 'Your School Registration Email Verification Code';
        $expiresInMinutes = 10;

        $verificationUrl = $paymentToken !== ''
            ? route('register.school.verify', ['registration' => $registrationId, 'token' => $paymentToken])
            : null;

        $html = view('emails.school-registration-verification', [
            'recipientName' => $name,
            'code' => $code,
            'expiresInMinutes' => $expiresInMinutes,
            'verificationUrl' => $verificationUrl,
        ])->render();

        $textLines = [
            "Hello {$name},",
            '',
            "Your verification code is {$code}.",
            "This code expires in {$expiresInMinutes} minutes.",
        ];
        $textLines[] = '';
        $textLines[] = 'If you did not start a school registration, you can ignore this email.';
        $text = implode("\n", $textLines);

        $payload = [
            'sender' => ['email' => $senderEmail, 'name' => $senderName],
            'to' => [['email' => $email, 'name' => $name]],
            'subject' => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ];
        try {
            Http::withHeaders(['api-key' => $apiKey])->post('https://api.brevo.com/v3/smtp/email', $payload);
        } catch (\Throwable $e) {
        }
    }
}
