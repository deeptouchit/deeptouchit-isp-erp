# Flutter WebView Readiness & Bug-Fix Master Plan

> **লক্ষ্য:** Flutter WebView অ্যাপ তৈরি করার আগে বর্তমান ISP Management Laravel প্রজেক্টের সব বাস্তব বাগ, ঘাটতি ও গ্যাপ সমাধান করে প্রোডাকশন-রেডি করা — এবং এমন অবকাঠামো তৈরি করা যা ভবিষ্যতে **Customer App (Flutter + REST API)**-তে যাওয়ার সময়ও সরাসরি কাজে লাগবে।
>
> **অডিটের তারিখ:** ২ জানুয়ারি ২০২৭  
> **বর্তমান অবস্থা:** মোট **৩২৮টি Blade view** অডিট করা হয়েছে। `composer.json`-এ `laravel/sanctum` বা কোনো PDF লাইব্রেরি (`dompdf`/`mpdf`/`snappy`) বর্তমানে ইনস্টল নেই।

---

## ১. বর্তমান অডিটের সারসংক্ষেপ (বাস্তব সংখ্যা ও প্রমাণ)

| বিষয় | সংখ্যা / অবস্থা | প্রভাব |
|---|---|---|
| মোট Blade view | **৩২৮টি** | — |
| `target="_blank"` | **৯৪টি** | এক্সটারনাল লিঙ্ক WebView-তে আটকে যেতে পারে |
| `window.open()` | **১৮টি (১১টি ফাইল)** | অনেক WebView-তে popup ব্লক হয় |
| `window.print()` | **৫০টি (৪৬টি ফাইল)** | সাধারণ Android/iOS Flutter WebView-তে কাজ করে না |
| নেটিভ `alert()` | **৪৬টি (১৯টি ফাইল)** | UI খারাপ ও ব্লকিং; SweetAlert2/inline হওয়া উচিত |
| নেটিভ `confirm()` | **৫৫টি (৪৫টি ফাইল)** | UI খারাপ ও ব্লকিং; SweetAlert2/inline হওয়া উচিত |
| `navigator.clipboard` | **৬৫টি (৪০টি ফাইল)** | restricted/old WebView-তে permission ছাড়া fail করে |
| `<input type="file">` | **৩৪টি** | Android `onShowFileChooser` ও iOS permissions দরকার |
| `download` অ্যাট্রিবিউট | **৬৯টি** | WebView-তে `DownloadListener` / নেটিভ সেভ ব্রিজ দরকার |
| `navigator.geolocation` | **৩টি (১টি ফাইল)** | `tenant/network/map.blade.php` — লোকেশন পারমিশন দরকার |
| `100vh` / `h-screen` / `min-h-screen` | **৩৬টি (২৪টি ফাইল)** | মোবাইল কীবোর্ড/বার হাইডে লেআউট লাফাতে পারে |
| External HTTPS `src`/`href` | **১৪৮টি (৫৮টি ফাইল)** | ধীর নেটওয়ার্ক/CDN ব্লকে আইকন/স্ক্রিপ্ট ভেঙে যাওয়ার ঝুঁকি |
| `localStorage` / `sessionStorage` | **১০টি (৫টি ফাইল)** | WebView DOM storage enabled নিশ্চিত করতে হবে |
| Web `Notification` API | **৪টি (১টি ফাইল)** | `topbar.blade.php` — ব্যাকগ্রাউন্ড পুশের জন্য FCM দরকার |
| `resources/views/errors/419.blade.php` | **নেই** | ব্যাকগ্রাউন্ড থেকে ফিরলে CSRF `419` এরর হ্যান্ডলিং নেই |
| Privacy / Terms / Account Deletion রুট | **নেই** | Google Play ও Apple App Store-এর জন্য বাধ্যতামূলক |
| Push / Device Token API (`routes/api.php`) | **নেই** | শুধু webhook ও domain-verify রুট আছে |
| `resources/js/app.js` | **খালি (`//`)** | গ্লোবাল `AppBridge` ও fallback হেল্পার নেই |

