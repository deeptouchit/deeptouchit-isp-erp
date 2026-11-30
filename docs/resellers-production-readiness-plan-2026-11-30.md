# Reseller Management Production Readiness Plan

তারিখ: ৩০ নভেম্বর ২০২৬  
পরিধি: `/admin/resellers` এবং সংশ্লিষ্ট directory, portal account, wallet, recharge, invoice, subscription, bandwidth ও reseller accounting flow

## 1. লক্ষ্য

Reseller management-কে এমন production-grade অবস্থায় নেওয়া যেখানে:

- view-only user কোনো mutation করতে পারবে না;
- reseller portal account নিরাপদ invitation flow দিয়ে তৈরি হবে;
- প্রতিটি wallet balance পরিবর্তন immutable ledger থেকে পুনর্গঠন করা যাবে;
- concurrent request-এ lost update, duplicate transaction বা unauthorized overdraft হবে না;
- reseller delete financial history নষ্ট করবে না;
- import normal onboarding-এর একই quota, validation ও audit contract মানবে;
- tenant isolation database query, validation, route এবং automated test—সব স্তরে কার্যকর থাকবে;
- reseller accounting, recharge এবং bandwidth regression suite সম্পূর্ণ pass করবে।

## 2. Non-negotiable production invariants

1. Financial mutation সবসময় database transaction-এর মধ্যে হবে।
2. Wallet mutation-এর আগে reseller row `lockForUpdate()` দিয়ে lock করতে হবে।
3. Balance update এবং wallet transaction একই transaction-এ commit হবে।
4. Ledger entry ছাড়া `wallet_balance` পরিবর্তন করা যাবে না।
5. একই request/reference পুনরায় এলে দ্বিতীয়বার balance পরিবর্তন হবে না।
6. Reseller code ও prefix tenant-এর মধ্যে database-level unique হবে।
7. Financial history hard-delete বা cascade-delete করা যাবে না।
8. Portal password hardcoded, predictable বা response/log-এ প্রকাশ করা যাবে না।
9. Existing ISP staff/admin account স্বয়ংক্রিয়ভাবে reseller account-এ রূপান্তর করা যাবে না।
10. User-facing error generic হবে; exception detail শুধু structured log-এ থাকবে।
11. Permission route অনুযায়ী least-privilege হবে; broad OR permission group mutation authorize করবে না।
12. প্রতিটি phase targeted tests pass না করা পর্যন্ত পরবর্তী phase release করা যাবে না।

## 3. Baseline audit

বর্তমান প্রধান ঝুঁকি:

- reseller route group-এ `resellers.view`, `resellers.create`, `resellers.edit`, `resellers.wallet` ANY-match হিসেবে ব্যবহৃত হওয়ায় view-only permission mutation route-এ পৌঁছাতে পারে;
- portal account creation/reset-এ fallback password `12345678` ব্যবহৃত হয়;
- একই email-এর existing tenant user-এর password, role, status ও reseller association overwrite হতে পারে;
- directory quick wallet adjustment ledger, row lock, audit ও idempotency ছাড়া balance বদলায়;
- wallet controller transaction ব্যবহার করলেও locked reread ছাড়া balance calculate করে;
- transaction ID count-based হওয়ায় concurrent collision হতে পারে;
- reseller delete related wallet/recharge/invoice/bandwidth history cascade-delete করতে পারে;
- initial/imported wallet balance-এর opening ledger entry তৈরি হয় না;
- import plan quota bypass করতে পারে এবং row-level validation অসম্পূর্ণ;
- application-level uniqueness race condition ঠেকায় না;
- raw exception message user response-এ প্রকাশ পায়;
- status, portal reset, credit limit, import ও destructive action-এর audit coverage অসম্পূর্ণ;
- listing KPI সব reseller memory-তে load করে;
- directory table ১২টি column হওয়ায় project table standard মানে না;
- relevant regression baseline: ৮টি test-এর মধ্যে ৪টি pass এবং ৪টি fail।

Baseline failing behavior:

1. Reseller accounts net profit expected `35.0`, actual `60.0`।
2. Provisioned reseller bandwidth display contract ব্যর্থ।
3. Assigned queue live measurement contract ব্যর্থ।
4. Package-mode PPPoE session aggregation contract ব্যর্থ।

## 4. Target permission matrix

