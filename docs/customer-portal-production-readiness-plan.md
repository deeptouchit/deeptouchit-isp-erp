# Customer Portal — Production Readiness Plan

## উদ্দেশ্য ও বর্তমান অবস্থা

বিদ্যমান Laravel, Blade ও Alpine.js ব্যবহার করে tenant-aware Customer Portal-কে নিরাপদ, production-ready এবং মোবাইল অ্যাপের মতো ব্যবহারযোগ্য করা। বর্তমানে login, dashboard, invoice, payment history, package ও প্রাথমিক support আছে। বাস্তব gateway checkout, profile, password recovery এবং পূর্ণ support conversation সম্পন্ন নয়। সর্বশেষ foundation suite-এর ৫টি test ও ২৫টি assertion pass করেছে; বাস্তব browser, gateway ও deployment পরীক্ষা করা হয়নি।

**জরুরি নিরাপত্তা:** `force_password_change` account-এ password পরিবর্তন এখন বাধ্যতামূলক। তবে মোবাইল নম্বরের অংশ থেকে অনুমানযোগ্য প্রাথমিক password provisioning এবং বিদ্যমান account migration production rollout-এর আগে সংশোধন ও পরীক্ষা করতে হবে।

## কাজের তালিকা ও অগ্রগতি

`[x]` সম্পন্ন ও যাচাইকৃত; `[ ]` এখনো বাকি। একটি task-এর সব অংশ সম্পন্ন ও প্রাসঙ্গিক পরীক্ষা সফল হলেই সেটি সম্পন্ন চিহ্নিত করা হবে।

### সম্পন্ন

- [x] **AUD-01** Customer Portal-এর বর্তমান route, controller, view ও foundation test পর্যালোচনা।
- [x] **PLAN-01** মেনু, কাজের ধাপ ও production acceptance criteria লিখিত করা।
- [x] **SEC-01** `force_password_change` account-এর protected page-এ প্রবেশ আটকে password পরিবর্তনের form ও endpoint যোগ করা। Commit: `447cba1`।
- [x] **TEST-01** বাধ্যতামূলক password change-এর foundation regression পরীক্ষা: ৫টি test, ২৫টি assertion pass; PHP syntax ও Blade compilation সফল।

### পরবর্তী কাজ: account নিরাপত্তা

- [x] **SEC-02** Customer account তৈরি, backfill, staff/reset ও reseller reset-এর provisioning পথ এবং বিদ্যমান login workflow source audit করা। নিচে ফলাফল নথিভুক্ত; production data বা delivery পরীক্ষা করা হয়নি।
- [x] **SEC-03** নতুন account ও staff/reseller reset-এ email activation বাস্তবায়ন এবং স্থানীয় security test সম্পন্ন। বাস্তব SMTP delivery ও production access-log যাচাই rollout task-এ বাকি।
- [x] **SEC-04** Tenant-scoped dry-run ও confirmed mobile-suffix match remediation command, audit, automated test এবং সীমাবদ্ধতা-সহ rollout plan প্রস্তুত। Production data-তে প্রয়োগ আলাদা নিয়ন্ত্রিত rollout; এখনো চালানো হয়নি।
- [x] **SEC-05** Password পরিবর্তন/reset ও account/customer disable-এর পর পুরোনো session ও remember token বাতিল; disable→enable, বৈধ remember-cookie এবং database/file session-এর স্থানীয় test সম্পন্ন।
- [x] **SEC-06** Verified email ভিত্তিক মেয়াদযুক্ত একবার ব্যবহারযোগ্য password recovery, rate limit, session revocation ও স্থানীয় security test সম্পন্ন; production SMTP ও migration যাচাই rollout-এ বাকি।
- [x] **SEC-07** Application-level login, password পরিবর্তন ও reset-এর audit event এবং sensitive data redaction যাচাই সম্পন্ন। Production proxy/access-log redaction verification rollout-এর আগে বাকি।
- [x] **SEC-08** Tenant isolation, inactive account, ownership, recovery এবং session revocation-এর security test সম্পন্ন করা।
- [x] **ROUTE-01** Canonical customer URL, legacy bookmark compatibility ও unauthenticated redirect একীভূত করে পরীক্ষা করা।

