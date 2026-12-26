# ISP Management System — Master Agent Rules

এই ফাইলটিই প্রজেক্টের একমাত্র কার্যকর agent rulebook। অন্য কোনো `AGENTS.md`, agent instruction বা duplicate UI rule থাকলে এই ফাইলের নিয়ম প্রাধান্য পাবে। সাধারণ project plan, audit result ও security evidence আলাদা documentation হিসেবে সংরক্ষিত থাকবে; সেগুলো agent instruction নয়।

## 1. যোগাযোগ ও কাজের পদ্ধতি

- সব user-facing communication বাংলায় হবে; source code, class, method, variable ও route name ইংরেজিতে থাকবে।
- কাজ শুরুর আগে project structure, বিদ্যমান architecture, route, controller, view ও relevant documentation বিশ্লেষণ করতে হবে।
- পরিবর্তনের আগে target file-এর নাম ও intended change বাংলায় জানাতে হবে। বিদ্যমান file edit করার আগে Antigravity IDE window-তে `"C:\Users\SABU\AppData\Local\Programs\Antigravity IDE\bin\antigravity-ide.cmd" --reuse-window --goto "ABSOLUTE_PATH:LINE"` চালাতে হবে; নতুন file তৈরি হলে সঙ্গে সঙ্গে `"C:\Users\SABU\AppData\Local\Programs\Antigravity IDE\bin\antigravity-ide.cmd" --reuse-window "ABSOLUTE_PATH"` চালাতে হবে। ব্যর্থ হলে তা স্পষ্টভাবে জানাতে হবে।
- ছোট, reviewable `apply_patch` ব্যবহার করতে হবে। unrelated file বা user change নষ্ট করা যাবে না।
- edit শেষে focused diff, পরিবর্তিত location এবং বাস্তব test result জানাতে হবে।

## 2. নিরাপত্তা ও data safety

- authentication, authorization, CSRF, validation, policy/gate এবং tenant isolation বজায় রাখতে হবে।
- database reset/drop/truncate, broad delete, destructive Git command বা recovery-অসম্ভব action-এর আগে exact target যাচাই ও user permission প্রয়োজন।
- secret configuration encrypted/validated storage-এ থাকবে; source code, Blade বা config-এ hardcoded secret রাখা যাবে না।
- file upload, download, restore, backup ও terminal command-এ path traversal, symlink escape, arbitrary command execution এবং unauthorized access প্রতিরোধ করতে হবে।
- destructive action confirmation, audit event এবং appropriate authorization ছাড়া চালানো যাবে না।

## 3. Blade ও frontend architecture

- page-specific CSS অবশ্যই `@push('styles')` এবং Alpine/JavaScript অবশ্যই `@push('scripts')`-এ থাকবে; `@section('content')`-এর মধ্যে raw `<script>` রাখা যাবে না।
- owner view-এ project-এর owner layout ও shared components অনুসরণ করতে হবে; duplicate header, filter, card বা table markup তৈরি করা যাবে না।
- page header compact হবে: icon, সংক্ষিপ্ত title এবং প্রয়োজনীয় action בלבד। header-এ subtitle, marketing copy, long description বা অপ্রয়োজনীয় status badge থাকবে না।
- **Mobile Header Card Rule:** মোবাইল স্ক্রিনে (`< sm`) পেজ হেডার কার্ডের প্যাডিং `5px` (`p-[5px]`) হবে; ১ম রো-তে icon ও সংক্ষিপ্ত single-line title থাকবে (টাইটেল অতিরিক্ত বড় বা লম্বা হয়ে ২ লাইনে ভাঙবে না)। ২য় রো-তে action button গুলো info/KPI card-এর মতো সুষম grid-এ (`grid grid-cols-2` বা `grid-cols-3`, বাটন সংখ্যা অনুযায়ী) compact single-line (`whitespace-nowrap`, `justify-center`) আকারে সাজানো থাকবে; ডেস্কটপে (`sm:` থেকে) স্বাভাবিক single-row flex layout থাকবে।
- সব page desktop, tablet ও mobile responsive হবে; horizontal overflow কেবল table wrapper-এর ভিতরে অনুমোদিত।
- প্রধান card (header card, filter toolbar card ও table card), toolbar ও button ডিমের মতো/pill-shaped হবে না। সব প্রধান card-এ `5px`–`8px` border-radius (`rounded-md` = `6px` অথবা `rounded-lg` = `8px`) ব্যবহার হবে (`rounded-xl` বা বড় রাউন্ড নিষিদ্ধ); `rounded-full` কেবল status dot, avatar বা প্রয়োজনীয় status badge-এর জন্য।
- loading, empty, validation এবং error state স্পষ্ট ও compact হতে হবে; forced blank space বা অপ্রয়োজনীয় `min-h-*` ব্যবহার নিষিদ্ধ।

