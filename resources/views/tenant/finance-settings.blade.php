@extends('layouts.app')

@section('title', 'Finance settings - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'finance-settings', 'sidebarClass' => 'sidebar--edu-mock'])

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

            <div class="card" style="padding:14px 18px; margin-bottom:16px;">
                <h1 style="margin:0 0 6px; font-size:1.25rem;">Finance settings</h1>
                <p class="text-muted" style="margin:0; font-size:0.9rem; line-height:1.45;">
                    School-wide payment options. Configure once; day-to-day verification and walk-ins stay on <a href="{{ url('/tenant/cashier') }}">Cashier</a>.
                </p>
            </div>

            <div class="card" style="padding:14px 16px; margin-bottom:14px;">
                <form id="auto-approve-form" method="post" action="{{ url('/tenant/cashier/settings/auto-approve') }}" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                    @csrf
                    <div>
                        <div style="font-weight:700; color:var(--ink);">Auto Approve Payment</div>
                        <div style="color:var(--muted); font-size:0.85rem; margin-top:2px;">
                            When ON, student-submitted payments will be automatically verified.
                        </div>
                    </div>
                    <div class="finance-settings-toggle-wrap">
                        <input
                            id="auto-approve-toggle"
                            type="checkbox"
                            class="finance-settings-toggle-input"
                            {{ ($autoApprovePaymentsEnabled ?? false) ? 'checked' : '' }}
                            data-initial="{{ ($autoApprovePaymentsEnabled ?? false) ? '1' : '0' }}"
                            aria-label="Toggle auto approve payment"
                        >
                        <label for="auto-approve-toggle" class="finance-settings-toggle-ui" aria-hidden="true">
                            <span class="finance-settings-toggle-knob"></span>
                        </label>
                        <span id="auto-approve-state" class="badge {{ ($autoApprovePaymentsEnabled ?? false) ? 'green' : 'amber' }}">
                            {{ ($autoApprovePaymentsEnabled ?? false) ? 'ON' : 'OFF' }}
                        </span>
                        <input type="hidden" id="auto-approve-enabled" name="enabled" value="{{ ($autoApprovePaymentsEnabled ?? false) ? '1' : '0' }}">
                    </div>
                </form>
            </div>

            <div class="card" style="padding:14px 16px; margin-bottom:14px;">
                <form method="post" action="{{ url('/tenant/cashier/settings/manual-payment-destination') }}" style="display:grid; gap:10px;">
                    @csrf
                    <div>
                        <div style="font-weight:700; color:var(--ink);">Manual Payment Destination</div>
                        <div style="color:var(--muted); font-size:0.85rem; margin-top:2px;">
                            Configure where students should send payment when using Manual Payment.
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="form-group" style="margin:0;">
                            <label for="manual-payment-destination-name">Destination (Bank or E-wallet)</label>
                            <input id="manual-payment-destination-name" name="manual_payment_destination_name" type="text" maxlength="120" placeholder="e.g. GCash, Maya, BPI Savings" value="{{ old('manual_payment_destination_name', $financeSetting->manual_payment_destination_name ?? '') }}" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label for="manual-payment-account-name">Account Name</label>
                            <input id="manual-payment-account-name" name="manual_payment_destination_account_name" type="text" maxlength="120" placeholder="e.g. ABC University Finance Office" value="{{ old('manual_payment_destination_account_name', $financeSetting->manual_payment_destination_account_name ?? '') }}" required>
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="form-group" style="margin:0;">
                            <label for="manual-payment-account-number">Account Number / Mobile Number</label>
                            <input id="manual-payment-account-number" name="manual_payment_destination_account_number" type="text" maxlength="120" placeholder="e.g. 0917XXXXXXX or 1234-5678-9012" value="{{ old('manual_payment_destination_account_number', $financeSetting->manual_payment_destination_account_number ?? '') }}" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label for="manual-payment-instructions">Notes (optional)</label>
                            <input id="manual-payment-instructions" name="manual_payment_destination_instructions" type="text" maxlength="255" placeholder="e.g. Include student ID in payment note" value="{{ old('manual_payment_destination_instructions', $financeSetting->manual_payment_destination_instructions ?? '') }}">
                        </div>
                    </div>
                    @php
                        $channelsValue = old(
                            'manual_payment_channels_raw',
                            collect($financeSetting->manual_payment_channels ?? [])->implode("\n")
                        );
                    @endphp
                    <div class="form-group" style="margin:0;">
                        <label for="manual-payment-channels-raw">Manual Payment Channels (Pay from dropdown)</label>
                        <textarea
                            id="manual-payment-channels-raw"
                            name="manual_payment_channels_raw"
                            rows="5"
                            maxlength="2000"
                            placeholder="Enter one channel per line&#10;Example:&#10;GCash&#10;Maya&#10;BPI Online&#10;Bank Transfer"
                            style="width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:10px; resize:vertical;"
                            required
                        >{{ $channelsValue }}</textarea>
                        <div class="text-muted" style="font-size:0.8rem; margin-top:6px; line-height:1.35;">
                            Students will be required to choose one of these options when submitting a manual receipt.
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="btn primary">Save Manual Payment Destination</button>
                    </div>
                </form>
            </div>

            <div id="finance-settings-confirm-overlay" class="finance-settings-confirm-overlay" hidden>
                <div class="finance-settings-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="finance-settings-confirm-title" aria-describedby="finance-settings-confirm-text">
                    <h3 id="finance-settings-confirm-title">Confirm Action</h3>
                    <p id="finance-settings-confirm-text">Are you sure you want to turn on Auto Approve Payment?</p>
                    <div class="finance-settings-confirm-actions">
                        <button type="button" id="finance-settings-confirm-cancel" class="btn ghost">Cancel</button>
                        <button type="button" id="finance-settings-confirm-ok" class="btn primary">Turn On</button>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
@endsection

@push('scripts')
<style>
    .finance-settings-toggle-wrap {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }
    .finance-settings-toggle-input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .finance-settings-toggle-ui {
        position: relative;
        width: 52px;
        height: 30px;
        border-radius: 999px;
        background: #d1d5db;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        transition: background .18s ease, border-color .18s ease;
        box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.12);
    }
    .finance-settings-toggle-knob {
        position: absolute;
        top: 2px;
        left: 2px;
        width: 24px;
        height: 24px;
        border-radius: 999px;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.24);
        transition: transform .18s ease;
    }
    .finance-settings-toggle-input:checked + .finance-settings-toggle-ui {
        background: #22c55e;
        border-color: #16a34a;
    }
    .finance-settings-toggle-input:checked + .finance-settings-toggle-ui .finance-settings-toggle-knob {
        transform: translateX(22px);
    }
    .finance-settings-confirm-overlay[hidden] {
        display: none !important;
    }
    .finance-settings-confirm-overlay:not([hidden]) {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .finance-settings-confirm-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.42);
        z-index: 10000;
        padding: 16px;
    }
    .finance-settings-confirm-dialog {
        width: min(92vw, 430px);
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3);
        padding: 18px 18px 14px;
    }
    .finance-settings-confirm-dialog h3 {
        margin: 0;
        font-size: 1.02rem;
        color: #0f172a;
    }
    .finance-settings-confirm-dialog p {
        margin: 10px 0 0;
        color: #475569;
        font-size: 0.92rem;
    }
    .finance-settings-confirm-actions {
        margin-top: 16px;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }
