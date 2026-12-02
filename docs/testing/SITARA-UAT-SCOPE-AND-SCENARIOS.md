# SITARA UAT Scope and Scenario Draft

**Status:** Historical candidate-scope baseline (9 November 2026); current status is in the linked readiness/execution reports below.
**Prepared:** 9 November 2026 (Asia/Jakarta)
**Execution target:** isolated local UAT environment with disposable PostgreSQL and synthetic identities only.

**Current update (12 November 2026):** The original limited appointment/attendance implementation has since expanded into an isolated full exploratory build across registration, patients, practitioner management, appointments/attendance, therapist/psychologist synthetic drafts, packages, simulated payments, reminders, reports, CSV import, profiles and notifications. Current verification is 23/23 Playwright scenarios, 151 backend tests / 4,049 assertions (50 purpose-database tests separately gated), and 48/48 frontend tests. The dated scenario rows and initial “Current readiness decision” below preserve the original 9 November baseline; use [current UAT execution matrix](SITARA-UAT-EXECUTION-MATRIX.md) and [full readiness report](../reports/SITARA-FULL-EXPLORATORY-UAT-READINESS.md) for present status. Overall readiness remains PARTIAL for broader object-IDOR and application-wide accessibility review plus JMC policy/legal/clinical/financial/external integration decisions. No real data or shared staging/production is in scope.

This document defines a safe candidate scope for preparing operational UAT. It does not approve operational or clinical policy, does not authorize use of real patient data, and does not authorize deployment of provisional appointment or clinical mutations to shared staging. The supplied JMC UI references guide layout only.

## UAT boundary

### In scope for isolated engineering verification

- Synthetic patient, practitioner, service, enrollment, assignment, consent, and appointment fixtures.
- Appointment creation, overlap prevention, rescheduling, cancellation, attendance, and reasoned attendance correction.
- Assignment-scoped object authorization and cross-practitioner denial.
- Clinical draft persistence against an approved synthetic template/version, consent gate, version digest, and append-only audit.
- Local-only typed API and UAT screen for appointment creation/listing, overlap rejection, attendance entry, rescheduling, and cancellation, behind a synthetic-only gate.

### Out of scope

- Real patient or production clinical data; promotion of registrations into patients; changing the official RM gate.
- Shared-staging or production mutations, signing, amendment, export, instrument scoring, or FORM-015.
- Payments, WhatsApp delivery, package ledger, and any feature without a released interface/API contract.
- Treating this draft or any provisional behavior as JMC approval.

## Candidate scenario matrix

These IDs are local engineering scenario IDs, not the official JMC UAT IDs. Replace or map them to the approved JMC script before formal UAT.

| ID | Role / area | Scenario | Expected result | State |
|---|---|---|---|---|
| UAT-OP-01 | Admin / patient context | Open synthetic active service assignment through the local lab | Assignment choices are synthetic-only; UI displays administrative schedule fields | Local browser flow passed; API test passed |
| UAT-OP-02 | Admin / scheduling | Create an appointment from an active synthetic assignment | Appointment is linked to the selected synthetic patient, service, practitioner, and assignment | Local browser flow passed; API test passed |
| UAT-OP-03 | Admin / scheduling | Submit an overlapping booking | Conflict is rejected; no second booking is created | Local browser flow passed; concurrency service test passed |
| UAT-OP-04 | Admin / scheduling | Attempt a booking outside configured availability or above configured capacity | Booking is rejected; no clinic hours are inferred | Backend service test passed; UI scenario not run |
| UAT-OP-05 | Admin / appointment lifecycle | Reschedule an appointment with a reason | Original appointment remains linked to a replacement and lifecycle events are recorded | API test passed; browser scenario not run |
| UAT-OP-06 | Admin / appointment lifecycle | Cancel without reason, then with reason | Missing reason is rejected; reasoned cancellation is recorded | API test passed; browser scenario not run |
| UAT-OP-07 | Therapist / attendance | Record attendance on assigned synthetic appointment | Attendance is recorded only within the assigned practitioner scope | Local browser flow passed; API test passed |
| UAT-OP-08 | Therapist / attendance | Correct attendance with a reason | Current value changes and an immutable before/after event is retained | API test passed; browser scenario not run |
| UAT-OP-09 | Admin / session history | Try to add a clinical payload or an unknown field to an administrative event | Payload is rejected; no clinical content enters administrative history | Service test passed |
| UAT-CL-01 | Therapist / clinical draft | Create a draft with active assignment, enrollment, current consent, and approved synthetic template | Draft is saved with author, patient/service context, version sequence, digest, and audit event | Service tested in isolated PostgreSQL; UI/API pending |
| UAT-CL-02 | Therapist / clinical security | Attempt draft access with a different practitioner or after assignment revocation | Access is denied; no document content is returned | Service access tests passed; UI/API pending |
| UAT-CL-03 | Therapist / clinical validation | Try to save without current consent, with an unapproved template, or with an unknown schema field | Request is denied and no draft/version/audit mutation is committed | Consent/template/schema service tests passed; UI/API pending |

## Entry and exit criteria

### Entry criteria for a controlled UAT session

1. JMC maps and approves the scenario IDs, participating roles, synthetic accounts, and expected results.
2. Typed backend APIs and frontend workflows exist for every in-scope scenario; readiness-only screens do not count as an operational workflow.
3. Any shared-staging deployment has a separately reviewed authorization and release scope. Current task instructions prohibit deploying provisional appointment and clinical mutations to shared staging, so current evidence supports isolated verification only.
4. Fresh disposable database, migration/reapply evidence, repeatable synthetic seed data, and a cleanup procedure are documented.
5. Test users cannot access real patient data; each API enforces role and object-level scope server-side.

### Exit criteria

- All approved in-scope scenarios pass with retained evidence and no open security/data-integrity blocker.
- Negative authorization, overlap/concurrency, correction, consent, template, and schema-validation paths pass.
- Frontend error/loading/empty/success states and keyboard/responsive behavior are checked.
- Results are classified separately as isolated local, shared staging, not tested, or blocked.
- JMC records acceptance or rejection. Engineering test success alone does not mark business decisions approved.

## Current readiness decision

**Limited local engineering UAT passed; NOT READY for formal JMC UAT or shared staging.** One end-to-end browser scenario passed with synthetic fixtures: admin schedules, an overlap is rejected, and the assigned therapist records attendance. Fifteen backend tests / 69 assertions also passed. Reschedule/cancel are covered through API tests only. Clinical draft scenarios remain service-level tests with no connected clinical UI/API. The route is absent when booted with `APP_ENV=staging`; no shared-staging mutation was made. JMC must approve scope and policy before formal UAT.

Related evidence: [Final engineering report](../reports/SITARA-FAST-TRACK-02-03-FINAL-ENGINEERING-REPORT.md), [QA matrix](SITARA-FINAL-QA-MATRIX.md), [JMC decision register](../reports/SITARA-JMC-FINAL-REMEDIATION-AND-VERIFICATION.md).
