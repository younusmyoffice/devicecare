<x-layouts.site title="Certified data destruction" description="Certified hard drive and SSD data destruction with serial-wise certificates for businesses.">
    <div class="container-page py-10">
        <nav class="text-xs text-slate-500"><a href="{{ route('ewaste.index') }}" class="hover:underline">{{ __("E-waste") }}</a> {{ __("\/ Data destruction") }}</nav>
        <h1 class="mt-2 text-3xl font-bold">{{ __("Certified data destruction") }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-600">Every device we collect is wiped using NIST 800-88 aligned methods. Businesses receive a serial-wise certificate that can be attached to audits and client security questionnaires.</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([['Collection', 'Sealed, tamper-evident transport with asset register.'], ['Wipe / shred', 'Software wipe or physical shredding of HDD/SSD.'], ['Verification', 'Wipe logs verified and archived against serial numbers.'], ['Certificate', 'Signed certificate with device and method details.']] as $i => [$title, $copy])
                <div class="card p-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ $i + 1 }}</span>
                    <p class="mt-3 text-sm font-semibold">{{ $title }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $copy }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("What we destroy") }}</h2>
                <ul class="mt-3 space-y-1.5 text-sm text-slate-700">
                    <li>{{ __("\u00b7 HDD, SSD, NVMe and hybrid drives") }}</li>
                    <li>{{ __("\u00b7 Laptops, desktops and servers (with or without drives)") }}</li>
                    <li>{{ __("\u00b7 Phones, tablets and POS terminals") }}</li>
                    <li>{{ __("\u00b7 Backup tapes and USB media") }}</li>
                    <li>{{ __("\u00b7 Photocopier and printer storage modules") }}</li>
                </ul>
            </div>
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("Verify a certificate") }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __("Every certificate carries a number that can be checked online.") }}</p>
                <form method="GET" action="{{ route('certificates.verify', ['number' => '__NUMBER__']) }}" class="mt-3 flex gap-2" onsubmit="this.action=this.action.replace('__NUMBER__', this.number.value)">
                    <input name="number" class="input" placeholder="e.g. CRT-2026-000123" aria-label="Certificate number">
                    <button class="btn-outline btn-sm">{{ __("Verify") }}</button>
                </form>
                <a href="{{ route('ewaste.business') }}" class="btn-primary mt-4">{{ __("Request disposal") }}</a>
            </div>
        </div>
    </div>
</x-layouts.site>
