@props(['plan', 'index' => 0])

@php
    $isPopular = (bool) ($plan->is_popular ?? false);
    $planFeatures = is_array($plan->features) && count($plan->features) > 0
        ? array_slice($plan->features, 0, 4)
        : array_values(array_filter([
            $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' জন গ্রাহক' : '১,০০০+ জন গ্রাহক',
            $plan->sms_parts_per_cycle ? number_format((int) $plan->sms_parts_per_cycle).' ফ্রি SMS / সাইকেল' : 'SMS ও Email নোটিফিকেশন',
            $plan->allow_radius ? 'MikroTik + RADIUS অটোমেশন' : 'MikroTik রাউটার ইন্টিগ্রেশন',
            $plan->allow_snmp_monitoring ? 'OLT / SNMP মনিটরিং' : 'স্বয়ংক্রিয় বিলিং ও ইনভয়েস',
        ]));
    $planRouteParam = $plan->slug ?: $plan->id;

    $themes = [
        0 => [
            'icon' => 'fa-wifi',
            'iconBg' => 'bg-blue-50 text-blue-600',
            'priceText' => 'text-blue-700',
            'check' => 'text-slate-700',
            'outline' => 'border-slate-300 text-slate-700 hover:bg-slate-50',
            'cta' => 'bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white',
            'cardBorder' => 'border border-slate-200/90',
        ],
        1 => [
            'icon' => 'fa-sitemap',
            'iconBg' => 'bg-emerald-50 text-emerald-600',
            'priceText' => 'text-blue-700',
            'check' => 'text-emerald-600',
            'outline' => 'border-emerald-200 text-slate-700 hover:bg-emerald-50/50',
            'cta' => 'bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white',
            'cardBorder' => 'border border-slate-200/90',
        ],
        2 => [
            'icon' => 'fa-server',
            'iconBg' => 'bg-rose-50 text-rose-600',
            'priceText' => 'text-orange-600',
            'check' => 'text-orange-500',
            'outline' => 'border-orange-200 text-slate-700 hover:bg-orange-50/50',
            'cta' => 'bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white',
            'cardBorder' => 'border-2 border-orange-400',
        ],
        3 => [
            'icon' => 'fa-chart-line',
            'iconBg' => 'bg-violet-50 text-violet-600',
            'priceText' => 'text-violet-700',
            'check' => 'text-violet-600',
            'outline' => 'border-violet-200 text-slate-700 hover:bg-violet-50/50',
            'cta' => 'bg-gradient-to-r from-violet-600 to-purple-600 hover:from-violet-700 hover:to-purple-700 text-white',
            'cardBorder' => 'border border-slate-200/90',
        ],
    ];
    $theme = $themes[$isPopular ? 2 : ($index % 4)];
@endphp

<div class="relative rounded-2xl bg-white p-5 flex flex-col justify-between h-full shadow-[0_4px_20px_rgba(15,23,42,0.05)] {{ $theme['cardBorder'] }}">
    @if($isPopular)
        <span class="absolute -top-3 left-1/2 -translate-x-1/2 inline-flex items-center gap-1 px-3 py-0.5 rounded-full bg-gradient-to-r from-orange-500 to-amber-500 text-white text-[11px] font-semibold shadow-sm whitespace-nowrap">
            <i class="fas fa-crown text-[10px]" aria-hidden="true"></i>
            সবচেয়ে জনপ্রিয়
        </span>
    @endif

    <div>
        <div class="flex items-center gap-3 mb-4 pt-1">
            <span class="w-11 h-11 rounded-xl {{ $theme['iconBg'] }} flex items-center justify-center text-lg shrink-0">
                <i class="fas {{ $theme['icon'] }}" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <h3 class="text-base font-bold text-slate-900 truncate">{{ $plan->name }}</h3>
                <p class="text-[11px] text-slate-500 truncate">{{ $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' জন গ্রাহক' : 'আনলিমিটেড গ্রাহক' }}</p>
            </div>
        </div>

        <div class="text-center mb-4 pb-3 border-b border-slate-100">
            <div class="flex items-baseline justify-center gap-1">
                <span class="text-xl sm:text-2xl font-bold {{ $theme['priceText'] }}">@currency($plan->monthly_price)</span>
                <span class="text-xs text-slate-500">/মাস</span>
            </div>
            @if(!empty($plan->yearly_price) && (float) $plan->yearly_price > 0)
                <p class="mt-1 text-[11px] text-slate-500">বা বার্ষিক <span class="font-semibold text-slate-700">@currency($plan->yearly_price)</span></p>
            @endif
        </div>

        <ul class="space-y-2 text-xs text-slate-700 mb-5">
            @foreach($planFeatures as $f)
                <li class="flex items-start gap-2">
                    <i class="fas fa-circle-check {{ $theme['check'] }} text-xs mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>{{ is_string($f) ? $f : '' }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="space-y-2 pt-1">
        <a href="{{ route('plans.show', $planRouteParam) }}" class="w-full h-9 rounded-full border text-xs font-semibold inline-flex items-center justify-center transition-colors {{ $theme['outline'] }}">
            প্ল্যানের বিস্তারিত
        </a>
        <a href="{{ route('plans.trial', $planRouteParam) }}" class="w-full h-9 rounded-full text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-sm transition-all {{ $theme['cta'] }}">
            <span>৩ দিনের ফ্রি ট্রায়াল শুরু করুন</span>
            <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
        </a>
    </div>
</div>
