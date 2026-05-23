@extends('layouts.app')

@section('title', 'Cashier - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'cashier', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">

            @if(session('status'))
                <div
                    id="cashier-toast"
                    class="cashier-toast cashier-toast--success"
                    role="status"
                    aria-live="polite"
                    data-open="1"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                    <button type="button" class="cashier-toast-close" aria-label="Close notification">&times;</button>
                </div>
            @endif
            @if(session('cashier_receipt_url'))
                <div class="card" style="padding:10px 14px; margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; gap:10px;">
                    <span style="font-size:0.92rem; color:var(--ink);">Receipt is ready to print.</span>
                    <a href="{{ session('cashier_receipt_url') }}" target="_blank" rel="noopener" class="btn sm secondary">Print receipt</a>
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

            <div class="cashier-tabs-wrap">
                <div class="cashier-tabs" role="tablist" aria-label="Cashier tabs">
                    <button type="button" class="cashier-tab-btn is-active" data-cashier-tab="verification" role="tab" aria-selected="true">Payment Verification</button>
                    <button type="button" class="cashier-tab-btn" data-cashier-tab="walkin" role="tab" aria-selected="false">Walk-in Payment</button>
                    <button type="button" class="cashier-tab-btn" data-cashier-tab="other" role="tab" aria-selected="false">Other transactions</button>
                </div>
                <a
                    class="btn secondary sm cashier-soa-btn"
                    href="{{ url('/tenant/cashier/statement-of-account') }}"
                    target="_blank"
                    rel="noopener"
                    title="Print statement of account for all school transactions"
                >Print SOA</a>
            </div>

            <div data-cashier-panel="other" style="display:none;">
                <div class="card cashier-other-card" style="padding:14px 16px; margin-bottom:14px;">
                    <p class="text-muted" style="margin:0 0 12px; font-size:0.88rem; line-height:1.45;">
                        Record income that is <strong>not</strong> tied to student billing—facility or gym rentals, venue fees, external contracts, donations, and similar school receipts.
                    </p>
                    <form method="post" action="{{ url('/tenant/cashier/other-transactions') }}" class="cashier-other-form" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px; align-items:end;">
                        @csrf
                        <input type="hidden" name="cashier_tab" value="other">
                        <div class="form-group" style="margin:0; grid-column: 1 / -1;">
                            <label for="other-catalog-item">Product / service <span style="color:#b91c1c;">*</span></label>
                            <select id="other-catalog-item" name="catalog_item_id" class="input" style="width:100%;" required>
                                <option value="">— Select a product/service —</option>
                                @foreach(($cashierCatalogItems ?? collect()) as $item)
                                    <option value="{{ (int) $item->id }}"
                                        data-amount="{{ number_format((float) $item->amount, 2, '.', '') }}"
                                        @selected((string) old('catalog_item_id') === (string) $item->id)
                                    >
                                        {{ $item->name }} — ₱ {{ number_format((float) $item->amount, 2) }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-muted" style="margin:6px 0 0; font-size:0.78rem;">
                                Managed in <strong>Billings → Other transactions catalog</strong>.
                            </p>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label for="other-payer">Payer / organization</label>
                            <input id="other-payer" name="payer_name" type="text" maxlength="255" value="{{ old('payer_name') }}" placeholder="Optional">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label for="other-amount">Amount <span class="text-muted" style="font-weight:500;">(fixed)</span></label>
                            <input id="other-amount" class="input" type="text" value="" readonly aria-readonly="true">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label for="other-payment-type">Payment method</label>
                            <select id="other-payment-type" name="payment_type" class="input" style="width:100%;">
                                <option value="cash" @selected(old('payment_type', 'cash') === 'cash')>Cash</option>
                                <option value="card" @selected(old('payment_type') === 'card')>Card</option>
                                <option value="bank_transfer" @selected(old('payment_type') === 'bank_transfer')>Bank transfer</option>
                                <option value="wallet" @selected(old('payment_type') === 'wallet')>E-wallet</option>
                                <option value="other" @selected(old('payment_type') === 'other')>Other</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label for="other-reference">Reference (optional)</label>
                            <input id="other-reference" name="reference_no" type="text" maxlength="80" value="{{ old('reference_no') }}" placeholder="OR no., deposit slip, etc.">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <button type="submit" class="btn primary" style="width:100%;">Record &amp; print receipt</button>
                        </div>
                    </form>
                </div>
                @if(($otherCashierTransactions ?? collect())->isNotEmpty())
                    <div class="card" style="padding:0; overflow:hidden; margin-bottom:14px;">
                        <div style="padding:12px 16px; border-bottom:1px solid var(--border); font-weight:700; font-size:0.9rem;">Recent other transactions</div>
                        <div class="table-wrap" style="margin:0;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Description</th>
                                        <th>Payer</th>
                                        <th style="text-align:right;">Amount</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($otherCashierTransactions as $ot)
                                        @php
                                            $pmLabel = match ((string) $ot->payment_type) {
                                                'card' => 'Card',
                                                'bank_transfer' => 'Bank transfer',
                                                'wallet' => 'E-wallet',
                                                'other' => 'Other',
                                                default => 'Cash',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="text-muted" style="font-size:0.85rem; white-space:nowrap;">{{ optional($ot->created_at)->format('M j, Y g:i A') }}</td>
                                            <td style="font-weight:600;">{{ $ot->description ?? '—' }}</td>
                                            <td>{{ $ot->payer_name ?? '—' }}</td>
                                            <td style="text-align:right; font-weight:700;">₱ {{ number_format((float) $ot->amount, 2) }}</td>
                                            <td><span class="badge blue">{{ $pmLabel }}</span></td>
                                            <td class="text-muted" style="font-size:0.85rem;">{{ $ot->reference_no ?? '—' }}</td>
                                            <td style="text-align:right;">
                                                <a href="{{ url('/tenant/cashier/payments/' . (int) $ot->id . '/receipt') }}" target="_blank" rel="noopener" class="btn sm secondary">Receipt</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            <div data-cashier-panel="walkin" style="display:none;">
                <div class="card cashier-walkin-card" style="padding:14px 16px; margin-bottom:14px;">
                    <form method="post" action="{{ url('/tenant/cashier/payments') }}" class="cashier-walkin-form">
                        @csrf
                        <input type="hidden" name="cashier_tab" value="walkin">

                        <div class="cashier-walkin-step">
                            <label class="cashier-walkin-label" for="walkin-billing-search"><span class="cashier-walkin-step-num">1</span> Search student</label>
                            <div class="cashier-walkin-search-row">
                                <input
                                    id="walkin-billing-search"
                                    class="input"
                                    type="search"
                                    placeholder="Student name or ID — press Enter to search"
                                    autocomplete="off"
                                >
                                <button id="walkin-search-btn" type="button" class="btn secondary cashier-walkin-search-btn">Search</button>
                            </div>
                            <p id="walkin-billing-filter-help" class="text-muted cashier-walkin-hint">
                                Press Enter or Search, then pick a student below.
                            </p>
                            <div id="walkin-student-results" class="cashier-student-results"></div>
                        </div>

                        <div class="cashier-walkin-step">
                            <label class="cashier-walkin-label" for="walkin-billing-id"><span class="cashier-walkin-step-num">2</span> Select student billing</label>
                            <select id="walkin-billing-id" name="billing_id" class="input cashier-walkin-select" required disabled>
                                <option value="">Search and select a student first</option>
                                @foreach(($walkInBillings ?? collect()) as $billing)
                                    @php $remaining = max((float) $billing->amount_due - (float) $billing->amount_paid, 0.0); @endphp
                                    <option value="{{ $billing->id }}" @selected((string) old('billing_id') === (string) $billing->id)>
                                        #{{ $billing->id }} — {{ $billing->student?->full_name ?? ('Student #' . $billing->student_user_id) }} — Remaining ₱{{ number_format($remaining, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="cashier-walkin-step">
                            <div class="cashier-walkin-fields-row">
                                <div class="form-group cashier-walkin-field">
                                    <label class="cashier-walkin-label" for="walkin-amount"><span class="cashier-walkin-step-num">3</span> Cash amount</label>
                                    <input id="walkin-amount" class="input" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required placeholder="0.00">
                                </div>
                                <div class="form-group cashier-walkin-field">
                                    <label class="cashier-walkin-label" for="walkin-payment-method-display">Payment method</label>
                                    <input id="walkin-payment-method-display" class="input" type="text" value="Cash (walk-in only)" readonly aria-readonly="true">
                                </div>
                                <div class="form-group cashier-walkin-field">
                                    <label class="cashier-walkin-label" for="walkin-reference">Reference <span class="text-muted" style="font-weight:500;">(optional)</span></label>
                                    <input id="walkin-reference" class="input" name="reference_no" type="text" maxlength="80" value="{{ old('reference_no') }}" placeholder="Receipt no., OR no., etc.">
                                </div>
                            </div>
                        </div>

                        <div class="cashier-walkin-actions">
                            <button type="submit" class="btn primary cashier-walkin-submit"><span class="cashier-walkin-step-num">4</span> Record payment &amp; print receipt</button>
                        </div>
                    </form>
                </div>
            </div>

            <div data-cashier-panel="verification">
                {{-- Pending Payment Verifications (fragment updates via JS; keep id stable) --}}
                <div id="cashier-pending-root">
                    @include('tenant.partials.cashier-pending-section')
                </div>

            {{-- Ready for Clearance (grouped by student) --}}
            @include('tenant.partials.cashier-for-clearance-section')

                {{-- Confirmed Payments --}}
                <div id="cashier-confirmed-root">
                    @include('tenant.partials.cashier-confirmed-section')
                </div>
            </div>

        </main>
    </div>
</div>

<div id="cashier-or-modal-backdrop" class="cashier-or-modal-backdrop" role="presentation" hidden>
    <div
        id="cashier-or-modal-dialog"
        class="cashier-or-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cashier-or-modal-title"
        aria-describedby="cashier-or-modal-hint"
    >
        <div class="cashier-or-modal__header">
            <div class="cashier-or-modal__title-wrap">
                <div class="cashier-or-modal__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="9" y1="13" x2="15" y2="13"/>
                        <line x1="9" y1="17" x2="13" y2="17"/>
                    </svg>
                </div>
                <div>
                    <h3 id="cashier-or-modal-title" class="cashier-or-modal__title">Official receipt number</h3>
                    <p class="cashier-or-modal__subtitle">Enter the OR before confirming approval</p>
                </div>
            </div>
            <button type="button" class="cashier-or-modal__close" id="cashier-or-modal-close" aria-label="Close dialog">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div class="cashier-or-modal__body">
            <div id="cashier-or-modal-hint" class="cashier-or-modal__callout">
                Enter the OR number before confirming this approval.
            </div>

            <label for="cashier-or-modal-input" class="cashier-or-modal__label">OR number</label>
            <input
                id="cashier-or-modal-input"
                class="cashier-or-modal__input"
                type="text"
                maxlength="32"
                autocomplete="off"
                placeholder="e.g. OR-2026-001234"
                spellcheck="false"
                inputmode="text"
            >
            <p class="cashier-or-modal__helper">Use letters, numbers, and hyphens only (max 32 characters).</p>
            <p id="cashier-or-modal-error" class="cashier-or-modal__error" role="alert" hidden></p>
        </div>

        <div class="cashier-or-modal__footer">
            <button type="button" class="btn secondary" id="cashier-or-modal-cancel">Cancel</button>
            <button type="button" class="btn success" id="cashier-or-modal-confirm">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                Confirm approval
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $cashierInitialTab = old('cashier_tab');
    if (! in_array($cashierInitialTab, ['verification', 'walkin', 'other'], true)) {
        $cashierInitialTab = session('cashier_active_tab');
    }
    if (! in_array($cashierInitialTab, ['verification', 'walkin', 'other'], true)) {
        $cashierInitialTab = old('billing_id') ? 'walkin' : 'verification';
    }
@endphp
<style>
    /* Keep tab strip above later panel content (stacking / accidental overlap). */
    .cashier-tabs-wrap {
        position: relative;
        z-index: 40;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .cashier-soa-btn {
        flex-shrink: 0;
        margin-left: auto;
        font-weight: 600;
        letter-spacing: 0.02em;
    }

    .cashier-tabs {
        position: relative;
        z-index: 41;
        display: inline-flex;
        gap: 8px;
        background: #eef2ff;
        padding: 6px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }

    .cashier-tab-btn {
        position: relative;
        z-index: 42;
        border: 0;
        background: transparent;
        color: #334155;
        font-size: 0.88rem;
        font-weight: 700;
        padding: 8px 12px;
        border-radius: 8px;
        cursor: pointer;
        pointer-events: auto;
        -webkit-tap-highlight-color: transparent;
    }

    .cashier-tab-btn.is-active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.12);
    }

    .cashier-walkin-card {
        border-left: 4px solid #2563eb;
    }

    .cashier-walkin-form {
        display: flex;
        flex-direction: column;
        gap: 1.35rem;
        max-width: 100%;
    }

    .cashier-walkin-step {
        min-width: 0;
    }

    .cashier-walkin-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 8px;
        letter-spacing: 0.01em;
    }

    .cashier-walkin-step-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 1.35rem;
        height: 1.35rem;
        margin-right: 6px;
        border-radius: 6px;
        background: #e0e7ff;
        color: #3730a3;
        font-size: 0.72rem;
        font-weight: 800;
        vertical-align: middle;
    }

    .cashier-walkin-search-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: stretch;
    }

    .cashier-walkin-search-row .input {
        flex: 1 1 220px;
        min-width: 0;
    }

    .cashier-walkin-search-btn {
        flex: 0 0 auto;
        white-space: nowrap;
        padding: 10px 16px;
    }

    .cashier-walkin-hint {
        margin: 8px 0 0;
        font-size: 0.8rem;
        line-height: 1.4;
    }

    .cashier-walkin-select,
    .cashier-walkin-form .input {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    .cashier-walkin-fields-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 14px 18px;
        align-items: end;
    }

    .cashier-walkin-field {
        margin: 0;
        min-width: 0;
    }

    .cashier-walkin-actions {
        padding-top: 4px;
    }

    .cashier-walkin-submit {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        justify-content: center;
        padding: 12px 18px;
        font-weight: 700;
    }

    .cashier-other-card {
        border-left: 4px solid #059669;
    }

    .cashier-student-results {
        margin-top: 10px;
        max-height: 180px;
        overflow: auto;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
    }

    .cashier-student-result-item {
        width: 100%;
        border: 0;
        background: #fff;
        text-align: left;
        padding: 10px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        gap: 10px;
        align-items: center;
        font-size: 0.86rem;
    }

    .cashier-student-result-item:last-child {
        border-bottom: 0;
    }

    .cashier-row-manual-receipt td {
        background: #fffbeb;
        border-top: 1px solid #fde68a;
        border-bottom: 1px solid #fde68a;
    }

    .cashier-row-manual-receipt td:first-child {
        box-shadow: inset 3px 0 0 #f59e0b;
    }

    .cashier-student-result-item:hover,
    .cashier-student-result-item.is-active {
        background: #eff6ff;
    }

    .cashier-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-end;
        margin-bottom: 16px;
    }

    .cashier-toolbar .form-group {
        min-width: 0;
        flex: 1 1 180px;
    }

    .cashier-toolbar-actions {
        flex: 0 0 auto;
    }

    .cashier-search-btn {
        min-width: 132px;
        justify-content: center;
        height: 40px;
        padding: 9px 14px;
        line-height: 1;
    }

    .cashier-search-btn svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    @media (max-width: 720px) {
        .cashier-toolbar-actions {
            width: auto;
            flex: 0 0 auto;
        }

        .cashier-search-btn {
            width: auto;
            min-width: 120px;
        }
    }

    .cashier-pagination {
        padding: 12px 16px 16px;
        border-top: 1px solid var(--border);
        background: #f9fafb;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    /* Moodle-like numbered pager (no Tailwind dependency) */
    .cashier-pager {
        width: 100%;
        display: flex;
        justify-content: center;
    }

    .cashier-pager-inner {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 6px 10px;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .cashier-pager-step {
        color: #64748b;
        text-decoration: none;
        padding: 4px 2px;
        border: none;
        background: none;
        cursor: pointer;
        font: inherit;
    }

    .cashier-pager-step:hover:not(.disabled) {
        color: #0f172a;
        text-decoration: underline;
    }

    .cashier-pager-step.disabled {
        color: #cbd5e1;
        cursor: default;
        text-decoration: none;
    }

    .cashier-pager-ellipsis {
        color: #94a3b8;
        padding: 0 4px;
        user-select: none;
    }

    .cashier-pager-page {
        min-width: 2rem;
        height: 2rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 6px;
        border-radius: 6px;
        color: #64748b;
        text-decoration: none;
        font-weight: 600;
        transition: background 0.15s, color 0.15s;
    }

    .cashier-pager-page:hover:not(.is-active) {
        background: rgba(14, 165, 233, 0.12);
        color: #0369a1;
    }

    .cashier-pager-page.is-active {
        background: #0ea5e9;
        color: #ffffff;
        box-shadow: 0 1px 3px rgba(14, 165, 233, 0.45);
        cursor: default;
    }

    .section-divider {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 12px;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--muted);
    }
    .section-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--border);
    }

    /* Cashier page: soften visual intensity */
    main.page-body > .card {
        border-radius: var(--radius-lg);
        background: rgba(255,255,255,0.92);
        border: 1px solid rgba(226, 232, 240, 0.95);
        box-shadow: var(--shadow-sm);
    }

    main.page-body table {
        border-collapse: separate;
        border-spacing: 0;
    }

    main.page-body table thead th {
        background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        color: var(--muted);
        font-weight: 800;
        font-size: 0.72rem;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        border-bottom: 1px solid var(--border);
        padding-top: 12px;
        padding-bottom: 12px;
    }

    main.page-body table tbody tr:hover {
        background: rgba(79, 70, 229, 0.04);
    }

    main.page-body table tbody tr.cashier-row-manual-receipt:hover {
        background: #fffef0;
    }

    main.page-body table tbody tr.cashier-row-manual-receipt:hover td {
        background: #fffef0;
    }

    /* Softer badge colors + keep consistent casing */
    main.page-body .badge {
        text-transform: none;
        font-weight: 900;
        border-color: rgba(226,232,240,0.95);
    }

    main.page-body .badge.green  { background: rgba(22,163,74,0.10); color: #15803d; }
    main.page-body .badge.amber  { background: rgba(180,83,9,0.10); color: #b45309; }
    main.page-body .badge.blue   { background: rgba(37,99,235,0.10); color: #2563eb; }
    main.page-body .badge.purple { background: rgba(109,40,217,0.10); color: #6d28d9; }

    .cashier-toast {
        position: fixed;
        top: 18px;
        left: 50%;
        transform: translate(-50%, -14px);
        min-width: 280px;
        max-width: min(92vw, 480px);
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 14px;
        border-radius: 12px;
        border: 1px solid rgba(34, 197, 94, 0.26);
        background: rgba(240, 253, 244, 0.98);
        color: #166534;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.14);
        z-index: 9999;
        opacity: 0;
        pointer-events: none;
        transition: opacity .24s ease, transform .24s ease;
    }

    .cashier-toast svg {
        width: 18px;
        height: 18px;
        flex: 0 0 auto;
    }

    .cashier-toast-close {
        margin-left: auto;
        border: 0;
        background: transparent;
        color: inherit;
        font-size: 1.1rem;
        line-height: 1;
        cursor: pointer;
        opacity: 0.78;
    }

    .cashier-toast[data-open="1"] {
        opacity: 1;
        pointer-events: auto;
        transform: translate(-50%, 0);
    }

    .cashier-or-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 10050;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(15, 23, 42, 0.52);
        backdrop-filter: blur(2px);
    }
    .cashier-or-modal-backdrop.open,
    .cashier-or-modal-backdrop.is-open {
        display: flex !important;
        animation: cashier-or-fade-in 0.2s ease;
    }
    .cashier-or-modal-backdrop[hidden] {
        display: none !important;
    }
    @keyframes cashier-or-fade-in {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes cashier-or-slide-in {
        from { opacity: 0; transform: translateY(10px) scale(0.98); }
        to { opacity: 1; transform: none; }
    }
    .cashier-or-modal {
        width: 100%;
        max-width: 440px;
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.2);
        overflow: hidden;
        animation: cashier-or-slide-in 0.22s ease;
    }
    .cashier-or-modal__header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 20px 20px 16px;
        border-bottom: 1px solid #f1f5f9;
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
    }
    .cashier-or-modal__title-wrap {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
    }
    .cashier-or-modal__icon {
        flex-shrink: 0;
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(22, 163, 74, 0.12);
        color: #15803d;
    }
    .cashier-or-modal__icon svg {
        width: 22px;
        height: 22px;
    }
    .cashier-or-modal__title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }
    .cashier-or-modal__subtitle {
        margin: 4px 0 0;
        font-size: 0.8rem;
        color: #64748b;
        line-height: 1.35;
    }
    .cashier-or-modal__close {
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        color: #64748b;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .cashier-or-modal__close svg {
        width: 18px;
        height: 18px;
    }
    .cashier-or-modal__close:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .cashier-or-modal__body {
        padding: 18px 20px 8px;
    }
    .cashier-or-modal__callout {
        margin: 0 0 16px;
        padding: 12px 14px;
        border-radius: 10px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        font-size: 0.84rem;
        line-height: 1.45;
        font-weight: 500;
    }
    .cashier-or-modal__label {
        display: block;
        margin: 0 0 8px;
        font-size: 0.8rem;
        font-weight: 700;
        color: #334155;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }
    .cashier-or-modal__input {
        display: block;
        width: 100%;
        box-sizing: border-box;
        padding: 12px 14px;
        font-size: 1.05rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #0f172a;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .cashier-or-modal__input::placeholder {
        color: #94a3b8;
        font-weight: 500;
        text-transform: none;
        letter-spacing: normal;
    }
    .cashier-or-modal__input:focus {
        outline: none;
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18);
    }
    .cashier-or-modal__helper {
        margin: 8px 0 0;
        font-size: 0.76rem;
        color: #64748b;
        line-height: 1.4;
    }
    .cashier-or-modal__error {
        margin: 10px 0 0;
        padding: 10px 12px;
        border-radius: 8px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        font-size: 0.82rem;
        line-height: 1.4;
    }
    .cashier-or-modal__error[hidden] {
        display: none !important;
    }
    .cashier-or-modal__footer {
        display: flex;
        flex-direction: row;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 16px 20px 20px;
        border-top: 1px solid #f1f5f9;
        background: #fafbfc;
    }
    .cashier-or-modal__footer .btn {
        min-width: 128px;
        justify-content: center;
        font-weight: 700;
        padding: 10px 16px;
    }
    .cashier-or-modal__footer .btn.success {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .cashier-or-modal__footer .btn.success svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }
    #cashier-pending-root .cashier-actions-cell {
        position: relative;
        z-index: 2;
    }
    #cashier-pending-root .cashier-actions-cell .btn {
        position: relative;
        z-index: 3;
    }