### মোবাইল interface ও navigation

- [x] **UI-01** Shared customer layout, design tokens, compact header ও responsive component তৈরি।
- [x] **UI-02** Home, Bills, Payments, Support ও Profile bottom navigation, active state ও safe-area support যোগ করা; desktop navigation তৈরি।
- [x] **UI-03** সব page-এ loading, empty, validation, error ও retry state যোগ করা।
- [x] **UI-04** বাংলা/ইংরেজি localization, keyboard, screen-reader ও color contrast যাচাই করা।
- [ ] **UI-05** বিদ্যমান asset build ও responsive contract যাচাই সম্পন্ন; mobile, tablet ও desktop বাস্তব browser/device matrix deployment QA-তে বাকি।

### Dashboard, billing ও payment history

- [x] **BILL-01** Dashboard-এ বাস্তব package, status, due, date, recent payment ও ticket দেখিয়ে placeholder সরানো।
- [x] **BILL-02** Invoice list/filter/detail ও server-side amount যাচাই সম্পন্ন করা।
- [x] **BILL-03** নিজের invoice ও receipt view/download এবং অন্য customer-এর access প্রতিরোধ পরীক্ষা করা।
- [x] **BILL-04** Payment history, transaction details ও বাস্তব status দেখানো; gateway unavailable হলে স্পষ্ট অবস্থা দেখানো।
- [x] **BILL-05** Billing amount, ownership ও বিভিন্ন status-এর regression test সম্পন্ন করা।

### Online payment

- [x] **PAY-01** Existing gateway integration ও tenant-enabled provider catalog সম্পন্ন; প্রথম release provider হিসেবে bKash adapter নির্ধারিত, অন্য provider unavailable/adapter-pending state-এ থাকে।
- [x] **PAY-02** Server-side payable amount, ownership, locking এবং durable idempotency যাচাই/সম্পূর্ণ করা।
- [x] **PAY-03** Gateway checkout ও verified callback, replay protection এবং duplicate settlement prevention তৈরি।
- [x] **PAY-04** Ledger, pending/success/failure/cancellation, retry, reconciliation ও audit সম্পন্ন করা।
- [ ] **PAY-05** নির্বাচিত gateway-তে sandbox success, failure, duplicate callback ও receipt পর্যন্ত end-to-end test; code-level webhook suite সফল, বাস্তব sandbox credential/device test rollout QA-তে বাকি।

### Support, profile ও notification

- [ ] **SUP-01** Ticket reply, timeline ও অনুমোদিত status transition যোগ করা।
- [ ] **SUP-02** Attachment validation, নিরাপদ storage/access এবং internal note isolation পরীক্ষা করা।
- [ ] **PROF-01** Profile ও package/connection details তৈরি; editable field ও approval workflow নির্ধারণ।
- [ ] **PROF-02** Password ও notification preference, logout এবং session management সম্পন্ন করা।
- [ ] **NOTIF-01** Invoice, payment ও support reply notification list/read state যুক্ত করা।
- [ ] **SUP-03** Support, profile ও notification-এর authorization ও functional test সম্পন্ন করা।

### PWA, পরীক্ষা ও rollout

- [ ] **PWA-01** Tenant branding, manifest icon, install ও service worker scope/version update পরীক্ষা করা।
- [ ] **PWA-02** Offline cache-এ শুধু generic shell থাকে এবং sensitive data cache হয় না—যাচাই করা।
- [ ] **REL-01** Staging migration/rollback plan, security regression, payment sandbox ও বাস্তব mobile browser পরীক্ষা করা।
- [ ] **REL-02** সীমিত tenant pilot, monitoring ও পর্যবেক্ষিত সমস্যা সংশোধন করা।
- [ ] **REL-03** অনুমোদিত rollout শেষে deployed commit, migration, build/cache ও login/billing smoke check যাচাই করা।