## 4. Global KPI/info cards

- standard KPI strip: `grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2`; সম্ভব না হলে shared component-এর নির্ধারিত responsive variant ব্যবহার করতে হবে।
- card: compact padding, white background, subtle border/shadow, `rounded-lg`; label ছোট uppercase/truncated, value compact bold/monospace, icon badge fixed size।
- একই panel-এ card size, padding, typography, alignment ও spacing একরকম হবে।
- financial value সবসময় server-side `@currency($amount)` directive-এ render হবে; `৳`, `$`, `BDT` বা অন্য currency symbol hardcode করা যাবে না।

## 5. Filter toolbar rule

- সব master listing page-এ shared `x-owner.filter-toolbar` বা equivalent shared component ব্যবহার করতে হবে; page-specific duplicate toolbar নয়।
- toolbar হবে compact 2-tier responsive form: search, সর্বোচ্চ তিনটি common primary filter, `per_page`, `Filter`, `Reset`।
- Filter ও Reset সবসময় দৃশ্যমান থাকবে এবং ক্রম হবে: `[Filter]` তারপর `[Reset]`। Reset কখনো PHP conditional-এ hide করা যাবে না।
- সব input, select ও button-এর uniform height `h-[34px]`; Filter cyan primary, Reset neutral slate, rounded corner restrained।
- মোট filter control চারটির বেশি হলে তবেই `More Filters` secondary drawer দেখানো যাবে। চারটি বা কম হলে More Filters button/drawer থাকবে না।
- More Filters থাকলে `aria-expanded`, `aria-controls`, active counter, `x-cloak`, keyboard focus এবং active filter থাকলে initial open state নিশ্চিত করতে হবে।
- server-side query, validation, URL state, pagination এবং reset behavior একই backend contract অনুসরণ করবে; শুধুমাত্র client-side Alpine state দিয়ে filter কার্যকর ধরা যাবে না।
- filter label ও control-এ সহজ ভাষা, visible focus ring এবং accessible `aria-label`/label ব্যবহার করতে হবে।
- **Mobile Filter Toolbar Rule:** মোবাইল স্ক্রিনে (`< md`) ডিফল্ট অবস্থায় শুধু Search ইনপুট এবং তার নিচে এক লাইনে `[More Filters]`, `[Filter]`, `[Reset]` বাটন থাকবে। `More Filters`-এ ক্লিক করলে বাকি সব ফিল্টার বাটনগুলোর ঠিক উপরেই ওপেন হবে। ডেস্কটপে স্বাভাবিক 2-tier লেআউট থাকবে।

## 6. Standard table rule

- master table অবশ্যই `<table class="saas-table">` এবং shared table shell (`rounded-md` / `6px` কার্ড)-এর মধ্যে থাকবে এবং টেবিলের `overflow-x-auto` র‍্যাপারের চারপাশে `3px` মার্জিন (`m-[3px]`) থাকবে।
- বিদ্যমান টেবিলের কোনো business/domain column বাদ দেওয়া যাবে না; প্রয়োজনীয় সব কলাম টেবিলেই থাকবে এবং `overflow-x-auto` র‍্যাপারের মাধ্যমে মোবাইল ও ডেস্কটপে রেসপনসিভ থাকবে।
- সব row/cell single-line, `nowrap`; stacked text, subtitle, `<br>`, helper line বা repeated identifier নিষিদ্ধ।
- header label সবসময় centered; descriptive text left, financial value right + monospace, code/status/date/action centered।
- Status ও Action sortable নয়; header-এ `no-sort` থাকবে। action column-এ duplicate inline button রাখা যাবে না।
- row action একক floating 3-dot menu-তে থাকবে: View Details, Test/diagnostic, Enable/Disable, Edit, Delete—প্রাসঙ্গিক অপশন অনুযায়ী। menu fixed `z-50`, viewport-aware এবং scroll/resize-এ close হবে।
- Action drawer implementation must follow the shared listing pattern used by `resources/views/tenant/network/ip_pools.blade.php`: keep only the 3-dot trigger in the row, render one global `fixed z-50` drawer outside the table, position it from `getBoundingClientRect()` using top/bottom/right/left, and close it on outside click, scroll, resize, and Escape. Do not render an action drawer inside the table row or overflow wrapper.
- sorting in-memory shared engine-এ হবে; সাধারণ Blade table-এ jQuery DataTables বা URL `sort`/`direction` query ব্যবহার করা যাবে না।
- empty table natural compact empty state দেখাবে; forced min-height, বিশাল blank area বা fake record count নিষিদ্ধ। pagination standard Laravel pagination component (`resources/views/vendor/pagination/tailwind.blade.php`)-এ হবে এবং **Mobile Pagination Rule** অনুযায়ী মোবাইল স্ক্রিনে (`< sm`) ১ম রো-তে `Showing ... results` মাঝখানে (`text-center`) ও ২য় রো-তে পেজিনেশন বাটনগুলো মাঝখানে (`justify-center flex-wrap`) থাকবে; ডেস্কটপে (`sm:` থেকে) দুই পাশে থাকবে।

