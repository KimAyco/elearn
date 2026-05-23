@extends('layouts.app')

@section('title', 'Payments - School Portal')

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

            <div data-tabs>
                <div class="tabs payments-tabs-bar">
                    <div class="payments-tabs-nav">
                        <button class="tab-btn active" data-tab="bills">
                            Bills
                            <span class="badge blue" style="font-size:0.65rem; padding:2px 6px;">{{ ($myBilling ?? collect())->count() }}</span>
                        </button>
                        <button class="tab-btn" data-tab="transactions">
                            Transactions
                            @php
                                $txnGroupCount = ($transactions ?? collect())
                                    ->groupBy(fn ($t) => trim((string) ($t->reference_no ?? '')) !== '' ? trim((string) $t->reference_no) : ('solo:'.$t->id))
                                    ->count();
                            @endphp
                            <span class="badge" style="font-size:0.65rem; padding:2px 6px;">{{ $txnGroupCount }}</span>
                        </button>
                    </div>
                    <a
                        class="btn secondary sm payments-soa-btn"
                        href="{{ url('/tenant/payments/statement-of-account') }}"
                        target="_blank"
                        rel="noopener"
                        title="Print statement of account with all your payment transactions"
                    >Print SOA</a>
                </div>

                <div class="tab-panel active" data-panel="bills">
                    <div class="card" style="padding:0; overflow:hidden;">
                        <div class="table-wrap" style="margin:0;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Billing #</th>
                                        <th>Description</th>
                                        <th>Amount Due</th>
                                        <th>Amount Paid</th>
                                        <th>Status</th>
                                        <th>Pay</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($myBilling ?? collect()) as $row)
                                        @php
                                            $billingWorkflow = app(\App\Services\BillingWorkflowService::class);
                                            $displayStatus = $billingWorkflow->studentDisplayPaymentStatus($row);
                                            $amountCovered = $billingWorkflow->studentSubmittedOrVerifiedTotal($row);
                                            $remaining = $billingWorkflow->billingUnallocatedOwed($row);
                                            $termRemaining = (float) (($billingTermRemainingById[(int) $row->id] ?? null) ?? $remaining);
                                            $canPay = $billingWorkflow->studentCanProceedToOnlinePayment($row);
                                            $awaitingConfirmation = $displayStatus === 'paid_unverified';
                                        @endphp
                                        <tr>
                                            <td><span class="badge">#{{ $row->id }}</span></td>
                                            <td>{{ $row->description ?? '-' }}</td>
                                            <td style="font-weight:600;">₱ {{ number_format((float) $row->amount_due, 2) }}</td>
                                            <td>₱ {{ number_format($amountCovered, 2) }}</td>
                                            <td>
                                                <span class="badge {{ in_array($displayStatus, ['verified','paid_unverified','waived'], true) ? ($awaitingConfirmation ? 'amber' : 'green') : '' }}">
                                                    {{ \App\Support\PlatformEnums::billingPaymentStatusLabel($displayStatus) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if(in_array($displayStatus, ['verified', 'waived', 'void'], true))
                                                    <span class="text-muted text-sm">Settled</span>
                                                @elseif($awaitingConfirmation || ! $canPay)
                                                    <span class="text-muted text-sm" title="Payment submitted — awaiting school verification">Awaiting confirmation</span>
                                                @else
                                                    <button type="button" class="btn success sm" data-pay-billing-id="{{ (int) $row->id }}" data-pay-amount="{{ number_format($remaining, 2, '.', '') }}" data-term-remaining="{{ number_format($termRemaining, 2, '.', '') }}">Proceed to Payment</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6"><div class="empty-state"><p>No billing records found.</p></div></td></tr>
                                    @endforelse
                                </tbody>


                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-panel" data-panel="transactions">
                    <div class="card" style="padding:0; overflow:hidden;">
                        <div class="table-wrap" style="margin:0;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Billing</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Receipt</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $txnGroups = collect($transactions ?? [])->groupBy(function ($row) {
                                            $ref = trim((string) ($row->reference_no ?? ''));
                                            return $ref !== '' ? $ref : ('solo:'.$row->id);
                                        });
                                        $txnGIdx = 0;
                                    @endphp
                                    @forelse($txnGroups as $txnGroupRows)
                                        @php
                                            $txnGIdx++;
                                            $txnIsSolo = $txnGroupRows->count() === 1;
                                            $txnFirst = $txnGroupRows->first();
                                        @endphp
                                        @if($txnIsSolo)
                                            @php $t = $txnFirst; @endphp
                                            <tr>
                                                <td style="color:var(--muted); font-size:0.8rem;">{{ $t->id }}</td>
                                                <td style="font-size:0.82rem;">{{ optional($t->created_at)->format('M d, Y') }}</td>
                                                <td>
                                                    <span class="badge">#{{ $t->billing_id }}</span>
                                                    @if(optional($t->billing)->description)
                                                        <div class="text-muted text-sm" style="margin-top:2px;">{{ \Illuminate\Support\Str::limit((string) $t->billing->description, 40) }}</div>
                                                    @endif
                                                </td>
                                                <td style="font-weight:600;">₱ {{ number_format((float) $t->amount, 2) }}</td>
                                                <td style="font-size:0.82rem;">
                                                    <div>{{ strtoupper(str_replace('_', ' ', (string) ($t->payment_method ?? 'online'))) }}</div>
                                                    @if(!empty($t->pay_from))
                                                        <div class="text-muted text-sm">{{ $t->pay_from }}</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($t->status === 'verified')
                                                        <a class="btn sm primary" href="{{ url('/tenant/payments/' . $t->id . '/official-receipt') }}" target="_blank" rel="noopener">Print OR</a>
                                                    @elseif(!empty($t->manual_receipt_path))
                                                        <a class="btn sm secondary" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($t->manual_receipt_path) }}" target="_blank" rel="noopener">View upload</a>
                                                    @else
                                                        <span class="text-muted text-sm">—</span>
                                                    @endif
                                                </td>
                                                <td><span class="badge {{ $t->status === 'verified' ? 'green' : ($t->status === 'rejected' ? 'red' : 'amber') }}">{{ ucfirst((string) $t->status) }}</span></td>
                                            </tr>
                                        @else
                                            @php
                                                $txnTotal = $txnGroupRows->sum('amount');
                                                $txnStatuses = $txnGroupRows->pluck('status')->unique()->values();
                                                $txnStatusLabel = $txnStatuses->count() === 1 ? ucfirst((string) $txnStatuses->first()) : 'Mixed';
                                                $txnStatusClass = $txnStatuses->count() === 1 && $txnStatuses->first() === 'verified' ? 'green' : ($txnStatuses->count() === 1 && $txnStatuses->first() === 'rejected' ? 'red' : 'amber');
                                                $txnAllVerified = $txnGroupRows->every(fn ($r) => (string) $r->status === 'verified');
                                                $txnReceiptRow = $txnGroupRows->first(fn ($r) => !empty($r->manual_receipt_path));
                                                $txnMethods = $txnGroupRows->pluck('payment_method')->filter()->unique()->values();
                                                $txnPayFroms = $txnGroupRows->pluck('pay_from')->filter()->unique()->values();
                                            @endphp
                                            <tr class="student-txn-group-header" data-txn-group="{{ $txnGIdx }}" onclick="studentTxnToggleGroup({{ $txnGIdx }})" style="cursor:pointer; background:#f8fafc;">
                                                <td style="text-align:center; width:28px;">
                                                    <svg class="student-txn-group-icon" data-txn-group="{{ $txnGIdx }}" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="transition:transform .18s; vertical-align:middle;">
                                                        <polyline points="9 18 15 12 9 6"/>
                                                    </svg>
                                                </td>
                                                <td style="font-size:0.82rem;">{{ optional($txnFirst->created_at)->format('M d, Y') }}</td>
                                                <td>
                                                    <span class="badge blue" style="font-size:0.68rem;">{{ $txnGroupRows->count() }} billings · one payment</span>
                                                    <span class="text-muted text-sm" style="display:block; margin-top:2px;">Click to expand billings (each line has more detail)</span>
                                                </td>
                                                <td style="font-weight:700;">₱ {{ number_format((float) $txnTotal, 2) }}</td>
                                                <td style="font-size:0.82rem;">
                                                    @foreach($txnMethods as $pm)
                                                        <div>{{ strtoupper(str_replace('_', ' ', (string) $pm)) }}</div>
                                                    @endforeach
                                                    @foreach($txnPayFroms as $pf)
                                                        <div class="text-muted text-sm">{{ $pf }}</div>
                                                    @endforeach
                                                </td>
                                                <td onclick="event.stopPropagation()">
                                                    @if($txnAllVerified)
                                                        <a class="btn sm primary" href="{{ url('/tenant/payments/' . $txnFirst->id . '/official-receipt') }}" target="_blank" rel="noopener">Print OR</a>
                                                    @elseif($txnReceiptRow)
                                                        <a class="btn sm secondary" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($txnReceiptRow->manual_receipt_path) }}" target="_blank" rel="noopener">View upload</a>
                                                    @else
                                                        <span class="text-muted text-sm">—</span>
                                                    @endif
                                                </td>
                                                <td><span class="badge {{ $txnStatusClass }}">{{ $txnStatusLabel }}</span></td>
                                            </tr>
                                            <tr class="student-txn-group-panel student-txn-group-panel-{{ $txnGIdx }}" style="display:none;">
                                                <td colspan="7" style="padding:0; background:#fbfdff;">
                                                    <div class="student-txn-panel-inner">
                                                        @foreach($txnGroupRows as $t)
                                                            @include('tenant.partials.student-txn-billing-line', [
                                                                'payment' => $t,
                                                                'billingBreakdownById' => $billingBreakdownById ?? [],
                                                            ])
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr><td colspan="7"><div class="empty-state"><p>No transactions yet.</p></div></td></tr>
                                    @endforelse
                                </tbody>

                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>
