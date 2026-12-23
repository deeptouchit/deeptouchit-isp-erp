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

Status: **PENDING**

Real run সম্পন্ন করার পর এখানে legacy result, parallel result, differences এবং acceptance decision যোগ করতে হবে। OLT ID 2-এর remote record ও live connectivity সফলভাবে যাচাই না হওয়া পর্যন্ত real acceptance দাবি করা যাবে না।

## Acceptance rule

Real OLT-এ অন্তত একাধিক successful read-only shadow pass, zero unexplained mismatch, এবং failure/incomplete response behavior যাচাই না হওয়া পর্যন্ত HSGQ traffic switch করা যাবে না।
