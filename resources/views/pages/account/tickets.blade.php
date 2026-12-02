<x-layouts.site :title="__('My tickets')" noindex>
<div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]"><x-site.account-nav />
<section><h1 class="text-2xl font-bold">{{ __('My tickets') }}</h1>
@forelse ($tickets as $ticket)
<a class="card my-3 block p-4" href="{{ route('account.tickets.show', $ticket->code) }}">{{ $ticket->code }} · {{ $ticket->subject }} · {{ $ticket->status }}</a>
@empty
<p>{{ __('No tickets yet.') }}</p>
@endforelse
{{ $tickets->links() }}</section></div></x-layouts.site>
