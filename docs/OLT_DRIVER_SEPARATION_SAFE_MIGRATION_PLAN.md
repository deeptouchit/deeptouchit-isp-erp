# OLT Vendor Driver পৃথকীকরণ: নিরাপদ Parallel Migration Plan

## ১. উদ্দেশ্য

বর্তমান production-ready OLT integration অক্ষত রেখে প্রতিটি vendor-এর OLT logic আলাদা driver-এ স্থানান্তর করা। নতুন driver যাচাই ও production behavior-এর সঙ্গে তুলনা সম্পন্ন না হওয়া পর্যন্ত বর্তমান `OltApiService` flow সরানো, বদলানো বা বন্ধ করা যাবে না।

## ২. বর্তমান production নিরাপত্তা নীতি

- বর্তমান `OltApiService`-এর vendor-specific branch production fallback হিসেবে অক্ষত থাকবে।
- নতুন driver parallel implementation হিসেবে তৈরি হবে; প্রথম পর্যায়ে কোনো traffic switch হবে না।
- Database schema, route, existing sync job এবং Auto-Link flow অপ্রয়োজনে পরিবর্তন করা যাবে না।
- নতুন driver ব্যর্থ হলে বর্তমান flow ব্যবহার করার নিরাপদ fallback থাকবে।
- কোনো vendor সম্পূর্ণ যাচাই না হওয়া পর্যন্ত তার পুরোনো branch সরানো যাবে না।
- সব vendor পৃথক ও verified হওয়ার পরেই centralized vendor-specific branch সরানোর সিদ্ধান্ত নেওয়া হবে।

## ৩. Target architecture

```text
Common OLT Orchestrator
        ↓
Verified OltDriverManager
        ↓
Vendor Driver
        ↓
Vendor Transport + Parser
        ↓
Normalized ONU Record
        ↓
Common Persistence + Auto-Link + Area Mapping
```

### Common layer-এর দায়িত্ব

- Explicit `driver_key` resolve করা
- Tenant isolation ও authorization বজায় রাখা
- Sync lock এবং sync-run tracking
- Common error/result format
- Normalized ONU persistence
- Auto-Link ও area mapping
- Rollback এবং fallback control

### Vendor driver-এর দায়িত্ব

- Vendor-specific endpoint ও transport
- Identity, board ও firmware response parsing
- ONU inventory ও state parsing
- Optical signal ও distance parsing
- Learned Router MAC parsing
- Vendor capability declaration
- Vendor-specific read-only connection test

## ৪. Vendor implementation order

একবারে একটি vendor সম্পূর্ণ করতে হবে। পরবর্তী vendor শুরু হবে আগের vendor-এর verification সম্পন্ন হওয়ার পর।

1. HSGQ
2. VSOL
3. CoreLink
4. BDCOM FastCGI
5. Legacy CGI
6. Unimars

এক vendor-এর কাজ চলাকালে অন্য vendor-এর production logic পরিবর্তন করা যাবে না।

## ৫. প্রতিটি vendor-এর জন্য একই migration workflow

### ধাপ A — Baseline capture

- বর্তমান branch, endpoint, request parameter ও response shape inventory করা।
- বর্তমান sync result, ONU count, online/offline count, signal, distance ও learned MAC সংরক্ষণ করা।
- বিদ্যমান test pass করিয়ে baseline commit/result সংরক্ষণ করা।

### ধাপ B — Parallel driver তৈরি

- বিদ্যমান behavior অনুসরণ করে vendor driver-এর transport method তৈরি করা।
- Vendor-specific parser driver-এর মধ্যে রাখা।
- Common `NormalizedOnuRecord` ব্যবহার করা।
- Driver capability explicit রাখা।
- নতুন code প্রথম পর্যায়ে production traffic-এ যুক্ত করা হবে না।

### ধাপ C — Fixture ও test

প্রতিটি vendor-এর জন্য sanitized raw response fixture রাখতে হবে:

- identity বা board response
- firmware/model response
- PON/port status
- ONU inventory
- ONU online/offline state
- optical signal ও distance
- learned Router MAC table
- empty response
- malformed response
- timeout বা authentication failure response

প্রতিটি driver-এর জন্য test থাকতে হবে:

- identity parsing
- endpoint request contract
- ONU normalization
- status parsing
- optical parsing
- learned MAC matching
- duplicate/invalid row filtering
- incomplete inventory handling
- unsupported capability rejection
- failure ও timeout behavior

### ধাপ D — Shadow comparison

একই sanitized input দিয়ে পুরোনো flow এবং নতুন driver flow চালিয়ে তুলনা করতে হবে:

