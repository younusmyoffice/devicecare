<x-layouts.site :title="$post->meta_title ?? $post->title" :description="$post->meta_description ?? $post->excerpt" :image="$post->image_path ? asset('storage/'.$post->image_path) : null">
    <article class="container-page py-10">
        <div class="mx-auto max-w-3xl">
            <nav class="text-xs text-slate-500"><a href="{{ route('blog.index') }}" class="hover:underline">{{ __("Blog") }}</a> / {{ $post->category?->name ?? 'Article' }}</nav>
            <h1 class="mt-2 text-3xl font-bold">{{ $post->title }}</h1>
            <p class="mt-2 text-xs text-slate-500">{{ $post->author?->name ?? brand('name').' team' }} · {{ $post->published_at?->format('d M Y') }} · {{ $post->views }} views</p>
            @if ($post->image_path)
                <img src="{{ asset('storage/'.$post->image_path) }}" alt="{{ $post->title }}" loading="eager" decoding="async" width="1200" height="675" class="mt-5 w-full rounded-2xl object-cover">
            @endif
            <div class="prose prose-slate mt-6 max-w-none text-slate-700">{!! $post->body !!}</div>

            <div class="mt-8 rounded-2xl bg-brand-50 p-5">
                <p class="text-sm font-semibold text-brand-900">{{ feature_enabled('buyback') ? __("Need a repair or a buyback quote?") : __("Need a repair?") }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if (feature_enabled('repairs'))
                        <a href="{{ route('repair.book') }}" class="btn-primary btn-sm">{{ __("Book repair") }}</a>
                    @endif
                    @if (feature_enabled('buyback'))
                        <a href="{{ route('sell.quote') }}" class="btn-outline btn-sm">{{ __("Get buyback price") }}</a>
                    @endif
                </div>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <div class="mx-auto mt-10 max-w-3xl">
                <h2 class="text-lg font-bold">{{ __("Related reading") }}</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach ($related as $item)
                        <a href="{{ route('blog.show', $item) }}" class="card p-4 text-sm font-medium hover:border-brand-400">{{ $item->title }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts.site>
