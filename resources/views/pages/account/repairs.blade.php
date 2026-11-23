<x-layouts.site title="My repairs" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My repairs") }}</h1>
            <div class="mt-4 space-y-2">
                @forelse ($jobs as $job)
                    <a href="{{ route('account.repairs.show', $job) }}" class="card flex flex-wrap items-center justify-between gap-2 p-4 text-sm hover:border-brand-400">
                        <div>
                            <p class="font-semibold">{{ $job->code }}</p>
                            <p class="text-xs text-slate-500">{{ $job->brand?->name }} {{ $job->deviceModel?->name }} · {{ $job->created_at->format('d M Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs font-semibold text-brand-700">{{ $job->status->label() }}</p>
                            <p class="text-xs text-slate-500">{{ $job->total ? money($job->total) : '—' }}</p>
                        </div>
                    </a>
                @empty
                    <p class="card-pad text-sm text-slate-600">{{ __("No repairs yet.") }} <a href="{{ route('repair.book') }}" class="font-semibold text-brand-700">{{ __("Book a repair \u2192") }}</a></p>
                @endforelse
            </div>
            <div class="mt-6">{{ $jobs->links() }}</div>
        </div>
    </div>
</x-layouts.site>
