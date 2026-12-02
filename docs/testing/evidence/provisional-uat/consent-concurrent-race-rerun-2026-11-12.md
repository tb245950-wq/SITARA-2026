# Reminder consent concurrency regression — 12 November 2026

**Target:** isolated synthetic UAT PostgreSQL at `127.0.0.1:18088`.

## Change and race test

Consent mutations and simulated delivery lock the same guardian row inside PostgreSQL transactions. A new two-process regression makes an independent worker acquire the guardian row lock, store an opt-out, and hold the transaction while the delivery endpoint attempts to simulate dispatch. The endpoint waits for the lock, sees the committed opt-out, returns HTTP 409, and leaves the reminder queued. It passes **1 test / 7 assertions**.

## Verification

- Reminder-focused PostgreSQL suite: **4 tests / 34 assertions passed**.
- Focused provisional API + clinical suites: **62 passed / 894 assertions** (API: 47 / 772; clinical: 15 / 122).
- Full current-source Laravel suite: **135 passed / 3,860 assertions / 50 database-identity-gated skips**. The 50 gated cases have separate isolated PostgreSQL passes, documented in `gated-postgres-rerun-2026-11-11.md`.
- Laravel Pint passes for the modified controllers, API tests, and concurrency worker.
- Full exploratory Playwright run on 11 November: **18/18 passed in 2.7 minutes**; application code has not changed since that run.
- UAT root and API health checks return HTTP 200; PostgreSQL and Redis report `ok`.

The concurrency test cleans up its committed synthetic fixtures. Shared staging and production were not accessed or changed. Reminder and payment flows remain simulations with no external delivery or money movement.
