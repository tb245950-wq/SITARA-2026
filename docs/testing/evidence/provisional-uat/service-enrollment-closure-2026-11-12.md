# Synthetic service-enrollment closure

**Date:** 12 November 2026  
**Environment:** isolated local PostgreSQL `sitara_full_uat_provisional`, synthetic fixtures only

Added the clinic-admin UAT endpoint `POST /api/provisional-uat/patients/{patient}/enrollments/{enrollment}/close` and connected it to the patient detail panel. The request binds both IDs, requires an effective-through date and a reason, accepts only a `DEMO-UAT-*` patient with a `SYN-UAT-*` service enrollment, and appends the actor and reason to `patient_service_enrollment_events`. Closing the service removes the assignment from new appointment options and the scheduler rejects a booking beyond the service end date; historical records remain available.

PostgreSQL regression passes as part of the focused API + clinical run: **71 tests / 982 assertions** (API 54/833, clinical 17/149). It verifies successful closure, required input, therapist denial, cross-patient enrollment-ID denial without changing the foreign enrollment, actor/reason history, and rejection of new appointment scheduling after closure. Full Laravel passes **144 tests / 3,948 assertions / 50 identity-gated skips**; all 50 gated cases have separate PostgreSQL passes.

Browser evidence: the child-registration-to-operations journey closes its newly created synthetic service enrollment through the patient UI and verifies the closed state. Full isolated Playwright passes **19/19 in 2.8 minutes**. Frontend typecheck and production build pass; Pint passes for changed PHP files.

The route is present only in the isolated opted-in local/test `*_provisional` route group. Shared staging and production were not changed.