## 7. Modal, form ও action standards

### Laravel Validation UI Standard

- Conditional fields must mirror the controller's mode-dependent rules: API fields are required only for `api`/`hybrid`, RADIUS secrets only for `radius`/`hybrid`, while globally required gateway fields such as RADIUS host and CoA port must be presented as required in both Create and Edit. Create/Edit labels, `required`/`aria-required`, field errors, and focus behavior must update with the selected mode.
- Create/Edit validation must render every returned Laravel field error exactly once, including mode-dependent fields, without a duplicate generic toast replacing field feedback. Passwords and shared secrets remain blank on Edit and are never restored from `old()` or JSON payloads.
- Validation failures must not render a second page-level error summary when the same messages are already shown inline; keep one global notification only for non-field/system errors.
- Gateway Create forms must start with empty user-selectable values for RouterOS API Port, API Username, RADIUS Server IP/Host, RADIUS Shared Secret, and CoA/Disconnect Port; no business default may bypass required validation. Edit may show only the saved non-secret values; credential inputs remain blank.

- প্রতিটি Create/Edit form-এ `novalidate` ব্যবহার করতে হবে; Browser-এর default HTML5 validation popup ব্যবহার করা যাবে না।
- Backend Laravel validation সর্বদা authoritative থাকবে; `required`, `nullable`, `exists`, `unique`, `integer`, `ip`, range ও domain-specific rule বাদ বা দুর্বল করা যাবে না।
- Required field-এর label-এ দৃশ্যমান লাল `*` থাকবে। Required `<select>`-এর প্রথম option হবে empty placeholder (`value=""`); Create form-এ কোনো business value default selected থাকবে না। Edit form-এ কেবল সংরক্ষিত record-এর value selected থাকবে।
- প্রতিটি field-এর ঠিক নিচে `@error('field')` অথবা AJAX 422 response-এর `errors[field]` থেকে একটিমাত্র inline message দেখাতে হবে। Message হবে `text-[11px] text-rose-600` এবং field border হবে `border-rose-500`/সমমানের দৃশ্যমান লাল state।
- একই validation error-এর জন্য একই field-এ duplicate inline message, duplicate summary বা duplicate toast দেখানো যাবে না। Global notification কেবল একবার থাকবে; field-level message বাদ দিয়ে শুধু toast দেখানো যাবে না।
- Redirect-based validation failure-এ `old()` দিয়ে non-sensitive input/select value সংরক্ষণ করতে হবে এবং form/drawer/modal পুনরায় খোলা রাখতে হবে। Password, API password, shared secret বা অন্য credential কখনো repopulate করা যাবে না।
- AJAX validation failure-এ HTTP 422-এর `errors` object field name অনুযায়ী map করতে হবে; form/modal বন্ধ করা যাবে না।
- Validation error থাকলে প্রথম invalid field-এ focus দিতে হবে। Field input/change হলে তার পুরোনো error message, red border ও error style clear করতে হবে।
- Validation error rendering-এর জন্য existing shared form component/helper পুনর্ব্যবহার করতে হবে; moduleভেদে আলাদা incompatible validation framework তৈরি করা যাবে না।
- Select/input-এর default placeholder এমন হতে হবে যাতে user নির্বাচন না করলে backend-এ empty value যায় এবং সংশ্লিষ্ট Laravel `required` error দেখা যায়।

