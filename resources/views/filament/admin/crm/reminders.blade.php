<x-filament-widgets::widget><x-filament::section heading="My follow-ups">
@foreach($tasks as $task)<p>{{ $task->due_on }} · {{ $task->body }} <x-filament::button size="xs" wire:click="complete({{ $task->id }})">Complete</x-filament::button></p>@endforeach
@foreach($leads as $lead)<p><a href="{{ \App\Filament\Admin\Resources\Leads\LeadResource::getUrl() }}">{{ $lead->follow_up_on }} · {{ $lead->name }}</a></p>@endforeach
@if($leads->isEmpty() && $tasks->isEmpty())<p>No follow-ups due.</p>@endif
</x-filament::section></x-filament-widgets::widget>
