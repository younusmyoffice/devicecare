<div class="space-y-3">
@if($lead->notes)<p class="whitespace-pre-wrap">{{ $lead->notes }}</p>@endif
@forelse($entries as $entry)<p class="whitespace-pre-wrap">{{ $entry->body }} @if($entry->due_on) · Due {{ $entry->due_on }} @endif @if($entry->completed_at) · Completed {{ $entry->completed_at }} @endif</p>@empty<p>No additional notes or tasks.</p>@endforelse
</div>
