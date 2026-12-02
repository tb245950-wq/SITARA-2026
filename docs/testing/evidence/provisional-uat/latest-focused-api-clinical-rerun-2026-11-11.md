# Latest focused API and clinical rerun — 11 November 2026

- Target: isolated local exploratory UAT PostgreSQL via the rebuilt backend container.
- Command: `php artisan test tests/Feature/ProvisionalOperationsApiTest.php tests/Feature/ProvisionalClinicalOperationsTest.php`
- Result: **61 passed / 887 assertions** in 11.06 seconds (API: 46 / 765; clinical operations: 15 / 122).
- Added boundary coverage: assignments must start within an active patient-service enrollment; duplicate active service enrollment returns HTTP 409 and writes neither enrollment nor history event.
- Runtime health: `GET http://127.0.0.1:18088/api/health` returned HTTP 200 with PostgreSQL and Redis `ok`.
- Scope: isolated synthetic UAT only. No staging or production service was changed.
