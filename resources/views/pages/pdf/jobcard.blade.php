<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $job->code }}</title>
<style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;margin:30px;color:#0f172a} h1{font-size:17px;color:#0F766E;margin:0} table{width:100%;border-collapse:collapse;margin-top:12px} th,td{border-bottom:1px solid #e2e8f0;padding:6px;text-align:left} th{background:#f8fafc;font-size:10px;text-transform:uppercase;color:#475569} .muted{color:#64748b}</style></head>
<body>
    <h1>Repair job card</h1>
    <p class="muted">{{ brand('name') }} · {{ $job->code }}</p>
    <table>
        <tr><th>Customer</th><td>{{ $job->user?->name }}</td><th>Mobile</th><td>{{ $job->user?->phone ?? ($job->address_snapshot['phone'] ?? '') }}</td></tr>
        <tr><th>Device</th><td>{{ $job->device_details['device'] ?? ($job->brand?->name.' '.$job->deviceModel?->name) }}</td><th>Mode</th><td>{{ $job->service_mode?->label() }}</td></tr>
        <tr><th>Technician</th><td>{{ $job->technician?->name ?? '—' }}</td><th>Status</th><td>{{ $job->status->label() }}</td></tr>
        <tr><th>Quote</th><td>{{ $job->quote_amount ? money($job->quote_amount) : '—' }}</td><th>Total</th><td>{{ $job->total ? money($job->total) : '—' }}</td></tr>
    </table>
    <p style="margin-top:14px"><strong>Diagnosis</strong><br>{{ $job->diagnosis ?: 'Pending' }}</p>
    <table>
        <thead><tr><th>Service</th><th>Qty</th><th>Amount</th></tr></thead>
        <tbody>
        @foreach ($job->services as $line)
            <tr><td>{{ $line->name ?? $line->service?->name }}</td><td>{{ $line->qty ?? 1 }}</td><td>{{ money($line->total ?? $line->price) }}</td></tr>
        @endforeach
        @foreach ($job->parts as $part)
            <tr><td>{{ $part->name }} (part)</td><td>{{ $part->qty }}</td><td>{{ money($part->total ?? $part->price) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted" style="margin-top:20px">Warranty: {{ max(30, (int) $job->warranty_days) }} days from handover. Repair charges are not refundable once approved work is done. Customer signature: ____________________</p>
</body></html>
