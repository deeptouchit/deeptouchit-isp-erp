# Self-Hosted WhatsApp Gateway (Baileys) — বাস্তবায়ন পরিকল্পনা

**প্রজেক্ট:** ISP Management System (`tithidigital.com`)  
**তারিখ:** ২৯ ডিসেম্বর ২০২৬  
**অবস্থা:** পরিকল্পনা (অনুমোদনের অপেক্ষায়)  
**প্রত্যাশিত লোড:** গড়ে দিনে ২৫–৩০টি ট্রানজ্যাকশনাল মেসেজ  
**খরচ:** ১০০% ফ্রি (Meta API চার্জ ছাড়াই, নিজস্ব VPS-এ পরিচালিত)

---

## ১. লক্ষ্য ও পরিসর

`/admin/settings/sms-gateway` (যা এই পরিকল্পনা অনুযায়ী **`/admin/settings/sms-templates`**-এ আপডেট হবে)-এ বর্তমানে `send_whatsapp` টগল ও `whatsapp_body` কেবল ডাটাবেজে সংরক্ষিত হয়, কিন্তু ব্যাকএন্ড থেকে স্বয়ংক্রিয়ভাবে WhatsApp-এ মেসেজ পাঠানোর কোনো সার্ভিস নেই। এই পরিকল্পনার মাধ্যমে একটি **হালকা, নিরাপদ, Multi-Tenant Self-Hosted WhatsApp Gateway** যুক্ত করা হবে, যাতে:

- প্রতিটি ISP (`tenant_id`) নিজের WhatsApp নম্বর **QR স্ক্যান** করে কানেক্ট করতে পারে।
- `Payment Success`, `Due Reminder`, `Bill Generated`, `Welcome` ইত্যাদি ট্রানজ্যাকশনাল ইভেন্টে SMS-এর পাশাপাশি (বা টেমপ্লেট অনুযায়ী) স্বয়ংক্রিয়ভাবে WhatsApp মেসেজ যায়।
- WhatsApp ব্যর্থ হলেও মূল পেমেন্ট, বিলিং বা SMS প্রক্রিয়ায় কোনো বাধা না পড়ে।

---

## ২. লাইভ VPS (`tithidigital-live`) পরিবেশ

- **OS:** Ubuntu 26.04.1 LTS (৪ কোর CPU, `78 GB` ফাঁকা ডিস্ক)
- **Node.js:** `v22.22.1` আগে থেকেই ইনস্টল আছে (`npm`, `nginx` সহ)
- **Docker / PM2:** ইনস্টল নেই (এবং প্রয়োজনও নেই)
- **প্রত্যাশিত RAM ব্যবহার:** ~**৬০–১২০ MB** (ভারী Evolution API + Docker + Postgres + Redis-এর তুলনায় প্রায় ১০–১৫ গুণ হালকা)
- **প্রসেস ম্যানেজার:** `systemd` সার্ভিস (`whatsapp-gateway.service`), অটো-রিস্টার্ট সহ

> **গুরুত্বপূর্ণ:** সার্ভিসটি কেবল `127.0.0.1:3100`-এ বাইন্ড থাকবে। বাইরে থেকে (ইন্টারনেট) সরাসরি অ্যাক্সেস ব্লকড থাকবে; কেবল লোকাল Laravel অ্যাপ `X-WA-API-KEY` হেডার দিয়ে কল করবে।

---

## ৩. সিস্টেম আর্কিটেকচার

```mermaid
flowchart LR
    A["Payment / Billing / Event"] --> B["Laravel Queue Job\n(SendWhatsAppMessageJob)"]
    B --> C{"Daily Limit &\nTemplate Check"}
    C -->|Pass| D["WhatsAppGatewayService\n(127.0.0.1:3100 + X-WA-API-KEY)"]
    C -->|Skip / Limit| E["whatsapp_logs\n(skipped / failed)"]
    D --> F["Node.js Baileys Service\n(systemd, sessions/tenant-{id})"]
    F --> G["Customer WhatsApp\n(8801XXXXXXXXX)"]
    F --> E
    H["Admin UI\n/admin/settings/whatsapp"] --> D
```

