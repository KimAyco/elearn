@php
    $breakdown = $billingBreakdownById[(int) $payment->billing_id] ?? [];
    $hasDetail = count($breakdown) > 0;
    $billing = $payment->billing;
    $isTuition = (string) optional($billing)->charge_type === 'tuition';
@endphp
<div class="student-txn-line" data-txn-line @if($hasDetail) data-has-detail @endif>
    <div
        class="student-txn-line-header"
        @if($hasDetail)
            onclick="studentTxnToggleLine(this)"
            onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();studentTxnToggleLine(this);}"
            role="button"
            tabindex="0"
            aria-expanded="false"
            title="{{ $isTuition ? 'Click to show subject breakdown' : 'Click to show details' }}"
        @endif
    >
        <span class="student-txn-line-chevron" aria-hidden="true">
            @if($hasDetail)
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            @endif
        </span>
        <span class="badge">#{{ $payment->billing_id }}</span>
        <span class="student-txn-line-desc text-muted text-sm">{{ optional($billing)->description ?? '—' }}</span>
        <span class="student-txn-line-amt">₱ {{ number_format((float) $payment->amount, 2) }}</span>
        <span class="badge {{ $payment->status === 'verified' ? 'green' : ($payment->status === 'rejected' ? 'red' : 'amber') }}" style="font-size:0.65rem;">{{ ucfirst((string) $payment->status) }}</span>
    </div>
    @if($hasDetail)
        <div class="student-txn-line-detail" hidden>
            <div class="student-txn-line-detail-head">
                <span>{{ $isTuition ? 'Subject breakdown' : 'Details' }}</span>
            </div>
            @foreach($breakdown as $item)
                <div class="student-txn-line-subject">
                    <span class="student-txn-subject-code">{{ $item['code'] }}</span>
                    <span class="student-txn-subject-title" title="{{ e($item['title']) }}">{{ $item['title'] }}</span>
                    @if($item['units'] !== null && (float) $item['units'] > 0)
                        <span class="student-txn-subject-units text-muted text-sm">{{ rtrim(rtrim(number_format((float) $item['units'], 2), '0'), '.') }} u</span>
                    @else
                        <span class="student-txn-subject-units"></span>
                    @endif
                    <span class="student-txn-subject-amt">₱ {{ number_format((float) $item['amount'], 2) }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
