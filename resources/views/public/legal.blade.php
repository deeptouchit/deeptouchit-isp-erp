@php
    $activeTenant = request()->attributes->get('resolved_tenant')
        ?? (auth('customer')->check() ? \App\Models\Tenant::find(auth('customer')->user()->tenant_id) : null)
        ?? (auth()->check() ? auth()->user()->tenant : null)
        ?? \App\Models\Tenant::query()->where('status', 'active')->first();
    $portal = $activeTenant?->portalSetting;
    $brandName = trim((string) ($portal?->brand_name_bn ?? ''))
        ?: ($activeTenant?->company_name ?: ($activeTenant?->name ?: config('app.name', 'ISP Portal')));
    $supportPhone = trim((string) ($portal?->portal_phone ?: ($activeTenant?->phone ?? '')));
    $supportEmail = trim((string) ($portal?->portal_email ?: ($activeTenant?->email ?? '')));
    $portalAddress = trim((string) ($portal?->portal_address ?: ($activeTenant?->address ?? '')));
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b2c52">
    <title>{{ $title }} · {{ $brandName }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            min-height: 100dvh;
            background: #f1f5f9;
            color: #1e293b;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.65;
        }
        .legal-wrap {
            max-width: 780px;
            margin: 0 auto;
            padding: 16px 14px 40px;
        }
        .legal-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 14px;
        }
        .legal-brand {
            font-size: 14px;
            font-weight: 700;
            color: #0b2c52;
            text-decoration: none;
        }
        .legal-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .legal-nav a {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .legal-nav a.active {
            background: #0b2c52;
            color: #ffffff;
            border-color: #0b2c52;
        }
        .legal-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px 18px;
            box-shadow: 0 4px 16px -8px rgba(15, 23, 42, 0.08);
        }
        h1 {
            margin: 0 0 6px;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }
        .meta {
            font-size: 12px;
            color: #64748b;
            margin: 0 0 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        h2 {
            margin: 18px 0 6px;
            font-size: 15px;
            font-weight: 700;
            color: #0b2c52;
        }
        p, li {
            font-size: 13.5px;
            color: #334155;
        }
        ul {
            margin: 6px 0 12px;
            padding-left: 20px;
        }
        .contact-box {
            margin-top: 20px;
            padding: 14px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 13px;
        }
        .contact-box strong { color: #0f172a; }
        .actions {
            margin-top: 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 38px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
        }
        .btn-primary {
            background: #0b2c52;
            color: #ffffff;
            border-color: #0b2c52;
        }
        .footer {
            margin-top: 18px;
            text-align: center;
            font-size: 11.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="legal-wrap">
        <header class="legal-topbar">
            <a href="{{ url('/') }}" class="legal-brand">{{ $brandName }}</a>
            <nav class="legal-nav" aria-label="Legal navigation">
                <a href="{{ route('legal.privacy') }}" class="{{ $page === 'privacy' ? 'active' : '' }}">{{ __('Privacy Policy') }}</a>
                <a href="{{ route('legal.terms') }}" class="{{ $page === 'terms' ? 'active' : '' }}">{{ __('Terms') }}</a>
                <a href="{{ route('legal.account-deletion') }}" class="{{ $page === 'deletion' ? 'active' : '' }}">{{ __('Account Deletion') }}</a>
            </nav>
        </header>

        <main class="legal-card">
            <h1>{{ $title }}</h1>
            <p class="meta">{{ $brandName }} · {{ __('সর্বশেষ হালনাগাদ') }}: {{ now()->format('d M Y') }}</p>

            @if($page === 'privacy')
                <p><strong>{{ $brandName }}</strong> আপনার ব্যক্তিগত তথ্যের গোপনীয়তা রক্ষায় প্রতিশ্রুতিবদ্ধ। এই নীতিমালায় ব্যাখ্যা করা হয়েছে আমাদের ওয়েব পোর্টাল এবং মোবাইল অ্যাপ ব্যবহারের সময় কোন তথ্য সংগ্রহ করা হয় এবং তা কীভাবে সুরক্ষিত রাখা হয়।</p>
                <h2>১. আমরা কোন তথ্য সংগ্রহ করি</h2>
                <ul>
                    <li>অ্যাকাউন্ট ও পরিচয়সংক্রান্ত তথ্য: নাম, গ্রাহক আইডি, মোবাইল নম্বর, ইমেইল ও ঠিকানা।</li>
                    <li>সেবা ও বিলিং তথ্য: ইন্টারনেট প্যাকেজ, ইনভয়েস, পেমেন্ট ইতিহাস এবং লেনদেনের রেফারেন্স (কার্ড বা পিন নম্বর আমরা সংরক্ষণ করি না)।</li>
                    <li>সাপোর্ট তথ্য: আপনার তৈরি করা টিকেট বার্তা ও সংযুক্ত ছবি/ফাইল।</li>
                    <li>প্রযুক্তিগত তথ্য: নিরাপদ লগইন ও নোটিফিকেশনের জন্য সেশন, ডিভাইস ধরন ও অনুমোদিত পুশ টোকেন (প্রযোজ্য ক্ষেত্রে)।</li>
                </ul>
                <h2>২. তথ্যের ব্যবহার</h2>
                <ul>
                    <li>ইন্টারনেট সংযোগ পরিচালনা, বিলিং, পেমেন্ট যাচাই ও গ্রাহক সহায়তা প্রদান।</li>
                    <li>বিল রিমাইন্ডার, পেমেন্ট নিশ্চিতকরণ ও গুরুত্বপূর্ণ সেবা-সংক্রান্ত বিজ্ঞপ্তি পাঠানো।</li>
                    <li>নিরাপত্তা নিশ্চিত করা, জালিয়াতি প্রতিরোধ এবং আইনি বাধ্যবাধকতা পালন।</li>
                </ul>
                <h2>৩. তথ্য সুরক্ষা ও শেয়ারিং</h2>
                <p>আপনার তথ্য নিরাপদ এনক্রিপ্টেড সংযোগ (HTTPS) ও ভূমিকাভিত্তিক অ্যাক্সেস কন্ট্রোলের মাধ্যমে সুরক্ষিত রাখা হয়। পেমেন্ট প্রক্রিয়াকরণের জন্য অনুমোদিত পেমেন্ট গেটওয়ে অথবা আইনি বাধ্যবাধকতা ছাড়া কোনো তৃতীয় পক্ষের কাছে আপনার ব্যক্তিগত তথ্য বিক্রি বা শেয়ার করা হয় না।</p>
                <h2>৪. আপনার অধিকার</h2>
                <p>আপনি আপনার প্রোফাইল তথ্য হালনাগাদ করতে পারবেন এবং প্রয়োজনে অ্যাকাউন্ট/ডেটা মুছে ফেলার অনুরোধ করতে পারবেন। বিস্তারিত জানতে <a href="{{ route('legal.account-deletion') }}">Account Deletion</a> পৃষ্ঠা দেখুন।</p>

            @elseif($page === 'terms')
                <p><strong>{{ $brandName }}</strong>-এর ওয়েব পোর্টাল, গ্রাহক পোর্টাল এবং মোবাইল অ্যাপ ব্যবহারের মাধ্যমে আপনি নিচের শর্তাবলীতে সম্মত হচ্ছেন।</p>
                <h2>১. অ্যাকাউন্ট ও নিরাপত্তা</h2>
                <ul>
                    <li>আপনার লগইন তথ্য (ইউজারনেম/মোবাইল নম্বর ও পাসওয়ার্ড) গোপন রাখা আপনার দায়িত্ব।</li>
                    <li>অননুমোদিত ব্যবহার সন্দেহ হলে অবিলম্বে পাসওয়ার্ড পরিবর্তন করুন এবং সাপোর্ট টিমে জানান।</li>
                </ul>
                <h2>২. বিলিং ও অনলাইন পেমেন্ট</h2>
                <ul>
                    <li>নির্ধারিত মেয়াদের মধ্যে বিল পরিশোধ না করলে সংযোগ সাময়িকভাবে স্থগিত হতে পারে।</li>
                    <li>অনলাইন পেমেন্ট অনুমোদিত পেমেন্ট গেটওয়ের মাধ্যমে সম্পন্ন হয় এবং সফল যাচাইয়ের পর অ্যাকাউন্টে সমন্বয় করা হয়।</li>
                </ul>
                <h2>৩. গ্রহণযোগ্য ব্যবহার</h2>
                <ul>
                    <li>আইনবিরোধী, ক্ষতিকর বা নেটওয়ার্কের নিরাপত্তায় বিঘ্ন সৃষ্টিকারী কোনো কাজে পোর্টাল বা সংযোগ ব্যবহার করা যাবে না।</li>
                    <li>সেবার মান বজায় রাখতে প্রয়োজনে কারিগরি রক্ষণাবেক্ষণ করা হতে পারে।</li>
                </ul>
                <h2>৪. নীতিমালা পরিবর্তন</h2>
                <p>ব্যবসায়িক বা আইনি প্রয়োজনে এই শর্তাবলী সময়সময় হালনাগাদ হতে পারে। হালনাগাদ শর্তাবলী এই পৃষ্ঠায় প্রকাশিত থাকবে।</p>

            @else
                <p>আপনি যদি <strong>{{ $brandName }}</strong>-এর গ্রাহক পোর্টাল বা মোবাইল অ্যাপ অ্যাকাউন্ট এবং সংশ্লিষ্ট ব্যক্তিগত তথ্য মুছে ফেলার অনুরোধ করতে চান, নিচের পদ্ধতি অনুসরণ করুন।</p>
                <h2>১. কীভাবে অ্যাকাউন্ট ডিলিট অনুরোধ করবেন</h2>
                <ul>
                    <li>গ্রাহক পোর্টালে লগইন করে <strong>Support Ticket</strong> থেকে <em>"Account Deletion Request"</em> লিখে অনুরোধ পাঠান।</li>
                    <li>অথবা নিচের অনুমোদিত যোগাযোগ মাধ্যমে আপনার <strong>গ্রাহক আইডি</strong> ও <strong>নিবন্ধিত মোবাইল নম্বর</strong> উল্লেখ করে অনুরোধ করুন।</li>
                </ul>
                <h2>২. কোন তথ্য মুছে ফেলা হবে ও কোনটি সংরক্ষিত থাকতে পারে</h2>
                <ul>
                    <li>পরিচয় যাচাই শেষে আপনার পোর্টাল লগইন অ্যাক্সেস, ডিভাইস টোকেন ও অপ্রয়োজনীয় ব্যক্তিগত তথ্য মুছে ফেলা বা বেনামি করা হবে।</li>
                    <li>কর, অডিট ও আইনগত বাধ্যবাধকতার কারণে প্রযোজ্য বিলিং/পেমেন্ট লেনদেনের হিসাব নির্দিষ্ট সময় পর্যন্ত সংরক্ষিত থাকতে পারে।</li>
                </ul>
                <h2>৩. প্রক্রিয়াকরণের সময়</h2>
                <p>পরিচয় যাচাই সম্পন্ন হওয়ার পর সাধারণত <strong>৭ থেকে ১৪ কার্যদিবসের</strong> মধ্যে অনুরোধটি নিষ্পত্তি করা হয় এবং আপনাকে নিশ্চিত করা হয়।</p>
            @endif

            <div class="contact-box">
                <strong>{{ __('যোগাযোগ') }} ({{ $brandName }}):</strong><br>
                @if($supportPhone !== '')
                    <span>{{ __('ফোন') }}: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}">{{ $supportPhone }}</a></span><br>
                @endif
                @if($supportEmail !== '')
                    <span>{{ __('ইমেইল') }}: <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a></span><br>
                @endif
                @if($portalAddress !== '')
                    <span>{{ __('ঠিকানা') }}: {{ $portalAddress }}</span>
                @endif
            </div>

            <div class="actions">
                <a href="{{ url('/login') }}" class="btn btn-primary">{{ __('লগইন পেজে যান') }}</a>
                <a href="{{ url('/') }}" class="btn">{{ __('হোম পেজে ফিরুন') }}</a>
            </div>
        </main>

        <footer class="footer">
            &copy; {{ date('Y') }} {{ $brandName }} · All rights reserved.
        </footer>
    </div>
</body>
</html>
