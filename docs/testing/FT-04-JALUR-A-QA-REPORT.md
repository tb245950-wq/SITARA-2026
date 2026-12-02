# SITARA FT-04 Jalur A — QA Report

**Run date:** 7 November 2026  
**Result:** PASS for the currently implemented and testable scope. This is internal QA only; it is not JMC UAT acceptance.

## Scope and isolation

- Browser UI tests used synthetic records. Six scenarios used intercepted synthetic API responses; the Admin Klinik end-to-end scenario used the running application against a disposable PostgreSQL 17 database.
- Backend integration suites used disposable databases whose names were guarded by the existing test harness. All were removed after verification. No staging/production service or database was used.
- One-use account passwords were supplied only through the test process environment. Playwright screenshots, traces, and video were disabled; the retained JSON report contains test outcomes only.
- Runtime versions: PHP 8.4.26 and PostgreSQL 17.11. Vitest, TypeScript, and production build ran under Node 22.23.3. Playwright and its Vite harness ran under the host Node 26.13.0; this is outside the frontend package's declared Node range and should be rerun under Node 22 in CI.

## Test matrix

| Area | Result | Evidence |
|---|---:|---|
| Admin Klinik browser flows: login/logout, list/detail/edit, validation, closed RM gate, pending intake | 2/2 passed | [Playwright JSON](evidence/ft04/playwright-e2e.json) |
| Terapis dashboard/catalog/preview, validation, unsaved state, FORM-015 blocked | 1/1 passed | [Playwright JSON](evidence/ft04/playwright-e2e.json) |
| Psikolog dashboard/catalog, FORM-006 unsupported, restricted instrument unavailable | 1/1 passed | [Playwright JSON](evidence/ft04/playwright-e2e.json) |
| Cross-role direct URL denial, responsive width, keyboard focus | 1/1 passed | [Playwright JSON](evidence/ft04/playwright-e2e.json) |
| Admin Klinik browser-to-API flow on disposable PostgreSQL | 1/1 passed | [Playwright JSON](evidence/ft04/playwright-e2e.json) |
| Expired-session recheck on focus and redirect from protected route | 1/1 passed | [Playwright JSON](evidence/ft04/playwright-e2e.json) |
| Backend regression excluding separately guarded database group | 81 passed, 1 skipped | PHPUnit output during run |
| PostgreSQL registration/audit/concurrency suite | 14 passed | `PatientRegistrationDatabaseTest` |
| PostgreSQL Patient/RM contract suite | 7 passed | `PatientRmDatabaseTest` |
| PostgreSQL clinical template registry suite | 5 passed | `ClinicalTemplateRegistryDatabaseTest` |
| PostgreSQL foundation/integrity suites | 4 passed | `InfrastructureTest`, `DatabaseIntegrityTest` |
| Frontend Vitest | 46 passed, 7 files | `npm test` in Node 22 container |
| TypeScript | Passed | `npm run typecheck` in Node 22 container |
| Production frontend build | Passed | `npm run build` in Node 22 container |
| Laravel Pint | Passed, 96 files | `vendor/bin/pint --test` |
| `git diff --check` | Passed | clean |

**Combined backend result:** 111 passed, 1 skipped, 1,349 assertions. The skipped regression item is the separately guarded real-infrastructure check; that check was then run on its required disposable PostgreSQL/Redis setup and passed.

## Security and side-effect findings

- Admin Klinik registration permission is enforced server-side. Terapis, Psikolog, and technical administrator are denied registration access by backend tests; direct cross-role workspace routes redirect in browser tests.
- CSRF was exercised through the real browser login and registration flow. Backend auth tests verified missing/invalid CSRF rejection, session rotation, logout invalidation, throttling, and default-deny authorization.
- Registration integration tests covered unauthorized and cross-role access, closed confirmation gate, idempotency, concurrent confirmation, audit immutability, and rollback behavior.
- Browser preview values remained in component memory; local/session storage remained empty and no clinical-document request was issued.
- The live disposable Admin intake created a pending registration only. Database inspection showed **0 patients, 0 RM records, and no clinical-documents table**. No appointment, payment, or clinical-document side effect occurred.
- No critical or high-severity security defect remains in the tested scope. RM issuance and clinical document workflows remain intentionally disabled.

## Defects fixed

1. Frontend Docker image excluded all of `docs/`, so its dynamic schema imports failed in image tests/build. The build context now includes only `docs/mapping/schemas/*.json`; the image Vitest and production build both pass.
2. Vitest discovered Playwright specs as Vitest tests. The shared Vite/Vitest configuration now excludes `e2e/**` from Vitest discovery.
3. Added Playwright E2E configuration and seven automated browser scenarios, including one real Admin Klinik flow against disposable PostgreSQL and expired-session handling.

No clinical API, clinical persistence migration, permission, RM activation, or form activation was added.

## Limitations and blockers before JMC UAT

- RM issuance remains closed pending the approved JMC RM format and required identity-field configuration.
- Clinical form previews are local-only draft previews. They do not create clinical documents or represent approved clinical workflows.
- FORM-015 remains blocked; FORM-006 remains unsupported for preview; restricted instruments remain unavailable.
- Most browser role/catalog scenarios use intercepted synthetic API responses; server-side security and registration behavior are covered by the separate PostgreSQL-backed Laravel suites.
- JMC still needs to complete UAT after implementation and internal QA. This report does not claim UAT readiness or acceptance.

## FT-04 status

**FT-04 Jalur A: PASS for tested existing features, with scope limits above.** The app is not ready for clinical UAT while FT-01 RM activation and FT-03 clinical workflow remain blocked.