**বর্তমান অবস্থান:** SEC-01 থেকে SEC-06-এর implementation ও স্থানীয় যাচাই সম্পন্ন। পরবর্তী task **SEC-07**: login, password change ও reset audit এবং sensitive data redaction। SEC-04-এর production remediation এখনও চালানো হয়নি।

### SEC-02 audit ফলাফল

| পথ | বর্তমান আচরণ ও ঝুঁকি |
|---|---|
| ISP customer create/update | `TenantCustomerController::syncCustomerPortalAccount()` account না থাকলে মোবাইল নম্বরের শেষ ছয় অঙ্ক দিয়ে active account তৈরি করে; যথেষ্ট digit না থাকলে account তৈরি করে না। বিদ্যমান account-এর identifier হালনাগাদ হয়। Password model-এর hashed cast দিয়ে সংরক্ষিত হয়, কিন্তু credential অনুমানযোগ্য। |
| Reseller customer create/update | `HandlesResellerCustomerPortal`-এর পৃথক store/update path-এ উক্ত account sync call পাওয়া যায়নি; ফলে এই পথে তৈরি গ্রাহকের portal account স্বয়ংক্রিয়ভাবে তৈরি হওয়া নিশ্চিত নয়। |
| ঐতিহাসিক backfill | `2026_11_23_000006_backfill_customer_portal_accounts.php` উপযুক্ত পুরোনো customer-এর জন্য একই অনুমানযোগ্য password তৈরি করে; কম digit বা customer ID না থাকলে বাদ দেয়। Disabled/archived customer-এর account disabled রাখে। Migration ইতিমধ্যে চলেছে কি না বা কত account প্রভাবিত, এই audit-এ পরীক্ষা হয়নি। |
| ISP staff reset | `resetPortalPassword()`-এ `customers.portal` permission এবং tenant-scoped customer lookup আছে। Custom password ঐচ্ছিক; ফাঁকা থাকলে মোবাইলের শেষ ছয় অঙ্ক, custom হলে ন্যূনতম ছয় অক্ষর। Account active এবং forced-change করা হয়; পুরোনো session revoke দেখা যায়নি। Custom password দিলেও success message mobile suffix-এর কথা বলে। |
| Reseller staff reset | একই controller reseller branch-এ tenant ও reseller-scoped customer খোঁজে; একই password fallback, minimum length, active status এবং session-revocation সীমা রয়েছে। |
| Customer login | Tenant-scoped account lookup-এ identifier বা customer ID/email এবং আলাদা hashed portal password ব্যবহার হয়; route throttle ও session regeneration আছে। `force_password_change` থাকলে পরিবর্তনের page-এ পাঠায়। Password recovery/activation delivery route এই customer flow-তে পাওয়া যায়নি। |
| Staff portal login | Permission-protected staff/reseller পথ customer guard-এ সরাসরি login করে; reseller path tenant ও reseller scope প্রয়োগ করে। এই access-এর audit, session isolation এবং force-change account-এর ব্যবহারযোগ্যতা SEC-03/SEC-07-এ যাচাই করতে হবে। |
| Delivery ও verification | `verified_at` field এবং project-wide SMS service আছে; customer portal account-এর জন্য verified contact বা invitation/reset delivery flow পাওয়া যায়নি। বিদ্যমান SMS service-এ logging আছে, তাই token বা OTP পাঠানোর নকশায় log redaction ও delivery failure বিবেচনা জরুরি। |

**অগ্রাধিকার:** অনুমানযোগ্য password ব্যবহার করে প্রথম login-এর পর password পরিবর্তন বাধ্যতামূলক হলেও আগে থেকেই credential জানা ব্যক্তির প্রবেশ ও password দখলের ঝুঁকি থাকে। ঐতিহাসিক migration পুনর্লিখন করে deployed account সংশোধিত হয়েছে ধরে নেওয়া যাবে না; SEC-04-এ আলাদা, data-safe remediation প্রয়োজন। Audit source review-ভিত্তিক; production database, account সংখ্যা, delivery configuration বা live access যাচাই করা হয়নি।

