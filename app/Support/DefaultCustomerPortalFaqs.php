<?php

namespace App\Support;

use App\Models\CustomerPortalFaq;

class DefaultCustomerPortalFaqs
{
    public const CATEGORIES = [
        'Billing & Payments',
        'Internet & Packages',
        'Technical Support',
        'Support & Complaints',
        'Account & Security',
        'Connection & Other Services',
    ];

    public static function ensurePlatformDefaults(): void
    {
        if (CustomerPortalFaq::whereNull('tenant_id')->exists()) {
            return;
        }

        $now = now();
        $rows = array_map(function (array $item) use ($now): array {
            return array_merge($item, [
                'tenant_id' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, self::items());

        CustomerPortalFaq::insert($rows);
    }

    public static function cloneDefaultsToTenant(int $tenantId): void
    {
        self::ensurePlatformDefaults();

        if (CustomerPortalFaq::where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $defaults = CustomerPortalFaq::whereNull('tenant_id')
            ->orderBy('display_order')
            ->get();

        $now = now();
        $rows = $defaults->map(fn (CustomerPortalFaq $faq): array => [
            'tenant_id' => $tenantId,
            'category' => $faq->category,
            'question_en' => $faq->question_en,
            'question_bn' => $faq->question_bn,
            'answer_en' => $faq->answer_en,
            'answer_bn' => $faq->answer_bn,
            'display_order' => $faq->display_order,
            'show_on_dashboard' => $faq->show_on_dashboard,
            'is_active' => $faq->is_active,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($rows !== []) {
            CustomerPortalFaq::insert($rows);
        }
    }

    public static function forTenant(int $tenantId, bool $dashboardOnly = false)
    {
        self::ensurePlatformDefaults();

        $hasTenantFaqs = CustomerPortalFaq::where('tenant_id', $tenantId)->exists();

        return CustomerPortalFaq::query()
            ->where('tenant_id', $hasTenantFaqs ? $tenantId : null)
            ->active()
            ->when($dashboardOnly, fn ($q) => $q->where('show_on_dashboard', true))
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function items(): array
    {
        return [
            // Billing & Payments (1-7)
            [
                'category' => 'Billing & Payments',
                'display_order' => 1,
                'show_on_dashboard' => true,
                'question_en' => 'How can I pay my internet bill?',
                'question_bn' => 'আমি কীভাবে আমার ইন্টারনেট বিল পরিশোধ করতে পারি?',
                'answer_en' => 'Go to the Billing section, select your preferred payment method (bKash, Nagad, Rocket or Card), and follow the payment instructions.',
                'answer_bn' => 'Billing সেকশনে যান, আপনার পছন্দের পেমেন্ট মাধ্যম (bKash, Nagad, Rocket অথবা Card) নির্বাচন করুন এবং পেমেন্ট নির্দেশনা অনুসরণ করুন।',
            ],
            [
                'category' => 'Billing & Payments',
                'display_order' => 2,
                'show_on_dashboard' => false,
                'question_en' => 'How can I check my outstanding bill?',
                'question_bn' => 'আমি কীভাবে আমার বকেয়া বিল দেখতে পারি?',
                'answer_en' => 'Visit the Billing section to view your outstanding balance, unpaid invoices and payment due date.',
                'answer_bn' => 'আপনার বকেয়া ব্যালেন্স, অপরিশোধিত ইনভয়েস এবং বিল পরিশোধের শেষ তারিখ দেখতে Billing সেকশনে যান।',
            ],
            [
                'category' => 'Billing & Payments',
                'display_order' => 3,
                'show_on_dashboard' => false,
                'question_en' => 'How can I download my payment receipt?',
                'question_bn' => 'আমি কীভাবে আমার পেমেন্ট রিসিট ডাউনলোড করব?',
                'answer_en' => 'Go to Billing, open your payment history and select the receipt download option, if available.',
                'answer_bn' => 'Billing সেকশনে গিয়ে আপনার পেমেন্ট হিস্ট্রি খুলুন এবং রিসিট ডাউনলোড অপশনটি ব্যবহার করুন।',
            ],
            [
                'category' => 'Billing & Payments',
                'display_order' => 4,
                'show_on_dashboard' => false,
                'question_en' => 'What should I do if my payment is not updated?',
                'question_bn' => 'পেমেন্ট করার পরও আপডেট না হলে কী করব?',
                'answer_en' => 'Contact our support team with your payment transaction ID and payment details for verification. Please do not make a duplicate payment.',
                'answer_bn' => 'যাচাইয়ের জন্য আপনার পেমেন্ট ট্রানজেকশন আইডি ও পেমেন্টের তথ্যসহ আমাদের সাপোর্ট টিমের সাথে যোগাযোগ করুন। অনুগ্রহ করে একই বিল দ্বিতীয়বার পরিশোধ করবেন না।',
            ],
            [
                'category' => 'Billing & Payments',
                'display_order' => 5,
                'show_on_dashboard' => false,
                'question_en' => 'What happens if I miss my payment due date?',
                'question_bn' => 'নির্ধারিত তারিখের মধ্যে বিল পরিশোধ না করলে কী হবে?',
                'answer_en' => 'Your internet connection may be temporarily suspended according to our billing policy.',
                'answer_bn' => 'আমাদের বিলিং নীতিমালা অনুযায়ী আপনার ইন্টারনেট সংযোগ সাময়িকভাবে স্থগিত হতে পারে।',
            ],
            [
                'category' => 'Billing & Payments',
                'display_order' => 6,
                'show_on_dashboard' => false,
                'question_en' => 'Can I pay my internet bill in advance?',
                'question_bn' => 'আমি কি অগ্রিম ইন্টারনেট বিল পরিশোধ করতে পারি?',
                'answer_en' => 'Contact our customer support team to check whether advance payments are available for your account.',
                'answer_bn' => 'আপনার অ্যাকাউন্টের জন্য অগ্রিম বিল পরিশোধের সুবিধা চালু আছে কি না জানতে আমাদের কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Billing & Payments',
                'display_order' => 7,
                'show_on_dashboard' => false,
                'question_en' => 'How can I reactivate my suspended connection?',
                'question_bn' => 'স্থগিত হওয়া সংযোগ কীভাবে পুনরায় চালু করব?',
                'answer_en' => 'Clear your outstanding bills to restore your internet connection. If your connection is not restored, please contact our support team.',
                'answer_bn' => 'আপনার বকেয়া বিল পরিশোধ করলেই সংযোগ পুনরায় চালু হবে। বিল দেওয়ার পরও চালু না হলে আমাদের সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],

            // Internet & Packages (8-13)
            [
                'category' => 'Internet & Packages',
                'display_order' => 8,
                'show_on_dashboard' => false,
                'question_en' => 'How can I check my current internet package?',
                'question_bn' => 'আমি কীভাবে আমার বর্তমান ইন্টারনেট প্যাকেজ দেখব?',
                'answer_en' => 'Visit the My Internet section to view your current package, internet speed and monthly subscription fee.',
                'answer_bn' => 'আপনার বর্তমান প্যাকেজ, ইন্টারনেট স্পিড এবং মাসিক ফি দেখতে My Internet সেকশনে যান।',
            ],
            [
                'category' => 'Internet & Packages',
                'display_order' => 9,
                'show_on_dashboard' => true,
                'question_en' => 'How can I change my internet package?',
                'question_bn' => 'আমি কীভাবে আমার ইন্টারনেট প্যাকেজ পরিবর্তন করতে পারি?',
                'answer_en' => 'Go to My Internet and submit a package change request or contact our customer support team.',
                'answer_bn' => 'My Internet সেকশনে গিয়ে প্যাকেজ পরিবর্তনের অনুরোধ পাঠান অথবা আমাদের কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Internet & Packages',
                'display_order' => 10,
                'show_on_dashboard' => false,
                'question_en' => 'How can I upgrade my internet speed?',
                'question_bn' => 'আমি কীভাবে আমার ইন্টারনেট স্পিড আপগ্রেড করতে পারি?',
                'answer_en' => 'Contact our support team or use the Upgrade Package option, if available, to request a higher-speed internet package.',
                'answer_bn' => 'বেশি স্পিডের প্যাকেজ নিতে আমাদের সাপোর্ট টিমের সাথে যোগাযোগ করুন অথবা Upgrade Package অপশনটি ব্যবহার করুন।',
            ],
            [
                'category' => 'Internet & Packages',
                'display_order' => 11,
                'show_on_dashboard' => false,
                'question_en' => 'How can I check my internet speed?',
                'question_bn' => 'আমি কীভাবে আমার ইন্টারনেট স্পিড পরীক্ষা করব?',
                'answer_en' => 'Connect your device directly to your router using a LAN cable, pause background downloads and perform an internet speed test.',
                'answer_bn' => 'সঠিক স্পিড যাচাই করতে LAN ক্যাবলের মাধ্যমে সরাসরি রাউটারে যুক্ত হয়ে ব্যাকগ্রাউন্ড ডাউনলোড বন্ধ রেখে স্পিড টেস্ট করুন।',
            ],
            [
                'category' => 'Internet & Packages',
                'display_order' => 12,
                'show_on_dashboard' => false,
                'question_en' => 'Is there any data usage limit?',
                'question_bn' => 'ডেটা ব্যবহারের কোনো সীমা (Limit) আছে কি?',
                'answer_en' => 'Data usage limits depend on your subscribed internet package. Please check your package details for more information.',
                'answer_bn' => 'ডেটা ব্যবহারের সীমা আপনার নির্বাচিত ইন্টারনেট প্যাকেজের ওপর নির্ভর করে। বিস্তারিত জানতে আপনার প্যাকেজের বিবরণ দেখুন।',
            ],
            [
                'category' => 'Internet & Packages',
                'display_order' => 13,
                'show_on_dashboard' => false,
                'question_en' => 'How can I check my internet connection status?',
                'question_bn' => 'আমি কীভাবে আমার ইন্টারনেট সংযোগের অবস্থা দেখব?',
                'answer_en' => 'Visit the My Internet section to view your current connection status and subscription details.',
                'answer_bn' => 'আপনার বর্তমান সংযোগের অবস্থা এবং সাবস্ক্রিপশনের তথ্য দেখতে My Internet সেকশনে যান।',
            ],

            // Technical Support (14-23)
            [
                'category' => 'Technical Support',
                'display_order' => 14,
                'show_on_dashboard' => true,
                'question_en' => 'What should I do if my internet is not working?',
                'question_bn' => 'ইন্টারনেট কাজ না করলে আমার কী করা উচিত?',
                'answer_en' => 'Turn off your router and ONU for 30 seconds, then turn them back on. If the problem persists, submit a support ticket.',
                'answer_bn' => 'আপনার রাউটার ও ONU ৩০ সেকেন্ডের জন্য বন্ধ করে আবার চালু করুন। সমস্যা থেকে গেলে একটি সাপোর্ট টিকেট খুলুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 15,
                'show_on_dashboard' => true,
                'question_en' => 'Why is my internet connection slow?',
                'question_bn' => 'আমার ইন্টারনেট সংযোগ ধীরগতির কেন?',
                'answer_en' => 'Slow internet may be caused by weak Wi-Fi signals, multiple connected devices, background downloads or network issues. Restart your router and test your connection.',
                'answer_bn' => 'দুর্বল Wi-Fi সিগন্যাল, একাধিক ডিভাইস যুক্ত থাকা, ব্যাকগ্রাউন্ড ডাউনলোড বা নেটওয়ার্ক সমস্যার কারণে স্পিড কম হতে পারে। রাউটার রিস্টার্ট করে পুনরায় পরীক্ষা করুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 16,
                'show_on_dashboard' => false,
                'question_en' => 'What does the red LOS light on my ONU mean?',
                'question_bn' => 'ONU-তে লাল LOS লাইট জ্বলার অর্থ কী?',
                'answer_en' => 'A red LOS light indicates a possible loss of optical signal. Please contact our technical support team for assistance.',
                'answer_bn' => 'লাল LOS লাইট মানে ফাইবার অপটিক্যাল সিগন্যাল বিচ্ছিন্ন হয়েছে। দ্রুত সহায়তার জন্য আমাদের টেকনিক্যাল সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 17,
                'show_on_dashboard' => false,
                'question_en' => 'Why does my internet keep disconnecting?',
                'question_bn' => 'আমার ইন্টারনেট বারবার ডিসকানেক্ট হচ্ছে কেন?',
                'answer_en' => 'Frequent disconnections may be caused by router problems, power fluctuations, fiber cable damage or network issues. Please contact technical support if the problem continues.',
                'answer_bn' => 'রাউটারের ত্রুটি, বিদ্যুৎ ওঠানামা, ফাইবার ক্যাবল ক্ষতিগ্রস্ত হওয়া বা নেটওয়ার্ক সমস্যার কারণে এমন হতে পারে। সমস্যা চলতে থাকলে টেকনিক্যাল সাপোর্টে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 18,
                'show_on_dashboard' => false,
                'question_en' => 'How can I change my Wi-Fi password?',
                'question_bn' => 'আমি কীভাবে আমার Wi-Fi পাসওয়ার্ড পরিবর্তন করব?',
                'answer_en' => "Log in to your router's management panel, navigate to the wireless settings and update your Wi-Fi password.",
                'answer_bn' => 'আপনার রাউটারের অ্যাডমিন প্যানেলে লগইন করে Wireless Settings থেকে Wi-Fi পাসওয়ার্ড পরিবর্তন করুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 19,
                'show_on_dashboard' => false,
                'question_en' => 'How can I improve my Wi-Fi coverage?',
                'question_bn' => 'আমি কীভাবে Wi-Fi কাভারেজ ভালো করতে পারি?',
                'answer_en' => 'Place your router in a central, open location away from walls, metal objects and electronic devices.',
                'answer_bn' => 'রাউটারটি ঘরের মাঝামাঝি খোলা জায়গায় রাখুন এবং দেয়াল, ধাতব বস্তু ও অন্যান্য ইলেকট্রনিক ডিভাইস থেকে দূরে রাখুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 20,
                'show_on_dashboard' => false,
                'question_en' => 'Why is my Wi-Fi connected but there is no internet?',
                'question_bn' => 'Wi-Fi কানেক্টেড দেখাচ্ছে কিন্তু ইন্টারনেট চলছে না কেন?',
                'answer_en' => 'Check your router, ONU and billing status. Restart your devices and contact our support team if the issue persists.',
                'answer_bn' => 'আপনার রাউটার, ONU এবং বিলিং স্ট্যাটাস চেক করুন। ডিভাইস রিস্টার্ট করেও সমাধান না হলে সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 21,
                'show_on_dashboard' => false,
                'question_en' => 'Can I reset my router to factory settings?',
                'question_bn' => 'আমি কি আমার রাউটার ফ্যাক্টরি রিসেট করতে পারি?',
                'answer_en' => 'We recommend contacting our technical support team before resetting your router, as a factory reset may erase your internet configuration.',
                'answer_bn' => 'রাউটার রিসেট করার আগে আমাদের টেকনিক্যাল সাপোর্ট টিমের সাথে যোগাযোগ করার পরামর্শ দেওয়া হচ্ছে, কারণ রিসেট করলে ইন্টারনেট কনফিগারেশন মুছে যেতে পারে।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 22,
                'show_on_dashboard' => false,
                'question_en' => 'Can I use my own Wi-Fi router?',
                'question_bn' => 'আমি কি আমার নিজের Wi-Fi রাউটার ব্যবহার করতে পারি?',
                'answer_en' => 'You may use a compatible Wi-Fi router. Please contact our technical support team for configuration assistance.',
                'answer_bn' => 'আপনি যেকোনো উপযুক্ত Wi-Fi রাউটার ব্যবহার করতে পারেন। কনফিগারেশন সহায়তার জন্য আমাদের টেকনিক্যাল সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Technical Support',
                'display_order' => 23,
                'show_on_dashboard' => false,
                'question_en' => 'Why is my internet slow at night?',
                'question_bn' => 'রাতে আমার ইন্টারনেট স্পিড কমে যায় কেন?',
                'answer_en' => 'Internet performance may be affected by increased network traffic, multiple connected devices or background downloads. Contact support if the issue occurs regularly.',
                'answer_bn' => 'রাতে অতিরিক্ত নেটওয়ার্ক ট্রাফিক, একাধিক ডিভাইস বা ব্যাকগ্রাউন্ড ডাউনলোডের কারণে স্পিড কমতে পারে। নিয়মিত এমন হলে সাপোর্টে যোগাযোগ করুন।',
            ],

            // Support & Complaints (24-28)
            [
                'category' => 'Support & Complaints',
                'display_order' => 24,
                'show_on_dashboard' => true,
                'question_en' => 'How can I create a support ticket?',
                'question_bn' => 'আমি কীভাবে একটি সাপোর্ট টিকেট তৈরি করব?',
                'answer_en' => 'Go to the Support section, select the relevant issue category, describe your problem and submit your ticket.',
                'answer_bn' => 'Support সেকশনে গিয়ে আপনার সমস্যার ধরন নির্বাচন করুন, বিস্তারিত লিখে টিকেট সাবমিট করুন।',
            ],
            [
                'category' => 'Support & Complaints',
                'display_order' => 25,
                'show_on_dashboard' => false,
                'question_en' => 'How can I track my support ticket?',
                'question_bn' => 'আমি কীভাবে আমার সাপোর্ট টিকেটের অবস্থা দেখব?',
                'answer_en' => 'Visit the Support section to view your submitted tickets, current status and support team responses.',
                'answer_bn' => 'আপনার সাবমিট করা টিকেট, বর্তমান স্ট্যাটাস এবং সাপোর্ট টিমের উত্তর দেখতে Support সেকশনে যান।',
            ],
            [
                'category' => 'Support & Complaints',
                'display_order' => 26,
                'show_on_dashboard' => false,
                'question_en' => 'How long does it take to resolve an internet issue?',
                'question_bn' => 'ইন্টারনেট সমস্যা সমাধান হতে কত সময় লাগে?',
                'answer_en' => 'Resolution time depends on the type and severity of the issue. Our technical support team will work to resolve your problem as quickly as possible.',
                'answer_bn' => 'সমাধানের সময় সমস্যার ধরন ও গুরুত্বের ওপর নির্ভর করে। আমাদের টেকনিক্যাল টিম যত দ্রুত সম্ভব সমাধানের চেষ্টা করে।',
            ],
            [
                'category' => 'Support & Complaints',
                'display_order' => 27,
                'show_on_dashboard' => false,
                'question_en' => 'How can I contact customer support?',
                'question_bn' => 'আমি কীভাবে কাস্টমার সাপোর্টে যোগাযোগ করব?',
                'answer_en' => 'Visit the Support section to find our available customer support contact information or submit a support ticket.',
                'answer_bn' => 'আমাদের কাস্টমার সাপোর্ট নম্বর ও যোগাযোগের তথ্য পেতে অথবা টিকেট খুলতে Support সেকশনে যান।',
            ],
            [
                'category' => 'Support & Complaints',
                'display_order' => 28,
                'show_on_dashboard' => false,
                'question_en' => 'How can I report a damaged fiber cable?',
                'question_bn' => 'ফাইবার ক্যাবল ছিঁড়ে গেলে বা নষ্ট হলে কীভাবে জানাব?',
                'answer_en' => 'Submit a support ticket or contact our technical support team immediately. Please do not attempt to repair the fiber cable yourself.',
                'answer_bn' => 'দ্রুত একটি সাপোর্ট টিকেট খুলুন অথবা আমাদের টেকনিক্যাল সাপোর্ট টিমে কল করুন। নিজে ফাইবার ক্যাবল মেরামতের চেষ্টা করবেন না।',
            ],

            // Account & Security (29-33)
            [
                'category' => 'Account & Security',
                'display_order' => 29,
                'show_on_dashboard' => false,
                'question_en' => 'How can I update my personal information?',
                'question_bn' => 'আমি কীভাবে আমার ব্যক্তিগত তথ্য হালনাগাদ করব?',
                'answer_en' => 'Visit your profile settings or contact our customer support team to update your personal information.',
                'answer_bn' => 'আপনার প্রোফাইল সেটিংস থেকে অথবা আমাদের কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করে ব্যক্তিগত তথ্য হালনাগাদ করতে পারবেন।',
            ],
            [
                'category' => 'Account & Security',
                'display_order' => 30,
                'show_on_dashboard' => false,
                'question_en' => 'What should I do if I forget my account password?',
                'question_bn' => 'অ্যাকাউন্টের পাসওয়ার্ড ভুলে গেলে কী করব?',
                'answer_en' => 'Use the Forgot Password option on the login page, if available, or contact our customer support team.',
                'answer_bn' => 'লগইন পেজের Forgot Password অপশন ব্যবহার করুন অথবা আমাদের কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Account & Security',
                'display_order' => 31,
                'show_on_dashboard' => false,
                'question_en' => 'How can I change my account password?',
                'question_bn' => 'আমি কীভাবে আমার অ্যাকাউন্টের পাসওয়ার্ড পরিবর্তন করব?',
                'answer_en' => 'Open your account settings, select the Change Password option and follow the instructions, if available.',
                'answer_bn' => 'আপনার অ্যাকাউন্ট সেটিংস থেকে Security / Change Password অপশনে গিয়ে নির্দেশনা অনুসরণ করে পাসওয়ার্ড পরিবর্তন করুন।',
            ],
            [
                'category' => 'Account & Security',
                'display_order' => 32,
                'show_on_dashboard' => false,
                'question_en' => 'How can I find my Customer ID?',
                'question_bn' => 'আমি আমার Customer ID কোথায় পাব?',
                'answer_en' => 'Your Customer ID is available in your customer portal profile or on your internet bill.',
                'answer_bn' => 'আপনার কাস্টমার পোর্টাল প্রোফাইল পেজে অথবা আপনার ইন্টারনেট বিলের কাগজে Customer ID দেওয়া থাকে।',
            ],
            [
                'category' => 'Account & Security',
                'display_order' => 33,
                'show_on_dashboard' => false,
                'question_en' => 'Is my online payment secure?',
                'question_bn' => 'আমার অনলাইন পেমেন্ট কি নিরাপদ?',
                'answer_en' => 'Payments are processed through the selected payment gateway. Never share your payment PIN, password or OTP with anyone.',
                'answer_bn' => 'নির্বাচিত পেমেন্ট গেটওয়ের মাধ্যমে পেমেন্ট সম্পন্ন হয়। কখনোই আপনার পিন, পাসওয়ার্ড বা OTP কারো সাথে শেয়ার করবেন না।',
            ],

            // Connection & Other Services (34-40)
            [
                'category' => 'Connection & Other Services',
                'display_order' => 34,
                'show_on_dashboard' => false,
                'question_en' => 'How can I relocate my internet connection?',
                'question_bn' => 'আমি কীভাবে আমার ইন্টারনেট সংযোগ স্থানান্তর (Relocate) করব?',
                'answer_en' => 'Contact our customer support team with your new address to check service availability and relocation requirements.',
                'answer_bn' => 'আপনার নতুন ঠিকানায় সার্ভিস আছে কি না এবং স্থানান্তরের নিয়ম জানতে আমাদের কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Connection & Other Services',
                'display_order' => 35,
                'show_on_dashboard' => false,
                'question_en' => 'Can I temporarily suspend my internet connection?',
                'question_bn' => 'আমি কি সাময়িকভাবে আমার ইন্টারনেট সংযোগ বন্ধ রাখতে পারি?',
                'answer_en' => 'You may request a temporary suspension by contacting our customer support team, subject to our service policy.',
                'answer_bn' => 'আমাদের সার্ভিস নীতিমালা অনুযায়ী কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করে সাময়িক সংযোগ স্থগিতের অনুরোধ করতে পারবেন।',
            ],
            [
                'category' => 'Connection & Other Services',
                'display_order' => 36,
                'show_on_dashboard' => false,
                'question_en' => 'How can I permanently disconnect my internet service?',
                'question_bn' => 'আমি কীভাবে স্থায়ীভাবে ইন্টারনেট সংযোগ বিচ্ছিন্ন করব?',
                'answer_en' => 'Contact our customer support team to submit a disconnection request and complete the necessary procedures.',
                'answer_bn' => 'স্থায়ী সংযোগ বিচ্ছিন্নের অনুরোধ ও প্রয়োজনীয় প্রক্রিয়া সম্পন্ন করতে আমাদের কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Connection & Other Services',
                'display_order' => 37,
                'show_on_dashboard' => false,
                'question_en' => 'How can I apply for a new internet connection?',
                'question_bn' => 'নতুন ইন্টারনেট সংযোগের জন্য কীভাবে আবেদন করব?',
                'answer_en' => 'Contact our sales or customer support team to check service availability, available packages and installation requirements.',
                'answer_bn' => 'আপনার এলাকায় সার্ভিস, প্যাকেজ এবং ইনস্টলেশনের তথ্য জানতে আমাদের সেলস বা কাস্টমার সাপোর্ট টিমের সাথে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Connection & Other Services',
                'display_order' => 38,
                'show_on_dashboard' => false,
                'question_en' => 'Are there any additional installation or relocation charges?',
                'question_bn' => 'নতুন সংযোগ বা স্থানান্তরের জন্য কি অতিরিক্ত চার্জ প্রযোজ্য?',
                'answer_en' => 'Installation and relocation charges depend on your location, selected package and our service policy. Please contact customer support for details.',
                'answer_bn' => 'ইনস্টলেশন ও স্থানান্তর চার্জ আপনার এলাকা, প্যাকেজ এবং সার্ভিস নীতিমালার ওপর নির্ভর করে। বিস্তারিত জানতে কাস্টমার সাপোর্টে যোগাযোগ করুন।',
            ],
            [
                'category' => 'Connection & Other Services',
                'display_order' => 39,
                'show_on_dashboard' => false,
                'question_en' => 'What happens during scheduled network maintenance?',
                'question_bn' => 'নির্ধারিত নেটওয়ার্ক রক্ষণাবেক্ষণের সময় কী হয়?',
                'answer_en' => 'Your internet connection may be temporarily interrupted during scheduled maintenance. We aim to minimize service interruptions.',
                'answer_bn' => 'নির্ধারিত রক্ষণাবেক্ষণের সময় আপনার ইন্টারনেট সংযোগ সাময়িকভাবে বিঘ্নিত হতে পারে। আমরা সর্বনিম্ন সময়ে কাজ শেষ করার চেষ্টা করি।',
            ],
            [
                'category' => 'Connection & Other Services',
                'display_order' => 40,
                'show_on_dashboard' => false,
                'question_en' => 'How can I stay informed about service updates?',
                'question_bn' => 'সার্ভিস আপডেট ও নোটিশ সম্পর্কে কীভাবে জানব?',
                'answer_en' => 'Check the Notifications section of your customer portal regularly for important announcements, billing reminders, maintenance notices and service updates.',
                'answer_bn' => 'গুরুত্বপূর্ণ ঘোষণা, বিল রিমাইন্ডার, মেইনটেন্যান্স নোটিশ ও সার্ভিস আপডেট পেতে নিয়মিত কাস্টমার পোর্টালের Notifications সেকশন দেখুন।',
            ],
        ];
    }
}
