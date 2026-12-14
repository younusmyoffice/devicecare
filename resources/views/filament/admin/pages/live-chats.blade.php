<x-filament-panels::page>
<div wire:poll.visible.5s x-data="{ unread: 0, sound: false }" x-init="unread=Number($refs.count.textContent); new MutationObserver(() => { const count=Number($refs.count.textContent); if (sound && count>unread) { const a=new AudioContext(); const o=a.createOscillator(); const g=a.createGain(); g.gain.value=0.04; o.connect(g);g.connect(a.destination);o.start();o.stop(a.currentTime+.15);o.onended=()=>a.close() } unread=count }).observe($refs.count,{childList:true,characterData:true,subtree:true})">
<p aria-live="polite">Waiting for staff <strong x-ref="count">{{ $chats->whereNotNull('waiting_at')->count() }}</strong></p>
<label><input type="checkbox" x-model="sound"> Sound on new chats</label>
<div class="mt-4 grid gap-4 md:grid-cols-3">
<section class="space-y-2">
@forelse($chats as $item)
<div wire:key="chat-id-{{ $item->id }}"><x-filament::button wire:click="choose({{ $item->id }})" :color="$item->waiting_at ? 'primary' : 'gray'">Chat #{{ $item->id }} · {{ $item->waiting_at ? 'Waiting' : 'Replied' }}</x-filament::button></div>
@empty<p>No open conversations</p>@endforelse
</section>
<section class="space-y-3 md:col-span-2">
@if($ticket)<p role="status">Support ticket {{ $ticket }}</p>@endif
@if($entries)
<h2>Chat #{{ $selected }}</h2>
@foreach($entries as $entry)
<p wire:key="line-{{ $entry->id }}" class="break-words"><strong>{{ $entry->role==='user'?'Customer':'Support' }}</strong> {{ $entry->content }}</p>
@endforeach
<x-filament::button color="gray" wire:click="greeting">Device question</x-filament::button>
@foreach($snippets as $snippet)
<x-filament::button color="gray" wire:click="canned({{ $snippet->id }})">{{ $snippet->title }}</x-filament::button>
@endforeach
<form wire:submit="send">
<label for="staff-reply">Reply</label>
<textarea class="block w-full rounded border p-2" id="staff-reply" wire:model="reply" required maxlength="4000"></textarea>
@error('reply')<p>{{ $message }}</p>@enderror
<x-filament::button type="submit">Send reply</x-filament::button>
<x-filament::button color="gray" wire:click="handoff">Hand off to ticket</x-filament::button>
</form>
@endif
</section></div></div>
</x-filament-panels::page>
