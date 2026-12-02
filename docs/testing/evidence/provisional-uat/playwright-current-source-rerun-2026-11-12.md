# Exploratory UAT Playwright rerun

**Date:** 12 November 2026
**Target:** rebuilt isolated frontend/backend at `http://127.0.0.1:18088`; existing synthetic PostgreSQL/Redis retained
**Command:** `PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npx playwright test e2e/exploratory-uat-end-to-end.spec.ts` (from `frontend/`)
**Latest result:** PASS, 23/23 tests, 4.4 minutes (12 November 2026). This rerun used the local host after its frontend container was rebuilt; all 23 current scenarios passed.

Coverage includes child/adult registration and review, patient search/detail/contact edit, appointment scheduling/reschedule/cancel and attendance, practitioner lifecycle, therapist and psychologist draft flows, package allocation/expiry/consumption/reversal, reporting/CSV/help/activity, payment refund simulation, profile and notification settings, desktop/mobile serious/critical Axe and overflow checks, cross-role denial, and keyboard/focus order coverage.

The latest rerun verifies actual Tab traversal through the adult public-registration form's native date control to the next address field, followed by phone and return-home controls. It also traverses each of the seven clinical draft forms and checks keyboard focus visibility/order. Chromium does not expose individual internal date-segment focus as a DOM element; the check verifies the browser exits the date control and the next field visibly receives focus.

Package regression chooses an attended appointment whose patient and service match an active synthetic assignment and whose appointment has no prior consumption event. The UI reloads appointment choices for the selected patient and package service; the test selects the newly created catalog by server ID to avoid duplicate-label ambiguity. Contact editing verifies the browser workflow while the API regression confirms the canonical patient and UAT profile phones stay synchronized.

The full test uses synthetic UAT data only. The passing run includes workflows for registration, patient and practitioner management, appointments and attendance, therapist and psychologist drafts, packages, payment/refund simulation, reminder simulation, reporting/export, import/rollback, notifications/help, role denial and the documented responsive/accessibility/keyboard checks. Broader object-IDOR coverage and application-wide focus-order audit remain incomplete. Professional/legal signing, real payment processing, official RM issuance and external messaging remain outside the current verified scope. No shared staging or production resources were changed.

The psychologist history assertion was tightened to match both the unique observation content and its `Observasi` document-kind label. This prevents older case drafts containing the same observation text from being mistaken for the observation document when the persistent synthetic fixture is reused. The targeted regression passed 1/1, followed by the complete 23/23 browser suite. Frontend production build and Vitest also pass (48/48).
