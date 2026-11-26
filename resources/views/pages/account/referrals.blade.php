<x-layouts.site title="Referrals & rewards" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">Referrals & rewards</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __("Share DeviceCare, earn points when a friend completes their first repair, order or pickup.") }}</p>

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="card-pad">
                    <p class="text-xs uppercase text-slate-400">{{ __("Points balance") }}</p>
                    <p class="mt-1 text-3xl font-bold text-brand-700">{{ number_format($user->reward_points) }}</p>
                </div>
                <div class="card-pad sm:col-span-2">
                    <p class="text-xs uppercase text-slate-400">{{ __("Your referral code") }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <input readonly value="{{ $user->referral_code }}" class="input max-w-[180px] font-mono uppercase" onfocus="this.select()">
                        @php($link = url('/?ref='.$user->referral_code))
                        <input readonly value="{{ $link }}" class="input max-w-full flex-1 text-xs" onfocus="this.select()">
                    </div>
                </div>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <div class="card-pad">
                    <h2 class="text-lg font-bold">Friends joined</h2>
                    <p class="text-xs text-slate-500">{{ $invited->count() }} referred {{ Str::plural('account', $invited->count()) }}</p>
                    <ul class="mt-3 grid gap-2 text-sm">
                        @forelse ($invited as $friend)
                            <li class="flex items-center justify-between border-b border-slate-100 pb-2 last:border-0">
                                <span>{{ $friend->name }}</span>
                                <span class="text-xs text-slate-400">{{ $friend->created_at?->format('M Y') }}</span>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">No sign-ups yet — share your code to get started.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="card-pad">
                    <h2 class="text-lg font-bold">Points statement</h2>
                    <ul class="mt-3 grid gap-2 text-sm">
                        @forelse ($transactions as $transaction)
                            <li class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2 last:border-0">
                                <span>
                                    {{ $transaction->reason }}
                                    <span class="block text-xs text-slate-400">{{ $transaction->created_at?->format('d M Y') }}</span>
                                </span>
                                <span class="font-semibold {{ $transaction->points >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $transaction->points >= 0 ? '+' : '' }}{{ $transaction->points }}</span>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">No points yet. Points appear after a completed service.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <p class="mt-6 text-xs text-slate-500">Points are credited after a completed repair, delivered order or paid pickup and can be redeemed against future services. One referral code per account.</p>
        </div>
    </div>
</x-layouts.site>
