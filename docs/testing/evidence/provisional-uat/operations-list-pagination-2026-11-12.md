# Operational list pagination — 12 November 2026

## Change

The exploratory UAT hub now reads and displays server pagination metadata for Practitioners, Packages, Invoices, and Reminders, and provides Previous/Next controls. Practitioner search resets to page one. Patient assignment choices now come from the server-filtered qualification options endpoint, independent of the practitioner directory page, so eligible staff do not disappear when the directory has more than 20 records.

## Verification

- `npm run typecheck` — passed.
- `npm run build` — passed.
- `PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npx playwright test e2e/exploratory-uat-end-to-end.spec.ts -g 'navigate operational lists beyond their first server page'` — 1 passed (7.9s). The UI journey supplied paginated synthetic responses for each list and verified page 1 → page 2 and disabled Next at the final page.
- PostgreSQL-backed regressions inserted 21 uniquely tagged synthetic rows per endpoint inside test transactions. Practitioners returns 20 rows on page one and the 21st on page two; Packages, Invoices, and Reminders each expose the 21st newly inserted record on page two. The assertions account for pre-existing synthetic rows in the local UAT database. Combined focused run: 2 tests / 24 assertions passed; Pint check passed for the feature test file.
- The isolated frontend and backend images were rebuilt and restarted; host `http://127.0.0.1:18088` returned HTTP 200, and backend/PostgreSQL/Redis/frontend containers were healthy.

## Scope

The browser journey verifies UI behavior against synthetic paginator responses and now covers assigning eligible practitioners despite directory pagination. Separate PostgreSQL regressions verify server pagination for all four lists. These checks do not establish exhaustive object authorization, data correctness beyond these paths, or full workflow readiness.

## Follow-up regression

A full 21-test Playwright rerun initially exposed a populated-database failure: the patient assignment selector was incorrectly sourced from the first 20 practitioner directory records. The UI now sources the selector from `/api/provisional-uat/patients/options?effective_on=...`, which returns all currently eligible synthetic practitioner/service pairs. The end-to-end child registration, enrollment, assignment transfer, and operations journey then passed. Focused backend suites pass Provisional API 59/900 and Clinical Operations 17/151; Vitest 48/48. Full UAT Playwright passes 21/21 in 3.4 minutes; full Laravel passes 149/4,017 with 50 identity-gated skips; focused API passes 59/900 and Clinical Operations 17/151. `npm run typecheck` and production build pass. `/api/health` reports PostgreSQL and Redis `ok`.
