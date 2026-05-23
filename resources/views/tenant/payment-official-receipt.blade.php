<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Official Receipt {{ $orNumber }} — {{ $school->name }}</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; color: #0f172a; margin: 24px; background: #f8fafc; }
        .or-sheet { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; }
        .or-head { padding: 20px 22px; border-bottom: 2px solid #2563eb; display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; }
        .or-brand { display: flex; gap: 12px; align-items: center; }
        .or-logo { width: 64px; height: 64px; border-radius: 10px; object-fit: cover; border: 1px solid #e2e8f0; background: #fff; }
        .or-logo-fallback { width: 64px; height: 64px; border-radius: 10px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; font-weight: 800; font-size: 1.4rem; display: flex; align-items: center; justify-content: center; }
        .or-school { font-size: 1.1rem; font-weight: 800; margin: 0 0 4px; }
        .or-subtitle { font-size: 0.74rem; color: #475569; text-transform: uppercase; letter-spacing: 0.08em; }
        .or-meta { text-align: right; font-size: 0.82rem; color: #475569; }
        .or-meta strong { display: block; color: #0f172a; font-size: 0.95rem; }
        .or-body { padding: 18px 22px 22px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        th { color: #334155; font-weight: 600; background: #f8fafc; }
        td.amount, th.amount { text-align: right; white-space: nowrap; }
        tr.or-subject-row td {
            font-size: 0.8rem;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #eef2f7;
            padding-top: 5px;
            padding-bottom: 5px;
        }
        tr.or-subject-row:last-of-type td { border-bottom: 1px solid #e2e8f0; }
        .or-subject-indent { padding-left: 18px; }
        .or-subject-code {
            display: inline-block;
            min-width: 3.5rem;
            font-weight: 700;
            color: #334155;
            margin-right: 6px;
        }
        .or-subject-units { color: #64748b; font-size: 0.75rem; margin-left: 6px; }
        .or-billing-total td { font-weight: 600; }
        .or-total { display: flex; justify-content: space-between; margin-top: 14px; padding-top: 12px; border-top: 2px solid #0f172a; font-size: 1.05rem; font-weight: 700; }
        .or-footnote { margin-top: 16px; font-size: 0.78rem; color: #64748b; line-height: 1.5; }
        .or-info { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 20px; margin-bottom: 14px; font-size: 0.86rem; }
        .or-info dt { color: #64748b; margin: 0; }
        .or-info dd { margin: 0 0 8px; font-weight: 600; }
        .actions { max-width: 760px; margin: 12px auto 0; display: flex; justify-content: flex-end; gap: 8px; }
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
                    <p class="or-subtitle">Official Receipt (OR)</p>
                </div>
            </div>
            <div class="or-meta">
                <span>OR No.</span>
                <strong>{{ $orNumber }}</strong>
                <span style="margin-top:8px; display:block;">Date verified</span>
                <strong>{{ optional($verifiedAt)->format('M d, Y h:i A') }}</strong>
            </div>
        </div>

        <div class="or-body">
            <dl class="or-info">
                <div>
                    <dt>Student</dt>
                    <dd>{{ $student->full_name ?? ('Student #'.$student->id) }}</dd>
                </div>
                <div>
                    <dt>Payment method</dt>
                    <dd>{{ strtoupper(str_replace('_', ' ', (string) ($anchorPayment->payment_method ?? 'online'))) }}{{ $anchorPayment->pay_from ? ' · '.$anchorPayment->pay_from : '' }}</dd>
                </div>
                @if($anchorPayment->verifiedBy)
                <div>
                    <dt>Verified by</dt>
                    <dd>{{ $anchorPayment->verifiedBy->full_name }}</dd>
                </div>
                @endif
            </dl>

            <table>
                <thead>
                    <tr>
                        <th>Billing #</th>
                        <th>Description</th>
                        <th class="amount">Amount (PHP)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($paymentRows as $row)
                        @php
                            $breakdown = $billingBreakdownById[(int) $row->billing_id] ?? [];
                            $isTuition = (string) optional($row->billing)->charge_type === 'tuition';
                            $showSubjectBreakdown = $isTuition && count($breakdown) > 0;
                        @endphp
                        <tr class="{{ $showSubjectBreakdown ? 'or-billing-total' : '' }}">
                            <td>#{{ $row->billing_id }}</td>
                            <td>{{ optional($row->billing)->description ?? 'School fee' }}</td>
                            <td class="amount">{{ number_format((float) $row->amount, 2) }}</td>
                        </tr>
                        @if($showSubjectBreakdown)
                            @foreach($breakdown as $item)
                                <tr class="or-subject-row">
                                    <td></td>
                                    <td class="or-subject-indent">
                                        <span class="or-subject-code">{{ $item['code'] }}</span>
                                        {{ $item['title'] }}
                                        @if($item['units'] !== null && (float) $item['units'] > 0)
                                            <span class="or-subject-units">({{ rtrim(rtrim(number_format((float) $item['units'], 2), '0'), '.') }} units)</span>
                                        @endif
                                    </td>
                                    <td class="amount">{{ number_format((float) $item['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                </tbody>
            </table>

            <div class="or-total">
                <span>Total amount received</span>
                <span>PHP {{ number_format($totalAmount, 2) }}</span>
            </div>

            <p class="or-footnote">
                This is a system-generated official receipt. OR No. <strong>{{ $orNumber }}</strong>.
                Keep a printed copy for your records.
            </p>
        </div>
    </div>

    <div class="actions">
        <button class="btn btn-primary" type="button" onclick="window.print()">Print OR</button>
        <button class="btn" type="button" onclick="window.close()">Close</button>
    </div>
</body>
</html>
