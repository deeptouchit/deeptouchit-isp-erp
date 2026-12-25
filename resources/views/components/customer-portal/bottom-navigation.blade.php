@props(['tenant'])
<nav aria-label="{{ __('Customer portal navigation') }}" class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 backdrop-blur safe-bottom">
    <div class="mx-auto grid max-w-2xl grid-cols-5 px-2">
        @php($billingOverview = request()->routeIs('customer.portal.clean.invoices', 'customer.portal.clean.invoices'))
        @foreach(($billingOverview ? [['Home','home','dashboard'],['Usage','usage','dashboard'],['Package','layers','package'],['Bill & Pay','card','invoices'],['Support','support','tickets']] : [['Home','home','dashboard'],['My Internet','wifi','package'],['Billing','bill','invoices'],['Support','support','tickets'],['More','more','profile']]) as [$label,$icon,$page])
            @php($active = $label !== 'Usage' && request()->routeIs('customer.portal.clean.'.$page, 'customer.portal.clean.'.$page))
            <a href="{{ route('customer.portal.clean.'.$page, ['tenant' => $tenant->slug]) }}{{ $label === 'Usage' ? '#dashboard-usage' : '' }}" class="flex min-h-16 flex-col items-center justify-center gap-1 rounded-md text-[10px] font-semibold {{ $active ? 'text-blue-600' : 'text-slate-500' }}" @if($active) aria-current="page" @endif><x-customer-portal.icon :name="$icon"/><span>{{ __($label) }}</span></a>
        @endforeach
    </div>
</nav>
