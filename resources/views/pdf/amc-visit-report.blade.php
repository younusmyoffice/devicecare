<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>AMC visit report {{ $visit->contract?->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; margin: 32px; }
        h1 { font-size: 20px; margin: 0; }
        .muted { color: #64748b; }
        .header { border-bottom: 3px solid #0F766E; padding-bottom: 10px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        th { width: 34%; color: #475569; font-weight: normal; }
        .tick { color: #047857; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $brand['name'] }} — AMC visit report</h1>
        <div class="muted">{{ $brand['address'] }} · {{ $brand['phone'] }} · {{ $brand['email'] }}</div>
    </div>

    <table>
        <tr><th>Contract</th><td>{{ $visit->contract?->code }} — {{ $visit->contract?->company_name }}</td></tr>
        <tr><th>Plan</th><td>{{ $visit->contract?->plan?->name }}</td></tr>
        <tr><th>Scheduled</th><td>{{ $visit->scheduled_for?->format('d M Y, h:i A') }}</td></tr>
        <tr><th>Technician</th><td>{{ $visit->technician?->name }}</td></tr>
        <tr><th>Check in / out</th><td>{{ $visit->check_in_at?->format('d M Y, h:i A') }} — {{ $visit->check_out_at?->format('h:i A') }}</td></tr>
        <tr><th>Customer sign-off</th><td>{{ $visit->signed_by ?: 'Verified by OTP' }}</td></tr>
    </table>

    <h2 style="font-size:14px;margin-top:22px;">Checklist</h2>
    <table>
        @forelse (($visit->checklist ?? []) as $item => $done)
            <tr><td>{{ $item }}</td><td class="{{ $done ? 'tick' : '' }}">{{ $done ? 'Completed' : 'Not required / pending' }}</td></tr>
        @empty
            <tr><td>No checklist recorded</td><td></td></tr>
        @endforelse
    </table>

    @if ($visit->notes)
        <h2 style="font-size:14px;margin-top:22px;">Work performed</h2>
        <p>{{ $visit->notes }}</p>
    @endif

    @if ($visit->recommendations)
        <h2 style="font-size:14px;margin-top:22px;">Recommendations</h2>
        <p>{{ $visit->recommendations }}</p>
    @endif

    <p class="muted" style="margin-top:30px;font-size:10px;">Generated {{ now()->format('d M Y, h:i A') }}. This report is part of contract {{ $visit->contract?->code }}.</p>
</body>
</html>
