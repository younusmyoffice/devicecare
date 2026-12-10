@props(['product'])

@php
    $photo = $product->primaryPhoto();
@endphp

<article class="card group flex h-full flex-col overflow-hidden transition hover:shadow-md">
    <a href="{{ route('laptops.show', $product) }}" class="relative block aspect-[4/3] overflow-hidden bg-slate-100">
        @if ($photo)
            <img src="{{ asset('storage/'.$photo) }}" alt="{{ $product->photoAlt($photo) }}" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-[1.02]">
        @else
            <div class="flex h-full items-center justify-center bg-gradient-to-br from-brand-50 to-slate-100 text-sm font-semibold text-brand-800">
                Photo unavailable · {{ $product->brand?->name ?? 'Laptop' }}
            </div>
        @endif
        @if ($product->discountPercent())
            <span class="absolute left-3 top-3 rounded-full bg-accent-500 px-2 py-1 text-[11px] font-bold text-slate-900">{{ $product->discountPercent() }}% off</span>
        @endif
        <span class="absolute right-3 top-3 rounded-full bg-white/90 px-2 py-1 text-[11px] font-semibold text-slate-700">{{ $product->isSourcePreview() ? 'Catalog preview' : 'Grade '.$product->grade?->label() }}</span>
    </a>

    <div class="flex flex-1 flex-col p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">{{ $product->condition_type?->label() }}</p>
        <h3 class="mt-1 text-sm font-semibold leading-snug text-slate-900">
            <a href="{{ route('laptops.show', $product) }}" class="hover:text-brand-700">{{ $product->title }}</a>
        </h3>
        <p class="mt-1 text-xs text-slate-500">{{ implode(' · ', array_filter([$product->cpu, $product->ram, $product->storage])) }}</p>

        <div class="mt-auto pt-3">
            <div class="flex items-baseline gap-2">
                <span class="text-lg font-bold text-slate-900">{{ money($product->price) }}</span>
                @if ($product->mrp)
                    <span class="text-xs text-slate-500 line-through">{{ money($product->mrp) }}</span>
                @endif
            </div>
            <p class="mt-1 text-[11px] text-slate-500">@if ($product->isSourcePreview()) Reference price · Warranty unconfirmed @else {{ $product->warranty_months }}-month warranty · Battery {{ $product->battery_health ?? '—' }}% @endif</p>

            <div class="mt-3 flex gap-2">
                <form method="POST" action="{{ route('cart.add', $product) }}" class="flex-1">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm w-full" @disabled(! $product->inStock())>
                        {{ $product->isSourcePreview() ? 'Availability unconfirmed' : ($product->inStock() ? 'Add to cart' : 'Sold out') }}
                    </button>
                </form>
                <a href="{{ whatsapp_link('Hi, I am interested in '.$product->title.' ('.money($product->price).')') }}" target="_blank" rel="noopener" class="btn-outline btn-sm" aria-label="Ask on WhatsApp">Ask</a>
            </div>
        </div>
    </div>
</article>
