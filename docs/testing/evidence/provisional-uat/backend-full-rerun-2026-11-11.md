# Isolated backend full-suite rerun — 11 November 2026

Environment: `compose.exploratory-uat.yaml`, local PostgreSQL 17 service, synthetic-only `sitara_full_uat_provisional`. The backend image was rebuilt from the current worktree before execution. No shared staging or production services were touched.

## Results

- Full `php artisan test`: **132 passed, 50 skipped, 3,847 assertions** (18.00 seconds). Skips are database-identity-gated feature suites; all six named PostgreSQL groups have separate successful evidence in `gated-postgres-rerun-2026-11-11.md`.
- Focused provisional suites: **59 passed, 881 assertions** (ProvisionalOperationsApiTest 44/759; ProvisionalClinicalOperationsTest 15/122; 9.76 seconds).
- The appointment-to-attended-session journey passed after its fixture was changed from a near-current-time appointment to a stable future daytime slot inside synthetic Jakarta availability.
- `php artisan route:list --path=api/provisional-uat --json`: 71 routes. The practitioner/admin boundary matrix now denies the complete admin-only route set while preserving the scoped practitioner appointment list, patient directory, and attendance operations.
- `GET http://127.0.0.1:18088/api/health`: service `ok`; PostgreSQL `ok`; Redis `ok`.

## Follow-up verification

After the expired-enrollment assignment fix, the rebuilt isolated backend full suite passes **134 passed / 50 identity-gated skips / 3,853 assertions** (14.85 seconds). Focused `ProvisionalOperationsApiTest` passes **46 tests / 765 assertions**; combined API and clinical suites pass **61 / 887**. The expired-enrollment and duplicate-enrollment regressions pass 1 test / 3 assertions each. Frontend TypeScript check, Vitest (**8 files / 48 tests**) and production build also passed. The browser suite passed **18/18 in 2.9 minutes** with all documented harness settings.

## Remaining limits

The aggregate run still reports 50 skips because those feature groups require distinct database identities. This is not an aggregate full-QA pass. Broad object-level authorization review, exhaustive screen accessibility/focus-order coverage, and real-world clinical/legal/financial/external integrations remain incomplete or intentionally excluded; see the readiness report and issue log.
