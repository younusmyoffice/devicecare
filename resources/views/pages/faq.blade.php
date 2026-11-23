<x-layouts.site title="Frequently asked questions" description="Answers about repairs, buyback, scrap rates, warranties and data safety.">
    <div class="container-page py-10">
        <div class="mx-auto max-w-3xl">
            <h1 class="text-3xl font-bold">{{ __("Frequently asked questions") }}</h1>
            @foreach ($faqs as $page => $items)
                <section class="mt-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-brand-700">{{ $page ?: 'General' }}</h2>
                    <div class="mt-3 space-y-2">
                        @foreach ($items as $faq)
                            <details class="card p-4">
                                <summary class="cursor-pointer text-sm font-semibold">{{ $faq->question }}</summary>
                                <p class="mt-2 text-sm text-slate-600">{{ $faq->answer }}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.site>