### SEC-03 প্রাথমিক delivery যাচাই — চলমান

- বিদ্যমান `SmsService` tenant quota ও gateway ব্যবহার করে, কিন্তু `SmsTrackerService`-এ সম্পূর্ণ message body সংরক্ষণ করে। Activation token বা OTP পাঠানোর আগে sensitive message ও provider response redaction নিশ্চিত করতে হবে। SMS provider acceptance ব্যবহারকারীর কাছে বাস্তব delivery প্রমাণ করে না।
- Tenant SMTP service এবং Laravel mail configuration আছে; mail configuration-এর default `log`, তাই বাস্তব transport ও delivery যাচাই ছাড়া email পাঠানো সফল ধরে নেওয়া যাবে না।
- Customer phone/email verified হওয়ার নির্দিষ্ট প্রমাণ পাওয়া যায়নি; account-এর `verified_at` field কোন contact যাচাই করে তা প্রতিষ্ঠিত নয়। Activation-এর আগে contact ownership যাচাই ও ভুল/অনুপস্থিত contact-এর নিরাপদ workflow দরকার।
- **Product সিদ্ধান্ত:** activation/reset-এর মাধ্যম email। প্রথম activation link সফলভাবে ব্যবহার করে email-এর নিয়ন্ত্রণ প্রমাণ করা হয়; অনুপস্থিত বা পরিবর্তিত email এবং transport failure-এ কার্যক্রম সম্পন্ন হয় না।
- **বাস্তবায়িত:** নতুন ISP/reseller customer account pending ও random credential দিয়ে তৈরি; permission-protected staff action থেকে মেয়াদযুক্ত email setup link পাঠানো হয়। Link একবার ব্যবহারযোগ্য; resend বা email পরিবর্তনে পুরোনো link অকার্যকর। Invalid email, disabled account এবং mail failure-এ error; delivery failure-এ account পরিবর্তন rollback। নতুন installation-এর ঐতিহাসিক backfill-ও random pending account তৈরি করে; ইতিমধ্যে চলা migration বা account পরিবর্তন হয়নি।
- **স্থানীয় পরীক্ষা:** invitation ও foundation suite-এ ১১টি test, ৫০টি assertion সফল। Expiry, resend, changed email, replay, ভুল tenant, missing email, mail failure ও পুরোনো session প্রত্যাখ্যান পরীক্ষা হয়েছে। বাস্তব SMTP delivery পরীক্ষিত নয়।
- **অবশিষ্ট নিরাপত্তা:** পুরোনো অনুমানযোগ্য password account remediation SEC-04-এ বাকি। Email link HTTP access log-এ প্রকাশ না হওয়ার production configuration যাচাই প্রয়োজন। Account disable ও অন্যান্য session driver-এর পরীক্ষা SEC-05-এ বাকি।

### SEC-04 remediation ও rollout

