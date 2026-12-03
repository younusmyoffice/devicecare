<x-filament-panels::page>
    @php
        $customer = $this->getRecord();
        $profile = app(\App\Services\Crm\CustomerProfile::class);
        $tags = DB::table('customer_tag_user')->join('customer_tags', 'customer_tags.id', '=', 'customer_tag_user.customer_tag_id')->where('user_id', $customer->id)->pluck('name');
        $segments = \App\Models\CustomerSegment::all()->filter(fn ($segment) => $segment->members()->whereKey($customer->id)->exists())->pluck('name');
        $rows = $profile->records($customer, $tab)->paginate(25);
    @endphp
    <x-filament::section :heading="$customer->name">
        <p>{{ $customer->phone }} · {{ $customer->email }} · {{ $customer->city?->name }}</p>
        <p>Lifetime value {{ money($profile->lifetimeValue($customer)) }}</p>
        <p>Cart follow-up consent · {{ $customer->cart_followup_consent_at ? 'Granted' : 'Absent' }}</p>
        <p>Tags · {{ $tags->join(', ') ?: 'None' }}</p><p>Segments · {{ $segments->join(', ') ?: 'None' }}</p>
    </x-filament::section>
    <nav aria-label="Customer records" class="flex flex-wrap gap-2">
        @foreach(array_keys($profile::TABS) as $name)
            <x-filament::button :color="$tab === $name ? 'primary' : 'gray'" wire:click="showTab('{{ $name }}')">{{ $name }}</x-filament::button>
        @endforeach
    </nav>
    <x-filament::section :heading="$tab">
        <div class="overflow-x-auto"><table class="w-full text-left">
            <thead><tr>@foreach(array_slice($profile::TABS[$tab], 1) as $column)<th class="p-2">{{ str($column)->headline() }}</th>@endforeach</tr></thead>
            <tbody>@forelse($rows as $row)<tr>@foreach((array) $row as $field => $value)<td class="p-2">{{ in_array($field, ['total', 'amount']) ? money((int) $value) : $value }}</td>@endforeach</tr>@empty<tr><td class="p-2" colspan="4">No records.</td></tr>@endforelse</tbody>
        </table></div>{{ $rows->links() }}
    </x-filament::section>
</x-filament-panels::page>
