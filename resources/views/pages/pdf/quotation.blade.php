<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Quotation {{ $job->code }}</title>
<style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;margin:30px;color:#0f172a} h1{font-size:17px;color:#1D4ED8;margin:0} table{width:100%;border-collapse:collapse;margin-top:12px} th,td{border-bottom:1px solid #e2e8f0;padding:6px;text-align:left} th{background:#f8fafc;font-size:10px;text-transform:uppercase;color:#475569} .muted{color:#64748b}</style></head>
<body>
    <h1>Repair quotation</h1>
    <p class="muted">{{ brand('name') }} · {{ $job->code }} · {{ now()->format('d M Y') }}</p>
    <p>Dear {{ $job->user?->name ?? 'Customer' }},</p>
    <p>Based on our diagnosis of your {{ $job->device_details['device'] ?? ($job->brand?->name.' '.$job->deviceModel?->name) }}, the following repair is recommended:</p>
    @if ($job->diagnosis)<p class="muted">{{ $job->diagnosis }}</p>@endif
    <table>
        <thead><tr><th>Item</th><th>Amount</th></tr></thead>
        <tbody>
        @foreach ($job->services as $line)
            <tr><td>{{ $line->name ?? $line->service?->name }}</td><td>{{ money($line->total ?? $line->price) }}</td></tr>
        @endforeach
        @foreach ($job->parts as $part)
            <tr><td>{{ $part->name }}</td><td>{{ money($part->total ?? $part->price) }}</td></tr>
        @endforeach
        <tr><td><strong>Total</strong></td><td><strong>{{ money($job->quote_amount) }}</strong></td></tr>
        </tbody>
    </table>
    @if ($job->isOutcomeUncertain())
        <table style="margin-top:12px; border:1px solid #b45309; background:#fffbeb">
            <tr><td style="border:none"><strong>Uncertain outcome.</strong> {{ $job->uncertain_reason }}<br>
            The fault may return. This charge is not refundable. The 30-day warranty still covers the replaced part and our workmanship. Refund Policy: {{ route('pages.show', 'refund-policy') }}</td></tr>
        </table>
    @endif
    @if($job->approval_token)
    <p style="margin-top:14px">Approve online: {{ route('repair.quote.show', [$job->code, $job->approval_token]) }}</p>
    @endif
    <p class="muted">Diagnosis is free. Quote valid for 7 days. No work begins until you approve. @if($job->warranty_days && !$job->quoteWasDeclined()) Warranty of 30 days from handover applies to the replaced part and workmanship. @else {{ __('No warranty') }}. @endif Repair charges are not refundable once approved work is done.</p>
    <p class="muted">Questions: {{ brand('email') }} · {{ brand('phone') }}</p>
@if(!gst_registered())<p class="muted">{{ __('Not registered under GST') }}</p>@endif
</body></html>