---

## ২. বর্তমানে প্রস্তুত থাকা ভালো দিক

- **স্পষ্ট Guard সেপারেশন (`config/auth.php`):** অ্যাডমিন/রিসেলার/স্টাফের জন্য `web` guard (`/admin/*`) এবং গ্রাহকের জন্য `customer` guard (`/login`, `/customer/*`)।
- **Customer Portal মোবাইল-অ্যাপ লেআউট (`resources/views/customer-portal/layouts/app.blade.php`):** ৫-ট্যাব ফিক্সড বটম নেভিগেশন (`cp-bottom-nav`), স্লাইড-ওভার ড্রয়ার (`cp-app-drawer`), `viewport-fit=cover`, `safe-area-inset-bottom`, `overscroll-behavior-y: contain`, `theme-color`, `mobile-web-app-capable`।
- **Customer Login (`resources/views/customer-portal/auth/login.blade.php:700`):** `remember` চেকবক্স এবং `100dvh` সাপোর্ট আগে থেকেই আছে।
- **Base Layout (`resources/views/layouts/base.blade.php`):** `viewport-fit=cover`, `safe-area-inset-bottom`, রেসপন্সিভ মোবাইল হেডার/ফিল্টার/টেবিল (`AGENTS.md` স্ট্যান্ডার্ড)।

---

## ৩. ধাপে ধাপে কাজের প্ল্যান (Execution Roadmap)

---

### ধাপ ১ — Critical Blockers ও Core WebView Bug Fixes (সর্বোচ্চ অগ্রাধিকার)

> **উদ্দেশ্য:** যেসব বাস্তব বাগের কারণে Flutter WebView-তে অ্যাপ সরাসরি ভাঙবে বা ইউজার আটকে যাবে, সেগুলো আগে ঠিক করা।

#### ১.১ `public/customer-portal-sw.js` — ভুল রুট পাথ বাগ ফিক্স
- **বর্তমান বাগ:** লাইন ১৭-এ `url.pathname.startsWith('/portal/')` লেখা আছে, অথচ বর্তমান গ্রাহক পোর্টালের আসল রুট `/customer/` (`routes/customer.php:109`)।
- **পরিবর্তন:** `/portal/` পরিবর্তন করে `/customer/` করা (এবং `/login`, `/api/`, `/webhooks/` স্কিপ নিশ্চিত করা যাতে কোনো অথেন্টিকেটেড বা ফর্ম রেসপন্স ভুলভাবে ক্যাশ না হয়)।
- **ফাইল:** `public/customer-portal-sw.js`

#### ১.২ `manifest.webmanifest` আইকন ফিক্স ও অ্যাডমিন Manifest যোগ
- **বর্তমান বাগ:** `routes/customer.php:67-78`-এ `'icons' => []` ফাঁকা। এছাড়া অ্যাডমিন প্যানেলের জন্য কোনো `manifest.webmanifest` নেই।
- **পরিবর্তন:**
  - `routes/customer.php`-এ tenant logo/favicon থাকলে তা ব্যবহার করা, না থাকলে `public/images/blue-network-globe-logo.png` fallback দিয়ে সঠিক `icons` অ্যারে (192x192, 512x512) রিটার্ন করা।
  - `routes/tenant.php` ও `resources/views/layouts/base.blade.php`-এ অ্যাডমিন/টেন্যান্ট প্যানেলের জন্য হালকা manifest লিঙ্ক যোগ করা (ঐচ্ছিক, কিন্তু PWA/WebView কনসিস্টেন্সির জন্য ভালো)।
- **ফাইল:** `routes/customer.php`, `resources/views/layouts/base.blade.php`

