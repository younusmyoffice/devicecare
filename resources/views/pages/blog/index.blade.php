<x-layouts.site title="Repair guides, buying tips & e-waste insights" description="Practical guides on laptop repair, refurbished buying and responsible e-waste recycling from the DeviceCare team.">
    <div class="container-page py-10">
        <h1 class="text-3xl font-bold">{{ __("Blog") }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-600">{{ __("Repair guides, buying advice and sustainability notes from our workshop.") }}</p>

        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            <a href="{{ route('blog.index') }}" class="rounded-full px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("All") }}</a>
            @foreach ($categories as $category)
                <a href="{{ route('blog.index', ['category' => $category->slug]) }}" class="rounded-full px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ $category->name }} ({{ $category->posts_count }})</a>
            @endforeach
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($posts as $post)
                <a href="{{ route('blog.show', $post) }}" class="card overflow-hidden hover:border-brand-400">
                    @if ($post->image_path)
                        <img src="{{ asset('storage/'.$post->image_path) }}" alt="{{ $post->title }}" loading="lazy" decoding="async" width="640" height="360" class="aspect-video w-full object-cover">
                    @endif
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">{{ $post->category?->name ?? 'Guide' }} · {{ $post->published_at?->format('d M Y') }}</p>
                        <h2 class="mt-2 text-base font-semibold">{{ $post->title }}</h2>
                        <p class="mt-2 line-clamp-3 text-sm text-slate-600">{{ $post->excerpt }}</p>
                    </div>
                </a>
            @empty
                <p class="text-sm text-slate-600">{{ __("No articles yet.") }}</p>
            @endforelse
        </div>

        <div class="mt-8">{{ $posts->links() }}</div>
    </div>
</x-layouts.site>
