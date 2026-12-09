<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; margin: 32px; }
        .header { text-align: center; border-bottom: 2px solid #166534; padding-bottom: 8px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 18px; color: #166534; }
        .header p { margin: 2px 0; font-size: 10px; color: #555; }
        h2 { color: #166534; text-align: center; letter-spacing: 2px; }
        table.details { width: 100%; border-collapse: collapse; margin-top: 16px; }
        table.details td { padding: 8px; border-bottom: 1px solid #ddd; }
        table.details td:first-child { color: #555; width: 40%; }
        .amount { font-size: 20px; font-weight: bold; color: #166534; }
        .footer { margin-top: 32px; font-size: 9px; color: #777; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Nurussalam Dynamic Services Limited</h1>
        <p>BuildVest 360 — Official Payment Receipt</p>
    </div>

    <h2>PAYMENT RECEIPT</h2>

    <table class="details">
        <tr><td>Receipt Number</td><td><strong>{{ $payment->receipt_number }}</strong></td></tr>
        <tr><td>Received From</td><td>{{ $payment->project?->client?->full_name }}</td></tr>
        <tr><td>Project</td><td>{{ $payment->project?->project_id }} — {{ $payment->project?->building_type }}, {{ $payment->project?->project_address }}</td></tr>
        <tr><td>Amount Paid</td><td class="amount">₦{{ number_format((float) $payment->amount_paid, 2) }}</td></tr>
        <tr><td>Payment Date</td><td>{{ $payment->payment_date?->format('jS F, Y') }}</td></tr>
        <tr><td>Payment Method</td><td>{{ $payment->payment_method }}</td></tr>
        <tr><td>Payment Type</td><td>{{ $payment->payment_type }}</td></tr>
        <tr><td>Reference</td><td>{{ $payment->reference_number ?? '-' }}</td></tr>
        <tr><td>Outstanding Balance After Payment</td><td>₦{{ number_format($outstanding, 2) }}</td></tr>
        <tr><td>Recorded By</td><td>{{ $payment->recorded_by ?? 'System' }}</td></tr>
    </table>

    <div class="footer">
        This receipt was generated electronically by BuildVest 360 ERP on {{ now()->format('d M Y, H:i') }} and is valid without a signature.
    </div>
</body>
</html>
