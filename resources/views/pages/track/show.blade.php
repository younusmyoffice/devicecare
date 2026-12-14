<x-layouts.site :title="'Track '.$code" description="Live status of your booking." noindex>
    <div class="container-page py-10">
        <div class="mx-auto max-w-3xl">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">{{ strtoupper($type) }}</p>
            <div class="mt-1 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">{{ $code }}</h1>
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">{{ $record->status->label() }}</span>
            </div>

            @if (! $authorised)
                <div class="card-pad mt-5">
                    <p class="text-sm text-slate-600">{{ __("For privacy, verify the mobile number used for this booking.") }}</p>
                    <form method="POST" action="{{ route('track.lookup') }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="code" value="{{ $code }}">
                        <input name="phone" maxlength="10" class="input max-w-xs" placeholder="Registered mobile" required>
                        <button class="btn-primary btn-sm">{{ __("Verify") }}</button>
                    </form>
                </div>
            @else
                <div class="card-pad mt-5 space-y-4">
                    @if ($record instanceof \App\Models\RepairJob)
                        <div class="grid gap-3 text-sm sm:grid-cols-2">
                            <p><span class="text-slate-500">{{ __("Device:") }}</span> {{ $record->device_details['device'] ?? ($record->brand?->name.' '.$record->deviceModel?->name) }}</p>
                            <p><span class="text-slate-500">{{ __("Mode:") }}</span> {{ $record->service_mode?->label() }}</p>
                            <p><span class="text-slate-500">{{ __("Technician:") }}</span> {{ $record->technician?->name ?? 'Being assigned' }}</p>
                            <p><span class="text-slate-500">{{ __("Quote:") }}</span> {{ $record->quote_amount ? money($record->quote_amount) : 'Pending diagnosis' }}</p>
                        </div>
                        <div>
                            <h2 class="text-sm font-semibold">{{ __("Timeline") }}</h2>
                            @if($record->out_for_drop_at)
                                <p class="my-2 text-sm">{{ __('Out for drop') }} · {{ $record->out_for_drop_at->format('d M, h:i A') }}</p>
                            @endif
                            @foreach($record->warrantyClaims as $claim)
                                <p class="my-2 text-sm">{{ __('Warranty claim') }} #{{ $claim->id }} · {{ __($claim->status->label()) }} · {{ $claim->updated_at->format('d M, h:i A') }}</p>
                            @endforeach
                            <ol class="mt-2 space-y-3 border-l border-slate-200 pl-4">
                                @forelse ($record->statusLogs as $log)
                                    <li class="relative">
                                        <span class="absolute -left-[21px] top-1 h-2 w-2 rounded-full bg-brand-600"></span>
                                        <p class="text-sm font-medium">{{ \Illuminate\Support\Str::headline(is_object($log->status) ? $log->status->label() : (string) $log->status) }}</p>
                                        <p class="text-xs text-slate-500">{{ $log->created_at->format('d M, h:i A') }}{{ $log->note ? ' · '.$log->note : '' }}</p>
                                    </li>
                                @empty
                                    <li class="text-sm text-slate-500">{{ __("Booking received.") }}</li>
                                @endforelse
                            </ol>
                        </div>
                    @elseif ($record instanceof \App\Models\Order)
                        <div class="space-y-1 text-sm">
                            <p><span class="text-slate-500">{{ __("Placed:") }}</span> {{ $record->created_at->format('d M Y') }}</p>
                            <p><span class="text-slate-500">{{ __("Payment:") }}</span> {{ $record->payment_status->label() }} ({{ $record->payment_method?->label() }})</p>
                            @if ($record->tracking_no)<p><span class="text-slate-500">{{ __("Tracking:") }}</span> {{ $record->courier }} · {{ $record->tracking_no }}</p>@endif
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach ($record->items as $item)
                                <div class="flex justify-between py-2 text-sm"><span>{{ $item->title }} × {{ $item->qty }}</span><span class="font-medium">{{ money($item->total) }}</span></div>
                            @endforeach
                        </div>
                    @elseif ($record instanceof \App\Models\BuybackRequest)
                        <div class="grid gap-3 text-sm sm:grid-cols-2">
                            <p><span class="text-slate-500">{{ __("Device:") }}</span> {{ $record->deviceModel?->fullName() }}</p>
                            <p><span class="text-slate-500">{{ __("Estimate:") }}</span> {{ money($record->estimated_price) }}</p>
                            <p><span class="text-slate-500">{{ __("Final offer:") }}</span> {{ $record->final_price ? money($record->final_price) : 'Pending inspection' }}</p>
                            <p><span class="text-slate-500">{{ __("Pickup:") }}</span> {{ $record->slot_date?->format('d M Y') ?? 'To be scheduled' }}</p>
                        </div>
                    @elseif ($record instanceof \App\Models\ScrapPickup)
                        <div class="grid gap-3 text-sm sm:grid-cols-2">
                            <p><span class="text-slate-500">{{ __("Estimated:") }}</span> {{ money($record->estimated_amount) }}</p>
                            <p><span class="text-slate-500">{{ __("Final:") }}</span> {{ $record->final_amount ? money($record->final_amount) : 'After weighing' }}</p>
                            <p><span class="text-slate-500">{{ __("Pickup:") }}</span> {{ $record->slot_date?->format('d M Y') ?? 'To be scheduled' }}</p>
                            <p><span class="text-slate-500">{{ __("Weight:") }}</span> {{ $record->weight_total ? $record->weight_total.' kg' : '—' }}</p>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach ($record->items as $item)
                                <div class="flex justify-between py-2 text-sm"><span>{{ $item->scrapItem?->name }} × {{ $item->qty_actual ?? $item->qty_estimated }} {{ $item->scrapItem?->unit }}</span><span class="font-medium">{{ money($item->amount) }}</span></div>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if ($record instanceof \App\Models\Order || $record instanceof \App\Models\RepairJob)
                    <div class="mt-4 flex gap-3">
                        @if ($record instanceof \App\Models\Order || $record->canBill())
                            <a href="{{ route('track.invoice', $code) }}" class="btn-outline btn-sm">{{ __("Download invoice") }}</a>
                        @endif
                        <a href="{{ route('contact') }}" class="btn-ghost btn-sm">{{ __("Need help?") }}</a>
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-layouts.site>
