<x-layouts.site :title="$brand->name.' '.$category->name.' Repair in Bengaluru'" :description="'Choose your '.$brand->name.' '.$category->name.' model to check repair prices in Bengaluru. Get a free diagnosis, a written quote and a 30-day repair warranty.'">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('repair.index') }}" class="hover:underline">{{ __("Repair") }}</a> / <a href="{{ route('repair.category', $category) }}" class="hover:underline">{{ $category->name }}</a> / <span>{{ $brand->name }}</span></nav>
        <h1 class="mt-2 text-3xl font-bold">{{ $brand->name }} {{ strtolower($category->name) }} repair</h1>
        <p class="mt-2 text-sm text-slate-600">{{ __("Choose your model to see starting prices for repairs.") }}</p>

        <div class="mt-6 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($models as $model)
                <a href="{{ route('repair.model', [$category, $brand, $model]) }}" class="card flex items-center justify-between px-4 py-3 text-sm hover:border-brand-500">
                    <span class="font-medium">{{ $model->name }}</span>
                    <span class="text-xs text-slate-400">{{ $model->year }}</span>
                </a>
            @endforeach
        </div>

        <div class="card-pad mt-8">
            <h2 class="text-lg font-semibold">{{ __("Don't see your model?") }}</h2>
            <p class="mt-1 text-sm text-slate-600">We repair most {{ $brand->name }} devices. Book a diagnosis and we will confirm the price in writing.</p>
            <a href="{{ route('repair.book') }}" class="btn-primary mt-4">{{ __("Book a diagnosis") }}</a>
        </div>
    </div>
</x-layouts.site>