- modal হবে light natural design: `fixed inset-0 z-50`, soft backdrop, white `rounded-xl` container, light header/footer; dark decorative header নয়।
- create/edit/details modal/page-এ validation, loading, success/error feedback, close behavior ও keyboard accessibility থাকতে হবে।
- create/edit form-এ প্রয়োজনীয় provider/domain fields dynamically render হবে; static placeholder বা hardcoded record নয়।
- active/inactive action বাস্তব backend endpoint, CSRF, authorization ও JSON/redirect response সহ কাজ করতে হবে।
- delete বা bulk delete SweetAlert/confirmation flow ও audit logging ছাড়া করা যাবে না; rate-limit/duplicate-submit handling থাকতে হবে।

## 8. Dynamic data, localization ও no-hardcoding

- device, tenant, provider, gateway, ONU/OLT, package, status, count ও financial data database/API/service থেকে dynamic হবে; কোনো production record hardcode করা যাবে না।
- OLT/ONU vendor-specific parsing driver/adapter ভিত্তিক হবে; নতুন model যোগ করতে view/controller hardcode পরিবর্তন লাগবে না।
- user-visible text `__()`/`@lang()` দিয়ে localization-ready হবে এবং `lang/bn.json`, `lang/en.json`-এ key বজায় থাকবে।
- UI ভাষা সহজ ও প্রাঞ্জল হবে; অপ্রয়োজনীয় jargon, marketing copy ও দীর্ঘ explanatory paragraph এড়াতে হবে।

## 9. Owner module ও route conventions

- প্রতিটি বাস্তব module-এর পৃথক canonical route/page থাকবে; unrelated configuration এক page-এর tab বা nested duplicate menu-তে রাখা যাবে না।
- sidebar-এর active state exact route/prefix অনুযায়ী হবে; parent menu ও child menu একই সময়ে ভুলভাবে active হওয়া যাবে না।
- একটি feature-এর listing, details, settings, archives ও audit log আলাদা দায়িত্ব অনুযায়ী পৃথক route হতে পারে; route naming consistent, REST-like এবং authorization-protected হবে।
- terminal/diagnostic feature-এ arbitrary shell নয়; config-backed allowlist, validation, timeout, output limit, audit log এবং role capability বাধ্যতামূলক।

## 10. Network ও billing domain rules

- MikroTik PPP secret-এ customer create/update-এর সময় `remote-address` ও `caller-id` blank থাকবে এবং comment-এ generated customer ID থাকবে।
- network polling, OLT/ONU status, power, distance, router MAC ও online count source API/driver থেকে আসবে; fallback হিসেবে fake/static data দেখানো যাবে না।
- package display name network package/profile source-এর সঙ্গে মিলবে।
- billing/payment/SMS/mail gateway-এ provider-specific credentials encrypted থাকবে, environment/callback/webhook/fee/currency/health status dynamic হবে।

## 11. Testing, Git ও deployment

- significant change-এর পরে অন্তত প্রাসঙ্গিক syntax check, `php artisan view:cache`, route check, targeted feature test, `git diff --check` এবং প্রয়োজন হলে Vite production build চালাতে হবে।
- test চালানো সম্ভব না হলে কারণ, সীমা ও সম্ভাব্য ঝুঁকি রিপোর্ট করতে হবে; test না করে কাজ complete বলা যাবে না।
- source change সম্পন্ন হলে focused files review করে descriptive commit করতে হবে; unrelated deleted/untracked file stage করা যাবে না।
- user-এর push/deploy workflow অনুমোদিত থাকলে verified commit `main`-এ push করে configured webhook/deploy runner-এর ফল যাচাই করতে হবে; একই পরিবর্তনে দ্বিতীয় SSH deployment চালানো যাবে না যদি webhook deployment সক্রিয় থাকে।
- লোকালে শুধু কোডের আপডেট হবে; `main`-এ push করলে GitHub webhook-এর মাধ্যমে live server-এ deploy হবে।
- deployment শেষে `ssh tithidigital-live` ব্যবহার করে live server-এ deployed commit, build/cache result, migration status এবং relevant HTTP smoke check (`https://tithidigital.com/`) যাচাই করে রিপোর্ট দিতে হবে।

## 12. Completion report

প্রতিটি কাজ শেষে বাংলায় জানাতে হবে:

1. কী সম্পন্ন হয়েছে;
2. তৈরি, পরিবর্তিত ও মুছে ফেলা file;
3. চালানো test এবং ফলাফল;
4. Git commit/push/deployment status;
5. কোনো known issue, অসম্পূর্ণতা বা follow-up আছে কি না।
