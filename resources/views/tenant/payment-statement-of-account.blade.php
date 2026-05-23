<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Statement of Account — {{ $school->name }}</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; color: #0f172a; margin: 24px; background: #f8fafc; }
        .or-sheet { max-width: 900px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; }
        .or-head { padding: 20px 22px; border-bottom: 2px solid #2563eb; display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; }
        .or-brand { display: flex; gap: 12px; align-items: center; }
        .or-logo { width: 64px; height: 64px; border-radius: 10px; object-fit: cover; border: 1px solid #e2e8f0; background: #fff; }
        .or-logo-fallback { width: 64px; height: 64px; border-radius: 10px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; font-weight: 800; font-size: 1.4rem; display: flex; align-items: center; justify-content: center; }
        .or-school { font-size: 1.1rem; font-weight: 800; margin: 0 0 4px; }
        .or-subtitle { font-size: 0.74rem; color: #475569; text-transform: uppercase; letter-spacing: 0.08em; }
        .or-meta { text-align: right; font-size: 0.82rem; color: #475569; }
        .or-meta strong { display: block; color: #0f172a; font-size: 0.95rem; }
        .or-body { padding: 18px 22px 22px; }
        .or-info { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 20px; margin-bottom: 16px; font-size: 0.86rem; }
        .or-info dt { color: #64748b; margin: 0; }
        .or-info dd { margin: 0 0 8px; font-weight: 600; }
        .soa-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; margin-bottom: 18px; }
        .soa-summary-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; }
        .soa-summary-card span { display: block; font-size: 0.72rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em; }
        .soa-summary-card strong { font-size: 1rem; color: #0f172a; }
        .soa-section-title { font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #475569; margin: 18px 0 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        th, td { padding: 7px 6px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        th { color: #334155; font-weight: 600; background: #f8fafc; font-size: 0.78rem; }
        td.amount, th.amount { text-align: right; white-space: nowrap; }
        tr.soa-txn-header td { background: #f1f5f9; font-weight: 600; border-bottom: 1px solid #dbeafe; }
        tr.or-subject-row td {
            font-size: 0.78rem;
            color: #475569;
            background: #fafbfc;
            border-bottom: 1px solid #eef2f7;
            padding-top: 4px;
            padding-bottom: 4px;
        }
        .or-subject-indent { padding-left: 14px; }
        .or-subject-code { display: inline-block; min-width: 3.2rem; font-weight: 700; color: #334155; margin-right: 6px; }
        .or-subject-units { color: #64748b; font-size: 0.72rem; margin-left: 4px; }
        .status-verified { color: #166534; font-weight: 600; }
        .status-submitted { color: #92400e; font-weight: 600; }
        .status-rejected { color: #991b1b; font-weight: 600; }
        .or-footnote { margin-top: 16px; font-size: 0.78rem; color: #64748b; line-height: 1.5; }
        .actions { max-width: 900px; margin: 12px auto 0; display: flex; justify-content: flex-end; gap: 8px; }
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
                    <p class="or-subtitle">Statement of Account (SOA)</p>
                </div>
            </div>
            <div class="or-meta">
                <span>Generated</span>
                <strong>{{ $generatedAt->format('M d, Y h:i A') }}</strong>
            </div>
        </div>

        <div class="or-body">
            <dl class="or-info">
                <div>
                    <dt>Student</dt>
                    <dd>{{ $student->full_name ?? ('Student #'.$student->id) }}</dd>
                </div>
                @if(!empty($student->email))
                <div>
                    <dt>Email</dt>
                    <dd>{{ $student->email }}</dd>
                </div>
                @endif
            </dl>

            <div class="soa-summary">
                <div class="soa-summary-card">
                    <span>Verified payments</span>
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
                    <span>Outstanding balance</span>
                    <strong>₱ {{ number_format($outstandingTotal, 2) }}</strong>
                </div>
            </div>

            @if(($openBillings ?? collect())->isNotEmpty())
                <p class="soa-section-title">Outstanding billings</p>
                <table>
                    <thead>
                        <tr>
                            <th>Billing #</th>
                            <th>Description</th>
                            <th class="amount">Amount due</th>
                            <th class="amount">Balance</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $billingWorkflow = app(\App\Services\BillingWorkflowService::class); @endphp
                        @foreach($openBillings as $billing)
                            @php
                                $balance = $billingWorkflow->billingUnallocatedOwed($billing);
                                $displayStatus = $billingWorkflow->studentDisplayPaymentStatus($billing);
                            @endphp
                            <tr>
                                <td>#{{ $billing->id }}</td>
                                <td>{{ $billing->description ?? '—' }}</td>
                                <td class="amount">{{ number_format((float) $billing->amount_due, 2) }}</td>
                                <td class="amount">{{ number_format($balance, 2) }}</td>
                                <td>{{ \App\Support\PlatformEnums::billingPaymentStatusLabel($displayStatus) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p class="soa-section-title">Payment history</p>
            @if(($txnGroups ?? collect())->isEmpty())
                <p class="or-footnote" style="margin-top:0;">No payment transactions on record.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Billing / description</th>
                            <th>Method</th>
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
                                $orNo = trim((string) ($groupRows->pluck('official_receipt_no')->filter()->first() ?? ''));
                                $statuses = $groupRows->pluck('status')->unique();
                                $groupStatus = $statuses->count() === 1 ? (string) $statuses->first() : 'mixed';
                            @endphp
                            @if($isGroup)
                                <tr class="soa-txn-header">
                                    <td>{{ $groupDate }}</td>
                                    <td colspan="2">{{ $groupRows->count() }} billings · one payment</td>
                                    <td>{{ $orNo !== '' ? $orNo : '—' }}</td>
                                    <td class="amount">{{ number_format($groupTotal, 2) }}</td>
                                    <td class="status-{{ $groupStatus === 'mixed' ? 'submitted' : $groupStatus }}">{{ ucfirst($groupStatus) }}</td>
                                </tr>
                            @endif
                            @foreach($groupRows as $row)
                                @php
                                    $breakdown = $billingBreakdownById[(int) $row->billing_id] ?? [];
                                    $isTuition = (string) optional($row->billing)->charge_type === 'tuition';
                                    $showSubjectBreakdown = $isTuition && count($breakdown) > 0;
                                    $status = (string) $row->status;
                                    $lineOr = trim((string) ($row->official_receipt_no ?? ''));
                                @endphp
                                <tr>
                                    <td>{{ $isGroup ? '' : optional($row->created_at)->format('M d, Y') }}</td>
                                    <td>
                                        <strong>#{{ $row->billing_id }}</strong>
                                        {{ optional($row->billing)->description ?? 'School fee' }}
                                    </td>
                                    <td>{{ strtoupper(str_replace('_', ' ', (string) ($row->payment_method ?? 'online'))) }}</td>
                                    <td>{{ $isGroup ? '' : ($lineOr !== '' ? $lineOr : '—') }}</td>
                                    <td class="amount">{{ number_format((float) $row->amount, 2) }}</td>
                                    <td class="status-{{ $status }}">{{ ucfirst($status) }}</td>
                                </tr>
                                @if($showSubjectBreakdown)
                                    @foreach($breakdown as $item)
                                        <tr class="or-subject-row">
                                            <td></td>
                                            <td colspan="3" class="or-subject-indent">
                                                <span class="or-subject-code">{{ $item['code'] }}</span>
                                                {{ $item['title'] }}
                                                @if($item['units'] !== null && (float) $item['units'] > 0)
                                                    <span class="or-subject-units">({{ rtrim(rtrim(number_format((float) $item['units'], 2), '0'), '.') }} units)</span>
                                                @endif
                                            </td>
                                            <td class="amount">{{ number_format((float) $item['amount'], 2) }}</td>
                                            <td></td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p class="or-footnote">
                This is a system-generated statement of account for your payment records at {{ $school->name }}.
                Verified total: <strong>₱ {{ number_format($totalVerified, 2) }}</strong>.
                For individual official receipts, use Print OR on verified transactions in the student portal.
            </p>
        </div>
    </div>

    <div class="actions">
        <button class="btn btn-primary" type="button" onclick="window.print()">Print SOA</button>
        <button class="btn" type="button" onclick="window.close()">Close</button>
    </div>
</body>
</html>