#### ১.৩ কাস্টম বাংলা `419 Page Expired` এরর পেজ তৈরি
- **বর্তমান গ্যাপ:** `resources/views/errors/`-এ `419.blade.php` নেই। মোবাইল WebView দীর্ঘক্ষণ ব্যাকগ্রাউন্ডে থাকলে CSRF টোকেন এক্সপায়ার হয়ে ডিফল্ট ইংরেজি 419 দেখায়।
- **পরিবর্তন:** সম্পূর্ণ **CDN-মুক্ত ইনলাইন CSS** দিয়ে বাংলা `419.blade.php` তৈরি করা, যাতে থাকবে:
  - সহজ বাংলা বার্তা ("সেশনের মেয়াদ শেষ হয়েছে")
  - `পৃষ্ঠা রিলোড করুন` বাটন (`location.reload()`)
  - কনটেক্সট-সচেতন `লগইন পেজে যান` বাটন (`/admin/login`, `/owner/login` অথবা `/login`)।
- **ফাইল:** `resources/views/errors/419.blade.php` *(নতুন)*

#### ১.৪ Global Form Submit Lock বাগ ফিক্স (Back Button / bfcache)
- **বর্তমান বাগ:** `resources/views/customer-portal/layouts/app.blade.php:690-698`-এ ফর্ম সাবমিটের সময় সব সাবমিট বাটন `disabled = true` করে দেওয়া হয়, কিন্তু `pageshow` (bfcache / Back button)-এ আনলক করা হয় না।
- **পরিবর্তন:** `window.addEventListener('pageshow', ...)` যোগ করে `dataset.loading`, `aria-busy`, `button.disabled = false` এবং `button.style.opacity = ''` রিসেট করা।
- **ফাইল:** `resources/views/customer-portal/layouts/app.blade.php`

#### ১.৫ Viewport `maximum-scale=1` সরানো
- **বর্তমান গ্যাপ:** `resources/views/customer-portal/layouts/app.blade.php:5`-এ `maximum-scale=1` আছে, যা অ্যাক্সেসিবিলিটি/জুম বন্ধ করে।
- **পরিবর্তন:** `width=device-width, initial-scale=1, viewport-fit=cover` করা (যেমন `base.blade.php`-এ আছে)।
- **ফাইল:** `resources/views/customer-portal/layouts/app.blade.php`

#### ১.৬ বাংলা Offline পেজ উন্নত করা
- **বর্তমান গ্যাপ:** `public/customer-portal-offline.html` শুধু ইংরেজিতে এবং কোনো Retry বাটন নেই।
- **পরিবর্তন:** বাংলা টেক্সট, পরিষ্কার UI, `আবার চেষ্টা করুন` (Retry) বাটন এবং ইনলাইন স্টাইল (কোনো CDN নয়)।
- **ফাইল:** `public/customer-portal-offline.html`

**ধাপ ১ যাচাই চেকলিস্ট:**
- [ ] `php -l routes/customer.php`
- [ ] `php artisan view:cache`
- [ ] `git diff --check`
- [ ] লাইভ সার্ভারে `/manifest.webmanifest` JSON-এ `icons` ও `/customer-portal-sw.js`-এ `/customer/` যাচাই
- [ ] লাইভ HTTP smoke check (`https://tithidigital.com/`)

---

### ধাপ ২ — WebView Bridge Contract ও Native Dialog/Clipboard/Print Cleanup

> **উদ্দেশ্য:** Flutter-এর সাথে নিরাপদ ও পরিষ্কার যোগাযোগের জন্য গ্লোবাল JS Bridge তৈরি করা এবং Customer Portal + Admin-এর সবচেয়ে বড় ব্লকিং `alert()`/`confirm()`/`window.open()`/`window.print()`/`clipboard` সমস্যা সমাধান করা।

