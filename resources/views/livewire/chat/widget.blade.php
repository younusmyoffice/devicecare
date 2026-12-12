<section class="space-y-4">
    <h1 class="text-xl font-bold">{{ __('DeviceCare support') }}</h1>
    <p class="text-sm">{{ __('This chat is saved for customer support.') }} <a class="underline" target="_blank" rel="noopener" href="{{ url('/privacy-policy') }}">{{ __('Privacy policy') }}</a></p>
    <div role="log" aria-live="polite" class="space-y-2">
        @foreach ($messages as $entry)
            <article wire:key="message-{{ $entry->id }}" class="rounded-lg bg-slate-100 p-3">
                <strong>{{ $entry->role === 'user' ? __('You') : __('DeviceCare support') }}</strong>
                <p class="whitespace-pre-wrap break-words"><x-site.chat-text :text="(string) $entry->content" /></p>
                @if ($entry->role === 'assistant')
                    @foreach (['up' => __('Helpful'), 'down' => __('Unhelpful')] as $value => $label)
                        <button type="button" class="mr-2 underline" aria-pressed="{{ $entry->feedback === $value ? 'true' : 'false' }}" wire:click="feedback({{ $entry->id }}, '{{ $value }}')">{{ $label }}</button>
                    @endforeach
                @endif
            </article>
        @endforeach
    </div>
    @if ($ticket)
        <section wire:poll.visible.8s aria-live="polite">
            <p>{{ __('Support ticket') }} {{ $ticket->code }}</p>
            @if (! $ticket->first_response_at && $ticket->first_response_due_at)
                <p>{{ __('Expected reply by') }} {{ $ticket->first_response_due_at->format('d M Y H:i T') }}</p>
            @endif
            @foreach ($ticket->messages as $reply)
                <p wire:key="support-reply-{{ $reply->id }}" class="whitespace-pre-wrap">{{ $reply->body }}</p>
            @endforeach
        </section>
    @endif
    <p role="status">{{ $notice }}</p>
    @if ($chat->status === 'active')
        <div class="flex flex-wrap gap-2">
            @php
                $chips = [];
                if (feature_enabled('repairs')) { $chips[] = __('Track repair'); }
                if (feature_enabled('buyback')) { $chips[] = __('Sell my laptop'); }
                if (feature_enabled('scrap')) { $chips[] = __('Scrap pickup'); }
                if (feature_enabled('amc')) { $chips[] = __('AMC plans'); }
                if (feature_enabled('shop')) { $chips[] = __('Find a laptop'); }
            @endphp
            @foreach ($chips as $chip)
                <button type="button" class="rounded border px-2 py-1" wire:click="$set('message', '{{ $chip }}')">{{ $chip }}</button>
            @endforeach
            <button type="button" class="rounded border px-2 py-1" wire:click="handoff">{{ __('Talk to a person') }}</button>
        </div>
        <form wire:submit="send">
            <label for="chat-message">{{ __('Message') }}</label>
            <textarea id="chat-message" wire:model="message" maxlength="4000" required class="w-full rounded border p-2"></textarea>
            @error('message') <p role="alert">{{ $message }}</p> @enderror
            <button class="btn-primary">{{ __('Send') }}</button>
            <span wire:loading wire:target="send" role="status">{{ __('Writing a reply…') }}</span>
        </form>
        @guest
            <details wire:ignore.self><summary>{{ __('Verify phone for tracking') }}</summary>
                <form wire:submit="verifyPhone"><label>{{ __('Mobile number') }} <input wire:model="phone" type="tel" required></label><button>{{ __('Send verification code') }}</button></form>
                @error('phone') <p role="alert">{{ $message }}</p> @enderror
                <form wire:submit="confirmPhone"><label>{{ __('Verification code') }} <input wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></label><button>{{ __('Verify') }}</button></form>
                @error('code') <p role="alert">{{ $message }}</p> @enderror
            </details>
        @endguest
    @endif
    @if ($chat->status !== 'closed')
        <details><summary>{{ __('End and rate chat') }}</summary>
            @foreach (range(1, 5) as $rating)
                <button class="rounded border px-3 py-1" wire:click="finish({{ $rating }})">{{ $rating }} / 5</button>
            @endforeach
        </details>
    @endif
</section>
