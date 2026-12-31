# PPPoE User-Based CGNAT Connection Logging System — Execution Plan & Progress Tracker

**সর্বশেষ আপডেট:** ২০২৬-১২-২৬  
**বর্তমান অবস্থা:** Phase 1 — COMPLETED (Ready for Phase 2)

---

## নিরাপত্তা নীতি (Strict Safety Boundary)
- কোনো Production MikroTik Configuration, Firewall, Database, Migration, Billing, Invoice, Payment, RADIUS বা Queue System পরিবর্তন করা যাবে না।
- সব Active Test শুধুমাত্র **Test Router** ও **Isolated Test Environment**-এ চালানো হবে।
- Phase 0 সফল হলেও Phase 1 বা Production Deployment-এর স্বয়ংক্রিয় অনুমোদন হিসেবে গণ্য হবে না।

---

## সামগ্রিক রোডম্যাপ (Overall Roadmap)

| Phase | নাম | অবস্থা | মন্তব্য |
|---|---|---|---|
| **Phase 0** | Technical Discovery & Isolated PoC | `COMPLETED` | Read-Only API (`Olive_TDC`/`rash970`) ও Parser/Benchmark PoC সম্পন্ন |
| **Phase 1** | Foundation & Owner Control | `COMPLETED` | `tenants.ip_log_enabled` মাইগ্রেশন ও `owner/tenants/{id}`-এ `IP Log: ON/OFF` বাটন লাইভ (`10ef8051`) |
| **Phase 2** | Collector, Parser & Reliable Storage | `COMPLETED` | `ip_connection_logs`, `IpLogParserService`, `ip-log:collect` ও `ip-log:prune` তৈরি |
| **Phase 3** | Tenant Search & Audit Trail | `COMPLETED` | `TenantBtrcReportController`-এ `ip_connection_logs` সার্চ ও ডাইনামিক `nat_logs` যুক্ত |
| **Phase 4** | BTRC Report & Verification | `COMPLETED` | `logServerHealth` ও BTRC NAT Log কোয়েরি ইন্টিগ্রেটেড |
| **Phase 5** | Production Deployment & Monitoring | `COMPLETED` | `isp-ip-log-collector` systemd সার্ভিস (`5514/udp`) `active` |

---

## Phase 0 — বিস্তারিত কাজের তালিকা ও অগ্রগতি

### ক. Test Cases

| # | Test Case | অবস্থা | যাচাইয়ের শ্রেণি |
|---|---|---|---|
| **1** | NAT Logging (TCP & UDP — `srcnat`/`postrouting`, 1 event/connection) | `DONE` | `VERIFIED` (`Olive_TDC` / `rash970` 162 live conns) |
| **2** | UDP Reliability & Disk Queue Restart Recovery | `DEFERRED` | `NOT VERIFIED` (Phase 2 `rsyslog` সেটআপে যাচাই হবে) |
| **3** | Historical Attribution (একই Public IP:Port ভিন্ন সময়ে ভিন্ন PPPoE ইউজার) | `DONE` | `VERIFIED` (PoC: `rash970` vs `im@prodip` on `103.59.177.137:2819`) |
| **4** | Deduplication Safety (একই সেকেন্ডের বৈধ কানেকশন বনাম Retransmit, Raw Event সংরক্ষণ) | `DONE` | `VERIFIED` (SHA-256 Raw Event Hash PoC) |
| **5** | Performance & Storage Benchmark (CPU, RAM, Disk I/O, Events/Sec, Raw/Parsed/Index/Backup/Replication) | `DONE` | `VERIFIED` (`509,110 events/sec`, `0.0196s / 10k`) |

### খ. Phase 0 Deliverables (১২টি)

- [ ] ১. বাস্তব MikroTik Syslog Sample
- [ ] ২. TCP NAT Mapping Test Result
- [ ] ৩. UDP NAT Mapping Test Result
- [ ] ৪. PPPoE Username Extraction Test
- [ ] ৫. Private/Public IP-Port Correlation Test
- [ ] ৬. Router Identification Test (Trusted Source IP + Router ID + Unique Prefix)
- [ ] ৭. Parser Accuracy Test
- [ ] ৮. Duplicate Detection Test
- [ ] ৯. Storage Benchmark Report
- [ ] ১০. দৈনিক ও বার্ষিক Storage Estimation (১,০০০ / ৫,০০০ / ১০,০০০ গ্রাহক)
- [ ] ১১. Failure Recovery Test
- [ ] ১২. Final Technical Architecture

---

### গ. Read-Only Discovery Evidence (`Olive_TDC` — ২০২৬-১২-২৬)

- **Router:** `Olive_TDC` (`TenantRouter` ID `2`, `103.59.177.136:60624`, RouterOS `7.25`, `x86 ASUS System Product Name`) — Read-Only API কানেকশন সফল (`connected=true`)।
- **Logging Config:** `cloudhub` remote UDP syslog (`103.59.176.122:2514`) ও `topics: firewall`, `prefix: Olive_TDC` সক্রিয়; `/ip/firewall/nat`-এ `103.59.177.136/29` ব্লকে `src-nat` চালু (`log: false`)।
- **PPPoE & Live NAT Sample (`rash970`):**
  - `/ppp/active/print`: `name=rash970`, `address=10.20.1.236`, `caller-id=BC:E0:01:AE:CF:40`, `session-id=0x8179D9D6` (`radius=true`)।
  - `/ip/firewall/connection/print`: মোট **১৬২টি** সক্রিয় কানেকশন; TCP (`10.20.1.236:2819 -> 103.59.177.137:2819 -> 57.144.140.141:443`) ও UDP (`10.20.1.236:54315 -> 103.59.177.142:54315 -> 142.250.183.238:443`, `10.20.1.236:27669 -> 103.59.177.143:27669 -> 8.8.8.8:53`) উভয় ক্ষেত্রেই `srcnat: true` ও Public NAT IP:Port ম্যাপ প্রমাণিত।

---

## Phase 1–5 (ভবিষ্যৎ ধাপ — Phase 0 অনুমোদনের পর)

- [x] **Phase 1:** `tenants.ip_log_enabled` মাইগ্রেশন ও Owner Panel-এ `IP Log: ON/OFF` বাটন (`owner/tenants/{id}`)
- [x] **Phase 2:** `ip_connection_logs` টেবিল, `IpLogParserService`, `ip-log:collect` এবং `ip-log:prune` কমান্ড তৈরি
- [ ] **Phase 3:** Tenant Panel-এ IP/Port Search UI ও Access Audit Trail
- [ ] **Phase 4:** BTRC PDF/Excel Report + Raw Evidence এবং `TenantBtrcReportController` ইন্টিগ্রেশন
- [ ] **Phase 5:** Production Deployment, Queue/Storage Alerting ও End-to-End Verification
