<x-layouts.site :title="'Sell your '.$brand->name.' '.$model->name" :description="'Get an instant buyback estimate for your '.$brand->name.' '.$model->name.'. Free pickup and same-day payment.'">
    <section class="bg-brand-900 py-10 text-white">
        <div class="container-page">
            <nav class="text-xs text-white/60"><a href="{{ route('sell.index') }}" class="hover:underline">{{ __("Sell") }}</a> / {{ $category->name }} / {{ $brand->name }}</nav>
            <h1 class="mt-2 text-3xl font-extrabold">Sell your {{ $brand->name }} {{ $model->name }}</h1>
            <p class="mt-2 max-w-2xl text-sm text-white/80">{{ __("Answer a few questions to see your instant estimate. Free doorstep pickup, payment before the agent leaves.") }}</p>
        </div>
    </section>
    <livewire:sell.quote-wizard :category="$category->slug" :brand="$brand->slug" :model="$model->slug" />
</x-layouts.site>
