# HSGQ Shadow Comparison Report

## Scope

এই report-এ HSGQ-এর বর্তমান legacy sync summary এবং parallel `HsgqDriver` plan-এর comparison evidence রাখা হবে। Shadow comparison কোনো database write বা production traffic switch করবে না।

## Fixture comparison

Sanitized fixture set:

- `tests/Fixtures/Hsgq/board_system.json`
- `tests/Fixtures/Hsgq/board_pon.json`
- `tests/Fixtures/Hsgq/onu_inventory.json`
- `tests/Fixtures/Hsgq/onu_state.json`
- `tests/Fixtures/Hsgq/pon_mac_table.json`

Comparison fields:

- sync success
- total ONU count
- online ONU count
- offline ONU count
- ONU identity
- status
- RX power
- distance
- learned Router MAC
- VLAN

Fixture comparison result: **PASS**

## Current test evidence

- HSGQ fixture/parser ও shadow comparison test pass হয়েছে।
- Existing HSGQ feature regression pass হয়েছে।
- Production database write করা হয়নি।
- Production traffic switch করা হয়নি।

## Real OLT shadow run

Target: `/admin/network/olt/2`

Status: **FAILED — mismatch detected**

Remote read-only shadow run সম্পন্ন হয়েছে। OLT ID 2-এর record ও HSGQ connectivity যাচাই হয়েছে।

প্রথম run-এ `board?info=pon` endpoint timeout হওয়ায় parallel result zero এসেছিল। দ্বিতীয় run-এ endpoint response পাওয়া গেছে, কিন্তু status mismatch হয়েছে:

| Field | Legacy | Parallel |
|---|---:|---:|
| Total ONU | 167 | 167 |
| Online ONU | 157 | 156 |
| Offline ONU | 10 | 11 |

Unexplained difference: ১টি ONU-এর online/offline state। এটি production data change নয়; shadow command-এ `write_performed: false` ছিল।

## Acceptance rule

Real OLT-এ একাধিক successful read-only shadow pass, zero unexplained mismatch, এবং failure/incomplete response behavior যাচাই না হওয়া পর্যন্ত HSGQ traffic switch করা যাবে না। বর্তমান evidence অনুযায়ী HSGQ traffic switch **অনুমোদিত নয়**।
