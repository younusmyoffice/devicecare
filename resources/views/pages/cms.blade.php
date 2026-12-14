<x-layouts.site :title="$page->meta_title ?? $page->title" :description="$page->meta_description ?? $page->excerpt">
    <div class="container-page py-10">
        <div class="mx-auto max-w-3xl">
            <h1 class="text-3xl font-bold">{{ $page->title }}</h1>
            @if ($page->excerpt)<p class="mt-2 text-sm text-slate-600">{{ $page->excerpt }}</p>@endif
            <div class="prose prose-slate mt-6 max-w-none text-slate-700">{!! $page->body !!}</div>
            <nav class="mt-8 flex flex-wrap gap-4 text-sm underline">
                <a href="{{ route('grievance') }}">{{ __('Grievance') }}</a>
                <a href="{{ route('privacy.request') }}">{{ __('Privacy request') }}</a>
            </nav>
        </div>
    </div>
</x-layouts.site>