| Capability | Permission | Read | Create | Update | Financial | Destructive |
|---|---|---:|---:|---:|---:|---:|
| Directory/list/details | `resellers.view` | Yes | No | No | No | No |
| Reseller onboarding/import | `resellers.create` | Yes | Yes | No | Opening balance only through service | No |
| Profile/status management | `resellers.edit` | Yes | No | Yes | No | Archive only |
| Portal account provisioning | `resellers.portal` | Yes | No | Portal only | No | Session revoke |
| Wallet/credit/recharge | `resellers.wallet` | Yes | No | Credit limit | Yes | Reversal only |
| Invoice/subscription | `resellers.billing` | Yes | No | Billing only | Payment/settlement | Controlled void |
| Bandwidth provisioning | `resellers.bandwidth` | Yes | No | Allocation/sync | No | Controlled detach |
| Archive/delete approval | `resellers.delete` | Yes | No | No | No | Archive/purge approval |

Implementation rules:

- route group-এ শুধু authenticated tenant context থাকবে;
- প্রতিটি route-এ নির্দিষ্ট permission middleware থাকবে;
- controller/service layer-এ policy/capability recheck থাকবে;
- ISP admin bypass থাকলেও audit event বাধ্যতামূলক থাকবে;
- read permission দিয়ে POST/PUT/DELETE request সফল হবে না।

## 5. Phase 0 — Safety net ও contract tests

অবস্থা: পরিকল্পিত

কাজ:

1. বর্তমান routes, controllers, wallet/recharge/invoice services ও foreign-key delete behavior map করা।
2. নতুন `ResellerDirectoryProductionTest` ও `ResellerWalletProductionTest` তৈরি করা।
3. বর্তমান চারটি failing reseller test known baseline হিসেবে নথিভুক্ত করা।
4. destructive test শুধু isolated test database-এ চালানো।
5. migration-এর আগে live schema/index inventory read-onlyভাবে যাচাই করা।

Acceptance criteria:

- view-only mutation denial test থাকবে;
- cross-tenant reseller/wallet/portal access 404/403 test থাকবে;
- concurrent wallet mutation test repeatable হবে;
- delete/archive dependency test থাকবে;
- existing user takeover regression test থাকবে।

## 6. Phase 1 — Authorization hardening

অবস্থা: পরিকল্পিত

কাজ:

1. broad reseller route permission group সরিয়ে route-specific permissions প্রয়োগ করা।
2. import/store-এ `resellers.create`, profile/status-এ `resellers.edit`, wallet/recharge-এ `resellers.wallet` বাধ্যতামূলক করা।
3. portal provisioning-এর জন্য `resellers.portal` এবং destructive action-এর জন্য `resellers.delete` যোগ করা।
4. subscription/invoice/bandwidth route-এ পৃথক billing/bandwidth permission যোগ করা।
5. reseller ownership ও tenant scope policy/service-এর মাধ্যমে পুনরায় যাচাই করা।
6. mutation endpoints-এ rate limit ও duplicate-submit guard যোগ করা।

Acceptance criteria:

- `resellers.view` user সব mutation route-এ 403 পাবে;
- wallet permission ছাড়া balance/credit/recharge mutation হবে না;
- অন্য tenant-এর ID ব্যবহার করলে record existence প্রকাশ না করে 404 হবে;
- permission matrix automated tests-এ pass করবে।

## 7. Phase 2 — Secure portal account lifecycle

অবস্থা: পরিকল্পিত

কাজ:

1. `12345678` fallback সম্পূর্ণ সরানো।
2. portal user তৈরিতে cryptographically secure one-time invitation token ব্যবহার করা।
3. invitation expiry, single use এবং password-setup flow যোগ করা।
4. একই email-এর existing user থাকলে:
   - একই reseller-এর valid portal user হলে explicit reset flow;
   - ISP staff/admin বা অন্য reseller user হলে HTTP 409 conflict;
   - কোনো account-এর role/password/status silent overwrite নয়।
5. password reset-এর পর existing sessions ও remember tokens revoke করা।
6. reseller suspended/archived হলে সংশ্লিষ্ট portal users disable এবং sessions revoke করা।
7. invitation/reset event audit করা; token/password কখনো log না করা।
8. email delivery ব্যর্থ হলে account state ও retry status স্পষ্ট রাখা।

Acceptance criteria:

- predictable password থাকবে না;
- existing ISP user takeover অসম্ভব হবে;
- expired/replayed invitation কাজ করবে না;
- suspended reseller portal login করতে পারবে না;
- password/session lifecycle tests pass করবে।

## 8. Phase 3 — Canonical reseller wallet service

অবস্থা: পরিকল্পিত

নতুন shared service contract:

```text
ResellerWalletService
├── credit(reseller, amount, context)
├── debit(reseller, amount, context)
├── setBalance(reseller, amount, context)
├── updateCreditLimit(reseller, amount, context)
├── reverse(transaction, context)
└── openingBalance(reseller, amount, context)
```

