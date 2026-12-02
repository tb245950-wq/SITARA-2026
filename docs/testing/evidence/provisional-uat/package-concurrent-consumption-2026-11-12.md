# Concurrent Package Consumption — 12 November 2026

## Risk checked

Two simultaneous requests must not consume the same attended appointment twice or push the package balance below zero.

## Regression

Two independent PostgreSQL workers call the real package-consumption controller for the same one-session synthetic package and attended synthetic appointment. Exactly one worker is accepted; the other is rejected. The ledger contains one allocation and one consumption, with a zero remaining balance and one consumption row for the appointment.

Attendance history is append-only, so the synthetic appointment and its attendance audit remain in the disposable test database after this concurrency case. Package ledger and package rows are cleaned up.

## Verification

- Focused concurrency case: **1 passed / 6 assertions**.
- Provisional API suite: **50 passed / 792 assertions**.
- Full isolated Laravel suite: **138 passed / 3,889 assertions / 50 database-identity-gated skips**.
- The 50 identity-gated tests have separate isolated PostgreSQL passes in the existing evidence record.
- Shared staging and production were not modified.