- vendor/model/firmware
- ONU identity
- ONU count
- online/offline status
- RX/TX signal
- distance
- learned Router MAC
- VLAN information
- stale inventory pruning decision
- sync success/error result

Expected difference থাকলে লিখিতভাবে কারণ নথিভুক্ত করতে হবে। অজানা difference থাকলে switch করা যাবে না।

### ধাপ E — Controlled verification

- Unit test pass
- Fixture parser test pass
- Targeted feature test pass
- Full relevant regression pass
- একটি নির্দিষ্ট OLT-এ read-only smoke test
- Sync result ও existing flow-এর তুলনা
- Auto-Link ও area mapping যাচাই
- Failure/timeout/rollback যাচাই

### ধাপ F — Driver activation

সব verification pass হলে driver-কে verified status দেওয়া যাবে। Activation-এর সময়:

- Explicit `driver_key` ব্যবহার করতে হবে।
- Unknown বা unverified driver reject হবে।
- Fallback behavior audit log-এ থাকবে।
- প্রথমে সীমিত OLT-এ চালু করতে হবে।
- Failure হলে পুরোনো production flow-এ rollback করতে হবে।

## ৬. HSGQ migration scope

বর্তমান production HSGQ branch অক্ষত রেখে parallel `HsgqDriver`-এ নিম্নলিখিত অংশ তৈরি করতে হবে:

- HSGQ endpoint transport
- board/system identity parsing
- PON status parsing
- port-scoped ONU state parsing
- ONU inventory parsing
- RX/TX signal ও distance parsing
- `pon_mac_table` learned MAC parsing
- `sw_mac_table` compatibility fallback
- model ও ONU type parsing
- incomplete inventory protection
- stale ONU pruning decision
- HSGQ capability boundary

HSGQ-এর নতুন flow সব test ও comparison pass না করা পর্যন্ত পুরোনো HSGQ branch সরানো যাবে না।

## ৭. Data safety ও fallback

- Incomplete inventory response হলে existing inventory অকারণে delete করা যাবে না।
- Learned MAC না এলে historical fallback behavior বজায় থাকবে।
- Router MAC normalized exact match ছাড়া customer link করা যাবে না।
- Failed driver request-এ OLT status ও sync error স্পষ্টভাবে সংরক্ষণ করতে হবে।
- Sync lock ও duplicate action protection বজায় রাখতে হবে।
- Password, shared secret বা token fixture, log ও test output-এ রাখা যাবে না।

## ৮. পুরোনো centralized branch সরানোর নিয়ম

কোনো একটি vendor-এর test pass হলেই তার পুরোনো branch সরানো হবে না।

পুরোনো vendor-specific branch সরানোর আগে সব vendor-এর জন্য নিচের সব শর্ত পূরণ করতে হবে:

- প্রতিটি vendor-এর পৃথক driver প্রস্তুত
- প্রতিটি driver-এর fixture test pass
- প্রতিটি driver-এর targeted feature test pass
- Full relevant regression pass
- Read-only live smoke test pass
- Sync result comparison সম্পন্ন
- Auto-Link ও area mapping pass
- Rollback path verified
- Production safety evidence নথিভুক্ত

এরপর একবারে একটি reviewed change-এ পুরোনো branch remove করা যাবে। প্রতিটি removal-এর পরে full regression চালাতে হবে।

## ৯. কাজের সীমা

এই migration চলাকালে করা যাবে না:

- UI থেকে executable driver code তৈরি
- Arbitrary endpoint যোগ
- Shell/SSH command চালানো
- Unverified driver activate
- Database reset/drop/truncate
- Production fallback মুছে ফেলা
- Test ছাড়া vendor branch remove

## ১০. Completion criteria

এই migration সম্পূর্ণ বলা যাবে যখন:

- সব vendor আলাদা verified driver-এ চলে
- `OltApiService` কেবল common orchestration করে
- সব vendor-specific transport/parser driver layer-এ থাকে
- Existing production behavior test ও comparison দ্বারা প্রমাণিত থাকে
- Auto-Link, area mapping, sync lock ও tenant isolation অক্ষত থাকে
- পুরোনো centralized branches নিরাপদে সরানো হয়েছে
- Rollback ও deployment evidence সংরক্ষিত আছে

## ১১. বর্তমান অবস্থান

- Production flow: অক্ষত এবং চালু
- Driver foundation: আংশিক প্রস্তুত
- HSGQ parallel extraction: শুরু হয়েছে, সম্পূর্ণ নয়
- অন্যান্য vendor separation: শুরু হয়নি
- পুরোনো branch removal: অনুমোদিত নয়
- Production-wide activation: অনুমোদিত নয়
