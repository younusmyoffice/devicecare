<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>{{ __('Two-factor authentication') }}</title>
@vite('resources/css/app.css')</head>
<body class="bg-slate-50 p-4"><main class="card-pad mx-auto mt-8 max-w-md space-y-4">
<h1 class="text-xl font-semibold">{{ __('Two-factor authentication') }}</h1>
@if($codes)
<p>{{ __('Store these single-use recovery codes somewhere safe. They are shown only once.') }}</p>
<ul>@foreach($codes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
<a class="btn-primary" href="{{ session()->pull('url.intended',route('account.dashboard')) }}">{{ __('Continue') }}</a>
@else
@if($secret)
<p>{{ __('Add a time-based account in your authenticator app with this setup key.') }}</p>
<code class="block break-all">{{ $secret }}</code>
@endif
<form method="post" class="space-y-3" action="{{ route('factor.verify') }}">@csrf
<label class="label" for="factor">{{ __('Authenticator or recovery code') }}</label>
<input id="factor" name="factor" autocomplete="one-time-code" maxlength="32" required class="input">
@error('factor')<p role="alert">{{ $message }}</p>@enderror
<button class="btn-primary">{{ __('Verify') }}</button></form>
@endif
<form method="post" action="{{ route('logout') }}">@csrf<button class="underline">{{ __('Sign out') }}</button></form>
</main></body></html>