### বিদ্যমান যেসব ফাইল ব্যবহার/সমন্বয় হবে
- `app/Models/TenantNotificationTemplate.php` (`send_whatsapp`, `whatsapp_body` কলাম আগে থেকেই আছে)
- `app/Services/Sms/SmsTemplateRenderer.php` (টোকেন রেন্ডারিং লজিক পুনর্ব্যবহার/সম্প্রসারণ)
- `app/Services/SmsService.php` (SMS ট্রিগারের পাশে নন-ব্লকিং WhatsApp ডিসপ্যাচ)
- `routes/tenant.php` (`permission:settings.sms_gateway` গ্রুপে `/sms-gateway` → `/sms-templates` রুট আপডেট + পুরোনো URL-এর জন্য `301` রিডাইরেক্ট এবং পাশে WhatsApp রাউট)
- `resources/views/tenant/settings/sms_gateway.blade.php` এবং সংশ্লিষ্ট সাইডবার/মেনু লিংকসমূহ (`/admin/settings/sms-templates` ব্যবহারের জন্য আপডেট)

---

## ৪. ডাটাবেজ স্কিমা

### ৪.১ `tenant_whatsapp_settings` (নতুন টেবিল)
| কলাম | ধরন | বিবরণ |
|---|---|---|
| `id` | bigint PK | অটো ইনক্রিমেন্ট |
| `tenant_id` | foreignId unique | ISP আইডি |
| `is_enabled` | boolean (default `false`) | অটো-সেন্ড চালু/বন্ধ |
| `status` | string (`disconnected`/`qr_ready`/`connected`) | সেশন অবস্থা |
| `connected_phone` | string nullable | লিংক করা WhatsApp নম্বর |
| `daily_limit` | unsignedInteger (default `60`) | দৈনিক সর্বোচ্চ মেসেজ |
| `delay_min_sec` | unsignedInteger (default `4`) | ন্যূনতম র‍্যান্ডম বিরতি (সেকেন্ড) |
| `delay_max_sec` | unsignedInteger (default `10`) | সর্বোচ্চ র‍্যান্ডম বিরতি (সেকেন্ড) |
| `last_connected_at` | timestamp nullable | সর্বশেষ কানেকশনের সময় |
| `last_error` | text nullable | সর্বশেষ ত্রুটি |
| `timestamps` | — | `created_at`, `updated_at` |

### ৪.২ `whatsapp_logs` (নতুন টেবিল)
| কলাম | ধরন | বিবরণ |
|---|---|---|
| `id` | bigint PK | অটো ইনক্রিমেন্ট |
| `tenant_id` | foreignId indexed | ISP আইডি |
| `customer_id` | foreignId nullable indexed | গ্রাহক আইডি |
| `phone` | string(20) | নরমালাইজড `8801XXXXXXXXX` |
| `event_type` | string(50) | যেমন `payment_success`, `due_reminder`, `test` |
| `message` | text | প্রেরিত মেসেজ |
| `status` | string(20) | `queued` / `sent` / `failed` / `skipped` |
| `provider_message_id` | string nullable | Baileys মেসেজ আইডি |
| `error_message` | text nullable | ব্যর্থতার কারণ |
| `sent_at` | timestamp nullable | পাঠানোর সময় |
| `timestamps` | — | `created_at`, `updated_at` |

### ৪.৩ `tenant_customers` (ঐচ্ছিক কলাম)
- `whatsapp_number` (`string`, nullable): খালি থাকলে স্বয়ংক্রিয়ভাবে গ্রাহকের `phone` নম্বর ব্যবহার করবে।

