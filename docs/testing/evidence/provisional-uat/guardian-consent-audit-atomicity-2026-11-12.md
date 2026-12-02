# Guardian reminder-consent audit and atomicity

**Date:** 12 November 2026  
**Target:** isolated exploratory UAT PostgreSQL and synthetic guardian records

`POST /api/provisional-uat/patients/{patient}/reminder-consent` now records actor, patient/guardian identifiers, and before/after consent states in `administrative_audit_events`, in the same transaction as the guardian update. The event intentionally omits guardian name and phone.

The regression verifies: an authorized synthetic consent change is audited; contact details do not appear in audit changes; a trigger rejecting the audit insert causes HTTP 500 and rolls back the consent mutation; and a guardian belonging to a different patient remains unchanged on a cross-patient ID attempt. Focused regression passes **1 test / 11 assertions**. The full Provisional API suite passes **56 tests / 860 assertions**; the full Laravel suite passes **146 / 3,979 assertions / 50 identity-gated skips**.

Shared staging and production were not used or changed. The 50 gated tests continue to pass separately across six named disposable PostgreSQL databases (50/458). The aggregate test command still reports those 50 as skipped because each group requires a distinct database identity.
