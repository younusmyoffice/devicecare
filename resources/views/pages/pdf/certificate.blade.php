<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $certificate->number }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; margin: 40px; }
    .border { border: 4px solid #0F766E; padding: 36px; }
    h1 { font-size: 22px; color: #0F766E; margin: 0 0 4px; text-align: center; }
    h2 { font-size: 13px; color: #64748b; font-weight: normal; text-align: center; margin: 0 0 28px; }
    p { line-height: 1.6; }
    table { width: 100%; margin-top: 20px; border-collapse: collapse; }
    td { padding: 6px 4px; border-bottom: 1px solid #e2e8f0; }
</style></head>
<body><div class="border">
    <h1>{{ $certificate->type->value === 'recycling' ? 'Certificate of Recycling' : 'Certificate of Data Destruction' }}</h1>
    <h2>{{ config('brand.name') }} · {{ config('brand.address') }}</h2>

    <p>Certificate number <strong>{{ $certificate->number }}</strong>, issued on {{ $certificate->issued_at?->format('d M Y') }}.</p>
    <p>This certifies that the equipment listed below was collected, processed and handled by {{ config('brand.name') }} and its authorised recycling partners in accordance with applicable e-waste rules. Data-bearing storage media were sanitised or physically destroyed using NIST 800-88 aligned methods.</p>

    <table>
        <tr><td><strong>Issued to</strong></td><td>{{ $certifiable->customer_name ?? $certifiable->contact_name ?? 'Customer' }}</td></tr>
        @if (! empty($certifiable->pincode))<tr><td><strong>Location</strong></td><td>{{ $certifiable->pincode }}</td></tr>@endif
        <tr><td><strong>Reference</strong></td><td>{{ $certifiable->code ?? '—' }}</td></tr>
        <tr><td><strong>Weight processed</strong></td><td>{{ $certificate->weight_kg ? $certificate->weight_kg.' kg' : 'As per asset register' }}</td></tr>
        <tr><td><strong>Serial numbers</strong></td><td>{{ ! empty($certificate->serials) ? implode(', ', $certificate->serials) : 'See attached asset register' }}</td></tr>
    </table>

    <p style="margin-top:28px">Verify this certificate at {{ $certificate->verifyUrl() }}.</p>
    <p style="margin-top:36px">Authorised signatory<br><strong>{{ config('brand.name') }}</strong></p>
</div></body></html>
