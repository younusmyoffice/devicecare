@php
    // Config only: an error page must render even when the database is down.
    $brandName = config('brand.name', 'Mydeviceservice.com');
    $supportEmail = config('brand.support_email') ?: config('brand.email', 'support@mydeviceservice.com');
    $phone = config('brand.phone');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ $brandName }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
            color: #0f172a;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            line-height: 1.55;
        }
        header { background: #0f766e; padding: 18px 20px; }
        header a { color: #fff; font-size: 20px; font-weight: 800; text-decoration: none; letter-spacing: -0.3px; }
        main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 32px 16px; }
        .card { width: 100%; max-width: 560px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px 22px; }
        .code { margin: 0; color: #0f766e; font-size: 44px; line-height: 1; font-weight: 800; }
        h1 { margin: 12px 0 0; font-size: 22px; line-height: 1.3; }
        p { margin: 12px 0 0; font-size: 15px; color: #475569; }
        .actions { margin-top: 22px; display: flex; flex-wrap: wrap; gap: 10px; }
        .btn { display: inline-block; border-radius: 10px; padding: 11px 16px; font-size: 14px; font-weight: 700; text-decoration: none; }
        .primary { background: #0f766e; color: #fff; }
        .secondary { background: #fff; color: #0f766e; border: 1px solid #99f6e4; }
        footer { padding: 18px 16px 28px; text-align: center; font-size: 12px; color: #64748b; overflow-wrap: anywhere; }
        footer a { color: #0f766e; }
        @media (max-width: 420px) {
            .card { padding: 24px 18px; }
            .code { font-size: 38px; }
            h1 { font-size: 20px; }
        }
    </style>
</head>
<body>
    <header><a href="{{ url('/') }}">{{ $brandName }}</a></header>
    <main>
        <div class="card">
            <p class="code">@yield('code')</p>
            <h1>@yield('message')</h1>
            <p>@yield('detail')</p>
            <div class="actions">
                <a class="btn primary" href="{{ url('/') }}">{{ __('Go to the home page') }}</a>
                <a class="btn secondary" href="{{ url('/contact') }}">{{ __('Contact support') }}</a>
            </div>
        </div>
    </main>
    <footer>
        {{ $brandName }}
        @if ($supportEmail)
            · <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
        @endif
        @if ($phone)
            · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>
        @endif
    </footer>
</body>
</html>