### ৪.৪ `saas_plans` (Owner প্ল্যান কন্ট্রোল — বিদ্যমান `App\Models\SaasPlan` মডেলে)
বিদ্যমান `allow_*` কনভেনশন (`allow_radius`, `allow_wireguard`, `allow_snmp_monitoring`) অনুসরণ করে:
- `allow_whatsapp_gateway` (`boolean`, default `false`): এই প্ল্যানে WhatsApp গেটওয়ে চালু থাকবে কি না।
- `whatsapp_daily_limit` (`unsignedInteger`, default `0`): প্ল্যান অনুযায়ী দৈনিক সর্বোচ্চ মেসেজ সীমা (যেমন Basic: `0` বা `10`, Pro: `60`, Enterprise: `150`)।
- *(ঐচ্ছিক ওভাররাইড)* `tenant_whatsapp_settings`-এ প্রতি ISP-এর জন্য Owner আলাদা `daily_limit` বা অ্যাক্সেস দিতে পারবেন।

---

## ৫. Node.js Baileys সার্ভিস (`services/whatsapp-gateway/`)

### ফাইল কাঠামো
```text
services/whatsapp-gateway/
├── package.json
├── .env.example
├── server.js          # Express HTTP API (127.0.0.1:3100)
├── sessionManager.js  # প্রতি tenant_id আলাদা Baileys সেশন ও অটো-রিকানেক্ট
└── sessions/          # .gitignore-এ থাকবে (tenant-{id}/ auth state)
```

### API এন্ডপয়েন্ট (সবই `X-WA-API-KEY` হেডার বাধ্যতামূলক)
| মেথড | পাথ | কাজ |
|---|---|---|
| `GET` | `/health` | সার্ভিস সচল কি না (`{ ok: true }`) |
| `GET` | `/status/:tenantId` | কানেকশন স্ট্যাটাস ও `connected_phone` |
| `POST` | `/connect/:tenantId` | সেশন চালু ও QR জেনারেট শুরু |
| `GET` | `/qr/:tenantId` | Base64 PNG / data URL হিসেবে লাইভ QR রিটার্ন |
| `POST` | `/send` | `{ tenantId, phone, message }` পাঠিয়ে `messageId` রিটার্ন |
| `POST` | `/logout/:tenantId` | সেশন লগআউট ও ফাইল পরিষ্কার |

---

## ৬. Laravel ব্যাকএন্ড ও অ্যাডমিন UI

### ৬.১ ব্যাকএন্ড কম্পোনেন্ট
- **Config:** `config/services.php` → `whatsapp_gateway` (`url`, `api_key`, `timeout`)
- **Models:** `TenantWhatsAppSetting`, `WhatsAppLog`
- **Service:** `app/Services/WhatsApp/WhatsAppGatewayService.php`
  - বাংলাদেশি নম্বর নরমালাইজেশন (`01XXXXXXXXX` → `8801XXXXXXXXX`)
  - ডেইলি লিমিট যাচাই
  - HTTP কল (`X-WA-API-KEY`, টাইমআউট ১০ সেকেন্ড)
- **Job:** `app/Jobs/SendWhatsAppMessageJob.php`
  - `delay_min_sec` থেকে `delay_max_sec` পর্যন্ত র‍্যান্ডম বিরতি
  - `whatsapp_logs`-এ `sent` / `failed` / `skipped` রেকর্ড
  - ব্যর্থ হলে সর্বোচ্চ ২ বার রিট্রাই (`backoff`), তবে পেমেন্ট/মূল কাজ ব্লক করবে না
- **Controller:** `app/Http/Controllers/Tenant/Settings/TenantWhatsAppController.php`

### ৬.২ অ্যাডমিন UI (`/admin/settings/whatsapp`)
`AGENTS.md`-এর UI স্ট্যান্ডার্ড অনুসরণ করে:
- **কমপ্যাক্ট হেডার কার্ড:** আইকন, সংক্ষিপ্ত টাইটেল ও `Connect / Generate QR` / `Disconnect` বাটন।
- **স্ট্যাটাস কার্ড ও QR প্যানেল:**
  - `Status` (`Connected` / `QR Ready` / `Disconnected`)
  - `Connected Phone`
  - `Sent Today / Daily Limit` (যেমন `12 / 60`)
  - `Queue` / `Last Error`
