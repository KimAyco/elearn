<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $cashierPayment->student_user_id ? 'Walk-in' : 'Other transaction' }} receipt #{{ $cashierPayment->id }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 24px; }
        .receipt { max-width: 760px; margin: 0 auto; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
        .title { font-size: 1.2rem; font-weight: 700; margin: 0 0 6px; }
        .meta { font-size: 0.88rem; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0; font-size: 0.92rem; }
        th { width: 220px; color: #334155; font-weight: 600; background: #f8fafc; }
        .total { font-size: 1.05rem; font-weight: 700; }
        .actions { max-width: 760px; margin: 12px auto 0; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { border: 1px solid #cbd5e1; background: #fff; border-radius: 6px; padding: 7px 12px; cursor: pointer; }
        @media print {
            .actions { display: none; }
            body { margin: 0; }
            .receipt { border: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="head">
            <div>
                <p class="title">{{ $cashierPayment->student_user_id ? 'Walk-in payment receipt' : 'Other transaction receipt' }}</p>
                <div class="meta">Receipt No: {{ $cashierPayment->transaction_id }}</div>
                <div class="meta">Issued: {{ optional($cashierPayment->created_at)->format('M d, Y h:i A') }}</div>
            </div>
            <div class="meta">Payment ID: #{{ $cashierPayment->id }}</div>
        </div>

        <table>
            @if($cashierPayment->student_user_id)
            <tr>
                <th>Student</th>
                <td>{{ $cashierPayment->student?->full_name ?? ('Student #' . $cashierPayment->student_user_id) }}</td>
            </tr>
            <tr>
                <th>Billing</th>
                <td>#{{ $cashierPayment->billing_id }}</td>
            </tr>
            @else
            <tr>
                <th>Payer</th>
                <td>{{ $cashierPayment->payer_name ? $cashierPayment->payer_name : '—' }}</td>
            </tr>
            @endif
            <tr>
                <th>Description</th>
                <td>{{ $cashierPayment->description ?? ($cashierPayment->billing_id ? 'Walk-in payment' : 'School transaction') }}</td>
            </tr>
            <tr>
                <th>Payment method</th>
                <td>{{ match ((string) $cashierPayment->payment_type) { 'card' => 'Card', 'bank_transfer' => 'Bank transfer', 'wallet' => 'E-wallet', 'other' => 'Other', default => 'Cash' } }}</td>
            </tr>
            <tr>
                <th>Reference No</th>
                <td>{{ $cashierPayment->reference_no ?? '-' }}</td>
            </tr>
            <tr>
                <th>Processed by</th>
                <td>{{ $cashierPayment->processedBy?->full_name ?? ('User #' . $cashierPayment->processed_by_user_id) }}</td>
            </tr>
            <tr>
                <th>Amount paid</th>
                <td class="total">PHP {{ number_format((float) $cashierPayment->amount, 2) }}</td>
            </tr>
        </table>
    </div>

    <div class="actions">
        <button class="btn" type="button" onclick="window.print()">Print</button>
        <button class="btn" type="button" onclick="window.close()">Close</button>
    </div>
</body>
</html>
