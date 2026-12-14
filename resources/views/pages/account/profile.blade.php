<x-layouts.site title="My profile" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My profile") }}</h1>
            @if (session('status'))<div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
            @if (session('error'))<div class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>@endif
            <a class="mt-3 inline-block underline" href="{{ route('factor.show') }}">{{ __('Two-factor authentication') }}</a>
            <form method="POST" action="{{ route('account.profile.update') }}" class="card-pad mt-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="p-name">{{ __("Name") }}</label><input id="p-name" name="name" class="input" required value="{{ old('name', $user->name) }}">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="p-phone">{{ __("Mobile") }}</label><input id="p-phone" class="input bg-slate-50" value="{{ $user->phone }}" disabled></div>
                    <div><label class="label" for="p-email">{{ __("Email") }}</label><input id="p-email" type="email" name="email" class="input" value="{{ old('email', $user->email) }}">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="p-company">{{ __("Company") }}</label><input id="p-company" name="company_name" class="input" value="{{ old('company_name', $user->company_name) }}"></div>
                    @if (gst_registered())
                        <div class="sm:col-span-2"><label class="label" for="p-gstin">{{ __("GSTIN (for business invoices)") }}</label><input id="p-gstin" name="gstin" class="input" value="{{ old('gstin', $user->gstin) }}"></div>
                    @endif
                </div>
                <input type="hidden" name="cart_followup" value="0">
                <label class="mt-4 block"><input type="checkbox" name="cart_followup" value="1" @checked($user->cart_followup_consent_at)> {{ __('Contact me about unfinished carts') }}</label>
                <button class="btn-primary mt-4">{{ __("Save changes") }}</button>
            </form>

            <section class="card-pad mt-4">
                <h2 class="text-base font-semibold">{{ __("Your data") }}</h2>
                <p class="mt-1 text-xs text-slate-600">{{ __("Download a JSON copy of your account, orders, repairs, buybacks and pickups, or ask us to delete your account.") }}</p>
                <div class="mt-3 flex flex-wrap gap-3">
                    <a href="{{ route('account.data.export') }}" class="btn btn-secondary">{{ __("Download my data") }}</a>
                    <a href="{{ route('privacy.request') }}" class="btn btn-outline">{{ __("Privacy request") }}</a>
                    <button type="button" id="enable-push" class="btn btn-outline">{{ __("Enable status notifications") }}</button>
                </div>
                <p id="push-status" class="mt-2 text-xs text-slate-500"></p>

                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="text-sm font-semibold">{{ __('Marketing messages') }}</p>
                    @if ($user->marketing_opt_in_at && ! $user->marketing_opt_out_at)
                        <p class="mt-1 text-xs text-slate-600">{{ __('You are on the list. We may send offers and updates.') }}</p>
                        <form method="POST" action="{{ route('account.marketing.withdraw') }}" class="mt-2">
                            @csrf
                            <button class="btn-outline text-rose-700">{{ __('Turn off marketing messages') }}</button>
                        </form>
                    @else
                        <p class="mt-1 text-xs text-slate-600">{{ __('You are not on the marketing list. Repair and payment emails still reach you.') }}</p>
                        <form method="POST" action="{{ route('account.marketing.opt-in') }}" class="mt-2">
                            @csrf
                            <button class="btn-outline">{{ __('Turn on marketing messages') }}</button>
                        </form>
                    @endif
                </div>

                @if ($user->deletion_requested_at)
                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ __('Deletion requested on :date. Our privacy team will contact you.', ['date' => $user->deletion_requested_at->format('d M Y')]) }}</p>
                @else
                    <form method="POST" action="{{ route('account.delete-request') }}" class="mt-3" onsubmit="return confirm('Request deletion of your account?')">
                        @csrf
                        <label class="label" for="d-reason">{{ __("Reason (optional)") }}</label>
                        <input id="d-reason" name="reason" class="input" maxlength="500">
                        <button class="btn-outline mt-2 text-rose-700">{{ __("Request account deletion") }}</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
    @push('scripts')
        <script>
            (function () {
                const button = document.getElementById('enable-push');
                const status = document.getElementById('push-status');
                if (!button) return;

                if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                    button.disabled = true;
                    status.textContent = 'This browser does not support web push.';
                    return;
                }

                function urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - base64String.length % 4) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const raw = atob(base64);
                    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
                }

                button.addEventListener('click', async function () {
                    try {
                        const keyResponse = await fetch('{{ route('push.key') }}', { headers: { Accept: 'application/json' } });
                        const config = await keyResponse.json();

                        if (!config.publicKey) {
                            status.textContent = 'Notifications are not enabled on this environment yet.';
                            return;
                        }

                        const permission = await Notification.requestPermission();
                        if (permission !== 'granted') {
                            status.textContent = 'Permission was not granted.';
                            return;
                        }

                        const registration = await navigator.serviceWorker.register('/sw.js');
                        const existing = await registration.pushManager.getSubscription();
                        const subscription = existing || await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: urlBase64ToUint8Array(config.publicKey),
                        });

                        const response = await fetch('{{ route('push.subscribe') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            },
                            body: JSON.stringify(subscription.toJSON()),
                        });

                        status.textContent = response.ok ? 'Status notifications are on for this device.' : 'Could not save the subscription.';
                    } catch (error) {
                        status.textContent = 'Could not enable notifications on this device.';
                    }
                });
            })();
        </script>
    @endpush
</x-layouts.site>
