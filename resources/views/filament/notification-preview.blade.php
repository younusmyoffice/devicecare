@php
    $rendered = $template->render([
        'name' => 'Demo Customer',
        'code' => 'RPR-260001',
        'amount' => '₹2,499',
        'otp' => '1234',
        'date' => now()->format('d M Y'),
        'track_url' => url('/track'),
    ]);
@endphp

<div class="space-y-3 text-sm">
    <p class="text-xs uppercase tracking-wide text-gray-500">Channel: {{ $template->channel }}</p>
    <p><strong>Subject:</strong> {{ $rendered['subject'] }}</p>

    @if ($template->channel === 'mail')
        <div class="overflow-hidden rounded-lg border border-gray-200">
            {!! view('emails.branded', ['subjectLine' => $rendered['subject'], 'bodyText' => $rendered['body']])->render() !!}
        </div>
    @else
        <pre class="whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs">{{ $rendered['body'] }}</pre>
    @endif

    <p class="text-xs text-gray-500">Sample values are used: name, code, amount, otp, date, track_url.</p>
</div>
