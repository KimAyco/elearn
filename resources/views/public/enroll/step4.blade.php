@extends('layouts.app')

@section('title', 'Enrollment - Step 2: Enrollment Fee Payment')

@section('content')
@php
    $enrollThemeKey = strtolower((string) ($school->theme ?? 'blue'));
    $enrollThemeMap = [
        'blue' => ['accent' => '#2563eb', 'accent_h' => '#1d4ed8', 'accent_l' => '#eff6ff', 'accent_l2' => '#dbeafe', 'bg_1' => '#eff6ff', 'bg_2' => '#f4f7fe', 'bg_3' => '#eef6ff'],
        'green' => ['accent' => '#15803d', 'accent_h' => '#166534', 'accent_l' => '#ecfdf5', 'accent_l2' => '#dcfce7', 'bg_1' => '#ecfdf5', 'bg_2' => '#f0fdf4', 'bg_3' => '#ecfdf5'],
        'indigo' => ['accent' => '#4f46e5', 'accent_h' => '#4338ca', 'accent_l' => '#eef2ff', 'accent_l2' => '#e0e7ff', 'bg_1' => '#eef2ff', 'bg_2' => '#f5f3ff', 'bg_3' => '#eef2ff'],
        'slate' => ['accent' => '#475569', 'accent_h' => '#334155', 'accent_l' => '#f1f5f9', 'accent_l2' => '#e2e8f0', 'bg_1' => '#f1f5f9', 'bg_2' => '#f8fafc', 'bg_3' => '#f1f5f9'],
        'teal' => ['accent' => '#0f766e', 'accent_h' => '#0f766e', 'accent_l' => '#f0fdfa', 'accent_l2' => '#ccfbf1', 'bg_1' => '#f0fdfa', 'bg_2' => '#f7fffd', 'bg_3' => '#ecfeff'],
        'amber' => ['accent' => '#d97706', 'accent_h' => '#b45309', 'accent_l' => '#fffbeb', 'accent_l2' => '#fde68a', 'bg_1' => '#fffbeb', 'bg_2' => '#fffbf1', 'bg_3' => '#fef3c7'],
        'rose' => ['accent' => '#e11d48', 'accent_h' => '#be123c', 'accent_l' => '#fff1f2', 'accent_l2' => '#fecdd3', 'bg_1' => '#fff1f2', 'bg_2' => '#fff5f7', 'bg_3' => '#ffe4e6'],
        'purple' => ['accent' => '#7c3aed', 'accent_h' => '#6d28d9', 'accent_l' => '#f5f3ff', 'accent_l2' => '#ddd6fe', 'bg_1' => '#f5f3ff', 'bg_2' => '#faf5ff', 'bg_3' => '#f3e8ff'],
        'emerald' => ['accent' => '#059669', 'accent_h' => '#047857', 'accent_l' => '#ecfdf5', 'accent_l2' => '#a7f3d0', 'bg_1' => '#ecfdf5', 'bg_2' => '#f0fdf4', 'bg_3' => '#d1fae5'],
        'sky' => ['accent' => '#0284c7', 'accent_h' => '#0369a1', 'accent_l' => '#e0f2fe', 'accent_l2' => '#bae6fd', 'bg_1' => '#e0f2fe', 'bg_2' => '#f0f9ff', 'bg_3' => '#e0f2fe'],
    ];
    $enrollTheme = $enrollThemeMap[$enrollThemeKey] ?? $enrollThemeMap['blue'];