- `php artisan customers:remediate-portal-credentials TENANT_ID` শুধু ওই tenant-এর active account যাচাই করে; এটি dry-run এবং কোনো data পরিবর্তন করে না। আউটপুটে শুধু মোট সংখ্যা থাকে, password, phone বা email থাকে না।
- যাচাই বর্তমান phone-এর শেষ ছয় অঙ্ক বিদ্যমান password hash-এর সঙ্গে মেলে কি না নির্ণয় করে। **এটি সব দুর্বল password শনাক্ত করতে পারে না:** পুরোনো/পরিবর্তিত phone, staff-এর custom password, missing phone এবং অন্য দুর্বল password আলাদাভাবে পর্যালোচনা করতে হবে। Disabled ও pending account scan-এর বাইরে; সেগুলো পুনরায় চালুর আগে পর্যালোচনা করতে হবে।
- Staging-এ verified backup, restore rehearsal, tenant identity, email transport, অনুমতিপ্রাপ্ত staff access এবং dry-run সংখ্যার পর্যালোচনার পরে নির্দিষ্ট tenant-এর জন্য `php artisan customers:remediate-portal-credentials TENANT_ID --apply` interactive confirmation সহ চালাতে হবে। Confirmation না দিলে কোনো পরিবর্তন হবে না।
- Apply-এ প্রতিটি account ও customer lock করে পুনরায় যাচাই হয়; নিশ্চিত match-এ random password, pending status, remember token ও verified state পরিবর্তন এবং tenant audit event একই transaction-এ সংরক্ষিত হয়। Customer, billing ও network data পরিবর্তন করা হয় না। পুনরায় চালালে একই pending account পরিবর্তন হয় না। কোনো email স্বয়ংক্রিয়ভাবে পাঠানো হয় না।
- Pending account-এর জন্য ISP staff/customer detail page থেকে email setup link পাঠাবেন। Email অনুপস্থিত, ভুল বা delivery ব্যর্থ হলে customer contact সংশোধন করে পুনরায় পাঠাতে হবে; অকার্যকর transport-এ সফল বলা হবে না।
- Rollback-এ পুরোনো অনুমানযোগ্য password পুনঃস্থাপন করা যাবে না। প্রয়োজনে backup ও audit ব্যবহার করে প্রভাবিত account শনাক্ত এবং নিরাপদ invitation পুনরায় পাঠাতে হবে; গণ database restore-এর আগে পৃথক প্রভাব বিশ্লেষণ ও অনুমতি প্রয়োজন।
- স্থানীয় test: remediation, invitation ও foundation suite-এ ১৪টি test, ৭৭টি assertion সফল। Live tenant শনাক্তকরণ, বাস্তব SMTP, backup এবং production apply চালানো হয়নি। GitHub push বা deployment command এই remediation স্বয়ংক্রিয়ভাবে চালায় না।

### SEC-05 session revocation

- Account বা customer disabled/archived হলে নতুন session version ও remember-token invalidation হয়; আবার সক্রিয় হলেও পুরোনো session/token গ্রহণ করা হয় না। Password পরিবর্তন/reset-এর পরে বর্তমান password-change session ছাড়া পুরোনো session অকার্যকর হয়। বৈধ remember-cookie থেকে নতুন session পুনরুদ্ধার করা যায়।
- `2026_12_04_000001_add_customer_portal_session_version` migration nullable session version যোগ করে; বিদ্যমান customer/password data মুছে না। পুরোনো fingerprint থাকা সক্রিয় customer session-গুলো নতুন করে login করতে হবে। Deployment-এ application code ব্যবহারের আগে migration নিশ্চিত করতে হবে।
- স্থানীয় পরীক্ষায় session, remediation, invitation ও foundation মিলিয়ে ২২টি test ও ১১৩টি assertion এবং customer billing regression-এ ৭টি test ও ৬০টি assertion pass; database এবং file session driver পরীক্ষিত। Redis, অন্য driver ও production migration/live session পরীক্ষিত নয়। Customer/account status পরিবর্তনে model event ব্যবহার করা হয়; ভবিষ্যতে সরাসরি bulk SQL update করলে একই revocation নিশ্চিত করতে হবে।

### SEC-06 email password recovery