#### ২.১ গ্লোবাল `window.AppBridge` ও `window.copyToClipboard()` তৈরি
- **বর্তমান গ্যাপ:** `resources/js/app.js` খালি (`//`); ৬৫টি জায়গায় `navigator.clipboard` সরাসরি ব্যবহৃত (restricted WebView-তে fail করে)।
- **পরিবর্তন:** একটি ছোট, CDN-মুক্ত গ্লোবাল স্ক্রিপ্ট তৈরি করা (`resources/js/app.js` অথবা shared partial যা `base.blade.php` ও `customer-portal/layouts/app.blade.php` উভয়েই লোড হবে):
  - `window.AppBridge.isNative()` — Flutter WebView (`window.FlutterBridge`) আছে কিনা শনাক্ত করা
  - `window.AppBridge.print()` — Native থাকলে Flutter-এ পাঠাবে, না থাকলে `window.print()`
  - `window.AppBridge.download(url, filename)` — Native থাকলে Flutter Download handler, না থাকলে সাধারণ লিঙ্ক ডাউনলোড
  - `window.AppBridge.openExternal(url)` — এক্সটারনাল ব্রাউজার/tel/mailto/WhatsApp/http রাউটার IP ওপেন
  - `window.AppBridge.copyText(text)` — `navigator.clipboard.writeText` → `document.execCommand('copy')` fallback
  - `window.AppBridge.haptic(type)` — হালকা হ্যাপটিক ফিডব্যাক (optional hook)
  - `window.AppBridge.registerFcmToken(token)` — ভবিষ্যতের/ধাপ ৪-এর Push Notification টোকেন হুক।
- **ফাইল:** `resources/js/app.js`, `resources/views/layouts/base.blade.php`, `resources/views/customer-portal/layouts/app.blade.php`

#### ২.২ Customer Portal-এর ৪টি নেটিভ `alert()` ফিক্স
- **ফাইল:** `resources/views/customer-portal/billing/invoices.blade.php` (লাইন 625, 629, 685, 689)
- **পরিবর্তন:** নেটিভ `alert()` সরিয়ে ক্লিন ইনলাইন এরর ব্যানার/টোস্টে দেখানো (কোনো CDN ছাড়াই কাজ করবে)।

#### ২.৩ Customer Portal-এর `window.print()` ও `window.open()`/`target="_blank"` আপডেট
- **ফাইলসমূহ:**
  - `resources/views/customer-portal/billing/show.blade.php:298` (`window.print()` → `AppBridge.print()`)
  - `resources/views/customer-portal/services/payment.blade.php:289` (`window.print()` → `AppBridge.print()`)
  - `resources/views/customer-portal/services/router-login.blade.php:207, 247, 354` (`http://192.168.x.x` — Mixed Content ঝুঁকি এড়াতে `AppBridge.openExternal()` ব্যবহার)
  - `resources/views/customer-portal/services/about.blade.php:232-287` (সোশ্যাল/এক্সটারনাল লিঙ্কগুলো `AppBridge.openExternal()`-সচেতন)
  - `resources/views/customer-portal/services/ticket.blade.php:164` (attachment preview/download)।

#### ২.৪ Admin/Tenant প্যানেলের শীর্ষ `alert()`/`confirm()` ও `window.open()` ক্লিনআপ (ধাপে ধাপে)
- **শীর্ষ `alert()` ফাইল:**
  - `resources/views/tenant/settings/payment_gateways.blade.php` (৭টি — লাইন 758, 806, 817, 822, 858, 869, 874)
  - `resources/views/tenant/customers/bulk_payments.blade.php` (৫টি — লাইন 1185, 1199, 1273, 1285, 1298 + ২টি `confirm()` লাইন 1237, 1652 + ২টি `window.open()` লাইন 1171, 1552)
  - `resources/views/tenant/network/mikrotik_create.blade.php` (৪টি) ও `mikrotik_edit.blade.php` (৪টি)
  - `resources/views/tenant/customers/bangla_qr.blade.php` (৪টি)
- **শীর্ষ `confirm()` ফাইল:**
  - `resources/views/tenant/network/onu.blade.php` (৫টি — লাইন 1166, 1316, 1347, 1597, 1762)
