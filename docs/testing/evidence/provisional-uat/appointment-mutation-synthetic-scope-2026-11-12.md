# Appointment mutation synthetic scope — 12 November 2026

Inspection found appointment ID routes for attendance, reschedule, and cancellation fetched records by numeric ID before requiring the record to belong to the synthetic UAT dataset. The attendance recorder and appointment lifecycle services already had their own synthetic-scope guard, so requests were rejected before a write; the controller itself lacked the same early object scope.

All three handlers now load through the same synthetic appointment scope used by the operations feed, adding a controller-layer check before access checks, detail reads, and downstream service calls. A PostgreSQL regression creates both out-of-scope shapes and proves all three routes return 404 for each, with the appointment still scheduled and no attendance or administrative history event written.

Verification on the rebuilt isolated UAT backend: focused regression **1 test / 22 assertions**; full `ProvisionalOperationsApiTest` **54 / 845**; full Laravel suite **144 passed / 3,962 assertions / 50 database-identity-gated skips**. Shared staging/production were not changed.
