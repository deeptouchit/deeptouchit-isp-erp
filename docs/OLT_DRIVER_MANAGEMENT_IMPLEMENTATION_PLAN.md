# OLT ড্রাইভার ব্যবস্থাপনা ও মাল্টি-ভেন্ডর আর্কিটেকচার বাস্তবায়ন পরিকল্পনা

## ১. লক্ষ্য

Owner Panel থেকে যাচাইকৃত OLT vendor, নিবন্ধিত driver, model/firmware compatibility, read-only connection test, driver assignment, enable/disable এবং OLT-ভিত্তিক sync policy পরিচালনা করা। Network integration হবে **Driver-per-Vendor + Common Orchestrator** আর্কিটেকচারে।

```text
OLT API Orchestrator
        ↓
Verified Driver Manager
        ↓
Vendor-specific Driver
        ↓
Transport + Parser
        ↓
Normalized ONU Record
        ↓
Auto-Link + Area Mapping
```

## ২. পরিধি ও নীতিমালা

- প্রতিটি OLT record-এ স্পষ্ট `driver_key` থাকবে।
- Vendor, model ও firmware identity যাচাই না হলে sync বন্ধ থাকবে।
- Runtime-এ অনুমানভিত্তিক বা arbitrary auto-detection থাকবে না।
- প্রতিটি vendor-এর transport, endpoint ও parser আলাদা থাকবে।
- সব driver একই normalized ONU structure ফেরত দেবে।
- Auto-Link এবং area mapping common service-এর মাধ্যমে পরিচালিত হবে।
- Backend থেকেই unsupported capability প্রত্যাখ্যান করা হবে।
- Migration চলাকালে legacy path fallback হিসেবে থাকবে।
- নতুন driver feature flag ও controlled activation-এর মাধ্যমে চালু হবে।
- Destructive capability ডিফল্টভাবে নিষ্ক্রিয় থাকবে।
- UI থেকে executable PHP driver code বা arbitrary endpoint তৈরি করা যাবে না।

## ৩. বাস্তবায়নের ধাপ

### Phase 0 — Baseline ও inventory

- বর্তমান OLT, vendor, model, firmware, port এবং driver mapping audit করা।
- `OltApiService`-এর vendor-specific branch inventory করা।
- Legacy path ও production behavior-এর baseline সংরক্ষণ করা।
- প্রতিটি OLT-এর বর্তমান capability ও risk report তৈরি করা।

**Exit criteria:** Baseline report review সম্পন্ন হবে এবং production behavior অপরিবর্তিত থাকবে।

### Phase 1 — Domain model ও registry

Vendor registry, driver registry এবং compatibility mapping-এর database structure তৈরি করতে হবে। সম্ভাব্য field:

- vendor name/key
- driver key/version
- exact model
- firmware range
- transport type
- supported capabilities
- verification status
- active/disabled status
- evidence বা documentation reference

**Exit criteria:** নিবন্ধিত ও যাচাইকৃত নয়—এমন driver assign করা যাবে না।

### Phase 2 — Common contract ও orchestrator

সব driver-এর জন্য common contract নির্ধারণ করতে হবে:

- `probeIdentity()`
- `testReadOnlyConnection()`
- `fetchOnuList()`
- `fetchOnuStatus()`
- `fetchOpticalSignal()`
- `fetchLearnedMacs()`
- `normalizeOnu()`
- `capabilities()`

Orchestrator কেবল যাচাইকৃত driver resolve করবে, operation dispatch করবে, normalized data persist করবে এবং common Auto-Link চালাবে।

**Exit criteria:** Vendor-specific endpoint orchestrator-এর বাইরে সীমাবদ্ধ থাকবে।

### Phase 3 — Vendor driver পৃথকীকরণ

নিম্নলিখিত ক্রমে driver পৃথক করতে হবে:

1. HSGQ
2. VSOL
3. CoreLink/BDCOM FastCGI
4. Legacy CGI
5. Unimars

প্রতিটি driver-এর আলাদা transport, endpoint allowlist, parser, capability matrix এবং sanitized fixture থাকবে।

**Exit criteria:** প্রতিটি driver independently resolve ও test করা যাবে।

### Phase 4 — Normalized data ও common linking

সব driver-এর output একই structure-এ normalize করতে হবে:

- vendor, model ও firmware
- PON/ONU identity
- ONU MAC
- learned Router MAC
- status
- RX/TX signal
- distance
- source ও confidence