- **শীর্ষ `window.open()` ফাইল:**
  - `resources/views/tenant/finance/invoices.blade.php` (৩টি — লাইন 541, 630, 759)
- **নোট:** বাকি ফাইলগুলো (`window.open()`/`confirm()`/`navigator.clipboard`) একই shared `AppBridge` ও SweetAlert2 হেল্পার দিয়ে ব্যাচ আকারে আপডেট করা হবে।

**ধাপ ২ যাচাই চেকলিস্ট:**
- [ ] `npm run build` (Vite build)
- [ ] `php artisan view:cache`
- [ ] Customer Portal ও Admin-এ পেমেন্ট শুরু, এরর হ্যান্ডলিং, কপি বাটন, প্রিন্ট বাটন ব্রাউজার কনসোল এরর-মুক্ত যাচাই
- [ ] `git diff --check`

---

### ধাপ ৩ — PDF Receipt ও App Store / Play Store Compliance

> **উদ্দেশ্য:** মোবাইল ইউজারদের জন্য প্রকৃত PDF রিসিপ্ট ডাউনলোড/শেয়ার এবং Google Play / Apple App Store-এর বাধ্যতামূলক লিগ্যাল পেজ নিশ্চিত করা।

#### ৩.১ রিসিপ্ট ডাউনলোড `.html` → আসল PDF
- **বর্তমান বাগ:** `app/Http/Controllers/CustomerPortal/CustomerPortalBillingController.php:97-100`-এ `?download=1` দিলে `receipt-{docNo}.html` ডাউনলোড হয়।
- **সমাধান অপশন (কাজ শুরুর আগে আপনার কনফার্মেশন নিয়ে একটি বেছে নেব):**
  - **অপশন A (প্রস্তাবিত, প্রোডাকশন-গ্রেড):** `barryvdh/laravel-dompdf` (বা `mpdf` — বাংলা ফন্ট সাপোর্ট ভালো হলে `mpdf`) দিয়ে সরাসরি PDF স্ট্রিম/ডাউনলোড।
  - **অপশন B (হালকা ও দ্রুত):** Flutter-এ `printing` / native PDF print renderer দিয়ে বর্তমান clean receipt URL সরাসরি PDF-এ রূপান্তর।
- **ফাইল:** `app/Http/Controllers/CustomerPortal/CustomerPortalBillingController.php`, `composer.json` (যদি অপশন A হয়)

#### ৩.২ Privacy Policy, Terms & Conditions ও Account Deletion রুট/পেজ
- **বর্তমান গ্যাপ:** `routes/*.php`-এ `privacy`, `terms`, `delete-account` বা `account/delete` রুট নেই।
- **পরিবর্তন:**
  - পাবলিক ও WebView-ফ্রেন্ডলি `/privacy-policy`, `/terms` এবং `/account-deletion` (অথবা গ্রাহক পোর্টালে `/customer/account-deletion-request`) রুট ও বাংলা/ইংরেজি Blade view তৈরি করা।
  - Account deletion ফর্ম শুধু নিরাপদ রিকোয়েস্ট/অ্যাডমিন রিভিউ/অডিট লগসহ (অবশ্যই ডাটাবেজ ডিলিট করার আগে কনফার্মেশন ও audit event)।
- **ফাইল:** `routes/customer.php` বা `routes/web.php`, নতুন কন্ট্রোলার ও view ফাইল।

#### ৩.৩ মোবাইল `100vh` → `100dvh` উন্নতি (প্রধান অথ ও লেআউট পেজ)
- **টার্গেট ফাইল:** `resources/views/tenant/layouts/app.blade.php`, `resources/views/tenant/auth/login.blade.php`, `resources/views/owner/auth/login.blade.php`, `resources/views/owner/layouts/app.blade.php`।
- **পরিবর্তন:** যেখানে `min-h-screen` / `100vh` আছে সেখানে মোবাইল কীবোর্ড-সেফ `min-h-[100dvh]` ব্যবহার করা।

