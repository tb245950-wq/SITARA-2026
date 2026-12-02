# Provisional UAT route authorization matrix

**Original matrix date:** 11 November 2026 · **Route inventory rechecked:** 12 November 2026  
**Source:** `php artisan route:list --path=api/provisional-uat --json` in the isolated PostgreSQL UAT backend  
**Current total:** 73 route definitions

**Focused rerun (12 November 2026):** the current Provisional Operations API and Clinical Operations feature classes pass **78 tests / 1,083 assertions**. See [object authorization focused rerun](object-authorization-focused-rerun-2026-11-12.md).

## Route families

| Access family | Routes | Expected access | Evidence |
|---|---:|---|---|
| Public synthetic registration and resumable drafts | 5 | Local loopback only; registration endpoints have their own rate limit; draft reads/updates/deletes also require the opaque resume token | `ProvisionalOperationsApiTest`: public submission, draft save/resume/update/expiry/discard; `Uat-I-079` browser journey in the Playwright suite |
| Clinic-admin-only | 49 | Authenticated active clinic admin; synthetic object namespace enforced | 48 admin-only routes are exercised by `administrative_endpoints_reject_practitioner_roles_across_module_boundaries` (15 reads and 33 mutations; both clinical roles); patient contact editing has a separate admin-only and DEMO-scoped regression |
| Practitioner, own-account, or general help | 19 | Authenticated user with role-appropriate scope; object ownership/assignment checked per endpoint | Tests below cover the scoped data and mutations; general role coverage is described in the scenario and execution matrices |

The 19 scoped routes consist of 8 clinical template/appointment/document routes; 2 appointment list/attendance routes; 2 patient directory/detail routes; 2 own-profile routes; 4 own-notification routes; and 1 help route. Route inventory totals are method-specific: a `GET|HEAD` entry counts as one route definition. The current 73-route count is 5 local-loopback routes, 49 clinic-admin routes, and 19 role-scoped/own-account routes.

## Object-boundary evidence

- Practitioner appointment list and attendance are assignment scoped; another practitioner receives an empty list and a denied attendance write for an appointment outside their assignment.
- Patient list/detail require an active, verified synthetic practitioner and an effective assignment for a synthetic service; both therapist and psychologist scope cases are covered.
- New patient-practitioner assignments require the patient's synthetic service enrollment and the practitioner's synthetic qualification to be effective on the assignment start date; an expired enrollment is rejected without mutation (see `assignment-enrollment-range-regression-2026-11-11.md`).
- Duplicate active patient-service enrollment requests return 409 without creating duplicate enrollment or event rows; requests for the same patient are serialized before insertion (see `duplicate-enrollment-conflict-regression-2026-11-11.md`).
- Clinical document list/read/update/restore/simulated-sign/amend paths deny an unassigned practitioner; appointment, assignment, service, consent and synthetic-template bindings are checked before draft creation.
- Guardian consent rejects a guardian ID belonging to another patient; notification reads are actor scoped; assignment history and administrative history omit other practitioners' records.
- Registration association accepts only a pending registration that has a matching `uat_registration_details` record from the synthetic intake and a `DEMO-UAT-*` candidate. A regression rejects a pending registration outside the UAT intake and confirms that no patient association was written.
- Import rollback refuses a patient linked to package, invoice, registration, RM, assignment/enrollment history, appointments, consents, clinical documents, guardians, reminders, or administrative history.

## Remaining authorization limits

This is route-family and high-risk object-boundary evidence, not a formal proof over every possible state combination or every future schema relationship. Continue extending object-level tests when new resources or routes are added. Shared staging and production do not register these provisional UAT routes.