Auto-Link সক্রিয় session MAC, OLT learned MAC এবং ONU identity-এর প্রমাণের ভিত্তিতে হবে। Area customer-এর canonical coverage zone থেকে নির্ধারিত হবে; legacy `zone_id` compatibility বজায় থাকবে।

**Exit criteria:** Customer link বা area assignment অনুমানভিত্তিক হবে না।

### Phase 5 — Owner Panel UI

Owner Panel-এ পৃথক **OLT Driver Management** module তৈরি করতে হবে। UI-তে থাকবে:

- OLT vendor create/edit
- নিবন্ধিত driver create/edit
- model/firmware mapping
- compatibility rule
- driver assignment
- read-only connection test
- driver enable/disable
- OLT-specific sync policy
- capability status
- last sync, latency ও error history
- rollback ও audit history

UI থেকে executable code, arbitrary endpoint, shell command বা destructive action configuration করা যাবে না।

**Exit criteria:** কেবল allowlisted ও যাচাইকৃত driver assign/activate করা যাবে।

### Phase 6 — Security ও authorization

- Owner role capability এবং tenant isolation নিশ্চিত করা।
- Driver registry পরিবর্তনে audit log রাখা।
- SSRF ও private-network access policy প্রয়োগ করা।
- Endpoint allowlist, timeout এবং output limit নির্ধারণ করা।
- TLS verification policy বজায় রাখা।
- Credential encrypted storage-এ রাখা।
- Concurrent sync ও duplicate action lock করা।
- Unsupported capability backend থেকেই reject করা।
- Destructive action-এর জন্য পৃথক authorization ও confirmation রাখা।

### Phase 7 — Test ও evidence

প্রতিটি driver-এর জন্য unit, fixture parser, identity verification, ONU normalization, Router MAC matching, Auto-Link, area resolution, capability enforcement, read-only live smoke এবং failure/timeout/rollback test থাকতে হবে।

Full regression-এ pre-existing বা unrelated failure আলাদা baseline হিসেবে classify করতে হবে।

### Phase 8 — Controlled production rollout

1. Offline fixture pass
2. Staging pass
3. একটি OLT-এ read-only activation
4. Live sync ও Auto-Link verification
5. Selected OLT rollout
6. Production-wide activation

প্রতিটি deployment-এর পর deployed commit, cache, queue, route, sync status এবং HTTP smoke check যাচাই করতে হবে।

## ৪. Production safety gate

নিচের সব gate pass না হলে নতুন driver production-এ activate করা যাবে না:

- Exact identity verified
- Vendor documentation/evidence সংরক্ষিত
- Driver compatibility pass
- Read-only connection pass
- ONU list, status ও signal pass
- Learned Router MAC pass
- Auto-Link ও area mapping pass
- Capability security test pass
- Rollback path pass
- Production smoke test pass

## ৫. UI-এর অনুমোদিত ও নিষিদ্ধ কাজ

### UI থেকে করা যাবে

- Vendor/driver registry record manage
- Model/firmware compatibility manage
- Verified driver assign
- Read-only test চালানো
- Sync policy manage
- Enable/disable ও rollback
- Health এবং audit history দেখা

### UI থেকে করা যাবে না

- Arbitrary PHP driver code লেখা
- Arbitrary endpoint যোগ করা
- Shell বা SSH command চালানো
- Certificate বা device configuration পরিবর্তন করা
- Unverified driver activate করা
- Destructive capability enable করা

## ৬. প্রাথমিক অগ্রাধিকার

প্রথমে HSGQ driver সম্পূর্ণ পৃথক ও production-ready করতে হবে, কারণ এর live ONU এবং learned Router MAC evidence ইতিমধ্যে রয়েছে। এরপর একই common contract অনুসরণ করে VSOL, CoreLink/BDCOM, Legacy CGI এবং Unimars পৃথক করতে হবে।

## ৭. চূড়ান্ত deliverable

- Verified driver registry ও compatibility schema
- Common driver contract ও orchestrator
- পৃথক vendor driver
- Normalized ONU persistence layer
- Owner Panel OLT Driver Management UI
- Capability ও security policy
- Fixture এবং live smoke test report
- Migration ও rollback guide
- Production deployment checklist

## ৮. চূড়ান্ত সিদ্ধান্তের নিয়ম

কোনো নতুন driver production-এ activate করা যাবে না, যতক্ষণ না তার exact identity, firmware compatibility, read-only behavior, capability boundary এবং rollback evidence নথিভুক্ত ও পরীক্ষিত হয়।
