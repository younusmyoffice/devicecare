<x-layouts.site title="Grievance" description="Write to our grievance officer. We acknowledge within two working days and resolve within 30 days.">
    <div class="container-page py-10">
        <div class="mx-auto max-w-3xl">
            <h1 class="text-2xl font-bold">{{ __('Grievance') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __('Write to our grievance officer about a privacy or service problem. We acknowledge within two working days (Monday to Saturday) and resolve within 30 days.') }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ __('Email') }}: {{ brand('email') }}</p>

            @if (session('status'))
                <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('grievance.store') }}" class="card-pad mt-5 grid gap-3 sm:grid-cols-2">
                @csrf
                <div>
                    <label class="label" for="g-name">{{ __('Name') }}</label>
                    <input id="g-name" name="name" class="input" required maxlength="120" value="{{ old('name', auth()->user()?->name) }}">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="g-email">{{ __('Email') }}</label>
                    <input id="g-email" name="email" type="email" class="input" required maxlength="191" value="{{ old('email', auth()->user()?->email) }}">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="g-phone">{{ __('Mobile (optional)') }}</label>
                    <input id="g-phone" name="phone" class="input" inputmode="numeric" maxlength="10" value="{{ old('phone', auth()->user()?->phone) }}">
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="g-code">{{ __('Repair or order code (optional)') }}</label>
                    <input id="g-code" name="related_code" class="input" maxlength="40" value="{{ old('related_code') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="g-subject">{{ __('Subject') }}</label>
                    <input id="g-subject" name="subject" class="input" required maxlength="191" value="{{ old('subject') }}">
                    @error('subject') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="g-message">{{ __('What happened?') }}</label>
                    <textarea id="g-message" name="message" rows="6" class="input" required maxlength="5000">{{ old('message') }}</textarea>
                    @error('message') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <button class="btn-primary">{{ __('Send grievance') }}</button>
                </div>
            </form>

            @auth
                @if ($cases['grievances']->isNotEmpty())
                    <section class="card-pad mt-5">
                        <h2 class="text-base font-semibold">{{ __('Your grievances') }}</h2>
                        <ul class="mt-3 divide-y divide-slate-100 text-sm">
                            @foreach ($cases['grievances'] as $case)
                                <li class="flex flex-wrap justify-between gap-2 py-2">
                                    <span>{{ $case->reference }} · {{ $case->subject }}</span>
                                    <span class="text-slate-500">{{ __(ucfirst($case->status)) }} · {{ __('due by') }} {{ $case->due_resolve_at->format('d M Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endauth
        </div>
    </div>
</x-layouts.site>
