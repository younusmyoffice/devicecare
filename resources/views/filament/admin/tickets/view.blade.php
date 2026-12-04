<x-filament-panels::page>
    <x-filament::section heading="Customer">
        <p>{{ $record->contact_email }} {{ $record->contact_phone }}</p>
        <p>{{ $record->code }} · {{ $record->subject }} · {{ $record->status }} · {{ $record->priority }}</p>
    </x-filament::section>
    <x-filament::section heading="Conversation">
        @foreach ($record->messages()->orderBy('created_at')->orderBy('id')->get() as $entry)
            <article><strong>{{ $entry->is_internal ? 'Internal note' : 'Public message' }}</strong> · {{ $entry->created_at }}
                <p class="whitespace-pre-wrap">{{ $entry->body }}</p>
                @foreach ($entry->attachments ?? [] as $attachment)
                    @if (isset($attachment['id'], $attachment['name']))<a href="{{ route('support.attachment', $attachment['id']) }}">{{ $attachment['name'] }}</a>@endif
                @endforeach
            </article>
        @endforeach
    </x-filament::section>
    <x-filament::section heading="Assistant transcript">
        @foreach (\App\Models\AiConversation::where('ticket_id', $record->id)->with('messages')->get() as $chat)
            @foreach ($chat->messages as $entry)
                @if ($entry->stop_reason !== 'tool_use')<p><strong>{{ $entry->role }}</strong> {{ $entry->content }}</p>@endif
            @endforeach
        @endforeach
    </x-filament::section>
</x-filament-panels::page>
