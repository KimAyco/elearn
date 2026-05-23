@extends('layouts.app')

@section('title', ($isTuitionBreakdown ?? true) ? 'Tuition & term fees — Pay - School Portal' : 'Review Bill & Pay - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'payments', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            @if(session('status'))
                <div class="alert success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="alert error">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @php
                $otherOutstanding = ($otherOutstandingTermBillings ?? collect());
                $termAllRemaining = (float) ($termTotalRemaining ?? $remaining);
                $otherFeesRemaining = max(0.0, $termAllRemaining - (float) $remaining);
                $checkoutPayAmount = $termAllRemaining;
                $requiresFullTermCheckout = abs($termAllRemaining - (float) $remaining) > 0.009;
                $anchorBillingRemaining = (float) $remaining;
            @endphp
            @if($otherOutstanding->isNotEmpty())
                <div class="alert error" id="pr-term-full-pay-alert" style="margin-bottom:14px; align-items:flex-start;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div style="font-size:0.88rem; line-height:1.45;">
                        <strong>All term fees must be paid</strong> before your enrollment can move to payment verified. Use <strong>one</strong> GCash/Maya or manual payment for the amount at the bottom of the page. Uncheck any additional bill you are not paying in this transaction.
                    </div>
                </div>
            @endif

            <div class="card" style="margin-bottom:16px;">
                <div class="card-header">
                    <h2>
                        @if(($isTuitionBreakdown ?? true) && $otherOutstanding->isNotEmpty())
                            Term billing — tuition &amp; other fees
                        @elseif($isTuitionBreakdown ?? true)
                            Tuition &amp; course line items
                        @else
                            Bill details
                        @endif
                    </h2>
                    <span class="badge">Billing #{{ (int) $billing->id }}</span>
                </div>
                @if($isTuitionBreakdown ?? true)
                    <p class="text-muted" style="margin:0 16px 12px; font-size:0.85rem;">
                        @if($otherOutstanding->isNotEmpty())
                            Course line items are your <strong>tuition</strong> for this bill. <strong>Additional billings</strong> for the same term (e.g. miscellaneous fees) are grouped below. You must clear <strong>this tuition bill and every other open bill</strong> for the term—the combined amount still due is summarized at the bottom.
                        @else
                            Line items are courses on this tuition bill. If the school adds other charges for this term, they will appear in this same section; you must settle every open billing for the term to finish enrollment billing.
                        @endif
                    </p>
                @endif
                <div class="table-wrap" style="margin:0;">
                    <table class="pr-billing-table">
                        <thead>
                            <tr>
                                @if($isTuitionBreakdown ?? true)
                                    <th>Subject</th>
                                    <th>Title</th>
                                    <th>Units</th>
                                    <th>Amount</th>
                                @else
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th style="text-align:right;">Amount</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($breakdown ?? collect()) as $row)
                                <tr>
                                    @if($isTuitionBreakdown ?? true)
                                        <td><span class="badge blue">{{ $row['code'] ?? 'N/A' }}</span></td>
                                        <td>{{ $row['title'] ?? '-' }}</td>
                                        <td style="text-align:right;">{{ number_format((float) ($row['units'] ?? 0), 0) }}</td>
                                        <td style="text-align:right; font-weight:600;">₱ {{ number_format((float) ($row['amount'] ?? 0), 2) }}</td>
                                    @else
                                        <td><span class="badge blue">{{ $row['code'] ?? '—' }}</span></td>
                                        <td>{{ $row['title'] ?? '-' }}</td>
                                        <td style="text-align:right; font-weight:600;">₱ {{ number_format((float) ($row['amount'] ?? 0), 2) }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ ($isTuitionBreakdown ?? true) ? 4 : 3 }}"><div class="empty-state"><p>{{ ($isTuitionBreakdown ?? true) ? 'No subjects found for this semester.' : 'No line items for this bill.' }}</p></div></td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                @if($isTuitionBreakdown ?? true)
                                    <td colspan="3" style="text-align:right; font-weight:600;">Total Due</td>
                                @else
                                    <td colspan="2" style="text-align:right; font-weight:600;">Total Due</td>
                                @endif
                                <td style="text-align:right; font-weight:700;">₱ {{ number_format((float) $totalDue, 2) }}</td>
                            </tr>
                            <tr>
                                @if($isTuitionBreakdown ?? true)
                                    <td colspan="3" style="text-align:right;">Amount Paid</td>
                                @else
                                    <td colspan="2" style="text-align:right;">Amount Paid</td>
                                @endif
                                <td style="text-align:right;">₱ {{ number_format((float) $amountPaid, 2) }}</td>
                            </tr>
                            <tr>
                                @if($isTuitionBreakdown ?? true)
                                    <td colspan="3" style="text-align:right;">Remaining on this bill</td>
                                @else
                                    <td colspan="2" style="text-align:right;">Remaining on this bill</td>
                                @endif
                                <td style="text-align:right;">₱ {{ number_format((float) $remaining, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($otherOutstanding->isNotEmpty())
                    <div style="margin:12px 16px 0; padding:14px 14px 4px; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:10px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
                            <h3 style="margin:0; font-size:0.82rem; font-weight:800; letter-spacing:0.04em; text-transform:uppercase; color:#475569;">Additional bills for this term</h3>
                            <span class="badge amber">Optional in checkout</span>
                        </div>
                        <p class="text-muted" style="margin:0 0 12px; font-size:0.85rem;">Check each additional bill to include in this payment. Unchecked rows are skipped for this checkout (you can pay them later). The total below updates automatically.</p>
                        <div class="table-wrap" style="margin:0 0 12px;">
                            <table class="pr-billing-table" id="pr-other-billings-table">
                                <thead>
                                    <tr>
                                        <th style="width:52px;" title="Include in payment">Pay</th>
                                        <th>Description</th>
                                        <th style="text-align:right;">Amount due</th>
                                        <th style="text-align:right;">Paid</th>
                                        <th style="text-align:right;">Remaining</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($otherOutstanding as $ob)
                                        @php $orm = max(0.0, (float) $ob->amount_due - (float) $ob->amount_paid); @endphp
                                        <tr class="pr-other-billing-row" data-billing-id="{{ (int) $ob->id }}" data-remaining="{{ number_format($orm, 2, '.', '') }}">
                                            <td>
                                                <label class="pr-billing-include" title="Include billing #{{ (int) $ob->id }} in this payment" style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                                    <input type="checkbox" class="pr-billing-checkbox" value="{{ (int) $ob->id }}" checked style="width:18px; height:18px; cursor:pointer;">
                                                    <span class="text-muted" style="font-size:0.78rem; font-weight:600;">#{{ (int) $ob->id }}</span>
                                                </label>
                                            </td>
                                            <td>{{ $ob->description ?? '—' }}</td>
                                            <td style="text-align:right;">₱ {{ number_format((float) $ob->amount_due, 2) }}</td>
                                            <td style="text-align:right;">₱ {{ number_format((float) $ob->amount_paid, 2) }}</td>
                                            <td style="text-align:right; font-weight:600;" class="pr-row-remaining">₱ {{ number_format($orm, 2) }}</td>
                                            <td style="text-align:right;">
                                                <a class="btn secondary sm" href="{{ url('/tenant/billing/' . (int) $ob->id . '/review') }}">Pay alone</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if($termAllRemaining > 0.009 || $remaining > 0.009)
                    <div id="pr-checkout-summary" style="margin:16px; margin-top:{{ $otherOutstanding->isNotEmpty() ? '8px' : '12px' }}; padding:14px 16px; background:linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%); border:1px solid #93c5fd; border-radius:10px;" data-anchor-remaining="{{ number_format($anchorBillingRemaining, 2, '.', '') }}" data-term-all-remaining="{{ number_format($termAllRemaining, 2, '.', '') }}" data-other-count="{{ $otherOutstanding->count() }}" data-anchor-billing-id="{{ (int) $billing->id }}">
                        <div style="font-size:0.72rem; font-weight:800; letter-spacing:0.06em; text-transform:uppercase; color:#1e40af; margin-bottom:10px;">Checkout total — selected bills</div>
                        <table style="width:100%; border-collapse:collapse; font-size:0.92rem;">
                            <tbody>
                                <tr>
                                    <td style="padding:6px 0; color:#1e293b;">This bill (#{{ (int) $billing->id }}) — remaining</td>
                                    <td style="padding:6px 0; text-align:right; font-weight:600; color:#0f172a;">₱ {{ number_format((float) $remaining, 2) }}</td>
                                </tr>
                                @if($otherFeesRemaining > 0.009)
                                    <tr id="pr-other-fees-row">
                                        <td style="padding:6px 0; color:#1e293b;" id="pr-other-fees-label">Additional bills included ({{ $otherOutstanding->count() }} {{ $otherOutstanding->count() === 1 ? 'bill' : 'bills' }}) — remaining</td>
                                        <td style="padding:6px 0; text-align:right; font-weight:600; color:#0f172a;" id="pr-other-fees-amount">₱ {{ number_format($otherFeesRemaining, 2) }}</td>
                                    </tr>
                                @endif
                                <tr style="border-top:2px solid #3b82f6;">
                                    <td style="padding:10px 0 4px; font-weight:800; font-size:1rem; color:#0f172a;">Total for this payment</td>
                                    <td style="padding:10px 0 4px; text-align:right; font-weight:800; font-size:1.05rem; color:#1e3a8a;" id="pr-checkout-total">₱ {{ number_format($termAllRemaining, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="text-muted" style="margin:10px 0 0; font-size:0.78rem; line-height:1.4;" id="pr-checkout-note">
                            @if($requiresFullTermCheckout)
                                GCash, Maya, and manual receipt below charge the <strong>selected total</strong> (<span id="pr-checkout-note-amount">₱ {{ number_format($checkoutPayAmount, 2) }}</span>). One payment is split across the checked billings automatically.
                            @else
                                The payment section below applies to <strong>this bill</strong> (#{{ (int) $billing->id }}).
                            @endif
                        </p>
                    </div>
                @endif
            </div>

            <div class="card" style="margin-bottom:16px;">
                <div class="card-header">
                    <h2>Select Payment Option</h2>
                </div>
                <div style="padding:16px;">
                    <p class="text-muted" style="margin-bottom:14px;" id="pr-payment-intro">
                        @if($requiresFullTermCheckout)
                            Pay the <strong>selected balance</strong> (<span class="pr-checkout-amount-display">₱ {{ number_format($checkoutPayAmount, 2) }}</span>) with <strong>GCash/Maya</strong> or <strong>Manual Payment</strong>. Uncheck additional bills above to exclude them from this payment.
                        @else
                            Choose one option: <strong>GCash/Maya</strong> via PayMongo, or <strong>Manual Payment</strong> with receipt upload (this bill #{{ (int) $billing->id }}).
                        @endif
                    </p>
                    <style>
                        .payment-option-group { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
                        .payment-option-pill {
                            display:flex; align-items:center; gap:10px; font-weight:700;
                            border:2px solid #cbd5e1; border-radius:12px; padding:10px 14px;
                            background:#f8fafc; color:#0f172a; cursor:pointer; min-width:180px;
                            transition: all .15s ease;
                        }
                        .payment-option-pill input { transform: scale(1.15); }
                        .payment-option-pill.is-active {
                            border-color:#2563eb; background:#dbeafe; color:#1e3a8a;
                            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
                        }
                    </style>
                    <div class="payment-option-group">
                        <label class="payment-option-pill" data-payment-option-label>
                            <input type="radio" name="payment_option" value="paymongo" checked data-payment-option>
                            GCash / Maya
                        </label>
                        <label class="payment-option-pill" data-payment-option-label>
                            <input type="radio" name="payment_option" value="manual" data-payment-option>
                            Manual Payment
                        </label>
                    </div>

                    <div id="paymongo-option-panel" style="display:flex; flex-direction:column; gap:12px; max-width:320px;">
                        <form method="POST" action="{{ url('/tenant/billing/' . (int) $billing->id . '/pay/paymongo') }}" class="pr-checkout-form" style="margin:0;" data-wallet="gcash">
                            @csrf
                            <input type="hidden" name="wallet" value="gcash">
                            <button class="btn gcash pr-paymongo-submit" type="submit" {{ $checkoutPayAmount <= 0 ? 'disabled' : '' }} style="width:100%; display:flex; align-items:center; justify-content:center; gap:10px;">
                                <img src="{{ asset('images/payments/gcash.webp') }}" alt="" width="24" height="24" loading="lazy" decoding="async" style="height:22px;width:auto;max-height:22px;object-fit:contain;flex-shrink:0;display:block;" aria-hidden="true">
                                <span class="pr-paymongo-label">Pay with GCash — ₱ {{ number_format($checkoutPayAmount, 2) }}</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ url('/tenant/billing/' . (int) $billing->id . '/pay/paymongo') }}" class="pr-checkout-form" style="margin:0;" data-wallet="paymaya">
                            @csrf
                            <input type="hidden" name="wallet" value="paymaya">
                            <button class="btn success pr-paymongo-submit" type="submit" {{ $checkoutPayAmount <= 0 ? 'disabled' : '' }} style="width:100%; display:flex; align-items:center; justify-content:center; gap:10px; background:#00a651; border-color:#00a651;">
                                <img src="{{ asset('images/payments/maya.svg') }}" alt="" loading="lazy" decoding="async" style="height:18px;width:auto;max-width:72px;object-fit:contain;flex-shrink:0;display:block;filter:brightness(0) invert(1);" aria-hidden="true">
                                <span class="pr-paymongo-label">Pay with Maya — ₱ {{ number_format($checkoutPayAmount, 2) }}</span>
                            </button>
                        </form>
                    </div>

                    <div id="manual-option-panel" style="display:none; margin-top:14px;">
                        <p class="text-muted" style="margin:0 0 12px;">
                        If you paid externally, upload your receipt image and payment details below.
                        This method always goes through cashier manual approval, even when auto-approve is enabled.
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
                            <div class="card" style="padding:12px 14px; margin:0 0 12px; border:1px solid #bfdbfe; background:#eff6ff;">
                                <div style="font-weight:700; color:#1e3a8a; margin-bottom:6px;">Send your payment to:</div>
                                <div style="display:grid; gap:4px; font-size:0.88rem;">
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
                                <span>Manual payment destination is not configured yet. Please contact the cashier before sending manual payment.</span>
                            </div>
                        @endif
                        @if(! $hasManualChannels)
                            <div class="alert error" style="margin:0 0 12px;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                <span>Manual payment channels are not configured yet. Please contact the cashier.</span>
                            </div>
                        @endif
                        <form method="POST" action="{{ url('/tenant/billing/' . (int) $billing->id . '/payments') }}" class="pr-checkout-form" enctype="multipart/form-data" style="display:grid; gap:10px; max-width:560px;">
                            @csrf
                            <input type="hidden" name="payment_method" value="manual_receipt">
                            <div>
                                <label style="display:block; font-size:0.82rem; color:var(--muted); margin-bottom:4px;">Amount</label>
                                <input
                                    type="number"
                                    id="pr-manual-amount"
                                    name="amount"
                                    step="0.01"
                                    min="0.01"
                                    value="{{ old('amount', number_format($checkoutPayAmount, 2, '.', '')) }}"
                                    {{ $requiresFullTermCheckout ? 'readonly' : '' }}
                                    required
                                >
                                @if($requiresFullTermCheckout)
                                    <p class="text-muted" style="margin:4px 0 0; font-size:0.75rem;" id="pr-manual-amount-hint">Must match the selected checkout total. One receipt is allocated across checked billings.</p>
                                @endif
                            </div>
                            <div>
                                <label style="display:block; font-size:0.82rem; color:var(--muted); margin-bottom:4px;">Pay from (method/channel)</label>
                                <select name="pay_from" required {{ $hasManualChannels ? '' : 'disabled' }}>
                                    <option value="" disabled {{ old('pay_from') ? '' : 'selected' }}>Select channel...</option>
                                    @foreach($manualChannels as $ch)
                                        <option value="{{ $ch }}" @selected(old('pay_from') === $ch)>{{ $ch }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block; font-size:0.82rem; color:var(--muted); margin-bottom:4px;">Transaction No.</label>
                                <input type="text" name="reference_no" maxlength="80" placeholder="Enter transaction/reference number" value="{{ old('reference_no') }}" required>
                            </div>
                            <div>
                                <label style="display:block; font-size:0.82rem; color:var(--muted); margin-bottom:4px;">Electronic receipt image</label>
                                <input type="file" name="receipt_image" accept=".jpg,.jpeg,.png,.webp,image/*" required>
                            </div>
                            <div>
                                <button class="btn primary pr-manual-submit" type="submit" {{ ($checkoutPayAmount <= 0 || ! $hasManualChannels) ? 'disabled' : '' }}>Submit manual receipt</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <script>
                (function () {
                    const peso = (n) => '₱ ' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const summary = document.getElementById('pr-checkout-summary');
                    const anchorRemaining = summary ? parseFloat(summary.dataset.anchorRemaining || '0') : 0;
                    const termAllRemaining = summary ? parseFloat(summary.dataset.termAllRemaining || '0') : 0;
                    const otherCount = summary ? parseInt(summary.dataset.otherCount || '0', 10) : 0;
                    const hasSelectableOthers = otherCount > 0;

                    const round2 = (n) => Math.round(n * 100) / 100;

                    const getSelectedOtherTotal = () => {
                        let total = 0;
                        document.querySelectorAll('.pr-other-billing-row').forEach((row) => {
                            const cb = row.querySelector('.pr-billing-checkbox');
                            if (!cb || !cb.checked) return;
                            total += parseFloat(row.dataset.remaining || '0');
                        });
                        return total;
                    };

                    const getCheckoutTotal = () => round2(anchorRemaining + getSelectedOtherTotal());

                    const syncCheckoutUi = () => {
                        const total = getCheckoutTotal();
                        const otherTotal = getSelectedOtherTotal();
                        const selectedCount = document.querySelectorAll('.pr-billing-checkbox:checked').length;

                        const totalEl = document.getElementById('pr-checkout-total');
                        if (totalEl) totalEl.textContent = peso(total);

                        const otherAmountEl = document.getElementById('pr-other-fees-amount');
                        const otherLabelEl = document.getElementById('pr-other-fees-label');
                        const otherRow = document.getElementById('pr-other-fees-row');
                        if (otherRow) {
                            otherRow.style.display = otherTotal > 0.009 ? '' : 'none';
                        }
                        if (otherAmountEl) otherAmountEl.textContent = peso(otherTotal);
                        if (otherLabelEl) {
                            otherLabelEl.textContent = selectedCount === 0
                                ? 'Additional bills included — none selected'
                                : `Additional bills included (${selectedCount} ${selectedCount === 1 ? 'bill' : 'bills'}) — remaining`;
                        }

                        document.querySelectorAll('.pr-checkout-amount-display, #pr-checkout-note-amount').forEach((el) => {
                            el.textContent = peso(total);
                        });

                        document.querySelectorAll('.pr-paymongo-label').forEach((el) => {
                            const form = el.closest('form');
                            const wallet = form?.dataset.wallet === 'paymaya' ? 'Maya' : 'GCash';
                            el.textContent = `Pay with ${wallet} — ${peso(total)}`;
                        });

                        const manualAmount = document.getElementById('pr-manual-amount');
                        if (manualAmount) {
                            manualAmount.value = total.toFixed(2);
                            manualAmount.min = total > 0 ? '0.01' : '0';
                            manualAmount.max = total.toFixed(2);
                        }

                        document.querySelectorAll('.pr-paymongo-submit, .pr-manual-submit').forEach((btn) => {
                            btn.disabled = total <= 0.009;
                        });

                        document.querySelectorAll('.pr-other-billing-row').forEach((row) => {
                            row.style.opacity = row.querySelector('.pr-billing-checkbox')?.checked ? '1' : '0.55';
                        });

                        const alertEl = document.getElementById('pr-term-full-pay-alert');
                        if (alertEl && hasSelectableOthers) {
                            alertEl.style.display = Math.abs(total - termAllRemaining) < 0.01 ? '' : 'none';
                        }
                    };

                    const appendIncludedBillingFields = (form) => {
                        form.querySelectorAll('input[name="included_billing_ids[]"], input[name="checkout_billings_specified"]').forEach((el) => el.remove());
                        if (!hasSelectableOthers) {
                            return;
                        }
                        const marker = document.createElement('input');
                        marker.type = 'hidden';
                        marker.name = 'checkout_billings_specified';
                        marker.value = '1';
                        form.appendChild(marker);
                        document.querySelectorAll('.pr-billing-checkbox:checked').forEach((cb) => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'included_billing_ids[]';
                            input.value = cb.value;
                            form.appendChild(input);
                        });
                    };

                    document.querySelectorAll('.pr-billing-checkbox').forEach((cb) => {
                        cb.addEventListener('change', syncCheckoutUi);
                    });

                    document.querySelectorAll('.pr-checkout-form').forEach((form) => {
                        form.addEventListener('submit', () => appendIncludedBillingFields(form));
                    });

                    syncCheckoutUi();

                    const optionInputs = document.querySelectorAll('[data-payment-option]');
                    const optionLabels = document.querySelectorAll('[data-payment-option-label]');
                    const paymongoPanel = document.getElementById('paymongo-option-panel');
                    const manualPanel = document.getElementById('manual-option-panel');
                    const setOption = (value) => {
                        if (!paymongoPanel || !manualPanel) return;
                        const showManual = value === 'manual';
                        paymongoPanel.style.display = showManual ? 'none' : 'flex';
                        manualPanel.style.display = showManual ? 'block' : 'none';
                        optionLabels.forEach((label) => {
                            const radio = label.querySelector('input[data-payment-option]');
                            if (!radio) return;
                            label.classList.toggle('is-active', radio.value === value);
                        });
                    };
                    optionInputs.forEach((input) => {
                        input.addEventListener('change', () => setOption(input.value));
                    });
                    const checked = document.querySelector('[data-payment-option]:checked');
                    setOption(checked ? checked.value : 'paymongo');
                })();
            </script>
        </main>
    </div>
</div>
@endsection

