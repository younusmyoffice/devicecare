<x-layouts.site title="Contact Our Frazer Town Repair Shop" description="Call, WhatsApp or email our Coles Road workshop in Frazer Town, Bengaluru. Check opening hours and arrange a repair or pickup.">
    <div class="container-page grid gap-8 py-10 lg:grid-cols-2">
        <div>
            <h1 class="text-3xl font-bold">{{ __("Talk to us") }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __("Our team replies to repair questions within 2 working days.") }}</p>

            <div class="mt-6 space-y-2 text-sm">
                <p><a href="{{ tel_link() }}" class="font-semibold text-brand-700">{{ brand('phone') }}</a> <span class="text-slate-500">{{ '· '.shop_hours() }}</span></p>
                <p><a href="mailto:{{ brand('email') }}" class="font-semibold text-brand-700">{{ brand('email') }}</a></p>
                <p class="text-slate-600">{{ brand('address') }}</p>
                <p><a href="{{ whatsapp_link('Hi, I need help with my device.') }}" class="inline-flex font-semibold text-emerald-700" target="_blank" rel="noopener">{{ __("Chat on WhatsApp →") }}</a></p>
            </div>

            <div class="card-pad mt-6">
                <h2 class="text-sm font-semibold">{{ __("Quick links") }}</h2>
                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                    @if (feature_enabled('repairs'))
                        <a href="{{ route('repair.book') }}" class="rounded-full bg-slate-100 px-3 py-1.5 hover:bg-brand-50">{{ __("Book repair") }}</a>
                    @endif
                    @if (feature_enabled('amc'))
                        <a href="{{ route('business') }}" class="rounded-full bg-slate-100 px-3 py-1.5 hover:bg-brand-50">{{ __("AMC enquiry") }}</a>
                    @endif
                    @if (feature_enabled('buyback'))
                        <a href="{{ route('sell.quote') }}" class="rounded-full bg-slate-100 px-3 py-1.5 hover:bg-brand-50">{{ __("Get buyback quote") }}</a>
                    @endif
                    @if (feature_enabled('scrap'))
                        <a href="{{ route('ewaste.schedule') }}" class="rounded-full bg-slate-100 px-3 py-1.5 hover:bg-brand-50">{{ __("Scrap pickup") }}</a>
                    @endif
                    <a href="{{ route('track.form') }}" class="rounded-full bg-slate-100 px-3 py-1.5 hover:bg-brand-50">{{ __("Track booking") }}</a>
                </div>
            </div>
        </div>

        <div class="card-pad">
            <h2 class="text-lg font-bold">{{ __("Send a message") }}</h2>
            @if (session('status'))
                <div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif
            <form method="POST" action="{{ route('contact.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <div><label class="label" for="c-name">{{ __("Name") }}</label><input id="c-name" name="name" class="input" required value="{{ old('name') }}">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="c-phone">{{ __("Mobile") }}</label><input id="c-phone" name="phone" maxlength="10" class="input" required value="{{ old('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label" for="c-email">{{ __("Email") }}</label><input id="c-email" type="email" name="email" class="input" value="{{ old('email') }}"></div>
                <div class="sm:col-span-2"><label class="label" for="c-subject">{{ __("Subject") }}</label><input id="c-subject" name="subject" class="input" value="{{ old('subject') }}"></div>
                <div class="sm:col-span-2"><label class="label" for="c-message">{{ __("Message") }}</label><textarea id="c-message" name="message" rows="4" class="input" required>{{ old('message') }}</textarea>@error('message')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><button class="btn-primary">{{ __("Send message") }}</button></div>
            </form>
        </div>
    </div>
</x-layouts.site>
