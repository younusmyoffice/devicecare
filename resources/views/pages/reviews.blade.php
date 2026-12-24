<x-layouts.site title="Customer reviews" description="Read verified customer reviews for laptop, MacBook and desktop repairs in Bengaluru." :noindex="$count === 0">
    <div class="container-page py-10">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold">{{ __("Customer reviews") }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $average }} / 5 from {{ $count }} reviews</p>
            </div>
            <a href="{{ route('contact') }}" class="btn-outline btn-sm">{{ __("Share your experience") }}</a>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($testimonials as $testimonial)
                <figure class="card p-5">
                    <div class="flex text-accent-500">
                        @for ($i = 1; $i <= 5; $i++)
                            <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 {{ $i <= $testimonial->rating ? '' : 'text-slate-200' }}"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L1.5 7.7l5.9-.9z"/></svg>
                        @endfor
                    </div>
                    <blockquote class="mt-3 text-sm text-slate-700">“{{ $testimonial->comment }}”</blockquote>
                    <figcaption class="mt-3 text-xs text-slate-500">{{ $testimonial->name }} · {{ $testimonial->city }}</figcaption>
                </figure>
            @endforeach
        </div>
        <div class="mt-8">{{ $testimonials->links() }}</div>
    </div>
</x-layouts.site>
