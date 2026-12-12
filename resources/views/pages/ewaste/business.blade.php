<x-layouts.site title="Business e-waste recycling & IT asset disposal" :description="gst_registered() ? 'Compliant bulk IT asset disposal with GST invoicing, data destruction certificates and AMC options.' : 'Compliant bulk IT asset disposal with invoicing, data destruction certificates and AMC options.'">
    <section class="bg-brand-900 py-12 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("Business") }}</p>
            <h1 class="mt-2 text-3xl font-extrabold">{{ __("Compliant IT asset disposal") }}</h1>
            <p class="mt-3 max-w-2xl text-sm text-white/80">Bulk buyback or recycling for offices, schools and factories. {{ gst_registered() ? 'GST invoicing, ' : 'Invoicing, ' }}asset registers, pickup logistics and data-destruction certificates included.</p>
        </div>
    </section>

    <div class="container-page grid gap-8 py-10 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("We handle") }}</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 text-sm">
                    @foreach (['Laptops, desktops and servers', 'Monitors, printers and network gear', 'Phones, tablets and POS devices', 'Batteries and UPS units', 'Bulk asset buyback with market-linked pricing', 'Data wipe with serial-wise certificate'] as $item)
                        <p class="rounded-lg bg-slate-50 px-3 py-2">{{ $item }}</p>
                    @endforeach
                </div>
            </div>

            @if ($plans->isNotEmpty())
                <div class="card-pad">
                    <h2 class="text-lg font-bold">{{ __("AMC plans for businesses") }}</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($plans as $plan)
                            <div class="rounded-xl border border-slate-200 p-4">
                                <p class="font-semibold">{{ $plan->name }}</p>
                                <p class="mt-1 text-xs text-slate-600">{{ $plan->description }}</p>
                                <p class="mt-2 text-sm font-bold text-brand-700">{{ money($plan->price_per_device) }} <span class="text-xs font-normal text-slate-500">/ {{ $plan->duration_months.' months' }}</span></p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('ewaste.business.store') }}" enctype="multipart/form-data" class="card-pad">
                @csrf
                <h2 class="text-lg font-bold">{{ __("Request a quotation") }}</h2>
                @if (session('status'))
                    <div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
                @endif
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="b-company">{{ __("Company name") }}</label><input id="b-company" name="company_name" class="input" required value="{{ old('company_name') }}">@error('company_name')<p class="error">{{ $message }}</p>@enderror</div>
                    @if (gst_registered())
                        <div><label class="label" for="b-gstin">{{ __("GSTIN") }}</label><input id="b-gstin" name="gstin" class="input" value="{{ old('gstin') }}"></div>
                    @endif
                    <div><label class="label" for="b-contact">{{ __("Contact name") }}</label><input id="b-contact" name="contact_name" class="input" required value="{{ old('contact_name') }}">@error('contact_name')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="b-phone">{{ __("Phone") }}</label><input id="b-phone" name="phone" maxlength="10" class="input" required value="{{ old('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="b-email">{{ __("Email") }}</label><input id="b-email" type="email" name="email" class="input" value="{{ old('email') }}"></div>
                    <div>
                        <label class="label" for="b-type">{{ __("Requirement") }}</label>
                        <select id="b-type" name="type" class="input">
                            <option value="bulk_ewaste">{{ __("Bulk e-waste recycling") }}</option>
                            <option value="bulk_laptops">{{ __("Bulk laptop buyback") }}</option>
                            <option value="rental">{{ __("Laptop rental") }}</option>
                            <option value="amc">{{ __("AMC") }}</option>
                        </select>
                    </div>
                    <div><label class="label" for="b-items">{{ __("Items") }}</label><input id="b-items" name="items" class="input" placeholder="e.g. 40 laptops, 12 monitors" value="{{ old('items') }}"></div>
                    <div><label class="label" for="b-qty">{{ __("Quantity") }}</label><input id="b-qty" name="quantity" class="input" placeholder="e.g. ~250 kg" value="{{ old('quantity') }}"></div>
                    <div class="sm:col-span-2"><label class="label" for="b-notes">{{ __("Notes") }}</label><textarea id="b-notes" name="notes" rows="3" class="input">{{ old('notes') }}</textarea></div>
                    <div class="sm:col-span-2"><label class="label" for="b-att">{{ __("Asset list (PDF/Excel, optional)") }}</label><input id="b-att" type="file" name="attachment" class="input py-2"></div>
                    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="data_destruction" value="1" class="rounded border-slate-300 text-brand-700"> {{ __("I need data-destruction certificates") }}</label>
                </div>
                <button class="btn-primary mt-4">{{ __("Request quote") }}</button>
            </form>
        </div>

        <aside class="card h-fit p-5">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Why DeviceCare") }}</h2>
            <ul class="mt-3 space-y-2 text-sm text-slate-700">
                <li>{{ __("✓ EPR-aligned recycling partners") }}</li>
                <li>{{ __("✓ Serial-wise asset register and certificates") }}</li>
                <li>{{ gst_registered() ? __("✓ GST invoicing and reverse pickup") : __("✓ Invoicing and reverse pickup") }}</li>
                <li>{{ __("✓ Market-linked buyback valuation") }}</li>
            </ul>
            <p class="mt-4 text-xs text-slate-500">{{ __("Response within one working day. For urgent requirements call") }} <a href="{{ tel_link() }}" class="font-semibold text-brand-700">{{ brand('phone') }}</a>.</p>
        </aside>
    </div>
</x-layouts.site>
