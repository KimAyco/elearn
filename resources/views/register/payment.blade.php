@extends('layouts.app')

@section('title', 'School Registration Payment')

@section('content')
<main class="page-body" style="max-width: 920px; margin: 0 auto;">
    <div class="page-header" style="margin-bottom: 18px;">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
            <div class="card-icon green" style="width:34px; height:34px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
            </div>
            <h1 style="margin:0;">School Registration Payment</h1>
        </div>
        <p>Pay with <strong>GCash</strong> or <strong>Maya</strong> via PayMongo. After payment, super admin will activate your school and admin account.</p>
    </div>

    @if($errors->any())
        <div class="alert error" style="margin-bottom:16px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="card mb-16">
        <div class="card-header">
            <h2>
                <div class="card-icon blue">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect>
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                        <path d="M9 14h6"></path>
                        <path d="M9 10h2"></path>
                        <path d="M9 18h5"></path>
                    </svg>
                </div>
                Registration Summary
            </h2>
            <span class="badge {{ $registration->status === 'paid' ? 'green' : 'amber' }}">
                {{ strtoupper($registration->status) }}
            </span>
        </div>

        <div class="grid cols-2">
            <div>
                <div class="text-muted text-xs">School Name</div>
                <div class="fw-700">{{ $registration->name }}</div>
            </div>
            <div>
                <div class="text-muted text-xs">Owner Admin Email</div>
                <div class="fw-700">{{ $registration->email }}</div>
            </div>
            <div>
                <div class="text-muted text-xs">Plan</div>
                <div class="fw-700">{{ $plan->name }} ({{ $plan->months }} months)</div>
            </div>
            <div>
                <div class="text-muted text-xs">Amount to Pay</div>
                <div class="fw-700">PHP {{ number_format($plan->total_price, 2) }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>
                <div class="card-icon amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="14" height="20" x="5" y="2" rx="2" ry="2"></rect>
                        <path d="M12 18h.01"></path>
                    </svg>
                </div>
                Choose payment
            </h2>
        </div>

        <p class="text-muted" style="margin-bottom:14px;">Only <strong>GCash</strong> and <strong>Maya</strong> are available. You will be redirected to PayMongo to authorize the payment.</p>

        @if(empty($paymongoConfigured))
            <div class="alert error" style="margin-bottom:14px;">
                <span>Online payment is not configured on this server. Add <strong>PAYMONGO_SECRET_KEY</strong> to the environment, then try again.</span>
            </div>
        @endif

        <form method="POST" action="{{ route('register.school.payment.confirm', ['registration' => $registration->id, 'token' => request('token')]) }}" style="margin:0; display:flex; flex-direction:column; gap:12px;">
            @csrf
            <label style="display:flex; align-items:flex-start; gap:12px; font-size:16px; line-height:1.5; color:#0f172a; cursor:pointer; padding:10px 12px; border-radius:10px; background:#f8fafc;">
                <input type="checkbox" name="terms_accepted" value="1" style="margin-top:3px; width:18px; height:18px; flex:0 0 auto;" {{ old('terms_accepted') ? 'checked' : '' }} required>
                <span style="display:block;">I agree to pay the amount shown above through PayMongo, and I understand my school will be activated after super admin approval.</span>
            </label>

            <button type="submit" name="payment_method" value="gcash" class="btn gcash" style="width:100%; display:flex; align-items:center; justify-content:center; gap:10px;" @if(empty($paymongoConfigured)) disabled @endif>
                <img src="{{ asset('images/payments/gcash.webp') }}" alt="" width="24" height="24" loading="lazy" decoding="async" style="height:22px;width:auto;max-height:22px;object-fit:contain;flex-shrink:0;display:block;" aria-hidden="true">
                <span>Pay with GCash</span>
            </button>
            <button type="submit" name="payment_method" value="paymaya" class="btn success" style="width:100%; display:flex; align-items:center; justify-content:center; gap:10px; background:#00a651; border-color:#00a651;" @if(empty($paymongoConfigured)) disabled @endif>
                <img src="{{ asset('images/payments/maya.svg') }}" alt="" loading="lazy" decoding="async" style="height:18px;width:auto;max-width:72px;object-fit:contain;flex-shrink:0;display:block;filter:brightness(0) invert(1);" aria-hidden="true">
                <span>Pay with Maya</span>
            </button>
        </form>

        <div style="margin-top:20px;">
            <a href="{{ route('register.school.form') }}" class="btn secondary">Back</a>
        </div>
    </div>
</main>
@endsection