প্রতিটি mutation flow:

1. `DB::transaction()` শুরু;
2. tenant-scoped reseller `lockForUpdate()` দিয়ে পুনরায় load;
3. status, balance, credit ও business rule validate;
4. idempotency/reference uniqueness যাচাই;
5. immutable wallet transaction তৈরি;
6. balance update;
7. financial/activity audit তৈরি;
8. commit-এর পরে notification dispatch।

অতিরিক্ত কাজ:

- directory `adjustWallet()` shared service-এ migrate বা endpoint remove করা;
- wallet, recharge approval, invoice payment ও customer bulk billing একই service ব্যবহার করবে;
- float arithmetic-এর বদলে decimal/minor-unit safe calculation ব্যবহার করা;
- negative balance কেবল configured credit limit-এর মধ্যে অনুমোদিত করা;
- `SET` operation-কে adjustment delta ledger হিসেবে সংরক্ষণ করা;
- direct transaction delete নিষিদ্ধ করে reversal flow যোগ করা।

Acceptance criteria:

- concurrent credit/debit-এ lost update হবে না;
- ledger sum থেকে current balance পুনর্গঠন করা যাবে;
- failed transaction-এ balance ও ledger দুটোই rollback হবে;
- duplicate request দ্বিতীয় transaction তৈরি করবে না;
- balance credit limit অতিক্রম করবে না;
- opening balance-এর ledger entry থাকবে।

## 9. Phase 4 — Database constraints ও migration safety

অবস্থা: পরিকল্পিত

প্রস্তাবিত constraints/indexes:

```text
tenant_resellers:
  UNIQUE (tenant_id, code)
  UNIQUE (tenant_id, prefix) যেখানে prefix null নয়
  INDEX  (tenant_id, status)
  INDEX  (tenant_id, billing_type)

tenant_reseller_wallet_transactions:
  UNIQUE (tenant_id, trx_id)
  UNIQUE (tenant_id, idempotency_key) যেখানে key null নয়
  INDEX  (tenant_id, reseller_id, created_at)
  INDEX  (tenant_id, type, created_at)
  INDEX  (reference_type, reference_id)

tenant_reseller_recharges:
  UNIQUE (tenant_id, recharge_no)
  UNIQUE gateway/reference constraint যেখানে প্রযোজ্য
  INDEX  (tenant_id, reseller_id, status, created_at)
```

Migration strategy:

1. duplicate code/prefix/reference preflight report তৈরি;
2. production data স্বয়ংক্রিয়ভাবে destructive rewrite না করা;
3. conflict remediation mapping approval নেওয়া;
4. nullable prefix-এর database-specific unique behavior যাচাই;
5. constraint যোগের আগে backup ও rollback SQL/runbook প্রস্তুত করা;
6. financial tables-এর cascade delete বদলে restrict/archive-compatible relation করা;
7. migration dry run staging copy-তে চালানো।

Acceptance criteria:

- concurrent create duplicate code/prefix তৈরি করতে পারবে না;
- transaction/reference collision database reject করবে;
- migration existing valid data নষ্ট করবে না;
- rollback financial history delete করবে না।

## 10. Phase 5 — Safe archive ও dependency lifecycle

অবস্থা: পরিকল্পিত

কাজ:

1. normal UI থেকে reseller hard-delete সরিয়ে archive/deactivate flow করা।
2. archive-এর আগে active dependencies দেখানো:
   - customers;
   - staff/portal users;
   - non-zero wallet/credit exposure;
   - unpaid invoices;
   - pending recharge;
   - bandwidth allocation;
   - coverage zones;
   - handover/expense/accounting history।
3. customer/staff transfer workflow ছাড়া archive finalization বন্ধ রাখা।
4. financial history এবং receipts read-onlyভাবে সংরক্ষণ করা।
5. purge কেবল আলাদা privileged maintenance flow, retention policy ও backup confirmation-এর পরে।
6. archive reason, actor, IP, before/after state audit করা।

Acceptance criteria:

- active dependency থাকা reseller hard-delete হবে না;
- archive financial/history record অক্ষত রাখবে;
- archived reseller নতুন customer, payment বা login করতে পারবে না;
- restore flow একই identity/history পুনরুদ্ধার করবে।

## 11. Phase 6 — Import hardening

অবস্থা: পরিকল্পিত

কাজ:

