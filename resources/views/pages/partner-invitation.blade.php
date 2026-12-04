<x-layouts.site title="Accept partner invitation" noindex>
    <div class="container-page py-10">
        <h1 class="text-2xl font-bold">Accept your DeviceCare invitation</h1>
        <p>{{ \App\Enums\PartnerType::from($application->type)->label() }} · {{ $application->phone }}</p>
        <form method="post" class="mt-4 grid max-w-sm gap-3">
            @csrf
            @if (! auth()->user()->password)
                <label>Staff sign-in password <input class="input" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
                @error('password')<p role="alert">{{ $message }}</p>@enderror
            @endif
            <button class="btn-primary">Accept invitation</button>
        </form>
    </div>
</x-layouts.site>
