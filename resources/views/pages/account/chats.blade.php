<x-layouts.site :title="__('My chats')" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]"><x-site.account-nav />
        <section><h1 class="text-2xl font-bold">{{ __('My chats') }}</h1>
            @forelse ($chats as $chat)
                <a class="card my-2 block p-3" href="{{ route('account.chats.show', $chat->uuid) }}">{{ __('DeviceCare support') }} · {{ $chat->created_at->format('d M Y H:i') }}</a>
            @empty
                <p>{{ __('No conversations yet.') }}</p>
            @endforelse
            {{ $chats->links() }}
        </section>
    </div>
</x-layouts.site>
