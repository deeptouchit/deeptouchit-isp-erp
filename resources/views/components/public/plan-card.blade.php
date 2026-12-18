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

<div class="relative rounded-xl bg-white p-5 flex flex-col justify-between h-full {{ $isPopular ? 'border-2 border-blue-600' : 'border border-slate-200' }}">
    @if($isPopular)
        <span class="absolute -top-2.5 right-4 px-2.5 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-semibold">জনপ্রিয়</span>
    @endif

    <div>
        <div class="mb-3">
            <h3 class="text-base font-bold text-slate-900">{{ $plan->name }}</h3>
            <p class="text-xs text-slate-500 mt-0.5">{{ $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক' }}</p>
        </div>

        <div class="mb-4 pb-3 border-b border-slate-100">
            <span class="text-2xl font-bold text-slate-900">@currency($plan->monthly_price)</span>
            <span class="text-xs text-slate-500">/ মাস</span>
            @if(!empty($plan->yearly_price) && (float) $plan->yearly_price > 0)
                <p class="mt-1 text-[11px] text-slate-500">বাৎসরিক: <span class="font-semibold text-slate-700">@currency($plan->yearly_price)</span> / বছর</p>
            @endif
        </div>

        <ul class="space-y-2 text-xs text-slate-600 mb-5">
            @foreach($planFeatures as $f)
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-blue-600 text-[10px] mt-1 shrink-0" aria-hidden="true"></i>
                    <span>{{ is_string($f) ? $f : '' }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="space-y-2">
        <a href="{{ route('plans.trial', $planRouteParam) }}" class="public-btn-primary w-full h-9 text-xs">
            Start 3-Day Free Trial
        </a>
        <a href="{{ route('plans.show', $planRouteParam) }}" class="public-btn-outline w-full h-9 text-xs">
            View Details
        </a>
    </div>
</div>
