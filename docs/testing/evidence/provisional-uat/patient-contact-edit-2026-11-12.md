# Patient and guardian contact editing

**Date:** 12 November 2026  
**Target:** isolated local exploratory UAT at `http://127.0.0.1:18088`; synthetic PostgreSQL data only

- Added clinic-admin-only `PUT /api/provisional-uat/patients/{patient}/contacts`. It updates `patients.phone`, the UAT profile contact phone, and the optional primary guardian name, relationship, and phone in one transaction.
- The endpoint rejects non-`DEMO-UAT-*` patient IDs and practitioner roles. Before/after contact and guardian values are written to the audit stream.
- Backend regression: 1 test / 10 assertions, covering successful mutation and audit, out-of-scope 404 without audit, and practitioner 403.
- Browser journey: child registration, admin review, patient detail, edit patient/guardian contacts, save, reload, and verify persistence: 1 Playwright test passed (24.1 seconds).
- Full backend latest: 142 passed / 3,921 assertions / 50 identity-gated skips; focused provisional API + clinical: 69 passed / 955 assertions; Pint: 186 files passed.

The changes and evidence apply only to the isolated synthetic UAT environment.
