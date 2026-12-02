# ISP Management System — RBAC, Multi-Tenant Security & 4-Page Access Control Plan

**তারিখ:** ২০২৬-১২-০২  
**স্ট্যাটাস:** Proposed Unified Architecture & Remediation Plan  
**প্রযোজ্য মানদণ্ড:** [AGENTS.md](file:///d:/Ggithub%20&%20Live%20Server/isp-management/AGENTS.md) (Sections 2, 3, 5, 6, 7, 8, 9, 11)

---

## ১. অডিট সারসংক্ষেপ ও শনাক্তকৃত নিরাপত্তা/আর্কিটেকচার ঝুঁকি

সিস্টেমের route, controller, model, middleware, menu config এবং Blade view বিশ্লেষণ করে নিচের সমস্যাগুলো নিশ্চিতভাবে পাওয়া গেছে:

| ক্র.নং | ঝুঁকি / সমস্যা | বর্তমান কোড লোকেশন | প্রভাব |
|---|---|---|---|
| ১ | **Staff View Permission-এ Account পরিবর্তন ও Escalation ঝুঁকি** | [routes/tenant.php#L281-L297](file:///d:/Ggithub%20&%20Live%20Server/isp-management/routes/tenant.php#L281-L297), [TenantStaffController.php#L900-L1159](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Staff/TenantStaffController.php#L900-L1159) | `staff.view` থাকা ব্যবহারকারী (`isp_manager` সহ) নতুন staff তৈরি, `isp_admin`/`owner` সহ যেকোনো user-এর role পরিবর্তন, password reset, status toggle ও delete করতে পারে। `role` ও `reseller_id` (`tenant_id` scope ছাড়া) অনুমোদিত তালিকার সাথে যাচাই করা হয় না। |
| ২ | **RBAC ও Settings Route-এ OR-Logic Leak** | [routes/tenant.php#L585-L656](file:///d:/Ggithub%20&%20Live%20Server/isp-management/routes/tenant.php#L585-L656), [CheckTenantPermission.php#L29-L38](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Middleware/CheckTenantPermission.php#L29-L38), [TenantRbacController.php](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Settings/TenantRbacController.php) | `admin/settings` গ্রুপে ৭টি permission OR শর্তে দেওয়া এবং সাব-রাউটগুলোতে পৃথক `permission:settings.rbac` নেই। ফলে `settings.profile` বা `billing.gateways` থাকা ব্যবহারকারী RBAC role তৈরি/পরিবর্তন, backup restore বা audit log মুছতে পারে। `permissions[]` payload whitelist দিয়ে যাচাই করা হয় না। |
| ৩ | **Tenant Fallback (`Tenant::first()`) ঝুঁকি** | [TenantRbacController.php#L30](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Settings/TenantRbacController.php#L30), [TenantUserController.php#L32](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Settings/TenantUserController.php#L32), [TenantStaffController.php#L30](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Staff/TenantStaffController.php#L30) এবং অন্যান্য ১৪+ কন্ট্রোলার | `tenant_id` অনুপস্থিত থাকলে ডাটাবেসের প্রথম tenant-এ fallback হয়—যা multi-tenant isolation ভঙ্গ করে। |
| ৪ | **Revoked Permission স্বয়ংক্রিয়ভাবে সক্রিয় থাকা** | [User.php#L148-L162](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Models/User.php#L148-L162) | `User::hasPermission()`-এ `isCollector()` ও `isTechnician()` হলে কোড থেকে স্বয়ংক্রিয়ভাবে কিছু permission `array_merge()` করা হয়। ফলে RBAC থেকে প্রত্যাহার করলেও বা role disabled করলেও সেগুলো কার্যকর থাকে। |
| ৫ | **NOC Role নামের অসংগতি (`isp_noc` vs `isp_technician`)** | [TenantRbacController.php#L576](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Settings/TenantRbacController.php#L576), [TenantStaffController.php#L167-L198](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Staff/TenantStaffController.php#L167-L198), [User.php#L210](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Models/User.php#L210) | RBAC-এ default role `isp_noc`, অথচ Staff form, KPI filter ও badge map-এ `isp_technician` ব্যবহৃত। ফলে `isp_technician`-এর RBAC matrix কাজ করে না এবং `isp_noc` staff NOC KPI-তে আসে না। |
| ৬ | **Permission অনুযায়ী Sidebar Menu না দেখানো** | [SidebarMenuService.php#L99-L118](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Services/SidebarMenuService.php#L99-L118), [config/menus/](file:///d:/Ggithub%20&%20Live%20Server/isp-management/config/menus/admin.php) | Collector, Technician ও Manager-এর জন্য আলাদা static config ফাইল থাকায় RBAC দিয়ে নতুন permission দিলেও সংশ্লিষ্ট মেনু দৃশ্যমান হয় না। আবার `admin.php`-এর অধিকাংশ child মেনুতে নিজস্ব `permission` না থাকায় প্যারেন্ট পাস করলেই সব child দেখা যায়। |
| ৭ | **Menu ও Route-এ Role-Name নির্ভর চেক** | [SidebarMenuService.php#L140-L150](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Services/SidebarMenuService.php#L140-L150), [technician.php#L22-L45](file:///d:/Ggithub%20&%20Live%20Server/isp-management/config/menus/technician.php#L22-L45), [routes/tenant.php#L300](file:///d:/Ggithub%20&%20Live%20Server/isp-management/routes/tenant.php#L300), [L508](file:///d:/Ggithub%20&%20Live%20Server/isp-management/routes/tenant.php#L508), [topbar.blade.php#L8-L11](file:///d:/Ggithub%20&%20Live%20Server/isp-management/resources/views/tenant/layouts/topbar.blade.php#L8-L11) | Menu ও কিছু route (`admin/collector`, `admin/billing`) `role` নাম দিয়ে গার্ড করা। এতে permission সরানোর পরও menu দেখা যায়, অথবা menu থাকলেও route-এ `403` পায় (যেমন `isp_manager` বনাম `/admin/billing`)। |

---

## ২. Target 4-Page RBAC & Access Control Architecture

`AGENTS.md` Rule 9 অনুযায়ী প্রতিটি বাস্তব দায়িত্বের জন্য **পৃথক canonical route ও page** থাকবে (এক পেজের ট্যাবে নয়)। **User & Access Control** মেনু গ্রুপে নিচের ৪টি সুস্পষ্ট পেজ থাকবে:

| পেজ | Canonical Route & Name | মূল দায়িত্ব | প্রয়োজনীয় Permission |
|---|---|---|---|
| **Permissions** | `GET /admin/settings/permissions`<br>(`tenant.settings.permissions`) | সিস্টেমে কোন permission আছে, কোন কাজ করে এবং কোন module-এর সঙ্গে যুক্ত—তা দেখাবে (searchable/filterable catalog, associated roles count সহ read-only reference)। | `settings.rbac` |
| **Roles** | `GET /admin/settings/rbac` (+ `create`, `edit`, `store`, `update`, `clone`, `toggle-status`, `destroy`)<br>(`tenant.settings.rbac*`) | ISP-এর role তৈরি, নাম, বিবরণ, badge/color, status এবং কতজন user যুক্ত আছে তা পরিচালনা করবে। | `settings.rbac` |
| **Role–Permission Assignment** | `GET /admin/settings/rbac/assignments` & `PUT /admin/settings/rbac/{id}/permissions`<br>(`tenant.settings.rbac.assignments*`) | একটি role নির্বাচন করে module অনুযায়ী তার permission যোগ বা প্রত্যাহার করবে (whitelist validation, system admin protection ও audit log সহ)। | `settings.rbac` |
| **Users** | `GET /admin/users` (+ `store`, `show`, `update`, `toggle-status`, `reset-password`, `destroy`, `export`, `print`)<br>(`tenant.users.*`) | Login account তৈরি, status toggle, নিরাপদ password/reset এবং user-কে অনুমোদিত active `TenantRole` তালিকা থেকে role assign করবে। | `settings.rbac` (অথবা `users.view`/`users.manage` পৃথক করলে matrix-এ প্রদর্শিত হবে) |

### ৪টি পেজের বিস্তারিত স্পেসিফিকেশন

1. **Permissions পেজ (`tenant.settings.permissions`):**
   - ডেটার উৎস হবে `TenantRole::getPermissionCatalog()`।
   - প্রতিটি permission-এর `key` (`customers.view`), সংশ্লিষ্ট `Module` নাম, সংক্ষিপ্ত `Description` (কী কাজ করে), এবং বর্তমান tenant-এর কোন কোন active role-এ permission-টি যুক্ত আছে তার count দেখাবে।
   - **ফিল্টার ও টেবিল (`AGENTS.md` Rule 5 & 6):** Search (`key`/`description`), Module dropdown, Assignment status (`All`/`Assigned`/`Unassigned`), `per_page`; `<table class="saas-table">` এবং View Assigned Roles drawer/modal।
   - কোনো hardcoded বা ভুয়া permission থাকবে না; প্রতিটি permission-এর বিপরীতে বাস্তব route/feature ম্যাপিং থাকতে হবে।

2. **Roles পেজ (`tenant.settings.rbac`):**
   - কেবল role lifecycle পরিচালনা করবে: Role তৈরি, নাম (`display_name`), বিবরণ (`description`), color/icon, status (`active`/`disabled`), role clone এবং delete।
   - প্রতিটি role-এ বর্তমানে কতজন user/staff যুক্ত আছে তা server-side `users` count দিয়ে দেখাবে।
   - সুরক্ষা: `isp_admin` (এবং `owner`) role কখনো disable, delete বা rename করা যাবে না; আর যে role-এ active/existing user যুক্ত আছে তা reassign ছাড়া delete করা যাবে না।
   - Role row-এর action drawer থেকে সরাসরি **Assign Permissions** (`tenant.settings.rbac.assignments` with `?role_id={id}`) লিংকে যাওয়া যাবে।

3. **Role–Permission Assignment পেজ (`tenant.settings.rbac.assignments`):**
   - বাম/উপরে role selector (সিস্টেম ও কাস্টম সব role, সাথে current user count ও role status badge)।
   - নির্বাচন করা role-এর জন্য module-ভিত্তিক permission checkbox grid (Select All in Module / Clear Module / Search Permission)।
   - `isp_admin` role-কে read-only ("Full Tenant Permissions Protected") দেখাবে এবং backend-এও immutable রাখবে।
   - Save করার সময় `permissions[]` অ্যারে কেবল `TenantRole::getPermissionCatalog()`-এ থাকা বৈধ permission key-গুলোর বিপরীতে validate হবে (`Rule::in($validKeys)`)।
   - পরিবর্তনের আগে-পরের পার্থক্য (added/removed permissions) `TenantActivityLog`-এ সংরক্ষিত হবে।

4. **Users পেজ (`tenant.users.index`):**
   - শুধুমাত্র অনুমোদিত ও `status = 'active'` `TenantRole` রেকর্ডগুলোর `name` থেকেই role assign করতে পারবে (`owner`, `super_admin` বা অস্তিত্বহীন/অন্য tenant-এর role কোনোভাবেই assign/create/update করা যাবে না)।
   - **নিরাপদ Password Policy:** তৈরি ও reset করার সময় শক্তিশালী পাসওয়ার্ড নীতি (`min:8`, অথবা `Password::min(8)->letters()->numbers()`), নিজ অ্যাকাউন্ট suspend/delete প্রতিরোধ, এবং সর্বশেষ `isp_admin` অ্যাকাউন্ট delete/demote প্রতিরোধ।
   - Password reset বা role পরিবর্তন হলে লক্ষ্য user-এর সক্রিয় session/remember token invalidate করা হবে যেন বাতিল করা permission বা পুরোনো password নিয়ে সেশন চালু না থাকে।

---

## ৩. বাস্তবায়ন পরিকল্পনা (Implementation Phases)

### Phase 1: Permission Catalog, `User::hasPermission()` ও NOC Role সামঞ্জস্যকরণ
1. **`TenantRole::getPermissionCatalog()` পরিপূর্ণ করা ([TenantRole.php](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Models/TenantRole.php)):**
   - Staff ও HRM-এর জন্য granular permission যুক্ত করা:
     - `staff.view` — Staff directory, attendance, logs ও commissions দেখা
     - `staff.create` — নতুন staff তৈরি ও onboard করা
     - `staff.edit` — Staff তথ্য, designation, shift ও role পরিবর্তন করা
     - `staff.delete` — Staff অ্যাকাউন্ট মুছে ফেলা বা suspend/reset করা
     - `staff.attendance` — Attendance mark/punch ও export করা
   - `ensureDefaultRolesExist()` ([TenantRbacController.php](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Http/Controllers/Tenant/Settings/TenantRbacController.php)) আপডেট করা: `isp_admin` (all), `isp_manager` (দায়িত্ব অনুযায়ী explicit staff permissions), `isp_noc`, `isp_technician` (অথবা উভয় role sync করা), `isp_collector`, `isp_support`, `isp_lineman`।
   - `TenantRole::allPermissionKeys()` হেল্পার মেথড যোগ করা যাতে validation-এ এক জায়গা থেকে whitelist পাওয়া যায়।
2. **`User::hasPermission()` থেকে Hardcoded Auto-Merge অপসারণ ([User.php](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Models/User.php#L136-L163)):**
   - `isCollector()` ও `isTechnician()`-এর `array_merge(...)` ব্লক সম্পূর্ণ সরিয়ে নেওয়া হবে—ফলে একমাত্র `owner` / `isp_admin` ছাড়া সবার permission সম্পূর্ণভাবে `TenantRole` (`status = 'active'`) থেকে নির্ধারিত হবে।
   - রিকোয়েস্ট প্রতি N+1 DB query এড়াতে `User` instance-এ request-scoped role permission cache (`$this->resolvedRolePermissions`) ব্যবহার করা হবে (এবং role save/update-এ clear করা হবে)।
3. **NOC Role Naming Consistency (`isp_noc` ↔ `isp_technician`):**
   - `TenantStaffController`-এ NOC/Tech ফিল্টার ও KPI গণনায় `whereIn('role', ['isp_noc', 'isp_technician', 'technician', 'isp_lineman'])` সমর্থন রাখা এবং `isp_noc` কে default NOC role হিসেবে `TenantRole`, `User::role_badge`, ও `staff/index.blade.php` / `staff/isp.blade.php` fallback dropdown-এ যুক্ত করা (পুরোনো `isp_technician` রেকর্ডও যেন ভাঙে না, সেজন্য `TenantRole`-এ `isp_technician` রোলও default-এ নিশ্চিত করা বা migration-এ map করা)।

---

### Phase 2: Multi-Tenant Isolation Hardening (`Tenant::first()` অপসারণ)
1. **কেন্দ্রীয় Tenant Resolver (`ResolvesActiveTenant` Trait বা Base Controller Method):**
   - `Auth::user()`-এর `tenant` বা `tenant_id` থেকে `Tenant::find($user->tenant_id)` দিয়ে tenant resolve করবে।
   - কোনো অবস্থাতেই `Tenant::first()` ব্যবহার করবে না; `tenant_id` না থাকলে বা tenant inactive/not found হলে `abort(403, ...)` বা `abort(404, ...)` করবে।
2. **সব কন্ট্রোলার আপডেট:**
   - অগ্রাধিকার ১: `TenantRbacController`, `TenantUserController`, `TenantStaffController`।
   - অগ্রাধিকার ২: বাকি সব Tenant কন্ট্রোলার (`TenantCustomerController`, `TenantCollectorDashboardController`, `TenantCollectorPaymentController`, `TenantCustomerInvoiceController`, `TenantCustomerPaymentController`, `TenantCashHandoverController`, `TenantNocDashboardController`, `TenantNocInstallationController`, `TenantBackupController`, `InternetPackageController`, `TenantExpenseAccountController`, `TenantGatewayTransactionController`, `TenantWholesaleBillingController`, `TenantCoverageZoneController`, `TenantCustomerPaymentReceiptController`)।
3. **Cross-Tenant Foreign Key Validation:**
   - `TenantStaffController::store()`/`update()` এবং `TenantUserController`-এ `reseller_id` অবশ্যই `Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)` দিয়ে যাচাই করতে হবে।

---

### Phase 3: Route, Controller Authorization ও Role Escalation সুরক্ষা
1. **`routes/tenant.php` — `admin/staff` Granular Middleware:**
   - Read routes (`index`, `isp`, `resellers`, `attendance`, `logs`, `commissions`, `show`): `permission:staff.view`
   - Attendance write routes (`attendance/mark`, `attendance/punch`, `attendance/export`): `permission:staff.attendance` (অথবা `staff.edit`)
   - Create (`POST /`): `permission:staff.create`
   - Edit/Status/Password (`PUT /{staff}`, `POST /{staff}/toggle-status`, `POST /{staff}/reset-password`): `permission:staff.edit`
   - Delete (`DELETE /{staff}`): `permission:staff.delete`
2. **`TenantStaffController` & `TenantUserController` Security Guards:**
   - `role` ইনপুট অবশ্যই `Rule::in($allowedRoleNames)` দিয়ে যাচাই করতে হবে, যেখানে `$allowedRoleNames` কেবল ঐ tenant-এর active `TenantRole` থেকে আসবে এবং non-owner কখনো `owner` বা `isp_admin` (যদি caller নিজে `isp_admin`/`owner` না হয়) assign/modify/reset/delete করতে পারবে না।
   - `TenantStaffController`-এ `where('role', '!=', 'owner')` বাধ্যতামূলক করা, self-suspend/self-delete রোধ করা এবং sole `isp_admin` সুরক্ষা যোগ করা।
   - `TenantUserController`-এ role assignment পরিবর্তন বা password reset হলে লক্ষ্য user-এর remember token/sessions invalidate করা।
3. **`routes/tenant.php` — `admin/settings/*` Strict Per-Module Middleware:**
   - গ্রুপ-লেভেলের broad OR middleware তুলে দিয়ে প্রতিটি সাব-গ্রুপে একক সুনির্দিষ্ট permission বসানো:
     - `/profile*` $\rightarrow$ `permission:settings.profile`
     - `/sms-gateway*` $\rightarrow$ `permission:settings.sms_gateway`
     - `/automation*` $\rightarrow$ `permission:settings.automation`
     - `/permissions*`, `/rbac*` (Role CRUD + Role–Permission Assignment) $\rightarrow$ `permission:settings.rbac`
     - `/backup*` $\rightarrow$ `permission:settings.backup`
     - `/audit-logs*` $\rightarrow$ `permission:settings.audit_logs`
     - `/payment-gateways*` $\rightarrow$ `permission:billing.gateways`
   - `TenantRbacController`-এর constructor/method-এও `abort_unless(Auth::user()?->hasPermission('settings.rbac'), 403)` defense-in-depth যোগ করা।
   - `TenantRbacController::store()`, `update()`, ও `updatePermissions()`-এ `permissions.*` অবশ্যই `Rule::in(TenantRole::allPermissionKeys())` দিয়ে যাচাই করা।
4. **Role-Blocked Route গুলোকে Permission-Driven করা:**
   - `admin/collector` ([routes/tenant.php#L300](file:///d:/Ggithub%20&%20Live%20Server/isp-management/routes/tenant.php#L300)): `role:...` সরিয়ে প্রতিটি endpoint-এ উপযুক্ত permission (`billing.collect`, `billing.cash_handover`, এবং approve-এ `billing.cash_handover` বা `billing.ledger`) ব্যবহার করা।
   - `admin/billing` ([routes/tenant.php#L508](file:///d:/Ggithub%20&%20Live%20Server/isp-management/routes/tenant.php#L508)): উপরের `role:isp_admin,...` বাধা সমন্বয় করে menu ও permission-এর সাথে মেলানো।

---

### Phase 4: Unified Permission-Driven Sidebar Menu ও UI Alignment
1. **Unified Menu Tree ([SidebarMenuService.php](file:///d:/Ggithub%20&%20Live%20Server/isp-management/app/Services/SidebarMenuService.php)):**
   - Reseller portal (`isResellerUser()`) ছাড়া বাকি সব tenant staff-এর জন্য `collector.php`, `technician.php`, `manager.php`-এ আলাদা বিভাজন না রেখে একক `config/menus/admin.php` থেকে মেনু রেন্ডার করা (অথবা `Dashboard` / `My Profile` ব্যতীত সব মেনু আইটেমে strict permission)।
   - `SidebarMenuService::userCanSee()`-এ permission-defined item-এর ক্ষেত্রে role-name bypass বন্ধ করা (`permissions` থাকলে কেবল `hasPermission()` পাস করলেই দেখাবে; আর যে মেনু সত্যিই সবার জন্য যেমন `Dashboard` ও `My Profile`, শুধু সেখানেই unconditional থাকবে)।
2. **`config/menus/admin.php` প্রতি Child Item-এ Explicit Permission:**
   - প্রতিটি parent ও child নোডে তার backend route-এর exact permission বসানো:
     - **Staff & HRM:** `Staff Directory` / `Operations Staff` / `Reseller Staff` (`staff.view`), `Attendance` (`staff.attendance` / `staff.view`), `Activity Logs` (`staff.view`), `Targets & Commission` (`staff.view`)।
     - **Network & Infra:** `MikroTik Routers` (`network.routers`), `NAS & RADIUS` (`network.radius`), `Internet Packages` (`network.packages`), `OLT Devices` / `ONU / ONT` (`network.olts_onus`), `IP Pools` / `Simple Queues` / `VLANs` (`network.ip_pools` বা `network.routers`), `Network Map` (`network.olts_onus`, `network.routers`)।
     - **Billing & Payment:** `Billing Catch-Up` / `Due Invoices` / `Paid Invoices` (`billing.invoices`), `Collector Collections` / `Cash Handover` (`billing.collect` / `billing.cash_handover`), `Reseller Billing` (`billing.wholesale`), `Gateway Payments` (`billing.gateways`), `Income & Expenses` (`billing.expenses`), `Accounts & Ledger` (`billing.ledger`)।
     - **Reports & Analytics:** প্রতিটি রিপোর্টের নিজস্ব `reports.*` permission।
     - **Helpdesk & Support:** প্রতিটি সাব-মেনুতে `support.tickets`, `support.field_jobs`, `support.installations`, `support.escalations`, `support.sla`।
     - **Settings & Admin:** প্রতিটিতে নিজস্ব `settings.profile`, `settings.sms_gateway`, `billing.gateways`, `settings.automation`, `settings.backup`।
     - **User & Access Control:** `Permissions` (`settings.rbac`), `Roles` (`settings.rbac`), `Role–Permission Assignment` (`settings.rbac`), `Users` (`settings.rbac`), `Activity & Audit Trail` (`settings.audit_logs`)।
3. **Blade UI Role-Check প্রতিস্থাপন:**
   - [topbar.blade.php#L8-L11](file:///d:/Ggithub%20&%20Live%20Server/isp-management/resources/views/tenant/layouts/topbar.blade.php#L8-L11), [customers/index.blade.php](file:///d:/Ggithub%20&%20Live%20Server/isp-management/resources/views/tenant/customers/index.blade.php), [customers/show.blade.php](file:///d:/Ggithub%20&%20Live%20Server/isp-management/resources/views/tenant/customers/show.blade.php) এবং `staff/*.blade.php`-এ hardcoded `isCollector()` / `isTechnician()` চেকের বদলে `hasPermission(...)` ব্যবহার করা (`@if($authUser?->hasPermission('customers.edit'))`, `@if($authUser?->hasPermission('staff.create'))` ইত্যাদি)।

---

### Phase 5: ৪টি Access Control পেজ বাস্তবায়ন (`AGENTS.md` UI Standard সহ)
1. **Controller & Routes:**
   - `TenantRbacController`-এ `permissionsIndex()`, `assignments()` ও `updateAssignments()` (বা পৃথক `TenantPermissionController` / `TenantRoleAssignmentController`) যুক্ত করা।
   - `TenantUserController`-কে strict active-role validation ও secure password policy সহ আপডেট করা।
2. **Blade Views (`AGENTS.md` Rule 3–8):**
   - `resources/views/tenant/settings/permissions.blade.php` — System Permissions Catalog (search + module filter + `saas-table`)।
   - `resources/views/tenant/settings/rbac.blade.php` — Roles Management (Role তৈরি, নাম, বিবরণ, status, user count + Assign Permissions অ্যাকশন)।
   - `resources/views/tenant/settings/rbac_assignments.blade.php` — Role–Permission Assignment (Role selector + module-grouped permission toggle + diff summary + Save)।
   - `resources/views/tenant/users/index.blade.php` — Users Management (Login account CRUD, status, password reset, অনুমোদিত active role assignment)।
   - সব user-facing স্ট্রিং `lang/bn.json` ও `lang/en.json`-এ যোগ করা।

---

## ৪. যাচাইকরণ ও নিরাপত্তা পরীক্ষা (Verification Checklist)

বাস্তবায়ন শেষে নিচের পরীক্ষাগুলো চালিয়ে যাচাই করা হবে:
1. **Automated Feature Tests (`php artisan test`):**
   - `staff.view`-যুক্ত user `POST /admin/staff`, `PUT /admin/staff/{id}`, `DELETE /admin/staff/{id}`, `reset-password`, `toggle-status`-এ `403` পায়।
   - `isp_manager` বা custom user `POST /admin/staff` বা `/admin/users`-এ `'role' => 'isp_admin'` / `'owner'` পাঠালে validation error (`422`) বা `403` পায়।
   - `settings.profile` আছে কিন্তু `settings.rbac` নেই এমন user `/admin/settings/permissions`, `/admin/settings/rbac`, `/admin/settings/rbac/assignments`, `/admin/users`-এ `403` পায়।
   - `tenant_id` ছাড়া বা অন্য tenant-এর `reseller_id`/`user_id`/`role_id` অ্যাক্সেস করলে কখনো `Tenant::first()` বা অন্য tenant-এর ডেটা পাওয়া যায় না (`403`/`404`)।
   - Collector/Technician role-এর permission DB থেকে প্রত্যাহার করলে `hasPermission()` তাৎক্ষণিক `false` দেয় এবং sidebar মেনু ও route উভয় জায়গা থেকেই ব্লক হয়।
   - Custom role-এ যেকোনো permission যোগ করলে তাৎক্ষণিক sidebar-এ ওই মেনুটি দেখা যায় এবং route-এ ঢোকা যায়।
   - `Permissions`, `Roles`, `Role–Permission Assignment`, ও `Users` ৪টি পেজের সম্পূর্ণ CRUD ও assignment flow কাজ করে।
2. **Laravel & Build Checks:**
   - `php artisan route:list` যাচাই
   - `php artisan view:cache` পাস
   - `git diff --check` পাস
