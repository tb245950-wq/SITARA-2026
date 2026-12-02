# Reminder synthetic-scope exit regression

**Date:** 12 November 2026 01:20 WIB  
**Database:** isolated PostgreSQL `sitara_full_uat_provisional`  
**Test:** `ProvisionalOperationsApiTest::test_queued_reminder_cannot_be_simulated_after_appointment_patient_leaves_demo_scope`  
**Result:** PASS, 1 test / 4 assertions.

The test queues a reminder against an attended synthetic appointment with an opted-in synthetic guardian, then changes the linked patient's identifier out of the `DEMO-UAT-*` namespace. Simulated delivery returns 404 and the reminder remains queued with no result or delivery actor. This verifies that a previously queued object's ID cannot bypass the live synthetic appointment scope check.