- **সেটিংস ফর্ম (`novalidate` সহ):** `Enable Auto WhatsApp`, `Daily Limit`, `Min Delay (s)`, `Max Delay (s)`
- **টেস্ট মেসেজ ফর্ম:** ফোন নম্বর ও মেসেজ দিয়ে `Test WhatsApp` পাঠানো
- **সাম্প্রতিক লগ টেবিল (`saas-table`):** তারিখ/সময়, গ্রাহক/নম্বর, ইভেন্ট, স্ট্যাটাস, মেসেজ/ত্রুটি (পেজিনেশনসহ)

### ৬.৩ রুট আপডেট পরিকল্পনা (`/admin/settings/sms-gateway` → `/admin/settings/sms-templates`)
- **নতুন ক্যাননিক্যাল রুট:** `/admin/settings/sms-templates` (এবং টেমপ্লেট অ্যাকশনসমূহ: `/admin/settings/sms-templates/templates/{id}`, `/toggle-status`, `/test` অথবা প্রজেক্টের বর্তমান রুট নাম ও `permission:settings.sms_gateway` বজায় রেখে)।
- **পুরোনো লিংকের সামঞ্জস্যতা:** বুকমার্ক বা পুরোনো লিংক না ভাঙতে `GET /admin/settings/sms-gateway` থেকে **`301` রিডাইরেক্ট** করে `/admin/settings/sms-templates`-এ পাঠানো হবে।
- **সাইডবার ও রেফারেন্স আপডেট:** সাইডবার মেনু, কন্ট্রোলার রিডাইরেক্ট, ব্রেডক্রাম্ব এবং Blade ভিউ-তে যেখানে হার্ডকোডেড `/admin/settings/sms-gateway` আছে, সব জায়গায় নতুন রাউট ব্যবহার করা হবে (রুট নেম `route('tenant.settings.sms-gateway')` বা আপডেটেড নেম যাচাই করে একরকম রাখা হবে)।

---

## ৭. অ্যান্টি-ব্যান ও নিরাপত্তা নীতিমালা

1. **ভলিউম গার্ডরেইল:** দিনে ২৫–৩০টি ট্রানজ্যাকশনাল মেসেজ খুব কম ঝুঁকিপূর্ণ; ডিফল্ট `daily_limit = 60` থাকবে।
2. **র‍্যান্ডম ডিলে:** প্রতিটি মেসেজের আগে ৪–১০ সেকেন্ডের র‍্যান্ডম বিরতি।
3. **শুধু ট্রানজ্যাকশনাল মেসেজ:** `Payment Success`, `Due Reminder`, `Bill Generated`, `Welcome` ইত্যাদি—কোনো বাল্ক প্রোমোশনাল/মার্কেটিং ব্রডকাস্ট নয়।
4. **সিম পরামর্শ:** একদম নতুন সিম না দিয়ে ২–৩ সপ্তাহ ব্যবহৃত একটি আলাদা WhatsApp নম্বর লিংক করা।
5. **সিকিউরিটি:**
   - `WA_GATEWAY_API_KEY` কেবল `.env`-এ থাকবে; কোনো কোড বা Blade-এ হার্ডকোড নয়।
   - `sessions/` ফোল্ডার `.gitignore`-এ থাকবে এবং অনুমতি `0700` হবে।
   - সার্ভিস `127.0.0.1:3100`-এ সীমাবদ্ধ থাকবে (পাবলিক পোর্ট খোলা হবে না)।
   - `tenant_id` আইসোলেশন কঠোরভাবে বজায় থাকবে।

---

## ৮. বাস্তবায়ন ধাপ ও সময়সূচি

