# SITARA Full Exploratory UAT Readiness

**Updated:** 12 November 2026 · **Environment:** isolated local Docker/PostgreSQL, synthetic identities and patients · **Disposition:** PARTIAL exploratory UAT build; not production/UAT acceptance sign-off.

The current module-by-module status, exact remaining gaps, evidence, and intentional external decision gates are maintained in the [engineering readiness report](../reports/SITARA-FULL-EXPLORATORY-UAT-READINESS.md). That report supersedes the historical baseline previously recorded in this file.

## Latest verification

- Latest full isolated Playwright suite: **23/23 passed in 4.0 minutes** against `http://127.0.0.1:18088` on 12 November 2026. Covers registration, appointments, practitioner management, therapist and psychologist workflows, packages, reporting, imports, simulated refunds, settings, accessibility, mobile layout, keyboard traversal, and cross-role access denial. Frontend production build and Vitest **48/48** also pass; UI HTTP 200 and API/PostgreSQL/Redis health are confirmed.
- Fresh backend rerun after audit atomicity fix: Laravel **146 passed / 3,970 assertions / 50 identity-gated skips**; focused provisional API **56 passed / 853 assertions**; audit failure rollback regression **1/4**. All 50 gated tests have separate passing evidence across six disposable PostgreSQL databases.
- Reminder-consent mutation now records actor and before/after state atomically, with no contact details in the audit. Trigger-based rollback and cross-patient guardian denial pass; focused Provisional API **56/860**, full Laravel **146/3,979 assertions / 50 identity-gated skips**.
- Latest browser rerun including full child/adult registration-step keyboard traversal: **20/20 passed in 3.6 minutes**. Vitest **48/48**, TypeScript and production build pass; Pint passes for all 186 PHP files. `/api/health` reports PostgreSQL and Redis healthy and the host UI returns HTTP 200.
- The 12 November 2026 source delivery is `/home/partrick/SITARA-exploratory-UAT-source-2026-11-12.zip`; verify authenticity/integrity with its `.sha256` sidecar using `sha256sum -c SITARA-exploratory-UAT-source-2026-11-12.zip.sha256`. The private local UAT credential file and runtime data are excluded from the archive.
- Patient detail now renders the synthetic administrative event timeline (event, result, service, practitioner, actor, time, and allowlisted metadata) instead of only a count. Rebuilt local containers; Pint passes and focused Provisional API suite passes **56/862 assertions**. Host UI and health return HTTP 200; PostgreSQL and Redis are `ok`.
- Public child/adult keyboard audit now tabs through every wizard step and review screen; it caught and fixed the hidden file input Tab stop. Focused test **1/1**, full Playwright **20/20 in 3.6 minutes**. Other screens/dialogs remain under review. See [registration keyboard evidence](evidence/provisional-uat/registration-full-step-keyboard-focus-2026-11-12.md).
- Targeted follow-up after attendance UI changes: therapist workflow passed with all five backend-supported states, missing correction reason rejection, reasoned correction to no-show and back to present, and clinical draft/version flow.
- Frontend TypeScript check and production build passed. API health reports PostgreSQL and Redis `ok`; local UI returns HTTP 200.
- Detailed attendance evidence: [clinical attendance UI rerun](evidence/provisional-uat/clinical-attendance-ui-rerun-2026-11-12.md).
- Audit-write atomicity: practitioner profile and qualification changes roll back if their audit record cannot be written; regression **1/4**. Package-catalog and reminder-template audit failures also roll back. See [audit atomicity evidence](evidence/provisional-uat/audit-write-atomicity-2026-11-12.md).
- Guardian reminder-consent changes are patient/guardian bound and audited atomically; **1/11** assertions cover failure rollback and cross-patient denial. See [consent audit evidence](evidence/provisional-uat/guardian-consent-audit-atomicity-2026-11-12.md).
- Appointment mutation scope: rebuilt isolated backend rejects out-of-dataset direct IDs for attendance, reschedule, and cancellation; focused PostgreSQL regression **1/22**. See [scope regression evidence](evidence/provisional-uat/appointment-mutation-synthetic-scope-2026-11-12.md).

## Execution boundary

- Use only the isolated local UAT stack and synthetic data for exploratory workflows. Shared staging and production are not activated or mutated by this build.
- Do not issue official RM values, create real patient/guardian records, make clinical decisions, or represent a simulated payment, signature, reminder, or import as a real transaction.
- Capture JMC corrections to flow, fields, and UI. Keep real-world policy and external integrations gated for the relevant JMC owners.

The build is available for supervised exploratory feedback on functioning synthetic paths. Full acceptance is still partial while broader object-level authorization and remaining module-specific QA are open; see the linked report for the exact list.
