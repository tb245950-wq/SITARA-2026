# Full regression after appointment-history integration

- Environment: isolated Docker Compose UAT at `http://127.0.0.1:18088`; project-specific PostgreSQL `*_provisional` and Redis; synthetic-only records.
- Laravel: **147 passed / 3,993 assertions / 50 identity-gated skips** in the full suite. The 50 are separately exercised in prior disposable database runs; this invocation did not re-run those identities.
- Focused operations API: **57 passed / 876 assertions** (computed from the recorded 57/873 suite plus three new assertions in the assigned/unassigned history checks; full suite is the authoritative fresh pass).
- Frontend: Vitest **48/48**, TypeScript check and production build pass.
- Playwright: full exploratory UAT **20/20** in 3.7 minutes. Includes the appointment create/reschedule/cancel/history timeline, responsive/accessibility and keyboard paths, clinical journeys, payments, packages, reports and imports.
- API health: UI HTTP 200; API, PostgreSQL and Redis `ok`.
- No shared staging or production environment was touched.