1. **ধাপ ১ — Node.js গেটওয়ে সার্ভিস:** `services/whatsapp-gateway/` তৈরি ও লোকাল/লাইভ `npm install`
2. **ধাপ ২ — Laravel ব্যাকএন্ড ও Owner Plan গেট:** মাইগ্রেশন (`tenant_whatsapp_settings`, `whatsapp_logs`, `saas_plans`-এ `allow_whatsapp_gateway` ও `whatsapp_daily_limit`), মডেল, `WhatsAppGatewayService`, `SendWhatsAppMessageJob`, কন্ট্রোলার ও রাউট
3. **ধাপ ৩ — ট্রিগার ইন্টিগ্রেশন:** `SmsTemplateRenderer`/পেমেন্ট ফ্লো থেকে প্ল্যান পারমিশন (`allow_whatsapp_gateway`) ও `send_whatsapp = true` চেক করে কিউ জব ডিসপ্যাচ
4. **ধাপ ৪ — অ্যাডমিন UI, রুট আপডেট ও লোকালাইজেশন:** `/admin/settings/whatsapp` Blade ভিউ, `/admin/settings/sms-gateway` → `/admin/settings/sms-templates` রুট আপডেট (`301` রিডাইরেক্টসহ), সাইডবার লিংক, `lang/bn.json` ও `lang/en.json` কী
5. **ধাপ ৫ — লাইভ ডিপ্লয় ও `systemd`:** `main`-এ পুশ → সার্ভারে `.env` কী সেট → `whatsapp-gateway.service` চালু → QR স্ক্যান ও টেস্ট মেসেজ যাচাই

---

## ৯. যাচাই ও গ্রহণযোগ্যতার চেকলিস্ট

- [ ] `node --check` (সার্ভিস ফাইল) ও `php -l` (সব PHP ফাইল) পাস
- [ ] `php artisan migrate`, `php artisan view:cache` ও `git diff --check` পাস
- [ ] `systemctl status whatsapp-gateway` → `active (running)` এবং `curl http://127.0.0.1:3100/health` → `200 OK`
- [ ] `GET /admin/settings/sms-templates` সঠিকভাবে `200 OK` দেয় এবং পুরোনো `/admin/settings/sms-gateway` → `301` রিডাইরেক্ট হয়ে `/admin/settings/sms-templates`-এ যায়
- [ ] Owner Panel (`SaasPlan`) থেকে `allow_whatsapp_gateway = false` থাকলে ISP প্যানেলে QR/অটো-সেন্ড ব্লক থাকে এবং `true` হলে চালু হয়
- [ ] প্ল্যানের `whatsapp_daily_limit` অতিক্রম করলে মেসেজ `skipped` স্ট্যাটাসে লগ হয়
- [ ] অ্যাডমিন প্যানেলে QR স্ক্যান করে `connected` স্ট্যাটাস ও নম্বর দেখায়
- [ ] `Test WhatsApp` বাটনে বাস্তব মেসেজ ফোনে পৌঁছায় এবং `whatsapp_logs`-এ `sent` রেকর্ড হয়
- [ ] `Payment Success` ইভেন্টে অটোমেটিক WhatsApp মেসেজ যায় (এবং WhatsApp ডাউন থাকলেও পেমেন্ট সফল থাকে)
- [ ] সার্ভার রিস্টার্টের পরও সেশন লগআউট হয় না (অটো-রিকানেক্ট)

---

## ১০. ঝুঁকি ও বিকল্প

- **ঝুঁকি:** Baileys একটি Unofficial ওয়েব-সেশন প্রোটোকল; WhatsApp-এর নীতিমালা পরিবর্তন হলে সেশন ডিসকানেক্ট হতে পারে বা বড় ভলিউমে ব্যান ঝুঁকি থাকে।
- **বিকল্প (ভবিষ্যতে ভলিউম বাড়লে):** দিনে কয়েকশ বা হাজারো মেসেজ হলে `Official Meta WhatsApp Cloud API` (বাংলাদেশে Utility টেমপ্লেটে প্রায় `৳০.৪৫–০.৫০`/মেসেজ) অ্যাডাপ্টার হিসেবে সহজেই যুক্ত করা যাবে, কারণ `WhatsAppGatewayService` ইন্টারফেস আলাদা থাকবে।

