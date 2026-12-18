@extends('layouts.public')

@section('title', 'Features | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
<x-public.page-header
    eyebrow="Platform Features"
    title="ISP ব্যবসার জন্য পূর্ণাঙ্গ ফিচার"
    description="গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, MikroTik/OLT ইন্টিগ্রেশন এবং অনলাইন পেমেন্ট—সবকিছু এক প্ল্যাটফর্মে।"
/>

<section class="py-10 sm:py-14 bg-white">
    <div class="public-container">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
            @foreach([
                [
                    'icon' => 'fa-users',
                    'title' => 'Customer & Connection Management',
                    'items' => [
                        'গ্রাহক প্রোফাইল, Customer ID ও সংযোগ স্ট্যাটাস ব্যবস্থাপনা',
                        'কভারেজ জোন ও এরিয়া অনুযায়ী গ্রাহক অ্যাসাইনমেন্ট',
                        'ইন্টারনেট প্যাকেজ, ব্যান্ডউইথ ও অফার পরিবর্তন',
                        'সাপোর্ট টিকেট, ফিল্ড জব ও ইনস্টলেশন টাস্ক ট্র্যাকিং',
                    ],
                ],
                [
                    'icon' => 'fa-network-wired',
                    'title' => 'Network Automation — MikroTik / OLT / PON / ONU',
                    'items' => [
                        'MikroTik রাউটার API, PPPoE, Hotspot ও Simple Queue নিয়ন্ত্রণ',
                        'NAS, VLAN ও IP Pool কনফিগারেশন',
                        'OLT, PON পোর্ট ও ONU সিঙ্ক এবং গ্রাহকের সাথে অটো-লিঙ্কিং',
                        'নেটওয়ার্ক ম্যাপ ও টপোলজি ডায়াগ্রাম',
                    ],
                ],
                [
                    'icon' => 'fa-file-invoice-dollar',
                    'title' => 'Billing, Ledger & Online Payments',
                    'items' => [
                        'স্বয়ংক্রিয় মাসিক বিলিং ইঞ্জিন, ইনভয়েস ও রিসিট',
                        'bKash, SSLCommerz ও Stripe অনলাইন পেমেন্ট গেটওয়ে',
                        'লগইন ছাড়াই OTP-ভিত্তিক পাবলিক অনলাইন বিল পেমেন্ট',
                        'এক্সপেন্স অ্যাকাউন্ট, ফিন্যান্সিয়াল লেজার ও গেটওয়ে ট্রানজেকশন',
                    ],
                ],
                [
                    'icon' => 'fa-people-carry-box',
                    'title' => 'Reseller & Field Operations',
                    'items' => [
                        'রিসেলার ডিরেক্টরি, ওয়ালেট, রিচার্জ ও কমিশন সেটেলমেন্ট',
                        'রিসেলার ব্যান্ডউইথ প্ল্যান, ইনভয়েস ও লেজার',
                        'স্টাফ ম্যানেজমেন্ট, অ্যাটেনডেন্স ও কমিশন হিসাব',
                        'ফিল্ড কালেক্টর কালেকশন ও ক্যাশ হ্যান্ডওভার ট্র্যাকিং',
                    ],
                ],
                [
                    'icon' => 'fa-bell',
                    'title' => 'Communication & Customer Portal',
                    'items' => [
                        'টেন্যান্ট SMS গেটওয়ে কনফিগারেশন ও কোটা/লগ ট্র্যাকিং',
                        'স্বয়ংক্রিয় বিলিং, বকেয়া ও পেমেন্ট কনফার্মেশন SMS/Email',
                        'গ্রাহক সেলফ-সার্ভিস পোর্টাল (লগইন, প্যাকেজ, ইনভয়েস, পেমেন্ট)',
                        'পোর্টাল থেকে সরাসরি সাপোর্ট টিকেট ও প্রোফাইল ব্যবস্থাপনা',
                    ],
                ],
                [
                    'icon' => 'fa-chart-line',
                    'title' => 'Reports, NOC & Security',
                    'items' => [
                        'Collection, Revenue, BTRC ও MRTG রিপোর্ট',
                        'টেন্যান্ট ড্যাশবোর্ড, NOC ও কালেক্টর ড্যাশবোর্ড',
                        'রোল-ভিত্তিক অ্যাক্সেস কন্ট্রোল (RBAC) ও পারমিশন',
                        'সিস্টেম অডিট লগ, অটোমেশন ও ব্যাকআপ ম্যানেজমেন্ট',
                    ],
                ],
            ] as $group)
                <div class="p-5 sm:p-6 rounded-xl border border-slate-200/80 bg-slate-50/40">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm shrink-0">
                            <i class="fas {{ $group['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-snug">{{ $group['title'] }}</h2>
                    </div>
                    <ul class="space-y-2">
                        @foreach($group['items'] as $item)
                            <li class="flex items-start gap-2 text-xs text-slate-600 leading-relaxed">
                                <i class="fas fa-check text-blue-600 text-[10px] mt-1 shrink-0" aria-hidden="true"></i>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