- Tenant-specific login page থেকে verified email দিয়ে recovery অনুরোধ করা যায়। Account থাকুক বা না থাকুক একই উত্তর; অনুরোধ ও reset route rate-limited। একাধিক account একই verified email ব্যবহার করলে link পাঠানো হয় না।
- Email-এ ৩০ মিনিটের signed link যায়; password পরিবর্তন, account disable, email পরিবর্তন বা link সফল ব্যবহারের পরে link অকার্যকর। Reset সম্পন্ন হলে অন্য session ও remember token বাতিল হয়। Email পাঠাতে ব্যর্থ হলে password অপরিবর্তিত থাকে এবং operational log-এ token বা email রাখা হয় না।
- Migration `2026_12_04_000002_add_customer_verified_email_fingerprint` নতুন nullable fingerprint যোগ করে। আগে যাচাইকৃত account-এর নির্দিষ্ট email ঐতিহাসিকভাবে প্রমাণযোগ্য নয়, তাই স্বয়ংক্রিয় backfill নেই: পুরোনো account-এর recovery চালুর জন্য staff invitation দিয়ে email পুনরায় যাচাই করতে হবে। কোনো database reset বা account data deletion করা হয় না।
- Application URL সঠিক HTTPS হওয়া ও বাস্তব SMTP delivery, server access log-এ signed URL redaction, production migration ও live end-to-end verification rollout-এর আগে যাচাই করতে হবে। সরাসরি bulk SQL দিয়ে email পরিবর্তন করলে model event চলে না; এমন পরিবর্তনকারীকে verification fingerprint বাতিল নিশ্চিত করতে হবে।
- স্থানীয় যাচাই: recovery, session, invitation, remediation, foundation ও customer billing suite-এ ৩৭টি test, ২১৮টি assertion pass; configured host-এর বাইরে recovery link না যাওয়াও পরীক্ষিত।

## মেনু ও ফাংশন

মোবাইলে স্থায়ী bottom navigation: Home, Bills, Payments, Support, Profile। ডেস্কটপে একই গন্তব্য দৃশ্যমান navigation-এ থাকবে।

| মেনু | ফাংশন |
|---|---|
| Home | গ্রাহক নাম ও ID, package, service status, মোট বকেয়া, পরবর্তী billing/expiry date, সর্বশেষ payment, খোলা ticket এবং Pay Bill ও Support shortcut |
| Bills | invoice তালিকা, status/date filter, বিস্তারিত, payable amount, invoice download/print ও enabled gateway-তে payment |
| Payments | payment history, transaction details, success/pending/failed state, receipt এবং pending status check |
| Support | ticket তৈরি, তালিকা, status, conversation, reply, নিরাপদ attachment, close/reopen এবং ISP contact |
| Profile | পরিচয়, যোগাযোগ, service address, package/connection, password, ভাষা ও notification preference, logout |
| Notifications | invoice, payment, service status ও support reply; read/unread state |
| Package & Connection | package, মূল্য, মেয়াদ ও status; নির্ভরযোগ্য telemetry থাকলে online/session/usage, অন্যথায় unavailable |

Package change ও সংবেদনশীল profile পরিবর্তন ISP approval-নির্ভর request হিসেবে বিবেচনা করা হবে।

## বর্তমান ঘাটতি

- Clean URL-এ শুধু login/dashboard; অন্যান্য পৃষ্ঠা legacy URL-এ। Canonical route ও পুরোনো link compatibility প্রয়োজন।
- Payment intent তৈরি হয়, কিন্তু gateway checkout ও verified settlement যুক্ত নয়।
- Profile, password reset, ticket reply/attachment এবং পূর্ণ notification flow অনুপস্থিত।
- Dashboard-এ পুরোনো placeholder আছে; UI localization, accessibility ও production asset ব্যবস্থাপনা অসম্পূর্ণ।
- PWA shell আছে; install, scope, update ও offline নিরাপত্তা বাস্তব ডিভাইসে যাচাই বাকি।

## বাস্তবায়ন ও গ্রহণযোগ্যতার শর্ত

### ১. Account ও security

- অনুমানযোগ্য initial password বাদ দিয়ে নিরাপদ activation এবং প্রথম login-এ password পরিবর্তন বাধ্যতামূলক করা। বিদ্যমান account-এর নিরাপদ migration plan তৈরি করা।
- Verified phone/email দিয়ে মেয়াদ ও attempt limit-সহ recovery; প্রয়োজনমতো পুরোনো session revoke করা।
- প্রতিটি request-এ tenant, সক্রিয় account এবং customer ownership যাচাই; login ও সংবেদনশীল ঘটনায় secret ছাড়া audit রাখা।
- Canonical URL ও legacy compatibility নির্ধারণ করা।

