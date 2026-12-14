<x-layouts.site title="Pickup and drop sheet" noindex>
<main class="container-page max-w-3xl py-6">
<h1 class="text-2xl font-bold">Pickup and drop sheet</h1>
@if($agents->isNotEmpty())<a href="{{ route('staff.receipts',['day'=>$day]) }}" class="underline">Daily receipts</a>@endif
<form class="my-4 flex flex-wrap items-end gap-2"><label>Date<input class="input" type="date" name="day" value="{{ $day }}"></label><button class="btn-primary">Show runs</button></form>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@forelse($jobs as $job)
@php
$drop=$job->isUncollected();
$address=collect($job->address_snapshot)->only(['line1','line2','landmark','city','pincode'])->filter()->join(', ');
$phone=$job->address_snapshot['phone']??$job->user?->phone;
@endphp
<article class="card-pad mb-4 space-y-3 break-words">
<h2 class="font-bold">{{ \App\Services\RepairDispatch::slot($job) }} · {{ $drop?'Drop':'Pickup' }} · {{ $job->code }}</h2>
<p>{{ $job->user?->name }} · <a class="underline" href="tel:{{ $phone }}">{{ $phone }}</a></p>
<a class="block underline" rel="noreferrer" target="_blank" href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($address) }}">{{ $address }} · Map</a>
@if($agents->isNotEmpty())
<form method="post" action="{{ route('staff.runs.update',$job) }}" class="flex flex-wrap items-end gap-2">@csrf
<label class="max-w-full">Assigned staff<select name="agent" class="input" required><option value="">Choose staff</option>
@foreach($agents as $id=>$name)<option value="{{ $id }}" @selected($job->pickup_agent_id===$id)>{{ $name }}</option>@endforeach
</select></label>
@if($drop && !$job->out_for_drop_at)<label class="max-w-full">Drop time<input class="input" type="datetime-local" name="drop_at" value="{{ $job->drop_at?->format('Y-m-d\TH:i') }}"></label>@endif
<button name="action" value="assign" class="btn-primary">Assign</button></form>
@endif
@if($job->pickup_agent_id)
<form method="post" action="{{ route('staff.runs.update',$job) }}" class="flex flex-wrap items-end gap-2">@csrf
@if(!$drop)
<a href="{{ route('staff.devices.record',$job) }}" class="btn-outline">Record device intake</a>
<button name="action" value="pickup" class="btn-primary">Confirm pickup</button>
@elseif(!$job->out_for_drop_at)
<button name="action" value="dispatch" class="btn-primary">Out for drop</button>
@else
<label>Delivery OTP<input name="otp" inputmode="numeric" maxlength="6" class="input" required></label>
<button name="action" value="deliver" class="btn-primary">Confirm delivery</button>
@endif
</form>
@endif
</article>
@empty<p>No runs for this date.</p>@endforelse
</main></x-layouts.site>