1. import normal create-এর একই validation/service ব্যবহার করবে।
2. tenant plan quota total accepted rowsসহ transaction-এর মধ্যে enforce করা।
3. MIME/extension allowlist, UTF-8 validation, maximum rows/columns ও file size সীমা যোগ করা।
4. code, prefix, email, mobile, status, billing type ও financial fields strict row validation করা।
5. negative/overflow/invalid decimal reject করা।
6. `?:`-ভিত্তিক update বাদ দিয়ে zero value সঠিকভাবে update করা।
7. dry-run preview, error CSV এবং accepted/rejected counts দেখানো।
8. all-or-nothing এবং validated partial import policy স্পষ্ট করা।
9. opening wallet balance shared wallet service দিয়ে ledger করা।
10. import batch ID, source filename hash, actor ও result audit করা।

Acceptance criteria:

- import plan quota bypass করতে পারবে না;
- malformed/oversized file নিরাপদে reject হবে;
- duplicate code/prefix deterministic error দেবে;
- zero financial value সঠিকভাবে সংরক্ষিত হবে;
- import-created balance ledger-এ থাকবে।

## 12. Phase 7 — Error handling, audit ও observability

অবস্থা: পরিকল্পিত

কাজ:

1. user response থেকে raw exception সরানো।
2. structured logs-এ request ID, tenant, reseller, action, actor ও exception class রাখা।
3. password, token, notes, credentials ও sensitive payload redact করা।
4. financial audit-এ before/after balance, amount, reference ও reason রাখা।
5. portal, status, archive, import, credit limit, recharge approval/rejection, invoice settlement ও bandwidth mutation audit করা।
6. wallet/ledger mismatch reconciliation command ও alert যোগ করা।
7. failed notification/webhook/network sync retry visibility যোগ করা।
8. dashboard metrics:
   - failed wallet mutations;
   - duplicate/replayed requests;
   - pending recharge age;
   - ledger mismatch;
   - portal invitation failure;
   - bandwidth polling degradation।

Acceptance criteria:

- user generic error পাবে;
- support log দিয়ে incident trace করা যাবে;
- secret log হবে না;
- balance mismatch detect ও alert হবে;
- প্রতিটি privileged mutation actor পর্যন্ত trace করা যাবে।

## 13. Phase 8 — Query performance ও UI cleanup

অবস্থা: পরিকল্পিত

Backend:

1. KPI-এর জন্য collection load না করে database `COUNT`/`SUM` aggregate ব্যবহার করা।
2. `per_page` whitelist `[10, 20, 50, 100]` করা।
3. search trim/max length ও filter whitelist validation করা।
4. বড় reseller dropdown async searchable endpoint বা scoped select ব্যবহার করা।
5. query plan ও indexes staging-size dataset-এ যাচাই করা।

UI:

1. shared filter toolbar contract অনুসরণ করা।
2. table ৫–৭টি core column-এ সীমিত করা:

```text
# | Reseller | Billing Model | Wallet | Status | Action
```

3. prefix, contact, commission, monthly fee ও portal state details drawer-এ নেওয়া।
4. বর্তমান global viewport-aware 3-dot action drawer pattern বজায় রাখা।
5. loading, empty, validation, conflict, archived ও permission-denied state যোগ করা।
6. mobile/tablet overflow শুধু table wrapper-এর মধ্যে রাখা।
7. financial values `@currency()` দিয়ে render করা।
8. destructive action SweetAlert confirmation ও reason inputসহ দেখানো।

Acceptance criteria:

- 100 record page bounded query time-এ render হবে;
- mobile-এ action ও primary reseller state ব্যবহারযোগ্য থাকবে;
- unauthorized action render ও execute—দুটিই হবে না;
- project table/filter/action standards পূরণ হবে।

## 14. Phase 9 — Accounting ও bandwidth regression repair

অবস্থা: পরিকল্পিত

কাজ:

1. reseller net profit formula-এর expected/actual mismatch root-cause নির্ধারণ করা।
2. wholesale payment, direct income, expense ও handover classification canonical করা।
3. provisioned bandwidth listing শুধু assigned allocation দেখাচ্ছে কি না যাচাই করা।
4. live measurement নির্দিষ্ট assigned queue/interface থেকে আসা নিশ্চিত করা।
5. unavailable telemetry-তে fake sample/zero success দেখানো বন্ধ রাখা।
6. package-mode PPPoE sessions সব assigned router থেকে tenant/reseller scope-এ aggregate করা।
7. telemetry source, freshness ও degraded state UI/API-তে প্রকাশ করা।

Acceptance criteria:

- বর্তমান চারটি failing reseller test pass করবে;
- accounting totals ledger source-এর সঙ্গে মিলবে;
- অন্য reseller-এর bandwidth/session data leak হবে না;
- missing telemetry fabricated হবে না।

