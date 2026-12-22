# OLT Driver Management ও Multi-Vendor Architecture Implementation Plan

## ১. লক্ষ্য

Owner panel থেকে verified OLT vendor, registered driver, model/firmware compatibility, read-only connection test, driver assignment, enable/disable এবং OLT-specific sync policy পরিচালনা করা। Network integration হবে **Driver-per-Vendor + Common Orchestrator** architecture-এ।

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

## ২. Scope ও নীতি

- প্রতিটি OLT-এর database-এ explicit `driver_key` থাকবে।
- vendor/model/firmware identity verified না হলে sync বন্ধ থাকবে।
- runtime arbitrary auto-detection থাকবে না।
- প্রতিটি vendor-এর endpoint, transport ও parser আলাদা থাকবে।
- সব driver একই normalized ONU structure return করবে।
- Auto-Link, area mapping ও customer association common service-এ থাকবে।
- unsupported capability backend থেকেই reject হবে।
- legacy path migration চলাকালে fallback হিসেবে থাকবে।
- নতুন driver feature flag ও controlled activation-এর মাধ্যমে চালু হবে।
- destructive capability default-এ disabled থাকবে।
- UI থেকে executable PHP driver code বা arbitrary endpoint তৈরি করা যাবে না।

## ৩. বাস্তবায়নের ধাপ

### Phase 0 — Baseline ও inventory

- বর্তমান OLT, vendor, model, firmware, port ও driver mapping audit।
- `OltApiService`-এর vendor-specific branch inventory।
- legacy path ও existing production behavior baseline।
- প্রতিটি OLT-এর বর্তমান capability ও risk report।

**Exit criteria:** baseline report reviewed; production behavior unchanged।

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
- evidence/documentation reference

**Exit criteria:** unregistered বা unverified driver assign করা যাবে না।

### Phase 2 — Common contract ও orchestrator

সব driver-এর জন্য common contract নির্ধারণ:

- `probeIdentity()`
- `testReadOnlyConnection()`
- `fetchOnuList()`
- `fetchOnuStatus()`
- `fetchOpticalSignal()`
- `fetchLearnedMacs()`
- `normalizeOnu()`
- `capabilities()`

Orchestrator শুধু verified driver resolve, operation dispatch, normalized persistence ও common Auto-Link চালাবে।

**Exit criteria:** vendor-specific endpoint orchestrator-এর বাইরে সীমাবদ্ধ।

### Phase 3 — Vendor driver separation

ক্রম:

1. HSGQ
2. VSOL
3. CoreLink/BDCOM FastCGI
4. Legacy CGI
5. Unimars

প্রতিটি driver-এর আলাদা transport, endpoint allowlist, parser, capability matrix ও sanitized fixture থাকবে।

**Exit criteria:** প্রতিটি driver independently resolve ও test করা যায়।

### Phase 4 — Normalized data ও common linking

সব driver-এর output এক structure-এ normalize করতে হবে:

- vendor/model/firmware
- PON/ONU identity
- ONU MAC
- learned Router MAC
- status
- RX/TX signal
- distance
- source/confidence

Auto-Link হবে active session MAC + OLT learned MAC + ONU identity-এর evidence ভিত্তিতে। Area হবে customer-এর canonical coverage zone থেকে; legacy `zone_id` compatibility বজায় থাকবে।

**Exit criteria:** customer link বা area assignment অনুমানভিত্তিক হবে না।

### Phase 5 — Owner panel UI

Owner panel-এ পৃথক **OLT Driver Management** module তৈরি করতে হবে।

UI sections:

- OLT vendor create/edit
- registered driver create/edit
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

**Exit criteria:** শুধু allowlisted, verified driver UI থেকে assign/activate করা যায়।

### Phase 6 — Security ও authorization

- Owner role capability ও tenant isolation।
- Driver registry পরিবর্তনে audit log।
- SSRF/private-network policy।
- endpoint allowlist ও timeout।
- TLS verification policy।
- credential encrypted storage।
- concurrent sync ও duplicate action lock।
- unsupported capability backend rejection।
- destructive action-এর আলাদা authorization ও confirmation।

### Phase 7 — Test ও evidence

প্রতিটি driver-এর জন্য:

- unit test
- fixture parser test
- identity verification test
- ONU normalization test
- Router MAC matching test
- Auto-Link test
- area resolution test
- capability enforcement test
- read-only live smoke test
- failure/timeout/rollback test

Full regression-এ unrelated/pre-existing failure আলাদা baseline হিসেবে classify করতে হবে।

### Phase 8 — Controlled production rollout

- offline fixture pass
- staging pass
- একটি OLT-এ read-only activation
- live sync ও Auto-Link verification
- selected OLT rollout
- production-wide activation

প্রতিটি deployment-এর পরে deployed commit, cache, queue, route, sync status ও HTTP smoke check যাচাই করতে হবে।

## ৪. Production safety gates

নিচের সবগুলো pass না হলে driver activate করা যাবে না:

- exact identity verified
- vendor documentation/evidence সংরক্ষিত
- driver compatibility pass
- read-only connection pass
- ONU list/status/signal pass
- learned Router MAC pass
- Auto-Link ও area mapping pass
- capability security test pass
- rollback path pass
- production smoke test pass

## ৫. দায়িত্বের সীমা

### UI থেকে করা যাবে

- vendor/driver registry record manage
- model/firmware compatibility manage
- verified driver assign
- read-only test চালানো
- sync policy manage
- enable/disable ও rollback
- health/audit দেখা

### UI থেকে করা যাবে না

- arbitrary PHP driver code লেখা
- arbitrary endpoint যোগ করা
- shell/SSH command চালানো
- certificate বা device configuration পরিবর্তন
- unverified driver activate
- destructive capability enable করা

## ৬. Initial priority

প্রথমে HSGQ driver সম্পূর্ণ আলাদা ও production-ready করতে হবে, কারণ এর live ONU ও learned Router MAC evidence ইতিমধ্যে আছে। এরপর VSOL, CoreLink/BDCOM, Legacy CGI ও Unimars একই contract অনুসরণ করে পৃথক করতে হবে।

## ৭. Final deliverables

- verified driver registry ও compatibility schema
- common driver contract ও orchestrator
- পৃথক vendor drivers
- normalized ONU persistence layer
- Owner panel OLT Driver Management UI
- capability/security policy
- fixture ও live smoke test report
- migration/rollback guide
- production deployment checklist

## ৮. Final decision rule

কোনো নতুন driver production-এ activate করা যাবে না যতক্ষণ না তার exact identity, firmware compatibility, read-only behavior, capability boundary এবং rollback evidence documented ও tested হয়।
