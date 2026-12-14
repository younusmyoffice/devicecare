<x-layouts.site title="Daily receipts" noindex>
<div class="container-page max-w-3xl py-6">
<h1 class="text-2xl font-bold">Daily receipts</h1>
<form class="my-4 flex flex-wrap items-end gap-2"><label>Date<input class="input" type="date" name="day" value="{{ $day }}"></label><button class="btn-primary">Show report</button></form>
<div class="overflow-x-auto"><table class="w-full text-left"><thead><tr><th>Staff</th><th>Cash</th><th>UPI</th></tr></thead>
<tbody>@foreach($summary as $row)<tr><td>{{ $row['staff'] }}</td><td>{{ money($row['cash']) }}</td><td>{{ money($row['upi']) }}</td></tr>@endforeach</tbody>
<tfoot><tr><th>Total</th><td>{{ money($total['cash']) }}</td><td>{{ money($total['upi']) }}</td></tr></tfoot></table></div>
@foreach($rows as $receipt)
<a class="block py-2 underline" href="{{ route('receipt.download',$receipt) }}">{{ $receipt->number() }} · {{ strtoupper($receipt->method) }} · {{ money($receipt->amount) }}</a>
@endforeach
</div></x-layouts.site>
