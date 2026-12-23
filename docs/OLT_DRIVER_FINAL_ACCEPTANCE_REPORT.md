# OLT Driver Final Acceptance Evidence

এই report-এর comparison read-only rollback capture ব্যবহার করে করা হয়েছে। Legacy sync-এর database transaction rollback করা হয়েছে; production inventory write হয়নি।

## Current evidence

| OLT | Driver | Result | Notes |
|---|---|---|---|
| 2 | HSGQ | PASS | Power-state/status ও RX variance policy অনুযায়ী soft variance |
| 1 | VSOL | PASS | ৩টি learned-MAC live variance evidence হিসেবে রাখা |
| 3 | DN Optic | PASS | DN08EP; BDCOM নয়; optical pagination ও MAC mapping ঠিক করা হয়েছে |
| 4 | CoreLink | PASS | CoreLink protocol ও identity আলাদা |
| 5 | Legacy CGI | PASS | Missing/live optical fields soft variance হিসেবে report করা হয়েছে |
| — | UniMars | PENDING | Live database-এ UniMars OLT নেই |

## Hard acceptance gates

- endpoint response complete
- ONU identity parseable
- duplicate identity নেই
- production write ছাড়া comparison সম্পন্ন
- stale/new inventory variance report করা

## Activation status

Post-deployment smoke verification completed successfully:

- OLT 1 VSOL: 175 total, 164 online, 11 offline
- OLT 2 HSGQ: 167 total, 153 online, 14 offline
- OLT 3 DN Optic: 370 total, 344 online, 26 offline
- OLT 4 CoreLink: 22 total, 21 online, 1 offline
- OLT 5 Legacy CGI: 19 total, 14 online, 5 offline

All five active OLTs returned successful sync results. A historical authentication warning for OLT 3 on 2026-12-16 remains in the log; no new failure appeared during the post-deployment smoke runs. UniMars live target is still unavailable.
