<x-layouts.site title="My profile" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My profile") }}</h1>
            @if (session('status'))<div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
            @if (session('error'))<div class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>@endif
            <form method="POST" action="{{ route('account.profile.update') }}" class="card-pad mt-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="p-name">{{ __("Name") }}</label><input id="p-name" name="name" class="input" required value="{{ old('name', $user->name) }}">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="p-phone">{{ __("Mobile") }}</label><input id="p-phone" class="input bg-slate-50" value="{{ $user->phone }}" disabled></div>
                    <div><label class="label" for="p-email">{{ __("Email") }}</label><input id="p-email" type="email" name="email" class="input" value="{{ old('email', $user->email) }}">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="p-company">{{ __("Company") }}</label><input id="p-company" name="company_name" class="input" value="{{ old('company_name', $user->company_name) }}"></div>
                    <div class="sm:col-span-2"><label class="label" for="p-gstin">{{ __("GSTIN (for business invoices)") }}</label><input id="p-gstin" name="gstin" class="input" value="{{ old('gstin', $user->gstin) }}"></div>
                </div>
                <button class="btn-primary mt-4">{{ __("Save changes") }}</button>
            </form>
        </div>
    </div>
</x-layouts.site>