---

## ১১. বিজনেস মডেল, মনিটাইজেশন ও Owner Panel নিয়ন্ত্রণ

### ১১.১ খরচ বনাম সম্ভাব্য আয় (Unit Economics)
- **প্ল্যাটফর্মের অতিরিক্ত খরচ:** প্রতি ISP-এর জন্য Meta ফি **`৳০`**, কেবল ~২০–৪০ MB অতিরিক্ত RAM ও সার্ভার মেইনটেন্যান্স।
- **সম্ভাব্য রেকারিং আয় (উদাহরণ — মাসিক Add-on `৳৩০০`):**
  - ১০টি ISP × `৳৩০০/মাস` = **মাসে `৳৩,০০০`**
  - ৩০টি ISP × `৳৩০০/মাস` = **মাসে `৳৯,০০০`**
  - ৫০টি ISP × `৳৩০০/মাস` = **মাসে `৳১৫,০০০`**

### ১১.২ আয়ের কৌশল (Monetization Options)
| মডেল | কীভাবে কাজ করবে | প্রস্তাবিত ব্যবহার |
|---|---|---|
| **১. Plan-Gated Feature** *(সুপারিশকৃত)* | Basic প্ল্যানে বন্ধ; কেবল Standard / Pro প্ল্যানে `allow_whatsapp_gateway = true` | স্থায়ী ও সহজ রেকারিং আয় |
| **২. Daily Limit Tier / Add-on** | ফ্রি ট্রায়ালে দিনে `10`টি, পেইড Add-on-এ (`৳১৯৯–৳৪৯৯/মাস`) দিনে `60–100+`টি | নতুন ISP-কে ট্রায়াল দিয়ে আপসেল |
| **৩. SMS + WhatsApp Combo** | মাসিক সাবস্ক্রিপশনে নির্দিষ্ট SMS ও WhatsApp দুটোই অন্তর্ভুক্ত | বড় ISP ক্লায়েন্ট রিটেনশন |

### ১১.৩ কৌশলগত লাভ ও সুরক্ষা
- **বিক্রির সময় USP:** কম খরচে অটোমেটেড পেমেন্ট/ডিউ WhatsApp নোটিফিকেশন নতুন ISP ক্লায়েন্ট কনভার্ট করতে সাহায্য করবে।
- **কম Churn (Sticky Feature):** নিজস্ব নম্বর QR স্ক্যান করে অটো-বিলিং নোটিফিকেশনে অভ্যস্ত হলে ISP অন্য প্ল্যাটফর্মে সহজে শিফট করবে না।
- **ব্র্যান্ড ও ব্যান সুরক্ষা:** প্রতিটি ISP তাদের **নিজস্ব WhatsApp নম্বর** লিংক করবে; ফলে কোনো নম্বর ব্যান বা রিপোর্ট হলে তার দায় SaaS Owner-এর সেন্ট্রাল নম্বরে পড়বে না।

### ১১.৪ Owner Panel (`isp.deeptouchit.com`) কন্ট্রোল নীতিমালা
- `SaasPlan` তৈরি/সম্পাদনার ফর্মে **`Allow WhatsApp Gateway`** টগল এবং **`WhatsApp Daily Limit`** ফিল্ড থাকবে।
- লাইভ লঞ্চে প্রথমে কেবল **Tithi Digital**-এর প্ল্যান বা টেন্যান্ট ওভাররাইডে চালু করে বাস্তব ব্যবহার যাচাই করা হবে; পরবর্তীতে অন্য ISP-কে প্ল্যান আপগ্রেড/Add-on হিসেবে ১ ক্লিকে চালু করে দেওয়া যাবে।
