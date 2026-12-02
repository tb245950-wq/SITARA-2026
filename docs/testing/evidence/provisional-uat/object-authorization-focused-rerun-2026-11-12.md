# Object authorization focused rerun — 12 November 2026

## Verification

Against the current source and isolated PostgreSQL test database:

```text
php artisan test --compact tests/Feature/ProvisionalOperationsApiTest.php tests/Feature/ProvisionalClinicalOperationsTest.php
Tests: 78 passed (1,083 assertions)
Duration: 13.23s
```

The run covers appointment list/history/attendance and cross-practitioner denial; synthetic patient detail and effective assignment scope; cross-patient guardian-consent rejection; clinical document create/read/update/restore/simulated-sign/amend scope; import dry-run/commit/rollback boundaries; invoice/payment/refund scope and bounds; package allocation/consumption/reversal scope; and reminder consent/template/simulation scope. Notification reads are scoped to the event actor. The broader admin route matrix separately denies 15 reads and 33 mutations to both clinical roles.

## Result and limits

No authorization regression failed in this run. This is focused regression coverage of named high-risk boundaries, not exhaustive IDOR verification over every object, role, state, and future route combination. Full QA and formal acceptance remain **PARTIAL** pending broader object-authorization and application-wide accessibility coverage. Local synthetic exploratory UAT remains **READY**. Real patient data, professional/legal signatures, actual payments, external message delivery, and shared staging or production remain outside this local build.

