<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payout receipt {{ $payout->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; margin: 32px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0; }
        th { width: 36%; color: #475569; font-weight: normal; }
        .total { font-size: 16px; font-weight: bold; }
        .header { border-bottom: 3px solid #0F766E; padding-bottom: 10px; margin-bottom: 18px; }
        .footer { margin-top: 28px; font-size: 10px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $brand['name'] }}</h1>
        <div class="muted">{{ $brand['address'] }}</div>
        <div class="muted">{{ $brand['phone'] }} · {{ $brand['email'] }} @if(gst_registered() && $brand['gstin']) · GSTIN {{ $brand['gstin'] }} @endif</div>
    </div>

    <h2 style="font-size:16px;margin:0;">Payout receipt</h2>
    <p class="muted">Reference {{ $payout->reference }} · {{ $payout->paid_at?->format('d M Y, h:i A') ?? now()->format('d M Y') }}</p>

    <table>
        <tr><th>Beneficiary</th><td>{{ $payout->beneficiary_name ?? 'Customer' }}</td></tr>
        <tr><th>Payout for</th><td>{{ class_basename($payout->payable_type) }} @if($payout->payable?->code) · {{ $payout->payable->code }} @endif</td></tr>
        <tr><th>Method</th><td>{{ $payout->method->label() }} @if($payout->gateway) ({{ ucfirst($payout->gateway) }}) @endif</td></tr>
        @if($payout->beneficiary_vpa)<tr><th>UPI ID</th><td>{{ $payout->beneficiary_vpa }}</td></tr>@endif
        @if($payout->beneficiary_account)<tr><th>Bank account</th><td>{{ $payout->beneficiary_account }} ({{ $payout->beneficiary_ifsc }})</td></tr>@endif
        @if($payout->gateway_payout_id)<tr><th>Gateway reference</th><td>{{ $payout->gateway_payout_id }}</td></tr>@endif
        <tr><th>Status</th><td>{{ $payout->status->label() }}</td></tr>
        <tr><th class="total">Amount paid</th><td class="total">{{ money($payout->amount) }}</td></tr>
    </table>

    <p class="footer">
        This is a computer-generated receipt for money paid by {{ $brand['name'] }}.
        For questions call {{ $brand['phone'] }} or email {{ $brand['email'] }}.
    </p>
</body>
</html>