**ধাপ ৩ যাচাই চেকলিস্ট:**
- [ ] রিসিপ্ট ডাউনলোড মোবাইলে খোলা, প্রিন্ট ও শেয়ার টেস্ট
- [ ] `/privacy-policy`, `/terms`, `/account-deletion` HTTP 200 চেক
- [ ] `php artisan route:list`, `php artisan view:cache`, `git diff --check`

---

### ধাপ ৪ — Push Notification ও Reusable Backend API (ভবিষ্যতের API অ্যাপেও কাজে লাগবে)

> **উদ্দেশ্য:** WebView অ্যাপে রিয়েল-টাইম নেটিভ পুশ নোটিফিকেশন (FCM) চালু করা। ভবিষ্যতে যখন Customer App পুরোপুরি Flutter + REST API হবে, তখন এই একই টেবিল, সার্ভিস ও এন্ডপয়েন্ট পুনর্ব্যবহার করা যাবে।

#### ৪.১ `device_tokens` মাইগ্রেশন ও মডেল
- **কলামসমূহ:** `id`, `tenant_id`, `authenticatable_type` + `authenticatable_id` (user অথবা customer account), `platform` (`android`/`ios`/`web`), `device_name` (nullable), `fcm_token` (unique/indexed), `last_seen_at`, `revoked_at`, `timestamps`।
- **নোট:** লাইভ ডাটাবেজে মাইগ্রেশন চালানোর আগে অবশ্যই ইউজারের কনফার্মেশন নিতে হবে।

#### ৪.২ টোকেন রেজিস্ট্রেশন ও রিমুভ এন্ডপয়েন্ট
- Auth-protected (এবং CSRF/rate-limit সুরক্ষিত) এন্ডপয়েন্ট:
  - `POST /customer/device-tokens` (এবং `/admin/device-tokens`) — FCM টোকেন সেভ/আপডেট
  - `DELETE /customer/device-tokens` (লগআউটের সময় টোকেন বাতিল)।
- ভবিষ্যতে `laravel/sanctum` যুক্ত হলে একই কন্ট্রোলার/সার্ভিস `/api/v1/device-tokens`-এও মাউন্ট করা যাবে।

#### ৪.৩ FCM Push Service ও ইভেন্ট হুক
- সার্ভার-সাইড Firebase Cloud Messaging (HTTP v1 API) সার্ভিস (encrypted/env config, কোনো hardcoded secret নয়)।
- **প্রাথমিক ইভেন্টসমূহ:**
  - নতুন ইনভয়েস তৈরি / বিল রিমাইন্ডার
  - পেমেন্ট কনফার্মেশন
  - সাপোর্ট টিকেট রিপ্লাই
  - মেয়াদ শেষ হওয়ার সতর্কবার্তা।

**ধাপ ৪ যাচাই চেকলিস্ট:**
- [ ] Feature test: টোকেন রেজিস্ট্রেশন, ডুপ্লিকেট আপডেট, টেন্যান্ট আইসোলেশন ও লগআউট রিভোক
- [ ] FCM config অনুপস্থিত থাকলে নিরাপদ fail-silent (মূল পেমেন্ট/টিকেট ফ্লো কখনো ভাঙবে না)
- [ ] `php artisan migrate --status` ও লাইভ HTTP smoke check

---

### ধাপ ৫ — External CDN অপ্টিমাইজেশন ও পরবর্তী Polish (সময় অনুযায়ী)

> **উদ্দেশ্য:** ধীর মোবাইল ইন্টারনেটে WebView পারফরম্যান্স ও রিলায়েবিলিটি আরও বাড়ানো।