</style>
<script>
(function () {
    const autoApproveForm = document.getElementById('auto-approve-form');
    const autoApproveToggle = document.getElementById('auto-approve-toggle');
    const autoApproveHidden = document.getElementById('auto-approve-enabled');
    const autoApproveState = document.getElementById('auto-approve-state');
    const confirmOverlay = document.getElementById('finance-settings-confirm-overlay');
    const confirmTitle = document.getElementById('finance-settings-confirm-title');
    const confirmText = document.getElementById('finance-settings-confirm-text');
    const confirmCancelBtn = document.getElementById('finance-settings-confirm-cancel');
    const confirmOkBtn = document.getElementById('finance-settings-confirm-ok');

    const showConfirmDialog = function ({ title, message, okLabel }) {
        if (!confirmOverlay || !confirmCancelBtn || !confirmOkBtn) return Promise.resolve(true);
        return new Promise(function (resolve) {
            const close = function (accepted) {
                confirmOverlay.hidden = true;
                confirmCancelBtn.removeEventListener('click', onCancel);
                confirmOkBtn.removeEventListener('click', onOk);
                confirmOverlay.removeEventListener('click', onBackdrop);
                document.removeEventListener('keydown', onEsc);
                resolve(accepted);
            };
            const onCancel = function () { close(false); };
            const onOk = function () { close(true); };
            const onBackdrop = function (e) {
                if (e.target === confirmOverlay) close(false);
            };
            const onEsc = function (e) {
                if (e.key === 'Escape') close(false);
            };
            if (confirmTitle) confirmTitle.textContent = title;
            if (confirmText) confirmText.textContent = message;
            confirmOkBtn.textContent = okLabel;
            confirmOverlay.hidden = false;
            confirmCancelBtn.addEventListener('click', onCancel);
            confirmOkBtn.addEventListener('click', onOk);
            confirmOverlay.addEventListener('click', onBackdrop);
            document.addEventListener('keydown', onEsc);
            confirmOkBtn.focus();
        });
    };

    if (autoApproveForm && autoApproveToggle && autoApproveHidden && autoApproveState) {
        autoApproveToggle.addEventListener('change', function () {
            const wantsEnabled = autoApproveToggle.checked;
            showConfirmDialog(
                wantsEnabled
                    ? {
                        title: 'Turn On Auto Approve',
                        message: 'Are you sure you want to turn on Auto Approve Payment?',
                        okLabel: 'Turn On',
                    }
                    : {
                        title: 'Turn Off Auto Approve',
                        message: 'Are you sure you want to turn off Auto Approve Payment?',
                        okLabel: 'Turn Off',
                    }
            ).then(function (ok) {
                if (!ok) {
                    autoApproveToggle.checked = !wantsEnabled;
                    return;
                }
                autoApproveHidden.value = wantsEnabled ? '1' : '0';
                autoApproveState.textContent = wantsEnabled ? 'ON' : 'OFF';
                autoApproveState.classList.toggle('green', wantsEnabled);
                autoApproveState.classList.toggle('amber', !wantsEnabled);
                autoApproveForm.submit();
            });
        });
    }
})();
</script>
@endpush
