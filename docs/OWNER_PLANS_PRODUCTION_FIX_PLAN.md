# Owner Plans (`/owner/plans`) — Production-Grade Fix & Enforcement Plan

**তারিখ:** ২৯ ডিসেম্বর ২০২৬  
**লক্ষ্য:** সব `P1–P12` প্ল্যানে প্রতিটি ফিচার (`Active / Inactive` টগলসহ) নিরাপদভাবে ডিফাইন, অডিট-লগড এবং ব্যাকএন্ডে **Fail-Closed**ভাবে এনফোর্স করা—কোনো লাইভ প্ল্যান ডেটা নষ্ট না করে।

---

## ধাপ ১: কন্ট্রোলার, সার্ভিস ও নিরাপত্তা ফিক্স (`Batch 1`)
1. **`app/Http/Controllers/Owner/OwnerPlanController.php`:**
   - `store()`-এ মিসিং `badge_text` ভ্যালিডেশন (`nullable|string|max:50`) যুক্ত করা।
   - `store()` ও `update()`-এ `is_popular`, `allow_radius`, `allow_wireguard`, `allow_snmp_monitoring`-এর `$request->has()` বদলে **`$request->boolean()`** ব্যবহার।
   - `slug` ডুপ্লিকেট রোধে `rand(100, 999)` বাদ দিয়ে ডিটারমিনিস্টিক ইউনিক লুপ।
   - `store()`, `update()` ও `seedDefaults()`-এ **`TenantAuditService`** অডিট লগ যুক্ত।
   - `destroy()`-এ `DB::transaction()` + `lockForUpdate()` সুরক্ষা।
   - **`seedDefaults()` নন-ডেস্ট্রাক্টিভ করা:** `updateOrCreate` বদলে **`firstOrCreate`** ব্যবহার—যাতে কখনো লাইভ প্ল্যানের দাম, কোটা বা `Active/Inactive` টগল ওভাররাইট না হয়।
2. **`app/Services/Billing/PlanQuotaService.php`:**
   - `FEATURE_MAP`-এ **`whatsapp_gateway`** (`allow_whatsapp_gateway`) যুক্ত।
   - `hasFeature()`-কে **Fail-Closed** করা: অজানা ফ্ল্যাগ বা `saas_plan_id = null` হলে `false` রিটার্ন করবে।
3. **`resources/views/owner/plans/show.blade.php`:**
   - `Resource Quotas`-এ **`WhatsApp Daily Limit`** এবং `Feature Entitlements`-এ **`WhatsApp Gateway`** ব্যাজ দেখানো।
4. **`resources/views/owner/plans/index.blade.php`:**
   - `Sync P1-P12` বাটনের নেটিভ `confirm()` সরিয়ে **SweetAlert (`Swal.fire`)** ব্যবহার।

---

## ধাপ ২: ফিচার গেট এনফোর্সমেন্ট (`Batch 2`)
- **`WhatsAppGatewayService::isPlanAllowed()`** → একক সোর্স **`PlanQuotaService::hasFeature($tenant, 'whatsapp_gateway')`** ব্যবহার করবে।
- **SNMP (`allow_snmp_monitoring`), WireGuard (`allow_wireguard`), Admin/Customer Mobile App (`allow_admin_mobile_app` / `allow_customer_mobile_app`):** বিদ্যমান প্রাসঙ্গিক কন্ট্রোলার/এন্ডপয়েন্ট যাচাই করে যেখানে নিরাপদে বসানো যায়, সেখানে `PlanQuotaService::hasFeature()` গেট যুক্ত করা হবে (এবং যেখানে আলাদা কন্ট্রোলার/অ্যাপ রাউট এখনো নেই, তা অডিট রিপোর্টে স্পষ্টভাবে উল্লেখ করা হবে)।

---

## ধাপ ৩: যাচাই, ডিপ্লয় ও চূড়ান্ত অডিট রিপোর্ট (`Batch 3`)
- সব পরিবর্তিত PHP ফাইলে `php -l`, `git diff --check`।
- কেবল সম্পর্কিত ফাইল কমিট ও `origin/main`-এ পুশ।
- লাইভ `tithidigital-live`-এ ডিপ্লয়ড `HEAD`, `view:cache`, `route:cache`, `config:cache`, HTTP smoke check (`tithidigital.com` ও `isp.deeptouchit.com`) যাচাই।
- লাইভ ডাটাবেজের প্ল্যান ডেটা **অক্ষত** রেখে চূড়ান্ত অডিট রিপোর্ট প্রদান।