- `base.blade.php` ও `customer-portal/layouts/app.blade.php`-এ থাকা FontAwesome, Alpine.js, SweetAlert2, jQuery (প্রয়োজনীয়গুলো) ধাপে ধাপে **Vite লোকাল বান্ডেলে** নেওয়া (একবারে নয়, মডিউল টেস্ট করে)।
- `resources/views/customer-portal/services/profile.blade.php:465` ও `tickets.blade.php:381` ফাইল আপলোড ইনপুট Flutter ক্যামেরা/গ্যালারি চুজারের সাথে আসল ডিভাইসে টেস্ট।
- `resources/views/tenant/network/map.blade.php:1169-1171` geolocation পারমিশন ডিনাইড হলে সুন্দর ফলব্যাক মেসেজ।
- `config/session.php`-এ প্রোডাকশন `.env`-এ `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax` ও উপযুক্ত `SESSION_LIFETIME` / `remember_me` যাচাই।

---

## ৪. Flutter WebView টিমের জন্য Contract (রেডি রেফারেন্স)

Flutter অ্যাপ তৈরির সময় WebView-তে অবশ্যই নিচের বিষয়গুলো অন/হ্যান্ডেল করতে হবে:
1. **JS & DOM Storage:** `javaScriptEnabled: true`, `domStorageEnabled: true`, Third-party cookies allowed (পেমেন্ট গেটওয়ে কলব্যাকের জন্য)।
2. **JS Channel:** `window.FlutterBridge` এক্সপোজ করতে হবে (`print`, `download`, `openExternal`, `share`, `haptic`, `getFcmToken`)।
3. **External URL Interceptor (`shouldOverrideUrlLoading`):** `tel:`, `mailto:`, `https://wa.me/`, `bkash://`, `nagad://`, `intent://`, `http://192.168.*`, `http://10.*` এবং ভিন্ন ডোমেইনের `target="_blank"` লিঙ্ক ফোনের নেটিভ অ্যাপ/ব্রাউজারে ওপেন করা।
4. **File Chooser & Permissions:** Android `onShowFileChooser` + Camera/Storage/Location permissions; iOS `NSCameraUsageDescription`, `NSPhotoLibraryUsageDescription`, `NSLocationWhenInUseUsageDescription`।
5. **Download Listener:** `Content-Disposition: attachment` / PDF URL নেটিভ ডাউনলোড ও শেয়ার শিট দিয়ে হ্যান্ডেল করা।
6. **Navigation:** হার্ডওয়্যার Back button (`canGoBack()`), Pull-to-refresh এবং `onReceivedError` হলে নেটিভ Retry/Offline স্ক্রিন।
7. **App Links / Universal Links:** পেমেন্ট গেটওয়ে কলব্যাক সরাসরি অ্যাপে ফিরে আসার জন্য ডোমেইন ভেরিফিকেশন (`assetlinks.json` ও `apple-app-site-association`)।

---

## ৫. স্ট্যাটাস ট্র্যাকিং

- [x] **ধাপ ১:** Critical Blockers ও Core WebView Bug Fixes
- [x] **ধাপ ২:** WebView Bridge Contract ও Native Dialog/Clipboard/Print Cleanup
- [x] **ধাপ ৩:** App Store / Play Store Compliance ও `100dvh` উন্নতি *(নোট: সার্ভার-সাইড PDF লাইব্রেরি `mpdf`/`dompdf` এখনো ইনস্টল করা হয়নি; কনফার্মেশন পেলে যোগ করা যাবে)*
- [x] **ধাপ ৪:** Push Notification ও Reusable Backend API *(নোট: `FCM_ENABLED`, `FCM_PROJECT_ID`, `FCM_CREDENTIALS_PATH` `.env`-এ সেট করলেই সক্রিয় হবে)*
- [x] **ধাপ ৫:** WebView Polish (geolocation fallback, external/attachment bridge hooks ও প্রোডাকশন `.env` অডিট; *(CDN বান্ডেলিং ভবিষ্যতে প্রয়োজন অনুযায়ী আলাদা করে করা যাবে)*)