<style>
    #payment-method-modal[hidden] { display: none !important; }
    #payment-method-modal { backdrop-filter: blur(2px); }
    .pm-dialog { width: 760px; max-width: 96vw; border-radius: 10px; box-shadow: 0 20px 40px rgba(0,0,0,0.25); overflow: hidden; }
    .pm-header { display:flex; align-items:center; justify-content:space-between; }
    .pm-amount { background: var(--mint-1, #e7f8ef); color: var(--green-9, #0f5132); padding:4px 8px; border-radius:20px; font-weight:600; }
    .pm-options { display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-top:6px; }
    .pm-option { display:flex; align-items:center; gap:10px; border:1px solid var(--border, #e5e7eb); padding:12px; border-radius:8px; background:#fff; transition: box-shadow .15s ease, border-color .15s ease; cursor:pointer; }
    .pm-option input { transform: scale(1.1); }
    .pm-option:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); border-color:#c7d2fe; }
    .pm-option.pm-disabled { opacity:.5; cursor:not-allowed; pointer-events:none; }
    .pm-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:16px; }
    .badge.amber { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .payments-tabs-bar {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        border-bottom: none;
    }
    .payments-tabs-nav {
        display: flex;
        gap: 2px;
        flex: 1;
        min-width: 0;
        border-bottom: 2px solid var(--border);
        margin-bottom: -2px;
    }
    .payments-tabs-nav .tab-btn { margin-bottom: -2px; }
    .payments-soa-btn {
        flex-shrink: 0;
        margin-bottom: 6px;
        font-weight: 600;
        letter-spacing: 0.02em;
    }
    .student-txn-panel-inner { padding: 10px 14px 12px; border-top: 1px solid #e2e8f0; }
    .student-txn-line {
        border-bottom: 1px solid #eef2f7;
        font-size: 0.82rem;
    }
    .student-txn-line:last-child { border-bottom: 0; }
    .student-txn-line-header {
        display: grid;
        grid-template-columns: 18px auto 1fr auto auto;
        gap: 8px 12px;
        align-items: center;
        padding: 8px 0;
    }
    .student-txn-line[data-has-detail] .student-txn-line-header { cursor: pointer; }
    .student-txn-line[data-has-detail] .student-txn-line-header:hover { background: #f8fafc; margin: 0 -6px; padding-left: 6px; padding-right: 6px; border-radius: 6px; }
    .student-txn-line-chevron {
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--muted);
        transition: transform .18s ease;
    }
    .student-txn-line.is-expanded .student-txn-line-chevron { transform: rotate(90deg); }
    .student-txn-line-desc { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .student-txn-line-amt { font-weight: 600; white-space: nowrap; }
    .student-txn-line-detail {
        padding: 0 0 10px 30px;
        border-top: 1px dashed #e2e8f0;
        margin-top: -2px;
    }
    .student-txn-line-detail-head {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--muted);
        padding: 8px 0 4px;
    }
    .student-txn-line-subject {
        display: grid;
        grid-template-columns: 4.5rem 1fr 3rem 5.5rem;
        gap: 6px 10px;
        align-items: center;
        padding: 5px 0;
        font-size: 0.78rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .student-txn-line-subject:last-child { border-bottom: 0; }
    .student-txn-subject-code { font-weight: 600; color: var(--ink-2); }
    .student-txn-subject-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--ink-2); }
    .student-txn-subject-amt { font-weight: 600; text-align: right; white-space: nowrap; }
    .student-txn-subject-units { text-align: right; }
    .student-txn-group-header:hover { background: #f1f5f9 !important; }
    tr.student-txn-group-header.is-expanded .student-txn-group-icon { transform: rotate(90deg); }
    @media (max-width: 720px) {
        .student-txn-line-header { grid-template-columns: 18px auto 1fr; grid-template-rows: auto auto; }
        .student-txn-line-amt { grid-column: 3; }
        .student-txn-line-header .badge:last-child { grid-column: 2 / 4; justify-self: start; }
        .student-txn-line-subject { grid-template-columns: 4rem 1fr; }
        .student-txn-subject-units, .student-txn-subject-amt { grid-column: 2; text-align: left; }
    }
</style>
<div id="payment-method-modal" hidden style="position:fixed; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.4); z-index:9999;">
    <div class="card pm-dialog">
        <div class="card-header pm-header">
            <h2 style="margin:0;">Proceed to Payment</h2>
            <span id="payment-modal-amount" class="pm-amount"></span>
        </div>
        <div style="padding:16px;">
            <p id="payment-modal-hint" style="margin:0 0 12px; font-size:0.9rem; color:var(--muted);">Pay online.</p>
            <div class="pm-actions">
                <button type="button" class="btn ghost" id="payment-modal-cancel">Cancel</button>
                <a href="#" class="btn success" id="payment-modal-continue">Proceed to Payment</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function studentTxnToggleGroup(idx) {
        var panel = document.querySelector('.student-txn-group-panel-' + idx);
        var header = document.querySelector('.student-txn-group-header[data-txn-group="' + idx + '"]');
        if (!panel) return;
        var open = panel.style.display === 'none' || panel.style.display === '';
        panel.style.display = open ? 'table-row' : 'none';
        if (header) header.classList.toggle('is-expanded', open);
    }

    function studentTxnToggleLine(headerEl) {
        var line = headerEl && headerEl.closest ? headerEl.closest('.student-txn-line') : null;
        if (!line || !line.hasAttribute('data-has-detail')) return;
        var detail = line.querySelector('.student-txn-line-detail');
        var open = !line.classList.contains('is-expanded');
        line.classList.toggle('is-expanded', open);
        if (detail) detail.hidden = !open;
        if (headerEl.setAttribute) headerEl.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    (function() {
        const modal = document.getElementById('payment-method-modal');
        const btnContinue = document.getElementById('payment-modal-continue');
        const btnCancel = document.getElementById('payment-modal-cancel');
        const amountBadge = document.getElementById('payment-modal-amount');
        let currentBillingId = null;

        if (modal) {
            modal.setAttribute('hidden', 'hidden');
        }

        document.addEventListener('click', function(e) {
            const trigger = e.target.closest('[data-pay-billing-id]');
            if (trigger) {
                currentBillingId = trigger.getAttribute('data-pay-billing-id');
                const rowRemaining = Number(trigger.getAttribute('data-pay-amount') || '0');
                const termTotal = Number(trigger.getAttribute('data-term-remaining') || trigger.getAttribute('data-pay-amount') || '0');
                const hint = document.getElementById('payment-modal-hint');
                amountBadge.textContent = 'Total due this term: ₱ ' + termTotal.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
                if (hint && Math.abs(termTotal - rowRemaining) > 0.02) {
                    hint.innerHTML = 'This term includes <strong>tuition plus other open fees</strong>. You will be charged the <strong>full term total</strong> below (not this row alone). <strong>Pay online</strong>.';
                } else if (hint) {
                    hint.innerHTML = '<strong>Pay online</strong>.';
                }
                btnContinue.setAttribute('href', '/tenant/billing/' + currentBillingId + '/review');
                modal.removeAttribute('hidden');
            }
        });

        btnCancel.addEventListener('click', function() {
            modal.setAttribute('hidden', 'hidden');
            currentBillingId = null;
        });

        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.setAttribute('hidden', 'hidden');
                currentBillingId = null;
            }
        });
    })();
</script>
@endpush
