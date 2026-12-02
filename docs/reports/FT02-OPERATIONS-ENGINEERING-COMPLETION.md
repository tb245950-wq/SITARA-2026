# FT-02 Operations Engineering Completion

**Date:** 2026-11-09 · **State:** IMPLEMENTED AND ISOLATED-TESTED PROVISIONAL FOUNDATION / NOT RELEASED · **JMC operational activation:** BLOCKED

## Scope and classification

FT-02 extends the previously deployed read-only readiness endpoint with a provisional operations domain in an additive migration. It separates authenticated users from verified practitioner identity, adds patient-service enrollment and patient-practitioner assignment history, appointments, attendance, and administrative session history. The schema cannot migrate unless running in `testing` or `local`, `SITARA_PROVISIONAL_DOMAIN_SCHEMA=true`, and database name ends with `_provisional`. There is no staging or production activation.

- **IMPLEMENTED:** additive PostgreSQL schema and Eloquent models for practitioner profiles, service enrollment, assignments, appointments, attendance, attendance correction events, administrative session history, consents, clinical documents, versions, and clinical audit.
- **IMPLEMENTED / TESTED:** effective-date service enrollment and assignment lifecycle services; assignment revoke keeps actor/time/reason and immutable events. Scheduling validates enrollment, assignment, service, dates and verified operational profile; a PostgreSQL advisory transaction lock serializes bookings by practitioner before conflict detection across duration + buffer. Reschedule/cancel create lifecycle events and preserve prior rows.
- **IMPLEMENTED:** attendance record/correction service requires a correction reason and appends immutable event history. Unique appointment key prevents duplicate current attendance.
- **IMPLEMENTED:** active patient/service enrollment partial unique index prevents duplicate active links.
- **NOT IMPLEMENTED / BLOCKED:** approved clinic operating hours, provider/resource availability, slot capacity, final status vocabulary, service eligibility policy and lifecycle authority. Configuration slots for availability/duration/buffer/capacity exist, but operating windows/capacity remain empty and no schedule is allowed in staging.
- **NOT IMPLEMENTED:** staging CRUD API endpoints and frontend write flows. The UI displays a readiness gate. No payment functions are enabled.
- **DEPLOYED (prior slice):** authenticated, no-store `GET /api/operations/readiness`; it includes no patient data and reports mutations disabled. Prior deployment smoke returned 200 for workspace screens and 401 for unauthenticated readiness.
- **NOT DEPLOYED:** provisional schema, scheduling/attendance mutations, patient relationships or any clinical persistence.

## Data model

See [SITARA-FINAL-DATA-MODEL.md](../architecture/SITARA-FINAL-DATA-MODEL.md). All relationships target existing patient, user, service catalog and approved-template metadata foundations. FK deletes are restrictive. Assignment and service enrollment preserve effective date ranges; assignment revocation captures actor/time/reason. Appointment rows identify patient, service, practitioner, assignment and creator. Administrative history has an explicit administrative event and metadata shape. PostgreSQL triggers prohibit update/delete on provisional attendance events, administrative history, clinical versions, and clinical audit events.

## API and UI matrix

| Surface | Current state | Gate |
|---|---|---|
| `GET /api/operations/readiness` | Implemented/deployed read-only status; authenticated workspace roles only | No patient data; `mutations_enabled=false` |
| Appointment list/create/reschedule/cancel | Not exposed | JMC scheduling lifecycle + service eligibility + assignment approvals |
| Attendance create/correct | Service exists for isolated tests; no route | JMC attendance vocabulary, correction authority and event rules |
| Patient-service relationship CRUD | Schema foundation only | JMC service catalog/eligibility and patient identity activation |
| Practitioner assignment CRUD | Schema foundation only | Verified practitioner source, RBAC, assignment and revocation approval |
| Admin/therapist/psychologist UI | Readiness screen only; not connected to operation APIs | The staging interface must remain gated until decisions are approved |
| Payments | Not changed | Independent finance approval required |

## Feature gate inventory

1. Schema: local/testing + explicit opt-in + `_provisional` database name.
2. Schedule and attendance services: same runtime gate; no HTTP exposure.
3. Practitioner eligibility: verified state plus operational-enabled flag; a workspace role alone is insufficient.
4. Assignment scope: active assignment must match patient, service, practitioner, and effective date.
5. Official RM: existing official gate unchanged; FT-02 schema does not allocate or change RM.
6. Staging operations: read-only readiness response only.

## QA status

The provisional PostgreSQL migration passed fresh apply, rollback, and reapply. Nine isolated PostgreSQL integration tests / 34 assertions passed, including true parallel overlapping bookings (one accepted, one rejected), configured availability/capacity, patient-to-appointment-to-attendance-to-clinical-draft flow, appointment reschedule, duplicate enrollment, attendance correction, template field validation, append-only audit and migration guard checks. The current selected backend regression run excluding protected `auth`, `database`, and `integration` groups passed 82 tests / 3,000 assertions. Frontend Vitest passed 46 tests; TypeScript/build, Pint for changed FT-02/03 PHP paths and `git diff --check` passed. Earlier staging E2E was 3 role checks; no appointment workflow E2E was run. Full matrix and test commands are in [SITARA-FINAL-QA-MATRIX.md](../testing/SITARA-FINAL-QA-MATRIX.md).

## Release decision

**NOT ready for JMC UAT or production.** Keep schema and APIs absent from staging. Release requires documented approval of decisions in the JMC remediation register, passing isolated PostgreSQL migration/rollback, authorization/IDOR and concurrency tests, integrated UI E2E, and a separately reviewed safe deployment plan.
