<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Finance SOA — {{ $school->name }}</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; color: #0f172a; margin: 24px; background: #f8fafc; }
        .or-sheet { max-width: 1000px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; }
        .or-head { padding: 20px 22px; border-bottom: 2px solid #2563eb; display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; }
        .or-brand { display: flex; gap: 12px; align-items: center; }
        .or-logo { width: 64px; height: 64px; border-radius: 10px; object-fit: cover; border: 1px solid #e2e8f0; background: #fff; }
        .or-logo-fallback { width: 64px; height: 64px; border-radius: 10px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; font-weight: 800; font-size: 1.4rem; display: flex; align-items: center; justify-content: center; }
        .or-school { font-size: 1.1rem; font-weight: 800; margin: 0 0 4px; }
        .or-subtitle { font-size: 0.74rem; color: #475569; text-transform: uppercase; letter-spacing: 0.08em; }
        .or-meta { text-align: right; font-size: 0.82rem; color: #475569; }
        .or-meta strong { display: block; color: #0f172a; font-size: 0.95rem; }
        .or-body { padding: 18px 22px 22px; }
        .soa-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 18px; }
        .soa-summary-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; }
        .soa-summary-card span { display: block; font-size: 0.72rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em; }
        .soa-summary-card strong { font-size: 1rem; color: #0f172a; }
        .soa-section-title { font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #475569; margin: 18px 0 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
        th, td { padding: 6px 5px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        th { color: #334155; font-weight: 600; background: #f8fafc; font-size: 0.74rem; }
        td.amount, th.amount { text-align: right; white-space: nowrap; }
        tr.soa-txn-header td { background: #f1f5f9; font-weight: 600; border-bottom: 1px solid #dbeafe; }
        .status-verified { color: #166534; font-weight: 600; }
        .status-submitted { color: #92400e; font-weight: 600; }
        .status-rejected { color: #991b1b; font-weight: 600; }
        .ref-cell { font-size: 0.72rem; color: #64748b; max-width: 8rem; word-break: break-all; }
        .or-footnote { margin-top: 16px; font-size: 0.78rem; color: #64748b; line-height: 1.5; }
        .actions { max-width: 1000px; margin: 12px auto 0; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { border: 1px solid #cbd5e1; background: #fff; border-radius: 6px; padding: 8px 14px; cursor: pointer; font-size: 0.88rem; }
        .btn-primary { background: #2563eb; color: #fff; border-color: #2563eb; }
        @media print {
            body { margin: 0; background: #fff; }
            .actions { display: none; }
            .or-sheet { border: none; border-radius: 0; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="or-sheet">
        <div class="or-head">
            <div class="or-brand">
                @if($school->logo_url)
                    <img src="{{ $school->logo_url }}" alt="{{ $school->name }} logo" class="or-logo">
                @else
                    <div class="or-logo-fallback">{{ strtoupper(mb_substr($school->name, 0, 1)) }}</div>
                @endif
                <div>
                    <p class="or-school">{{ $school->name }}</p>
                    <p class="or-subtitle">Finance statement of account</p>
                </div>
            </div>
            <div class="or-meta">
                <span>Generated</span>
                <strong>{{ $generatedAt->format('M d, Y h:i A') }}</strong>
                <span style="margin-top:8px; display:block;">Records</span>
                <strong>{{ number_format($paymentCount + $cashierPaymentCount) }} lines</strong>
            </div>
        </div>

        <div class="or-body">
            <div class="soa-summary">
                <div class="soa-summary-card">
                    <span>Verified (student)</span>
                    <strong>₱ {{ number_format($totalVerified, 2) }}</strong>
                </div>
                <div class="soa-summary-card">
                    <span>Awaiting confirmation</span>
                    <strong>₱ {{ number_format($totalSubmitted, 2) }}</strong>
                </div>
                @if($totalRejected > 0)
                <div class="soa-summary-card">
                    <span>Rejected</span>
                    <strong>₱ {{ number_format($totalRejected, 2) }}</strong>
                </div>
                @endif
                <div class="soa-summary-card">
                    <span>Walk-in / other</span>
                    <strong>₱ {{ number_format($totalCashierOther, 2) }}</strong>
                </div>
                <div class="soa-summary-card">
                    <span>Verified + walk-in/other</span>
                    <strong>₱ {{ number_format($grandTotal, 2) }}</strong>
                </div>
            </div>

            <p class="soa-section-title">Student billing payments ({{ $paymentCount }})</p>
            @if(($txnGroups ?? collect())->isEmpty())
                <p class="or-footnote" style="margin-top:0;">No student billing payment records.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Billing / description</th>
                            <th>Method</th>
                            <th>Gateway ref</th>
                            <th>OR No.</th>
                            <th class="amount">Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($txnGroups as $groupRows)
                            @php
                                $first = $groupRows->first();
                                $isGroup = $groupRows->count() > 1;
                                $groupTotal = (float) $groupRows->sum('amount');
                                $groupDate = optional($first->created_at)->format('M d, Y');
                                $studentName = $first->student->full_name ?? ('User #'.$first->student_user_id);
                                $orNo = trim((string) ($groupRows->pluck('official_receipt_no')->filter()->first() ?? ''));
                                $refFull = trim((string) ($first->reference_no ?? ''));
                                $statuses = $groupRows->pluck('status')->unique();
                                $groupStatus = $statuses->count() === 1 ? (string) $statuses->first() : 'mixed';
                            @endphp
                            @if($isGroup)
                                <tr class="soa-txn-header">
                                    <td>{{ $groupDate }}</td>
                                    <td>{{ $studentName }}</td>
                                    <td colspan="2">{{ $groupRows->count() }} billings · one payment</td>
                                    <td class="ref-cell">{{ $refFull !== '' ? $refFull : '—' }}</td>
                                    <td>{{ $orNo !== '' ? $orNo : '—' }}</td>
                                    <td class="amount">{{ number_format($groupTotal, 2) }}</td>
                                    <td class="status-{{ $groupStatus === 'mixed' ? 'submitted' : $groupStatus }}">{{ ucfirst($groupStatus) }}</td>
                                </tr>
                            @endif
                            @foreach($groupRows as $row)
                                @php
                                    $status = (string) $row->status;
                                    $lineOr = trim((string) ($row->official_receipt_no ?? ''));
                                    $lineRef = trim((string) ($row->reference_no ?? ''));
                                    $rowStudent = $row->student->full_name ?? ('User #'.$row->student_user_id);
                                @endphp
                                <tr>
                                    <td>{{ $isGroup ? '' : optional($row->created_at)->format('M d, Y') }}</td>
                                    <td>{{ $isGroup ? '' : $rowStudent }}</td>
                                    <td>
                                        <strong>#{{ $row->billing_id }}</strong>
                                        {{ optional($row->billing)->description ?? 'School fee' }}
                                    </td>
                                    <td>{{ strtoupper(str_replace('_', ' ', (string) ($row->payment_method ?? 'online'))) }}</td>
                                    <td class="ref-cell">{{ $isGroup ? '' : ($lineRef !== '' ? $lineRef : '—') }}</td>
                                    <td>{{ $isGroup ? '' : ($lineOr !== '' ? $lineOr : '—') }}</td>
                                    <td class="amount">{{ number_format((float) $row->amount, 2) }}</td>
                                    <td class="status-{{ $status }}">{{ ucfirst($status) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p class="soa-section-title">Walk-in &amp; other transactions ({{ $cashierPaymentCount }})</p>
            @if(($cashierPayments ?? collect())->isEmpty())
                <p class="or-footnote" style="margin-top:0;">No walk-in or other cashier transactions.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Payer</th>
                            <th>Description</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th class="amount">Amount</th>
                            <th>Processed by</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cashierPayments as $cp)
                            @php
                                $pmLabel = match ((string) $cp->payment_type) {
                                    'card' => 'Card',
                                    'bank_transfer' => 'Bank transfer',
                                    'wallet' => 'E-wallet',
                                    'other' => 'Other',
                                    default => 'Cash',
                                };
                                $payer = $cp->student->full_name ?? ($cp->payer_name ?? '—');
                            @endphp
                            <tr>
                                <td>{{ optional($cp->created_at)->format('M d, Y') }}</td>
                                <td>{{ $payer }}</td>
                                <td>{{ $cp->description ?? (optional($cp->billing)->description ?? '—') }}</td>
                                <td>{{ $pmLabel }}</td>
                                <td class="ref-cell">{{ $cp->reference_no ?? '—' }}</td>
                                <td class="amount">{{ number_format((float) $cp->amount, 2) }}</td>
                                <td>{{ $cp->processedBy->full_name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p class="or-footnote">
                Internal finance statement of account for {{ $school->name }}.
                Student verified total: <strong>₱ {{ number_format($totalVerified, 2) }}</strong>;
                walk-in/other total: <strong>₱ {{ number_format($totalCashierOther, 2) }}</strong>.
            </p>
        </div>
    </div>

    <div class="actions">
        <button class="btn btn-primary" type="button" onclick="window.print()">Print SOA</button>
        <button class="btn" type="button" onclick="window.close()">Close</button>
    </div>
</body>
</html>
