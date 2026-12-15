<!doctype html><html><head><meta charset="utf-8"><title>{{ $receipt->number() }}</title>
<style>body{font:13px DejaVu Sans,sans-serif;color:#0f172a;margin:36px}h1{color:#1D4ED8}p{padding:6px 0}</style></head>
<body>
<h1>{{ __('Payment receipt') }} · {{ $receipt->number() }}</h1>
<p>{{ brand('name') }} · {{ brand('address') }} · {{ brand('email') }}</p>
<p>{{ $receipt->created_at->format('d M Y, H:i') }} · {{ $receipt->job->code }}</p>
<p>{{ __('Received') }} · {{ strtoupper($receipt->method) }} · <strong>{{ money($receipt->amount) }}</strong></p>
@if(!gst_registered())<p>{{ __('Not registered under GST') }}</p>@endif
</body></html>