</style>
<script>
    (function () {
        const INPUT_DEBOUNCE_MS = 480;

        /* ── Cashier OR modal (approve / bulk-approve) — bind early, works after AJAX partial reload ── */
        (function initCashierOrModalUi() {
            const orModal = document.getElementById('cashier-or-modal-backdrop');
            const orInput = document.getElementById('cashier-or-modal-input');
            const orHint = document.getElementById('cashier-or-modal-hint');
            const orError = document.getElementById('cashier-or-modal-error');
            const orConfirm = document.getElementById('cashier-or-modal-confirm');
            const orCancel = document.getElementById('cashier-or-modal-cancel');
            const orClose = document.getElementById('cashier-or-modal-close');
            let pendingSubmitForm = null;
            const orPattern = /^[A-Z0-9-]+$/;

            if (orModal && orModal.parentElement !== document.body) {
                document.body.appendChild(orModal);
            }

            const normalizeOr = (value) => String(value || '').trim().toUpperCase().replace(/\s+/g, '');

            const openOrModal = (form, hintText) => {
                if (!orModal || !form) {
                    return;
                }
                pendingSubmitForm = form;
                if (orHint) {
                    orHint.textContent = hintText || 'Enter the OR number before confirming this approval.';
                }
                if (orInput) {
                    orInput.value = '';
                }
                if (orError) {
                    orError.hidden = true;
                    orError.textContent = '';
                }
                orModal.removeAttribute('hidden');
                orModal.classList.add('open', 'is-open');
                orModal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                window.setTimeout(() => {
                    if (!orInput) {
                        return;
                    }
                    orInput.focus();
                    orInput.select();
                }, 60);
            };

            const closeOrModal = () => {
                if (!orModal) {
                    return;
                }
                orModal.classList.remove('open', 'is-open');
                orModal.style.display = 'none';
                orModal.setAttribute('hidden', '');
                document.body.style.overflow = '';
                pendingSubmitForm = null;
            };

            const showOrError = (message) => {
                if (!orError) {
                    return;
                }
                orError.textContent = message;
                orError.hidden = false;
            };

            const submitWithOr = (form) => {
                if (!form || !orInput) {
                    return;
                }
                const normalized = normalizeOr(orInput.value);
                if (normalized === '') {
                    showOrError('Enter the official receipt (OR) number.');
                    orInput.focus();
                    return;
                }
                if (!orPattern.test(normalized)) {
                    showOrError('Use letters, numbers, and hyphens only (max 32 characters).');
                    orInput.focus();
                    return;
                }
                const hidden = form.querySelector('input[name="official_receipt_no"]');
                if (hidden) {
                    hidden.value = normalized;
                }
                closeOrModal();
                form.submit();
            };

            const handleVerifyApply = (btn) => {
                const form = btn.closest('form.cashier-verify-form');
                if (!form) {
                    return;
                }
                const status = form.querySelector('select[name="status"]')?.value;
                if (status === 'rejected') {
                    const hidden = form.querySelector('input[name="official_receipt_no"]');
                    if (hidden) {
                        hidden.value = '';
                    }
                    form.submit();
                    return;
                }
                openOrModal(form, 'Enter the OR number for this payment before approving.');
            };

            const handleBulkApprove = (btn) => {
                const form = btn.closest('form.cashier-bulk-approve-form');
                if (!form) {
                    return;
                }
                const count = btn.getAttribute('data-line-count') || '';
                const student = btn.getAttribute('data-student-name') || 'this student';
                const hint = count
                    ? 'Approve ' + count + ' line(s) for ' + student + ' with one OR number.'
                    : 'Enter the OR number for this grouped approval.';
                openOrModal(form, hint);
            };

            window.cashierVerifyApplyClick = handleVerifyApply;
            window.cashierBulkApproveClick = handleBulkApprove;
            window.cashierCloseOrModal = closeOrModal;

            if (!document.documentElement.dataset.cashierOrUiBound) {
                document.documentElement.dataset.cashierOrUiBound = '1';
                document.addEventListener('click', (e) => {
                    if (!e.target.closest('#cashier-pending-payments-wrap')) {
                        return;
                    }
                    const applyBtn = e.target.closest('.cashier-verify-apply-btn');
                    if (applyBtn) {
                        e.preventDefault();
                        e.stopPropagation();
                        handleVerifyApply(applyBtn);
                        return;
                    }
                    const bulkBtn = e.target.closest('.cashier-bulk-approve-btn');
                    if (bulkBtn) {
                        e.preventDefault();
                        e.stopPropagation();
                        handleBulkApprove(bulkBtn);
                    }
                }, true);
            }

            if (orConfirm && !orConfirm.dataset.cashierOrBound) {
                orConfirm.dataset.cashierOrBound = '1';
                orConfirm.addEventListener('click', () => {
                    if (pendingSubmitForm) {
                        submitWithOr(pendingSubmitForm);
                    }
                });
            }
            if (orCancel && !orCancel.dataset.cashierOrBound) {
                orCancel.dataset.cashierOrBound = '1';
                orCancel.addEventListener('click', closeOrModal);
            }
            if (orClose && !orClose.dataset.cashierOrBound) {
                orClose.dataset.cashierOrBound = '1';
                orClose.addEventListener('click', closeOrModal);
            }
            if (orModal && !orModal.dataset.cashierOrBound) {
                orModal.dataset.cashierOrBound = '1';
                orModal.addEventListener('click', (e) => {
                    if (e.target === orModal) {
                        closeOrModal();
                    }
                });
            }
            if (orInput && !orInput.dataset.cashierOrBound) {
                orInput.dataset.cashierOrBound = '1';
                orInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        if (pendingSubmitForm) {
                            submitWithOr(pendingSubmitForm);
                        }
                    }
                });
            }
            if (!document.documentElement.dataset.cashierOrEscBound) {
                document.documentElement.dataset.cashierOrEscBound = '1';
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && orModal && (orModal.classList.contains('open') || orModal.classList.contains('is-open'))) {
                        closeOrModal();
                    }
                });
            }
        })();

        const debounce = (fn, wait = 300) => {
            let t = null;
            return (...args) => {
                if (t) window.clearTimeout(t);
                t = window.setTimeout(() => fn(...args), wait);
            };
        };

        /**
         * Merge current URL with one toolbar's fields so the other block's filters stay intact.
         * @param {'pending'|'confirmed'} which
         */
        const mergeCashierParams = (form, which) => {
            const merged = new URLSearchParams(window.location.search);
            merged.delete('partial');
            const fd = new FormData(form);
            if (which === 'pending') {
                for (const [k, v] of fd.entries()) {
                    if (k.startsWith('pending_')) merged.set(k, String(v));
                }
                merged.delete('pending_page');
            } else {
                for (const [k, v] of fd.entries()) {
                    if (k.startsWith('confirmed_')) merged.set(k, String(v));
                }
                merged.delete('confirmed_page');
            }
            return merged;
        };

        const replaceHistoryWithoutPartial = (form, which) => {
            const q = mergeCashierParams(form, which);
            const path = form.action + (q.toString() ? '?' + q.toString() : '');
            window.history.replaceState(null, '', path);
        };

        let pendingAbort = null;
        let confirmedAbort = null;

        const captureSearchInputState = (inputId) => {
            const el = document.getElementById(inputId);
            if (!el || el.tagName !== 'INPUT') return null;
            const v = el.value;
            return {
                id: inputId,
                value: v,
                selectionStart: typeof el.selectionStart === 'number' ? el.selectionStart : v.length,
                selectionEnd: typeof el.selectionEnd === 'number' ? el.selectionEnd : v.length,
                keepFocus: document.activeElement === el,
            };
        };

        const applySearchInputState = (state) => {
            if (!state) return;
            const el = document.getElementById(state.id);
            if (!el || el.tagName !== 'INPUT') return;
            el.value = state.value;
            if (!state.keepFocus) return;
            el.focus();
            const len = state.value.length;
            const s = Math.min(state.selectionStart, len);
            const e = Math.min(state.selectionEnd, len);
            try {
                el.setSelectionRange(s, e);
            } catch (err) { /* ignore */ }
        };

        const fetchSection = async (which) => {
            const formId = which === 'pending' ? 'pending-toolbar' : 'confirmed-toolbar';
            const rootId = which === 'pending' ? 'cashier-pending-root' : 'cashier-confirmed-root';
            const inputId = which === 'pending' ? 'pending-search' : 'confirmed-search';
            const form = document.getElementById(formId);
            const root = document.getElementById(rootId);
            if (!form || !root) return;

            const params = mergeCashierParams(form, which);
            params.set('partial', which);

            const url = form.action + '?' + params.toString();
            const ac = new AbortController();
            if (which === 'pending') {
                if (pendingAbort) pendingAbort.abort();
                pendingAbort = ac;
            } else {
                if (confirmedAbort) confirmedAbort.abort();
                confirmedAbort = ac;
            }

            try {
                const res = await fetch(url, {
                    signal: ac.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html',
                    },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const html = await res.text();
                const searchState = captureSearchInputState(inputId);
                root.innerHTML = html;
                replaceHistoryWithoutPartial(document.getElementById(formId), which);
                applySearchInputState(searchState);
            } catch (err) {
                if (err && err.name === 'AbortError') return;
            }
        };

        const fetchPending = () => fetchSection('pending');
        const fetchConfirmed = () => fetchSection('confirmed');
        const fetchPendingDebounced = debounce(fetchPending, INPUT_DEBOUNCE_MS);
        const fetchConfirmedDebounced = debounce(fetchConfirmed, INPUT_DEBOUNCE_MS);
        const CASHIER_TAB_IDS = ['verification', 'walkin', 'other'];
        const tabNav = document.querySelector('.cashier-tabs');
        const tabButtons = tabNav
            ? Array.from(tabNav.querySelectorAll('button.cashier-tab-btn[data-cashier-tab]'))
            : [];
        const tabPanels = Array.from(document.querySelectorAll('[data-cashier-panel]'));
        let defaultTab = @json($cashierInitialTab);
        if (!CASHIER_TAB_IDS.includes(defaultTab)) {
            defaultTab = 'verification';
        }
        const activateTab = (rawId) => {
            const tabId = CASHIER_TAB_IDS.includes(rawId) ? rawId : 'verification';
            tabButtons.forEach((btn) => {
                const active = btn.getAttribute('data-cashier-tab') === tabId;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            tabPanels.forEach((panel) => {
                const show = panel.getAttribute('data-cashier-panel') === tabId;
                panel.style.display = show ? '' : 'none';
            });
        };

        if (tabButtons.length > 0 && tabPanels.length > 0) {
            tabButtons.forEach((btn) => {
                btn.addEventListener(
                    'click',
                    (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        activateTab(btn.getAttribute('data-cashier-tab'));
                    },
                    true,
                );
            });
            activateTab(defaultTab);
        }

        document.body.addEventListener('input', (e) => {
            if (e.target && e.target.id === 'pending-search') fetchPendingDebounced();
            if (e.target && e.target.id === 'confirmed-search') fetchConfirmedDebounced();
        });

        document.body.addEventListener('search', (e) => {
            if (e.target && e.target.id === 'pending-search') fetchPending();
            if (e.target && e.target.id === 'confirmed-search') fetchConfirmed();
        });

        document.body.addEventListener('change', (e) => {
            const t = e.target;
            if (!t || !t.id) return;
            if (t.id === 'pending-type' || t.id === 'pending-sort') fetchPending();
            if (t.id === 'confirmed-type' || t.id === 'confirmed-sort') fetchConfirmed();
        });

        document.body.addEventListener('submit', (e) => {
            const f = e.target;
            if (!f || (f.id !== 'pending-toolbar' && f.id !== 'confirmed-toolbar')) return;
            e.preventDefault();
            if (f.id === 'pending-toolbar') fetchPending();
            else fetchConfirmed();
        });

        const toast = document.getElementById('cashier-toast');
        if (toast) {
            const closeBtn = toast.querySelector('.cashier-toast-close');
            const closeToast = () => {
                toast.dataset.open = '0';
            };
            if (closeBtn) closeBtn.addEventListener('click', closeToast);
            window.setTimeout(closeToast, 3600);
        }

        const walkInSearch = document.getElementById('walkin-billing-search');
        const walkInSelect = document.getElementById('walkin-billing-id');
        const walkInHelp = document.getElementById('walkin-billing-filter-help');
        const walkInSearchBtn = document.getElementById('walkin-search-btn');
        const walkInStudentResults = document.getElementById('walkin-student-results');
        if (walkInSearch && walkInSelect && walkInStudentResults) {
            @php
                $walkInBillingPayload = ($walkInBillings ?? collect())->map(function ($billing) {
                    $remaining = max((float) $billing->amount_due - (float) $billing->amount_paid, 0.0);
                    $name = (string) ($billing->student?->full_name ?? ('Student #' . (int) $billing->student_user_id));

                    return [
                        'billing_id' => (int) $billing->id,
                        'student_user_id' => (int) $billing->student_user_id,
                        'student_name' => $name,
                        'student_email' => (string) ($billing->student?->email ?? ''),
                        'remaining' => (float) $remaining,
                        'label' => '#' . (int) $billing->id . ' - ' . $name . ' - Remaining: ₱ ' . number_format($remaining, 2),
                    ];
                })->values();
            @endphp
            const seedWalkInBillings = @json($walkInBillingPayload);

            const studentsMap = new Map();
            const rebuildStudentsMapFromBillings = (billings) => {
                studentsMap.clear();
                (billings || []).forEach((row) => {
                    const key = String(row.student_user_id);
                    if (!studentsMap.has(key)) {
                        studentsMap.set(key, {
                            student_user_id: row.student_user_id,
                            student_name: row.student_name,
                            student_email: row.student_email || '',
                            billings: [],
                        });
                    }
                    studentsMap.get(key).billings.push(row);
                });
            };
            rebuildStudentsMapFromBillings(seedWalkInBillings);

            let selectedStudentId = null;

            const renderBillingOptionsForStudent = (studentId) => {
                const student = studentsMap.get(String(studentId));
                walkInSelect.innerHTML = '';
                if (!student) {
                    walkInSelect.disabled = true;
                    walkInSelect.innerHTML = '<option value="">Search and select student first</option>';
                    return;
                }

                walkInSelect.disabled = false;
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Select billing for ' + student.student_name;
                walkInSelect.appendChild(placeholder);

                student.billings.forEach((bill) => {
                    const opt = document.createElement('option');
                    opt.value = String(bill.billing_id);
                    opt.textContent = bill.label;
                    if (String("{{ old('billing_id') }}") === String(bill.billing_id)) {
                        opt.selected = true;
                    }
                    walkInSelect.appendChild(opt);
                });
            };

            const renderStudentResults = (query) => {
                const q = (query || '').trim().toLowerCase();
                walkInStudentResults.innerHTML = '';
                selectedStudentId = null;
                renderBillingOptionsForStudent(null);

                if (!q) {
                    if (walkInHelp) walkInHelp.textContent = 'Enter student name then press Enter.';
                    return;
                }

                const matches = Array.from(studentsMap.values()).filter((student) => {
                    const haystack = `${student.student_name} ${student.student_email} ${student.student_user_id}`.toLowerCase();
                    return haystack.includes(q);
                }).slice(0, 30);

                if (matches.length === 0) {
                    if (walkInHelp) walkInHelp.textContent = 'No students found for your search.';
                    return;
                }

                matches.forEach((student) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'cashier-student-result-item';
                    btn.dataset.studentId = String(student.student_user_id);
                    btn.innerHTML = `<span><strong>${student.student_name}</strong><br><span class="text-muted">ID: ${student.student_user_id}${student.student_email ? ' • ' + student.student_email : ''}</span></span><span class="badge">${student.billings.length} bill(s)</span>`;
                    btn.addEventListener('click', () => {
                        selectedStudentId = student.student_user_id;
                        Array.from(walkInStudentResults.querySelectorAll('.cashier-student-result-item')).forEach((el) => el.classList.remove('is-active'));
                        btn.classList.add('is-active');
                        renderBillingOptionsForStudent(selectedStudentId);
                        if (walkInHelp) walkInHelp.textContent = `Selected ${student.student_name}. Now choose the billing to pay.`;
                    });
                    walkInStudentResults.appendChild(btn);
                });

                if (walkInHelp) walkInHelp.textContent = `${matches.length} student result(s). Click a student to load billings.`;
            };

            const setLoading = (isLoading) => {
                if (!walkInSearchBtn) return;
                walkInSearchBtn.disabled = !!isLoading;
                walkInSearchBtn.textContent = isLoading ? 'Searching…' : 'Search';
            };

            const triggerStudentSearch = async () => {
                const raw = (walkInSearch.value || '').trim();
                if (!raw) {
                    renderStudentResults('');
                    return;
                }

                // Prefer server search so cashier can find any student (not limited to preloaded billings).
                setLoading(true);
                try {
                    const resp = await fetch(`{{ url('/tenant/cashier/walkin/search') }}?q=${encodeURIComponent(raw)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (resp.ok) {
                        const data = await resp.json();
                        if (data && data.ok && Array.isArray(data.students)) {
                            // Convert students[] → billings[] rows expected by existing renderer
                            const rows = [];
                            data.students.forEach((st) => {
                                (st.billings || []).forEach((b) => {
                                    rows.push({
                                        billing_id: b.billing_id,
                                        student_user_id: st.student_user_id,
                                        student_name: st.student_name,
                                        student_email: st.student_email || '',
                                        remaining: b.remaining,
                                        label: b.label,
                                    });
                                });
                            });
                            rebuildStudentsMapFromBillings(rows);
                        }
                    }
                } catch (e) {
                    // Fall back to seed data below.
                } finally {
                    setLoading(false);
                }

                // If server returned nothing (or failed), keep seed data and do client-side filter.
                if (studentsMap.size === 0) {
                    rebuildStudentsMapFromBillings(seedWalkInBillings);
                }
                renderStudentResults(raw);
            };

            walkInSearch.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    triggerStudentSearch();
                }
            });
            if (walkInSearchBtn) {
                walkInSearchBtn.addEventListener('click', triggerStudentSearch);
            }
        }

        const cashierToggleGroup = (idx) => {
            const wrap = document.getElementById('cashier-pending-payments-wrap');
            if (!wrap || idx === null || idx === undefined || idx === '') {
                return;
            }
            const panel = wrap.querySelector('.cashier-group-panel-' + idx);
            const icon = wrap.querySelector('.cashier-group-icon[data-group-idx="' + idx + '"]');
            if (!panel) {
                return;
            }
            const open = panel.style.display !== 'none' && panel.style.display !== '';
            panel.style.display = open ? 'none' : 'table-row';
            if (icon) {
                icon.style.transform = open ? '' : 'rotate(90deg)';
            }
        };
        window.cashierToggleGroup = cashierToggleGroup;

        const pendingRoot = document.getElementById('cashier-pending-root');
        if (pendingRoot && !pendingRoot.dataset.cashierGroupUiBound) {
            pendingRoot.dataset.cashierGroupUiBound = '1';
            pendingRoot.addEventListener('click', (e) => {
                if (e.target.closest('.cashier-verify-apply-btn') || e.target.closest('.cashier-bulk-approve-btn')) {
                    return;
                }
                const toggleBtn = e.target.closest('.cashier-toggle-group-btn');
                if (toggleBtn) {
                    e.preventDefault();
                    e.stopPropagation();
                    cashierToggleGroup(toggleBtn.getAttribute('data-group-idx'));
                    return;
                }
                const header = e.target.closest('tr.cashier-group-header');
                if (header && !e.target.closest('.cashier-actions-cell')) {
                    cashierToggleGroup(header.getAttribute('data-group-idx'));
                }
            });
        }

        const otherCatalogSel = document.getElementById('other-catalog-item');
        const otherAmountDisp = document.getElementById('other-amount');
        if (otherCatalogSel && otherAmountDisp) {
            const update = () => {
                const opt = otherCatalogSel.selectedOptions && otherCatalogSel.selectedOptions[0];
                const amt = opt ? (opt.getAttribute('data-amount') || '') : '';
                otherAmountDisp.value = amt ? ('₱ ' + Number(amt).toFixed(2)) : '';
            };
            otherCatalogSel.addEventListener('change', update);
            update();
        }
    })();
</script>
@endpush
