<x-layouts.site :title="$category->name.' repair'" :description="'Expert '.$category->name.' repair with upfront pricing. '.ucfirst(repair_service_modes_label()).'. Choose your brand and model.'">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('home') }}" class="hover:underline">{{ __("Home") }}</a> / <a href="{{ route('repair.index') }}" class="hover:underline">{{ __("Repair") }}</a> / <span>{{ $category->name }}</span></nav>
        <h1 class="mt-2 text-3xl font-bold">{{ $category->name }} repair</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-600">Select your brand to see model-wise starting prices. Every repair includes diagnosis, a written quote and a written warranty.</p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($brands as $brand)
                <a href="{{ route('repair.brand', [$category, $brand]) }}" class="card px-4 py-5 text-sm font-semibold hover:border-brand-500 hover:text-brand-700">{{ $brand->name }}</a>
            @endforeach
        </div>

        @if ($services->isNotEmpty())
            <h2 class="mt-10 text-xl font-bold">{{ __("Services offered") }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <div class="card p-4">
                        <p class="text-sm font-semibold">{{ $service->name }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $service->description }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($popularModels->isNotEmpty())
            <h2 class="mt-10 text-xl font-bold">{{ __("Popular models") }}</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($popularModels as $model)
                    <a href="{{ route('repair.model', [$category, $model->brand, $model]) }}" class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:border-brand-500 hover:text-brand-700">{{ $model->brand?->name }} {{ $model->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.site>
