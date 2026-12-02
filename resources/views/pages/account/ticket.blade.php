<x-layouts.site :title="$ticket->code" noindex>
<section class="container-page space-y-4 py-8"><a href="{{ route('account.tickets') }}">{{ __('My tickets') }}</a>
<h1 class="text-2xl font-bold">{{ $ticket->code }} · {{ $ticket->subject }}</h1><p>{{ $ticket->status }}</p>
@foreach ($messages as $entry)<article class="card p-3"><time>{{ $entry->created_at }}</time><p class="whitespace-pre-wrap">{{ $entry->body }}</p></article>@endforeach
@if ($ticket->status !== 'closed')
<form method="post" action="{{ route('account.tickets.reply', $ticket->code) }}">@csrf
<label>{{ __('Message') }}<textarea class="input" name="body" maxlength="5000" required></textarea></label>
<button class="btn-primary">{{ __('Send') }}</button></form>
<form method="post" action="{{ route('account.tickets.close', $ticket->code) }}">@csrf<button class="btn-outline">{{ __('Close ticket') }}</button></form>
@endif
@if ($ticket->resolved_at)
<form method="post" action="{{ route('account.tickets.rate', $ticket->code) }}">@csrf
<label>{{ __('Rate support') }}<select name="csat">@foreach(range(1,5) as $rating)<option @selected($ticket->csat === $rating)>{{ $rating }}</option>@endforeach</select></label>
<button class="btn-outline">{{ __('Save rating') }}</button></form>
@endif
</section></x-layouts.site>