**গ্রহণযোগ্যতা:** login, inactive account, tenant isolation, অন্য customer-এর data access, password change ও recovery-এর automated security test pass।

### ২. Mobile-first interface

- Shared design system, compact header, consistent card, button, status ও typography তৈরি।
- Active bottom navigation, safe-area এবং touch-friendly control; tablet ও desktop navigation।
- Loading, empty, validation, error ও retry state; বাংলা/ইংরেজি localization, keyboard focus, screen-reader label ও contrast।
- বিদ্যমান build pipeline দিয়ে CSS/icon সরবরাহ এবং ছোট/বড় mobile, tablet ও desktop browser পরীক্ষা।

**গ্রহণযোগ্যতা:** প্রধান customer journey বিভিন্ন viewport-এ ব্যবহারযোগ্য; অনিচ্ছাকৃত horizontal overflow নেই; বাস্তব browser/device পরীক্ষা সম্পন্ন।

### ৩. Dashboard ও billing

- Authoritative customer ও billing data দিয়ে dashboard, warning ও সাম্প্রতিক কার্যক্রম দেখানো।
- Invoice amount, adjustment, paid ও due, status, filter এবং নিরাপদ invoice/receipt view ও download।
- Payment history-তে ledger ও বাস্তব transaction state দেখানো; gateway প্রস্তুত না থাকলে payment unavailable দেখানো।

**গ্রহণযোগ্যতা:** ownership, amount calculation, বিভিন্ন billing status ও empty state test pass।

### ৪. Online payment

- বিদ্যমান gateway architecture ও tenant-enabled provider audit করে adapter নির্বাচন।
- Server-side amount ও ownership, transaction lock, durable idempotency, signed callback ও replay protection।
- Duplicate settlement প্রতিরোধ, ledger update, pending/success/failed/cancelled এবং নিরাপদ retry; reconciliation ও audit।
- নির্বাচিত gateway-গুলোর sandbox-এ success, failure, duplicate callback ও recovery পরীক্ষা।

**গ্রহণযোগ্যতা:** verified callback ছাড়া invoice paid নয়; পুনরাবৃত্ত request/callback-এ একবার settlement; sandbox থেকে receipt পর্যন্ত পূর্ণ প্রবাহ সফল।

### ৫. Support, profile ও notification

- Ticket reply, timeline, attachment validation ও নিরাপদ access; internal note গোপন রাখা।
- সরাসরি editable এবং ISP approval প্রয়োজন এমন profile field নির্ধারণ; password ও notification settings।
- Invoice, payment এবং support reply-এ বিদ্যমান notification ব্যবস্থা সংযুক্ত করা।

**গ্রহণযোগ্যতা:** ownership, internal note, attachment access, ticket lifecycle ও notification-এর test pass।

### ৬. PWA ও rollout

- Tenant branding, manifest icon, install, service worker scope এবং versioned update যাচাই। Offline cache-এ শুধু generic shell; ব্যক্তিগত বা financial data নয়।
- Staging-এ migration/rollback plan, security regression, gateway sandbox ও mobile browser পরীক্ষা।
- সীমিত tenant pilot, monitoring ও সংশোধনের পর পর্যায়ক্রমে rollout। Deployment শেষে commit, migration, build/cache এবং login/billing HTTP smoke check যাচাই।

## শুরু করার আগে product সিদ্ধান্ত

প্রথম release-এর payment gateway, password recovery-তে verified SMS বা email, এবং customer নিজে কোন profile field পরিবর্তন করতে পারবেন—এই সিদ্ধান্তগুলো provider configuration ও কাজের পরিধি নির্ধারণ করবে। বাস্তব gateway, browser/device এবং deployment পরীক্ষা সম্পন্ন না হওয়া পর্যন্ত portal-কে production-ready ঘোষণা করা যাবে না।
