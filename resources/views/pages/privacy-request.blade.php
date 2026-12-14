<x-layouts.site title="Privacy request" description="Ask us to correct your data, withdraw consent, name a nominee, export or delete your data.">
    <div class="container-page py-10">
        <div class="mx-auto max-w-3xl">
            <h1 class="text-2xl font-bold">{{ __('Privacy request') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __('Use this form if you do not have an account, or if you prefer to write to us. We reply within 30 days. You can also see your cases in your account.') }}</p>

            @if (session('status'))
                <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('privacy.request.store') }}" class="card-pad mt-5 grid gap-3 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="label" for="pr-type">{{ __('What do you need?') }}</label>
                    <select id="pr-type" name="type" class="input" required>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('type') === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="pr-name">{{ __('Name') }}</label>
                    <input id="pr-name" name="name" class="input" required maxlength="120" value="{{ old('name', auth()->user()?->name) }}">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="pr-email">{{ __('Email') }}</label>
                    <input id="pr-email" name="email" type="email" class="input" required maxlength="191" value="{{ old('email', auth()->user()?->email) }}">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="pr-phone">{{ __('Mobile (optional)') }}</label>
                    <input id="pr-phone" name="phone" class="input" inputmode="numeric" maxlength="10" value="{{ old('phone', auth()->user()?->phone) }}">
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="pr-field">{{ __('Which detail is wrong? (correction only)') }}</label>
                    <input id="pr-field" name="field" class="input" maxlength="120" value="{{ old('field') }}">
                </div>
                <div>
                    <label class="label" for="pr-value">{{ __('What should it be? (correction only)') }}</label>
                    <input id="pr-value" name="value" class="input" maxlength="500" value="{{ old('value') }}">
                </div>
                <div>
                    <label class="label" for="pr-subject">{{ __('Which consent? (withdrawal only)') }}</label>
                    <select id="pr-subject" name="subject" class="input">
                        <option value="">{{ __('Choose') }}</option>
                        <option value="marketing" @selected(old('subject') === 'marketing')>{{ __('Marketing messages') }}</option>
                        <option value="cookies" @selected(old('subject') === 'cookies')>{{ __('Optional cookies') }}</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="pr-nominee">{{ __('Nominee name (nomination only)') }}</label>
                    <input id="pr-nominee" name="nominee_name" class="input" maxlength="120" value="{{ old('nominee_name') }}">
                </div>
                <div>
                    <label class="label" for="pr-nominee-phone">{{ __('Nominee mobile (nomination only)') }}</label>
                    <input id="pr-nominee-phone" name="nominee_phone" class="input" inputmode="numeric" maxlength="10" value="{{ old('nominee_phone') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="pr-details">{{ __('Details') }}</label>
                    <textarea id="pr-details" name="details" rows="5" class="input" maxlength="3000">{{ old('details') }}</textarea>
                    @error('details') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <button class="btn-primary">{{ __('Send request') }}</button>
                </div>
            </form>

            @auth
                @if ($cases['privacy']->isNotEmpty())
                    <section class="card-pad mt-5">
                        <h2 class="text-base font-semibold">{{ __('Your privacy requests') }}</h2>
                        <ul class="mt-3 divide-y divide-slate-100 text-sm">
                            @foreach ($cases['privacy'] as $case)
                                <li class="flex flex-wrap justify-between gap-2 py-2">
                                    <span>{{ $case->reference }} · {{ __($case->typeLabel()) }}</span>
                                    <span class="text-slate-500">{{ __(ucfirst(str_replace('_', ' ', $case->status))) }} · {{ __('due by') }} {{ $case->due_at->format('d M Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endauth
        </div>
    </div>
</x-layouts.site>