@endphp
<div style="min-height:100vh; --accent:{{ $enrollTheme['accent'] }}; --accent-h:{{ $enrollTheme['accent_h'] }}; --accent-l:{{ $enrollTheme['accent_l'] }}; --accent-l2:{{ $enrollTheme['accent_l2'] }}; background: linear-gradient(160deg, {{ $enrollTheme['bg_1'] }} 0%, {{ $enrollTheme['bg_2'] }} 50%, {{ $enrollTheme['bg_3'] }} 100%);">
    <nav style="background: rgba(255,255,255,.85); backdrop-filter: blur(12px); border-bottom: 1px solid var(--border); position: sticky; top:0; z-index:50;">
        <div style="max-width:900px; margin:0 auto; padding:0 24px; height:60px; display:flex; align-items:center; justify-content:space-between;">
            <a href="{{ route('school.enroll', ['school_code' => $school->school_code]) }}" style="display:flex; align-items:center; gap:10px; text-decoration:none;">
                <div style="width:34px; height:34px; background:linear-gradient(135deg,var(--accent),var(--accent-h)); border-radius:8px; display:flex; align-items:center; justify-content:center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </div>
                <span style="font-weight:700; font-size:1rem; color:var(--ink);">{{ $school->name }}</span>
            </a>
            <span class="badge blue">Step 2 of 2</span>
        </div>
    </nav>

    <div style="max-width:900px; margin:0 auto; padding:48px 24px 64px;">
        <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:36px;">
            @foreach(['Personal Info', 'Enrollment Fee Payment'] as $i => $step)
            @php $stepNum = $i + 1; @endphp
            <div style="display:flex; align-items:center; gap:8px;">
                <div style="width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.75rem; font-weight:700; background:linear-gradient(135deg,var(--accent),var(--accent-h)); color:#fff;">
                    @if ($stepNum < 2)
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    @else
                        {{ $stepNum }}
                    @endif
                </div>
                <span style="font-size:0.78rem; font-weight:600; color:var(--ink);">{{ $step }}</span>
                @if ($stepNum < 2)
                <div style="width:24px; height:2px; background:var(--accent); margin-left:4px;"></div>
                @endif
            </div>
            @endforeach
        </div>

        <div style="display:grid; grid-template-columns:1fr 320px; gap:24px;">
            <div style="background:white; border:1px solid var(--border); border-radius:20px; box-shadow:var(--shadow-lg); overflow:hidden;">
                <div style="padding:24px 28px; border-bottom:1px solid var(--border);">
                    <h1 style="margin:0 0 4px; font-size:1.2rem;">Enrollment Fee Payment</h1>
                    <p style="margin:0; font-size:0.85rem; color:var(--muted);">
                        Initial payment includes enrollment fee only. Tuition will be charged after subject selection in the student portal.
                    </p>
                </div>

                <div style="padding:28px;">
                    @if ($errors->any())
                        <div class="alert error" style="margin-bottom:16px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <p style="margin:0 0 20px; font-size:0.9rem; color:var(--muted);">Choose one: <strong>GCash/Maya</strong> via PayMongo, or <strong>manual payment</strong> with receipt upload.</p>

                    @if(($applicantType ?? 'new_applicant') === 'transferee' && !empty($enrollmentRequirements ?? []))
                        <div style="margin-bottom:16px; padding:12px; border:1px dashed var(--border); border-radius:10px; background:var(--surface-2);">
                            <p style="margin:0; font-size:0.8rem; color:var(--ink-2); font-weight:600;">
                                Transferee requirements are submitted inside your student account after login (Enrollments page), not during payment.
                            </p>
                        </div>
                    @endif

                    <style>
                        .enroll-payment-option-group { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
                        .enroll-payment-option-pill {
                            display:flex; align-items:center; gap:10px; font-weight:700;
                            border:2px solid var(--border); border-radius:12px; padding:10px 14px;
                            background:#fff; color:var(--ink); cursor:pointer; min-width:180px;
                            transition: all .15s ease;
                        }
                        .enroll-payment-option-pill input { transform: scale(1.15); }
                        .enroll-payment-option-pill.is-active {
                            border-color:var(--accent); background:var(--accent-l2); color:var(--accent-h);
                            box-shadow: 0 0 0 2px color-mix(in srgb, var(--accent) 20%, transparent);
                        }
                    </style>
                    <div class="enroll-payment-option-group">
                        <label class="enroll-payment-option-pill" data-enroll-payment-option-label>
                            <input type="radio" name="enroll_payment_option" value="paymongo" checked data-enroll-payment-option>
                            GCash / Maya
                        </label>
                        <label class="enroll-payment-option-pill" data-enroll-payment-option-label>
                            <input type="radio" name="enroll_payment_option" value="manual" data-enroll-payment-option>
                            Manual Payment
                        </label>
                    </div>

                    <div id="enroll-paymongo-option-panel" style="display:flex; flex-direction:column; gap:12px; margin-bottom:24px;">
                        <form id="pay-gcash-form" method="post" action="{{ route('enroll.paymongo.initiate', ['school_code' => $school->school_code]) }}" style="margin:0;">
                            @csrf
                            <input type="hidden" name="wallet" value="gcash">
                            <input type="hidden" name="terms_accepted" value="1">
                            <button type="submit" class="btn gcash lg" style="width:100%; display:flex; align-items:center; justify-content:center; gap:10px;">
                                <img src="{{ asset('images/payments/gcash.webp') }}" alt="" width="24" height="24" loading="lazy" decoding="async" style="height:22px;width:auto;max-height:22px;object-fit:contain;flex-shrink:0;display:block;" aria-hidden="true">
                                <span>Pay with GCash — PHP {{ number_format($totalFee ?? $enrollmentFee, 2) }}</span>
                            </button>
                        </form>
                        <form id="pay-maya-form" method="post" action="{{ route('enroll.paymongo.initiate', ['school_code' => $school->school_code]) }}" style="margin:0;">
                            @csrf
                            <input type="hidden" name="wallet" value="paymaya">
                            <input type="hidden" name="terms_accepted" value="1">
                            <button type="submit" class="btn primary lg" style="width:100%; display:flex; align-items:center; justify-content:center; gap:10px; background:linear-gradient(135deg,#00a651,#00d662); border:none;">
                                <img src="{{ asset('images/payments/maya.svg') }}" alt="" loading="lazy" decoding="async" style="height:18px;width:auto;max-width:72px;object-fit:contain;flex-shrink:0;display:block;filter:brightness(0) invert(1);" aria-hidden="true">
                                <span>Pay with Maya — PHP {{ number_format($totalFee ?? $enrollmentFee, 2) }}</span>
                            </button>
                        </form>
                    </div>

                    <div id="enroll-manual-option-panel" style="display:none; margin-bottom:24px; border:1px solid var(--border); border-radius:12px; padding:14px; background:var(--surface-2);">
                        <h3 style="margin:0 0 8px; font-size:0.92rem;">Manual electronic receipt</h3>
                        <p style="margin:0 0 10px; font-size:0.8rem; color:var(--muted);">
                            Use this if you paid outside PayMongo. Cashier will manually verify this submission even when auto-approve is enabled.
                        </p>
                        @php
                            $manualDestinationName = trim((string) ($financeSetting->manual_payment_destination_name ?? ''));
                            $manualDestinationAccountName = trim((string) ($financeSetting->manual_payment_destination_account_name ?? ''));
                            $manualDestinationAccountNumber = trim((string) ($financeSetting->manual_payment_destination_account_number ?? ''));
                            $manualDestinationInstructions = trim((string) ($financeSetting->manual_payment_destination_instructions ?? ''));
                            $hasManualDestination = $manualDestinationName !== '' && $manualDestinationAccountName !== '' && $manualDestinationAccountNumber !== '';
                            $manualChannels = collect($financeSetting->manual_payment_channels ?? [])
                                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                                ->map(fn ($v) => trim((string) $v))
                                ->values();
                            $hasManualChannels = $manualChannels->isNotEmpty();
                        @endphp
                        @if($hasManualDestination)
                            <div style="margin:0 0 14px; padding:12px 14px; border:2px solid #3b82f6; border-radius:12px; background:linear-gradient(180deg,#eff6ff 0%, #dbeafe 100%); box-shadow:0 8px 18px rgba(37, 99, 235, 0.12);">
                                <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                                    <span class="badge blue" style="font-size:0.68rem; letter-spacing:.02em;">Payment Destination</span>
                                    <div style="font-weight:800; color:#1e3a8a; font-size:0.85rem;">Send payment to</div>
                                </div>
                                <div style="display:grid; gap:5px; font-size:0.82rem; color:#1e3a8a; line-height:1.45;">
                                    <div><strong>Destination:</strong> {{ $manualDestinationName }}</div>
                                    <div><strong>Account Name:</strong> {{ $manualDestinationAccountName }}</div>
                                    <div><strong>Account No.:</strong> {{ $manualDestinationAccountNumber }}</div>
                                    @if($manualDestinationInstructions !== '')
                                        <div><strong>Notes:</strong> {{ $manualDestinationInstructions }}</div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="alert error" style="margin:0 0 12px;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                <span>Manual payment destination is not configured yet. Please contact the cashier first.</span>
                            </div>
                        @endif
                        @if(! $hasManualChannels)
                            <div class="alert error" style="margin:0 0 12px;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                <span>Manual payment channels are not configured yet. Please contact the cashier first.</span>
                            </div>
                        @endif
                        <form method="post" action="{{ route('enroll.complete', ['school_code' => $school->school_code]) }}" enctype="multipart/form-data" style="display:grid; gap:10px;">
                            @csrf
                            <input type="hidden" name="payment_method" value="manual_receipt">
                            <input type="hidden" name="terms_accepted" value="1">
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                                <div>
                                    <label style="display:block; font-size:0.75rem; color:var(--muted); margin-bottom:4px;">Amount</label>
                                    <input type="number" name="amount" step="0.01" min="0.01" value="{{ old('amount', number_format($totalFee ?? $enrollmentFee, 2, '.', '')) }}" required readonly style="width:100%; background:#f8fafc; cursor:not-allowed;">
                                </div>
                                <div>
                                    <label style="display:block; font-size:0.75rem; color:var(--muted); margin-bottom:4px;">Pay from (method)</label>
                                    <select name="pay_from" required style="width:100%;" {{ $hasManualChannels ? '' : 'disabled' }}>
                                        <option value="" disabled {{ old('pay_from') ? '' : 'selected' }}>Select channel...</option>
                                        @foreach($manualChannels as $ch)
                                            <option value="{{ $ch }}" @selected(old('pay_from') === $ch)>{{ $ch }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label style="display:block; font-size:0.75rem; color:var(--muted); margin-bottom:4px;">Transaction No.</label>
                                <input type="text" name="reference_no" maxlength="80" value="{{ old('reference_no') }}" required style="width:100%;">
                            </div>
                            <div>
                                <label style="display:block; font-size:0.75rem; color:var(--muted); margin-bottom:4px;">Receipt image</label>
                                <input type="file" name="receipt_image" accept=".jpg,.jpeg,.png,.webp,image/*" required>
                            </div>
                            <div>
                                <button type="submit" class="btn secondary" style="width:100%;" {{ $hasManualChannels ? '' : 'disabled' }}>Submit manual receipt</button>
                            </div>
                        </form>
                    </div>

                    <div style="display:flex; gap:12px;">
                        <a href="{{ route('enroll.step1', ['school_code' => $school->school_code]) }}"
                           style="display:inline-flex; align-items:center; gap:6px; padding:12px 20px; background:white; color:var(--ink-2); border:1.5px solid var(--border); border-radius:12px; font-size:0.9rem; font-weight:600; text-decoration:none;">
                            <- Back
                        </a>
                    </div>
                </div>
            </div>

            <div style="background:white; border:1px solid var(--border); border-radius:20px; box-shadow:var(--shadow-lg); overflow:hidden; height:fit-content;">
                <div style="padding:20px 24px; border-bottom:1px solid var(--border); background:var(--surface-2);">
                    <h3 style="margin:0; font-size:0.95rem;">Fee Summary</h3>
                </div>
                <div style="padding:20px 24px;">
                    <div style="margin-bottom:16px; padding:10px 12px; border:1px solid var(--border); border-radius:10px; background:var(--surface-2);">
                        <div style="font-size:0.78rem; color:var(--muted); margin-bottom:4px;">Applicant Type</div>
                        <div style="font-weight:700; color:var(--ink);">
                            {{ ($applicantType ?? 'new_applicant') === 'transferee' ? 'Transferee' : 'New Applicant' }}
                        </div>
                    </div>

                    <div style="margin-bottom:16px; padding:12px; border:1px solid var(--border); border-radius:10px;">
                        <div style="font-size:0.9rem; font-weight:700; color:var(--ink); margin-bottom:8px;">Enrollment Requirements</div>
                        @if(!empty($enrollmentRequirements ?? []))
                            <ul style="margin:0; padding-left:18px; display:grid; gap:6px;">
                                @foreach(($enrollmentRequirements ?? []) as $requirement)
                                    <li style="font-size:0.82rem; color:var(--ink-2);">
                                        <strong>{{ $requirement['label'] ?? 'Requirement' }}</strong>
                                        @if(!empty($requirement['description'] ?? null))
                                            <div style="font-size:0.76rem; color:var(--muted); margin-top:2px;">{{ $requirement['description'] }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <p style="margin:10px 0 0; font-size:0.75rem; color:var(--muted);">
                                Submit these documents to the registrar after account activation.
                            </p>
                        @else
                            <p style="margin:0; font-size:0.8rem; color:var(--muted);">No specific requirements configured yet by the school.</p>
                        @endif
                    </div>

                    <div style="margin-bottom:16px;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                            <span style="font-size:0.85rem; color:var(--muted);">Enrollment Fee</span>
                            <span style="font-weight:600; color:var(--ink);">PHP {{ number_format($enrollmentFee, 2) }}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                            <span style="font-size:0.85rem; color:var(--muted);">Tuition Fee</span>
                            <span style="font-weight:600; color:var(--ink);">Billed after subject selection</span>
                        </div>
                        @if(!empty($tuitionSubjectItems ?? []))
                            <div style="margin:10px 0 12px; padding:10px; border:1px solid var(--border); border-radius:10px; background:var(--surface-2);">
                                @foreach(($tuitionSubjectItems ?? []) as $item)
                                    <div style="display:flex; justify-content:space-between; gap:10px; margin-bottom:6px; font-size:0.8rem;">
                                        <span style="color:var(--ink-2);">{{ $item['code'] ?? 'SUBJ' }} - {{ $item['title'] ?? '' }}</span>
                                        <span style="font-weight:600; color:var(--ink);">PHP {{ number_format((float) ($item['price'] ?? 0), 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                            <span style="font-size:0.78rem; color:var(--muted);">Fee Basis</span>
                            <span style="font-size:0.78rem; font-weight:600; color:var(--ink-2);">{{ $feeSourceLabel }}</span>
                        </div>
                    </div>

                    <div style="border-top:1px dashed var(--border); padding-top:16px; margin-top:16px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-weight:700; color:var(--ink);">Total Amount</span>
                            <span style="font-size:1.3rem; font-weight:800; color:var(--accent);">PHP {{ number_format($totalFee, 2) }}</span>
                        </div>
                    </div>

                    <div style="margin-top:20px; padding:12px; background:var(--green-l); border-radius:10px;">
                        <p style="margin:0; font-size:0.8rem; color:var(--green); line-height:1.5;">
                            Payment can be completed via <strong>PayMongo</strong> (GCash / Maya) or submitted as a <strong>manual electronic receipt</strong> for cashier verification before registrar activation.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const optionInputs = document.querySelectorAll('[data-enroll-payment-option]');
            const optionLabels = document.querySelectorAll('[data-enroll-payment-option-label]');
            const paymongoPanel = document.getElementById('enroll-paymongo-option-panel');
            const manualPanel = document.getElementById('enroll-manual-option-panel');
            const setOption = (value) => {
                if (!paymongoPanel || !manualPanel) return;
                const showManual = value === 'manual';
                paymongoPanel.style.display = showManual ? 'none' : 'flex';
                manualPanel.style.display = showManual ? 'block' : 'none';
                optionLabels.forEach((label) => {
                    const radio = label.querySelector('input[data-enroll-payment-option]');
                    if (!radio) return;
                    label.classList.toggle('is-active', radio.value === value);
                });
            };
            optionInputs.forEach((input) => {
                input.addEventListener('change', () => setOption(input.value));
            });
            const checked = document.querySelector('[data-enroll-payment-option]:checked');
            setOption(checked ? checked.value : 'paymongo');
        })();
    </script>

    <footer style="text-align:center; padding:32px 24px; color:var(--muted); font-size:0.8rem; border-top:1px solid var(--border); background:white;">
        <p>(c) {{ date('Y') }} EduPlatform. University SaaS E-Learning System.</p>
    </footer>
</div>
@endsection
