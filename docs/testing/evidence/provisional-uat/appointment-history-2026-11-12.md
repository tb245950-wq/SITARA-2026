# Appointment history UAT evidence

- Scope: isolated local PostgreSQL `*_provisional` database with synthetic-only appointment rows.
- API: `GET /api/provisional-uat/operations/appointments/{id}/history` is behind Sanctum and the provisional UAT gate. The controller restricts lookup to synthetic patient, practitioner, service, assignment and then allows clinic admins or the assigned practitioner only.
- Response: append-only appointment event type, prior/current status, reason, timestamp, and actor name; no patient PII or external records are returned.
- UI: the appointment list can expand a lazy-loaded timeline with a loading state, empty state, actor, Jakarta-local time and recorded reason.
- Regression: `ProvisionalOperationsApiTest::test_appointment_history_is_available_only_inside_synthetic_access_scope` passes (1 test / 5 assertions), including synthetic access and non-existent/out-of-scope ID denial.
- Browser: `admin reschedules and cancels a synthetic appointment` passes; verifies the replacement appointment's created-by-reschedule and cancellation events and recorded reason.
- Shared staging/production were not touched.
