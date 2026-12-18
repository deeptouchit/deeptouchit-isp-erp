@php
    $trialTenant = auth()->user()?->tenant;
    $isTrialBannerVisible = $trialTenant && $trialTenant->status === 'trial';
@endphp

@if($isTrialBannerVisible)
    @php
        $planName = $trialTenant->plan?->name ?? 'Selected Plan';
        $expiresAt = $trialTenant->subscription_expires_at;
        $isExpired = $expiresAt ? $expiresAt->isPast() : false;
        $daysLeft = $expiresAt ? max(0, (int) now()->startOfDay()->diffInDays($expiresAt->copy()->startOfDay(), false)) : 0;
    @endphp
    <div class="mb-3 rounded-lg border px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 {{ $isExpired ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
        <div class="flex items-center gap-2.5 text-xs">
            <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $isExpired ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-700' }}">
                <i class="fas {{ $isExpired ? 'fa-triangle-exclamation' : 'fa-clock' }}"></i>
            </span>
            <div>
                <span class="font-bold">{{ $planName }} — Free Trial</span>
                <span class="mx-1.5 text-slate-400">|</span>
                @if($isExpired)
                    <span class="font-semibold text-rose-700">ট্রায়ালের মেয়াদ শেষ হয়েছে। আপনার সব ডাটা সুরক্ষিত আছে।</span>
                @else
                    <span class="font-semibold">{{ $daysLeft }} {{ $daysLeft === 1 ? 'day' : 'days' }} remaining</span>
                    @if($expiresAt)
                        <span class="text-[11px] opacity-80 ml-1">(Trial ends on {{ $expiresAt->format('d F Y') }})</span>
                    @endif
                @endif
            </div>
        </div>
        <form action="{{ route('tenant.billing.activate-trial') }}" method="POST" class="shrink-0">
            @csrf
            <button type="submit" class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-white transition {{ $isExpired ? 'bg-rose-600 hover:bg-rose-700' : 'bg-blue-600 hover:bg-blue-700' }}">
                Activate Plan
            </button>
        </form>
    </div>
@endif
