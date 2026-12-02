# Report aggregation test stability at UTC midnight

**Date:** 12 November 2026 (Asia/Jakarta)
**Environment:** isolated exploratory-UAT Docker backend and synthetic PostgreSQL test transactions
**Scope:** stabilize the operational-report aggregation regression without changing report or appointment business logic.

## Finding

The aggregation test created an appointment with `now()->subHour()` and filtered the report by `now()->toDateString()`. When the suite ran shortly after 00:00 UTC, the appointment landed on the previous UTC date while the report period selected the new date. The request and synthetic-scope checks succeeded, but the report correctly returned no appointment for that date. This was test-fixture flakiness at the UTC day boundary, not a report API defect.

## Change

The test now freezes Carbon at `2026-11-12 12:00:00 UTC` before creating its appointment, payment and package ledger records. The assertion continues to verify changed appointment, attendance, service utilization, package movement/balance, verified-payment totals, and CSV data for a single selected date. Production report behavior and timezone policy are unchanged; timezone semantics remain subject to the documented JMC decision.

## Verification

- Rebuilt only the isolated backend image and recreated only the isolated backend service; synthetic PostgreSQL and Redis remained in place.
- Full backend command: `docker compose -f compose.exploratory-uat.yaml --env-file .local/exploratory-uat.env exec -T backend php artisan test --compact`.
- Result: **151 passed, 4,049 assertions, 50 database-identity-gated skips**; exit code 0.
- The 50 identity-gated cases have separate passing evidence across their dedicated disposable PostgreSQL database runs.
- Frontend full UAT Playwright: **23/23 passed in 4.0 minutes**; production build and Vitest **48/48** passed in the same source cycle.
- `/` and `/api/health` return HTTP 200; PostgreSQL and Redis health checks report `ok`.

No shared staging or production resources were touched. The remaining broad object-IDOR review and legal, clinical, financial, official-RM, and external-provider decisions remain open; this fix does not change the overall PARTIAL readiness disposition.
