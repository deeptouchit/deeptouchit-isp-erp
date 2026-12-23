# OLT Driver Separation Baseline Audit

## Audit scope

এই baseline audit-এর উদ্দেশ্য হলো বর্তমান production-ready OLT integration-এর আচরণ, driver mapping এবং vendor-specific code location নথিভুক্ত করা। Audit চলাকালে কোনো source code, database record, route বা deployment configuration পরিবর্তন করা হয়নি।

## Current production architecture

- `OltApiService` বর্তমানে login, connection test, sync, telemetry, ONU discovery এবং configuration operation পরিচালনা করে।
- `OltDriverManager` explicit `driver_key` এবং legacy vendor/model/port fallback থেকে driver resolve করে।
- `NormalizedOnuRecord` vendor-neutral ONU structure তৈরি করে।
- `OnuLinkService` common customer Auto-Link পরিচালনা করে।
- `SyncSingleOlt` এবং `SyncTenantOnus` বর্তমানে `OltApiService::syncOlt()` ব্যবহার করে।
- বর্তমান production flow running অবস্থায় রাখতে হবে; parallel driver verification শেষ না হওয়া পর্যন্ত এটি সরানো যাবে না।

## Existing driver classes

Path: `app/Services/Network/Olt/`

- `HsgqDriver`
- `VsolDriver`
- `FastCgiDriver`
- `LegacyCgiDriver`
- `OltDriverManager`
- `OltDriverContract`
- `NormalizedOnuRecord`

বর্তমান driver classes-এর contract, normalization ও capability declaration আছে; তবে `syncOnus()` এখনো `OltApiService::syncOlt()`-এ delegate করে। তাই এগুলো বর্তমানে পূর্ণ পৃথক sync implementation নয়।

## Database mapping

`tenant_olts.driver_key` column migration-এর মাধ্যমে যোগ করা হয়েছে:

```text
database/migrations/2026_12_16_000005_add_driver_key_to_tenant_olts.php
```

বর্তমান mapping-এর বৈশিষ্ট্য:

- `driver_key` nullable এবং indexed।
- `OltDriverManager` explicit known key গ্রহণ করে।
- কিছু legacy compatibility-এর জন্য port এবং vendor/model fallback এখনো সক্রিয়।
- Unknown identity-এর ক্ষেত্রে manager `null` ফেরত দিতে পারে।
- HSGQ vendor-এর সঙ্গে incompatible `fastcgi` key ব্যবহারের বিরুদ্ধে guard আছে।

## Vendor-specific branch inventory

### Login এবং token resolution

`OltApiService`-এ নিম্নলিখিত vendor-specific login path আছে:

- Legacy CGI
- UniMars/CoreLink
- VSOL HTTPS
- HSGQ JSON endpoint
- FastCGI

এখানে cache, port এবং fallback probing-এর logic আছে। এই behavior production fallback হিসেবে আপাতত অক্ষত থাকবে।

### Connection test

`testConnection()`-এ driver/vendor অনুযায়ী আলাদা branch আছে:

- Legacy CGI system page
- UniMars/CoreLink system information
- VSOL system information page
- HSGQ board/system endpoint
- FastCGI system information

### ONU synchronization

`syncOlt()`-এর vendor-specific branch বর্তমানে একই service-এ আছে:

- Legacy CGI branch
- UniMars/CoreLink branch
- VSOL HTTPS branch
- HSGQ branch
- FastCGI/C-Data branch

প্রতিটি branch নিজস্ব endpoint, parser, status logic, learned MAC handling এবং inventory persistence চালায়।

### ONU telemetry এবং discovery

`OltApiService`-এর মধ্যে vendor-specific branch এখনো আছে:

- HSGQ optical telemetry ও ONU discovery
- VSOL optical telemetry
- UniMars/CoreLink ONU discovery ও telemetry
- FastCGI/Legacy CGI discovery

### ONU configuration operations

Capability declaration থাকলেও কিছু write operation এখনও centralized service-এ vendor/driver condition দিয়ে নিয়ন্ত্রিত হয়। আলাদা driver migration-এর সময় unsupported capability backend থেকেই reject করতে হবে।

## HSGQ baseline

বর্তমান HSGQ flow-এর known behavior:

- Board system information থেকে vendor/model/firmware/port information নেয়।
- Board PON status থেকে reported online/offline count নেয়।
- Port-scoped `onu_allow_list` থেকে live ONU state সংগ্রহ করে।
- Fallback হিসেবে একাধিক state endpoint চেষ্টা করে।
- `onumgmt?form=base-info` থেকে ONU inventory নেয়।
- `pon_mac_table` learned Router MAC table হিসেবে প্রথমে ব্যবহার করে।
- Empty হলে `sw_mac_table` compatibility fallback ব্যবহার করে।
- HSGQ-specific model ও ONU type parsing করে।
- Incomplete inventory হলে existing inventory অকারণে prune না করার protection আছে।
- Learned MAC না এলে historical Router MAC fallback থাকে।

## Existing test baseline

সর্বশেষ targeted regression run:

```text
Tests: 46 passed
Assertions: 166 passed
```

Covered areas:

- Driver contract
- Driver resolution
- Capability declaration
- HSGQ sync state ও signal
- HSGQ optical telemetry exact identity
- ONU production/security behavior
- Tenant isolation ও queued operation behavior

## Current risks for separation

1. Driver classes এখনো `OltApiService::syncOlt()`-এ delegate করে।
2. Vendor-specific transport ও persistence logic একই service-এ মিশে আছে।
3. Cache/port/vendor fallback এবং explicit `driver_key` একসঙ্গে কাজ করছে।
4. HSGQ, VSOL, UniMars/CoreLink এবং FastCGI branch একই sync method-এর ভিতরে রয়েছে।
5. Driver separation-এর আগে raw response fixture ও shadow comparison প্রয়োজন।
6. পুরোনো branch সরালে sync, telemetry, Auto-Link বা stale inventory behavior বদলে যেতে পারে।

## Baseline decision

- বর্তমান production flow: **অক্ষত রাখতে হবে**
- Driver foundation: **আংশিক প্রস্তুত**
- Vendor separation: **অসম্পূর্ণ**
- Parallel driver verification: **প্রয়োজনীয়**
- Old centralized branch removal: **সব vendor verified না হওয়া পর্যন্ত নিষিদ্ধ**
- পরবর্তী vendor: **HSGQ**

## Baseline exit criteria

Baseline capture সম্পন্ন ধরা হবে যখন:

- বর্তমান branch inventory নথিভুক্ত হয়েছে।
- driver mapping ও fallback behavior নথিভুক্ত হয়েছে।
- existing targeted regression pass হয়েছে।
- production code অপরিবর্তিত আছে।
- HSGQ parallel implementation-এর জন্য known behavior তালিকাভুক্ত হয়েছে।
