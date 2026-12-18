@props(['plan', 'index' => 0])

@php
    $isPopular = (bool) ($plan->is_popular ?? false);
    $planFeatures = is_array($plan->features) && count($plan->features) > 0
        ? array_slice($plan->features, 0, 4)
        : array_values(array_filter([
            $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক',
            $plan->sms_parts_per_cycle ? number_format((int) $plan->sms_parts_per_cycle).' ফ্রি SMS / সাইকেল' : 'SMS ও ইমেইল নোটিফিকেশন',
            $plan->allow_radius ? 'MikroTik + RADIUS অটোমেশন' : 'MikroTik ইন্টিগ্রেশন',
            $plan->allow_snmp_monitoring ? 'OLT / SNMP মনিটরিং' : 'অনলাইন পেমেন্ট ও বিলিং',
        ]));
    $planRouteParam = $plan->slug ?: $plan->id;
@endphp

<div class="relative rounded-2xl bg-white p-5 sm:p-6 flex flex-col justify-between h-full {{ $isPopular ? 'border-2 border-blue-600 shadow-lg shadow-blue-600/10' : 'border border-slate-200 shadow-xs' }}">
    @if($isPopular)
        <span class="absolute -top-3 right-5 px-3 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-bold">জনপ্রিয়</span>
    @endif

    <div>
        <div class="flex items-center gap-3 mb-4">
            <span class="w-10 h-10 rounded-full {{ $isPopular ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-600' }} flex items-center justify-center text-sm shrink-0">
                <i class="fas {{ $isPopular ? 'fa-crown' : ($index === 0 ? 'fa-user' : 'fa-users') }}" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <h3 class="text-base font-extrabold text-slate-900 truncate">{{ $plan->name }}</h3>
                <p class="text-[11px] text-slate-500">{{ $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক' }}</p>
            </div>
        </div>

        <div class="mb-4 pb-3 border-b border-slate-100">
            <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">@currency($plan->monthly_price)</span>
            <span class="text-xs text-slate-500">/ মাস</span>
            @if(!empty($plan->yearly_price) && (float) $plan->yearly_price > 0)
                <p class="mt-1 text-[11px] text-slate-500">বাৎসরিক: <span class="font-bold text-slate-700">@currency($plan->yearly_price)</span> / বছর</p>
            @endif
        </div>

        <ul class="space-y-2 text-xs text-slate-600 mb-6">
            @foreach($planFeatures as $f)
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-emerald-500 text-[10px] mt-1 shrink-0" aria-hidden="true"></i>
                    <span>{{ is_string($f) ? $f : '' }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="space-y-2">
        <a href="{{ route('plans.trial', $planRouteParam) }}" class="public-btn-primary w-full py-2.5 text-xs">
            Start 3-Day Free Trial
        </a>
        <a href="{{ route('plans.show', $planRouteParam) }}" class="public-btn-outline w-full py-2 text-xs">
            View Details
        </a>
    </div>
</div>
