# Identity-gated PostgreSQL suite rerun

**Date:** 11 November 2026. The databases below are dedicated disposable databases inside `sitara-exploratory-uat-postgres-1` on the isolated UAT private network. They contain only synthetic test data. The shared development, staging and production databases were not used. Database names and test counts are recorded for traceability.

| Test group | Disposable database | Migrations / setup | Result |
|---|---|---|---|
| Authentication + local staff help | `sitara_p3_e2bdd40cced5` | framework, auth | PASS — 19 tests / 117 assertions |
| Clinical template registry | `sitara_batch2_b0a4e7c1a131` | framework, auth, clinical | PASS — 5 / 27 |
| Patient RM | `sitara_32c_4235575ff11d` | framework, auth, admin, patient, clinical | PASS — 7 / 91 |
| Patient registration | `sitara_32d_7c37e02fbd08` | framework, auth, admin, patient, clinical | PASS — 15 / 201 |
| Database integrity | `sitara_p2_4bf67ede2410_migration` | framework | PASS — 3 / 16 |
| Infrastructure PostgreSQL/Redis/health | `sitara_foundation_40e5b40f95` | Empty disposable database; real UAT PostgreSQL and Redis services | PASS — 1 / 6 |

**Separate-gate total:** 50 tests / 458 assertions, all pass. Combined with the current UAT aggregate run (134 passed / 3,853 assertions), evidence spans 184 passing tests / 4,311 assertions. The aggregate command itself continues to show these 50 as skipped because the groups require distinct exact database identities; they passed when invoked on their required isolated databases.

**Setup correction:** the first RM disposable run used only framework/auth/admin/patient migrations. Six tests passed; one fixture-preservation check failed because the clinical registry tables were absent. Applied the clinical migration to that disposable database and reran the full RM class: 7 passed / 91 assertions. This was a test-database setup omission, not an application regression.

## Current-source rerun

The six groups above were rerun against their named disposable PostgreSQL databases after the latest source verification. Results again match: auth/help 19/117, clinical registry 5/27, RM 7/91, registration 15/201, integrity 3/16, infrastructure 1/6. **All 50 passed / 458 assertions.** Database-target and cluster-identity guards were supplied where required; transaction-backed groups rolled back test rows. These are explicit separate runs; the aggregate suite still reports the database-identity-gated groups as skipped.

## Current-source rerun — 12 November 2026

After the UAT backend update, all six groups were rerun in the same isolated PostgreSQL container using the database names and guards above. Results: auth/help 19/117, clinical registry 5/27, patient RM 7/91, registration 15/201, database integrity 3/16, and infrastructure/PostgreSQL/Redis health 1/6. **All 50 tests passed / 458 assertions.** The full Laravel aggregate still reports these 50 as skipped because each suite requires its own exact disposable database identity; the separate runs are explicit and passing.