## 15. Required automated test matrix

### Authorization ও isolation

- view-only user create/update/delete/wallet/portal action করতে পারবে না;
- Tenant A Tenant B reseller দেখতে বা mutate করতে পারবে না;
- wallet, recharge, invoice, bandwidth route পৃথক permission মানবে।

### Portal security

- default password নেই;
- existing ISP admin/staff account overwrite হয় না;
- invitation expiry/replay reject হয়;
- reset existing sessions revoke করে;
- suspended/archived reseller login reject হয়।

### Wallet ও accounting

- concurrent credit/debit lost update তৈরি করে না;
- duplicate idempotency key একবারই apply হয়;
- failed ledger insert balance rollback করে;
- opening balance ledger তৈরি হয়;
- credit limit অতিক্রম debit reject হয়;
- reversal original transaction reference করে;
- ledger-derived balance stored balance-এর সমান।

### Lifecycle ও import

- dependencies থাকা reseller hard-delete হয় না;
- archive history অক্ষত রাখে;
- import quota enforce করে;
- malformed/oversized CSV reject হয়;
- zero values update হয়;
- duplicate code/prefix database constraint reject করে।

### Existing regression

- recharge approval একবারই credit করে;
- gateway callback replay duplicate settlement করে না;
- invoice wallet settlement একবারই debit করে;
- reseller accounting totals সঠিক;
- bandwidth allocation/telemetry/session tests pass করে।

## 16. Deployment ও rollback plan

### Pre-deployment

1. live schema/index এবং duplicate preflight read-only audit;
2. affected tables-এর encrypted/root-only backup;
3. staging copy-তে migration dry run;
4. queue worker/scheduler health check;
5. focused test suite, Blade cache, route list, `git diff --check` ও Vite build pass;
6. migration lock/estimated duration যাচাই।

### Deployment order

1. backward-compatible columns/indexes;
2. new permissions ও role seeding;
3. shared wallet/portal/archive services;
4. controller/routes switch;
5. UI cleanup;
6. old unsafe endpoint removal;
7. reconciliation report run;
8. webhook deployment verification।

### Post-deployment smoke checks

- deployed commit ও migration status;
- authenticated reseller list/details read;
- view-only mutation denial;
- non-financial test reseller create/archive;
- controlled test wallet credit/debit/reversal;
- ledger/balance reconciliation;
- portal invitation lifecycle;
- recharge/invoice idempotency;
- bandwidth telemetry degraded/live state;
- application, queue ও audit logs।

### Rollback

- financial records delete বা reverse migration দিয়ে হারানো যাবে না;
- feature flags দিয়ে unsafe mutation বন্ধ করা যাবে;
- code rollback-এর আগে schema backward compatibility নিশ্চিত করতে হবে;
- committed wallet mutation rollback না করে compensating reversal করতে হবে;
- portal invitation/session revocation state সংরক্ষণ করতে হবে।

## 17. Definition of done

Module production-ready বলা যাবে যখন:

1. route permission matrix সম্পূর্ণ automated test-এ pass করবে;
2. কোনো predictable portal credential থাকবে না;
3. existing user account silent overwrite অসম্ভব হবে;
4. সব wallet mutation shared locked service ব্যবহার করবে;
5. balance/ledger reconciliation zero mismatch দেখাবে;
6. reseller hard-delete normal UI/API থেকে সম্ভব হবে না;
7. opening balance ও import balance ledger-backed হবে;
8. database uniqueness ও idempotency constraints সক্রিয় থাকবে;
9. raw exception response থাকবে না;
10. audit trail সব privileged mutation reconstruct করতে পারবে;
11. current চারটি failing reseller testসহ focused suite সম্পূর্ণ green হবে;
12. Blade, route, migration, build ও deployment checks pass করবে;
13. live authenticated non-destructive smoke test সফল হবে;
14. known limitations এবং rollback runbook নথিভুক্ত থাকবে।

## 18. বাস্তবায়নের প্রস্তাবিত ক্রম

1. Phase 0 — tests ও baseline
2. Phase 1 — route authorization
3. Phase 2 — portal security
4. Phase 3 — wallet service
5. Phase 4 — database constraints
6. Phase 5 — archive lifecycle
7. Phase 6 — import hardening
8. Phase 7 — audit/observability
9. Phase 8 — performance/UI
10. Phase 9 — accounting/bandwidth regression
11. final deployment ও live verification

প্রতিটি phase শেষে এই document-এ status, modified files, migrations, test result, commit, deployment এবং remaining risk আপডেট করতে হবে।
