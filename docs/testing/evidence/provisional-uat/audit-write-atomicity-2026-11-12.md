# Synthetic creation and audit-write atomicity

**Date:** 12 November 2026, 04:15 WIB  
**Target:** isolated exploratory-UAT backend and PostgreSQL only

Package-catalog creation and reminder-template creation now persist their domain row and audit event inside one database transaction. The regression installs PostgreSQL triggers that deliberately reject writes to each corresponding audit table, attempts both creations through the API, expects HTTP 500, and verifies neither domain row remains.

Practitioner profile updates and qualification activation/deactivation now use the same atomic boundary. A PostgreSQL trigger rejects their audit write; the API returns HTTP 500 and the profile/qualification data remain unchanged (1 regression / 4 assertions).

## Verification

- Focused regression: **1 passed / 4 assertions**.
- Focused atomicity regression: **1 passed / 4 assertions**.
- Focused `ProvisionalOperationsApiTest`: **56 passed / 853 assertions**.
- Full Laravel: **146 passed / 3,970 assertions / 50 identity-gated skips**. The six gated PostgreSQL groups were rerun separately against the current source: **50 passed / 458 assertions**; see `gated-postgres-rerun-2026-11-11.md` for database identities and per-group details.
- Pint: **186 PHP files pass**.
- Full isolated Playwright: **19/19 passed in 2.8 minutes** against the rebuilt backend.
- `/api/health`: PostgreSQL and Redis `ok`; host UI returns HTTP 200.

Shared staging and production were not used or changed. The full-readiness decision remains **PARTIAL** while exhaustive object-level authorization combinations and additional viewport/focus-order coverage are open.
