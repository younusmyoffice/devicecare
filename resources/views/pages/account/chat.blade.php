<x-layouts.site :title="__('My chats')" noindex>
    <section class="container-page py-8"><a class="underline" href="{{ route('account.chats') }}">{{ __('My chats') }}</a>
        <h1 class="my-4 text-xl font-bold">{{ __('DeviceCare support') }} · {{ $chat->created_at->format('d M Y') }}</h1>
        @foreach ($messages as $entry)
            <article class="card my-2 p-3"><strong>{{ $entry->role === 'user' ? __('You') : __('DeviceCare support') }}</strong>
                <p class="whitespace-pre-wrap break-words"><x-site.chat-text :text="(string) $entry->content" /></p>
            </article>
        @endforeach
    </section>
</x-layouts.site>
