<x-layouts.site title="AMC contracts" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("AMC contracts") }}</h1>
            @if (session('status'))<div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif

            <div class="mt-4 grid gap-3">
                @forelse ($contracts as $contract)
                    <div class="card-pad">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold">{{ $contract->company_name }} <span class="text-slate-400">· {{ $contract->code }}</span></p>
                                <p class="text-xs text-slate-600">{{ $contract->plan?->name }} · {{ $contract->devices_count }} devices</p>
                            </div>
                            <span class="badge">{{ $contract->status->label() }}</span>
                        </div>
                        <div class="mt-3 grid gap-2 text-xs text-slate-600 sm:grid-cols-3">
                            <p><span class="text-slate-400">{{ __("Started") }}</span><br>{{ $contract->start_date?->format('d M Y') }}</p>
                            <p><span class="text-slate-400">{{ __("Renews \/ expires") }}</span><br>{{ $contract->end_date?->format('d M Y') }}</p>
                            <p><span class="text-slate-400">{{ __("Contract value") }}</span><br>₹{{ number_format($contract->amount / 100) }}</p>
                        </div>
                        @if ($contract->status === \App\Enums\AmcStatus::Draft && $contract->amount > 0)
                            <a href="{{ route('payables.pay', ['amc', $contract->code]) }}" class="btn btn-primary mt-3">{{ __("Pay contract amount") }}</a>
                        @endif
                        @if ($contract->visits->isNotEmpty())
                            <p class="mt-3 text-xs font-semibold uppercase text-slate-400">{{ __("Scheduled visits") }}</p>
                            <ul class="mt-1 grid gap-1 text-xs text-slate-600">
                                @foreach ($contract->visits as $visit)
                                    <li class="flex flex-wrap items-center gap-2">
                                        <span>{{ $visit->scheduled_for?->format('d M Y, h:i A') }} — {{ ucfirst(str_replace('_', ' ', $visit->status)) }}</span>
                                        @if ($visit->status === 'completed')
                                            <a class="text-brand-700 underline" href="{{ route('amc.visits.report', $visit) }}">{{ __('Visit report') }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if (in_array($contract->status, [\App\Enums\AmcStatus::Active, \App\Enums\AmcStatus::Expired], true))
                            <form method="POST" action="{{ route('account.amc.renew', $contract->code) }}" class="mt-3">
                                @csrf
                                <button class="btn btn-outline">{{ __('Renew this contract') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="card-pad text-sm text-slate-600">{{ __("No AMC contracts yet. Choose a plan to cover your team's devices.") }}</div>
                @endforelse
            </div>

            <h2 class="mt-8 text-lg font-bold">{{ __("Available plans") }}</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    <div class="card p-4 text-sm">
                        <p class="font-semibold">{{ $plan->name }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $plan->description }}</p>
                        <p class="mt-2 font-bold text-brand-700">{{ money($plan->price_per_device) }} <span class="text-xs font-normal text-slate-500">/ device / {{ $plan->duration_months }} mo</span></p>
                        <a href="{{ route('business.amc', $plan->slug) }}" class="btn btn-secondary mt-3 w-full">{{ __("View plan") }}</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.site>
