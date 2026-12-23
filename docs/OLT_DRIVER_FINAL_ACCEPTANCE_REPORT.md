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

Production `driver_key` switch এবং legacy branch cleanup এই report তৈরির পর controlled approval gate-এ থাকবে। UniMars live target না থাকায় UniMars activation করা যাবে না।
