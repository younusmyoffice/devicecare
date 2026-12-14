<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $invoice->number }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 28px; }
    h1 { font-size: 18px; margin: 0; color: #0F766E; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th, td { border-bottom: 1px solid #e2e8f0; padding: 7px 6px; text-align: left; }
    th { background: #f8fafc; font-size: 10px; text-transform: uppercase; color: #475569; }
    .right { text-align: right; }
    .muted { color: #64748b; }
    .totals td { border: none; padding: 3px 6px; }
</style></head>
<body>
    <table style="margin-top:0"><tr>
        <td style="border:none">
            @php($taxInvoice = gst_registered() && ($invoice->cgst + $invoice->sgst + $invoice->igst) > 0)
            <h1>{{ $taxInvoice ? 'TAX INVOICE' : 'INVOICE' }}</h1>
            <p class="muted" style="margin:4px 0 0">{{ brand('name') }}<br>{{ brand('address') }}@if ($taxInvoice && brand('gstin'))<br>GSTIN: {{ brand('gstin') }}@endif</p>
        </td>
        <td style="border:none" class="right">
            <p style="margin:0"><strong>{{ $invoice->number }}</strong></p>
            <p class="muted" style="margin:2px 0 0">Date: {{ $invoice->issued_at?->format('d M Y') }}</p>
            @if ($taxInvoice)<p class="muted" style="margin:2px 0 0">Place of supply: {{ $invoice->state }}</p>@endif
        </td>
    </tr></table>

    <table><tr>
        <td style="border:none; width:50%">
            <strong>Billed to</strong><br>
            {{ $invoice->customer_name }}<br>
            @if ($taxInvoice && $invoice->customer_gstin) GSTIN: {{ $invoice->customer_gstin }}<br>@endif
            @isset($order)
                {{ $order->shipping_address['line1'] ?? '' }}<br>
                {{ $order->shipping_address['city'] ?? '' }} — {{ $order->shipping_address['pincode'] ?? '' }}
            @endisset
        </td>
        <td style="border:none" class="right">
            @isset($order)<p style="margin:0">Order: {{ $order->code }}</p>@endisset
            @isset($job)<p style="margin:0">Repair: {{ $job->code }}</p>@endisset
        </td>
    </tr></table>

    <table>
        <thead><tr><th>Description</th><th class="right">Qty</th><th class="right">Amount</th></tr></thead>
        <tbody>
        @isset($order)
            @foreach ($order->items as $item)
                <tr><td>{{ $item->title }}</td><td class="right">{{ $item->qty }}</td><td class="right">{{ money($item->total) }}</td></tr>
            @endforeach
        @endisset
        @isset($job)
            @if ($job->quoteWasDeclined())
                <tr><td>Diagnosis (declined quote)</td><td class="right">1</td><td class="right">{{ money(0) }}</td></tr>
            @else
                @if ($job->quote_amount)
                    @php($pickup = (int) ($job->address_snapshot['pickup_charge_paise'] ?? 0))
                    <tr><td>Approved repair — {{ $job->services->pluck('name')->join(', ') }}</td><td class="right">1</td><td class="right">{{ money($job->quote_amount - $pickup) }}</td></tr>
                    @if ($pickup)
                        <tr><td>Pickup and drop</td><td class="right">1</td><td class="right">{{ money($pickup) }}</td></tr>
                    @endif
                @else
                @foreach ($job->services as $line)
                    <tr><td>{{ $line->name ?? $line->service?->name }}</td><td class="right">1</td><td class="right">{{ money($line->total ?? $line->price) }}</td></tr>
                @endforeach
                @foreach ($job->parts as $part)
                    <tr><td>{{ $part->name }}</td><td class="right">{{ $part->qty }}</td><td class="right">{{ money($part->total ?? $part->price) }}</td></tr>
                @endforeach
                @endif
            @endif
        @endisset
        </tbody>
    </table>

    <table class="totals" style="width:45%; margin-left:auto">
        @if ($taxInvoice)
            <tr><td class="muted">Taxable value</td><td class="right">{{ money($invoice->taxable_amount) }}</td></tr>
            @if ($invoice->cgst + $invoice->sgst > 0)
                <tr><td class="muted">CGST @ 9%</td><td class="right">{{ money($invoice->cgst) }}</td></tr>
                <tr><td class="muted">SGST @ 9%</td><td class="right">{{ money($invoice->sgst) }}</td></tr>
            @else
                <tr><td class="muted">IGST @ 18%</td><td class="right">{{ money($invoice->igst) }}</td></tr>
            @endif
        @endif
        <tr><td><strong>Total</strong></td><td class="right"><strong>{{ money($invoice->total) }}</strong></td></tr>
    </table>

    @isset($job)
        @if ($job->uncertainOutcomeLine())
            <p class="muted" style="margin-top:10px">{{ $job->uncertainOutcomeLine() }}</p>
        @endif
    @endisset

    <p class="muted" style="margin-top:24px">This is a computer-generated invoice.@if ($taxInvoice) Prices are inclusive of GST.@endif
        @isset($job)
            Repair charges are not refundable once you approve the work and we complete it. @if($job->warranty_days && !$job->quoteWasDeclined()) A failed repair is redone free under the Warranty Policy (30 days from handover). @else {{ __('No warranty') }}. @endif
        @else
            Goods once sold are subject to our warranty and returns policy.
        @endisset
        Questions: {{ brand('email') }}.
    </p>
@if(!gst_registered())<p class="muted">{{ __('Not registered under GST') }}</p>@endif
</body></html>
