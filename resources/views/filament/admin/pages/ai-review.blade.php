<x-filament-panels::page>
    @php($answers = $this->answers())
    @forelse($answers as $answer)
        <x-filament::section :heading="'Conversation #'.$answer->conversation_id">
            <p>{{ $answer->created_at }} · {{ $answer->stop_reason === 'refusal' ? 'Refusal' : 'Thumbs down' }}</p>
            <p class="whitespace-pre-wrap">{{ is_string($answer->content) ? $answer->content : '' }}</p>
        </x-filament::section>
    @empty<p>No flagged answers.</p>@endforelse
    {{ $answers->links() }}
</x-filament-panels::page>
