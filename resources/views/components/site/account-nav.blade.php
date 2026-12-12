@php
    $links = [
        ['account.dashboard', 'Overview'],
        ['account.tickets', __('My tickets')],
        ['account.chats', __('My chats')],
    ];
    if (feature_enabled('repairs')) {
        $links[] = ['account.repairs', 'Repairs'];
    }
    if (feature_enabled('shop')) {
        $links[] = ['account.orders', 'Orders'];
    }
    if (feature_enabled('buyback')) {
        $links[] = ['account.sell', 'Buyback'];
    }
    if (feature_enabled('scrap')) {
        $links[] = ['account.pickups', 'Pickups'];
    }
    if (feature_enabled('repairs') || feature_enabled('shop') || feature_enabled('scrap')) {
        $links[] = ['account.invoices', 'Invoices & certificates'];
    }
    if (feature_enabled('amc')) {
        $links[] = ['account.amc', 'AMC contracts'];
    }
    $links = array_merge($links, [
        ['account.referrals', 'Referrals & rewards'],
        ['account.addresses', 'Addresses'],
    ]);
    if (feature_enabled('shop')) {
        $links[] = ['account.wishlist', 'Wishlist'];
    }
    $links[] = ['account.profile', 'Profile'];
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
