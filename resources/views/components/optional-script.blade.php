@props(['src'])

{{-- Renders only after the visitor chooses "Accept all". Server-side cookies
     decide this, so an optional tag never reaches the page for essential-only. --}}
@if (cookie_consent_allows('optional'))
    <script src="{{ $src }}" {{ $attributes }}></script>
@endif
