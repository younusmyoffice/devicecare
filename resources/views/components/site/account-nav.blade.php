@php
    $links = [
        ['account.dashboard', 'Overview'],
        ['account.tickets', __('My tickets')],
        ['account.chats', __('My chats')],
        ['account.repairs', 'Repairs'],
        ['account.orders', 'Orders'],
        ['account.sell', 'Buyback'],
        ['account.pickups', 'Pickups'],
        ['account.invoices', 'Invoices & certificates'],
        ['account.amc', 'AMC contracts'],
        ['account.referrals', 'Referrals & rewards'],
        ['account.addresses', 'Addresses'],
        ['account.wishlist', 'Wishlist'],
        ['account.profile', 'Profile'],
    ];
@endphp
<aside class="card h-fit p-2">
    <nav class="grid gap-0.5 text-sm">
        @foreach ($links as [$name, $label])
            <a href="{{ route($name) }}" class="rounded-lg px-3 py-2 {{ request()->routeIs($name.'*') ? 'bg-brand-50 font-semibold text-brand-800' : 'text-slate-700 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-slate-100 pt-1">
            @csrf
            <button class="w-full rounded-lg px-3 py-2 text-left text-slate-500 hover:bg-rose-50 hover:text-rose-600">{{ __("Sign out") }}</button>
        </form>
    </nav>
</aside>
