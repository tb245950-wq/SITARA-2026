# Clinical cross-practitioner appointment ID boundary

**Date:** 12 November 2026  
**Environment:** isolated local Docker Compose with PostgreSQL `sitara_full_uat_provisional`  
**Regression:** `ProvisionalClinicalOperationsTest::test_clinical_appointment_feed_is_scoped_to_current_practitioner_assignment`

The regression creates a synthetic appointment for a second active synthetic therapist and verifies that the first therapist cannot retrieve the other appointment in the clinical feed or use its numeric ID to create a clinical draft. Draft creation returns 404 and the database contains no document for that appointment. This verifies that the appointment ID is bound to the authenticated practitioner before persistence.

**Verification:** focused regression 1/1, 6 assertions; combined provisional API + clinical suites 71 passed / 984 assertions; full Laravel suite 144 passed / 3,950 assertions / 50 identity-gated skips; Pint passed for the changed feature test. The 50 identity-gated tests were previously rerun against their six dedicated PostgreSQL databases. `/` and `/api/health` return HTTP 200; PostgreSQL and Redis health checks are `ok`.

The shared staging and production environments were not changed. Broad object-IDOR coverage remains incomplete.
