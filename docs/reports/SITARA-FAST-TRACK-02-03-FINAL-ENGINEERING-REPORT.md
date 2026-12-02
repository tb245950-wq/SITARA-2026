# SITARA Fast Track 02–03 Final Engineering Report

**Prepared:** 9 November 2026 (Asia/Jakarta)  
**Repository:** `/home/partrick/SITARA`, branch `main`  
**Staging:** `https://stagging.sitaradev.my.id`  
**Final classification (updated 9 Nov 2026):** Limited local synthetic appointment + attendance engineering UAT **PASSED**. Formal JMC UAT and shared-staging release remain **NOT READY / NOT DEPLOYED** pending JMC policy approval and broader workflow verification.

## 1. Executive status

I continued FT-02 and FT-03 without treating UI screenshots or technical assumptions as JMC policy. The isolated implementation now has practitioner profiles and credential state, dated patient-service enrollment, dated patient-practitioner assignment/revocation, appointment schedule/reschedule/cancel, attendance/correction history, an administrative event allowlist, scoped consent checks, and clinical draft/version/audit foundations.

The new schema is an additive Laravel migration guarded by all three conditions: `APP_ENV=testing|local`, `SITARA_PROVISIONAL_DOMAIN_SCHEMA=true`, and a database name ending in `_provisional`. It was exercised only in a fresh PostgreSQL 17 container using a temporary in-memory data volume. No provisional migration or operational/clinical mutation endpoint was deployed to shared staging. No staging registrations were promoted; no patient, RM, appointment, attendance, payment, or clinical document was inserted.

The FT-02/03 interface work adds explicit server readiness blockers and routes for therapist session notes/evaluation and psychology documents. Those surfaces remain read-only, do not display fixtures, and do not call new clinical/appointment write APIs. This means backend foundations are ahead of frontend workflow integration; complete UI/API integration is still outstanding.

## 2. Delivery by area

### FT-02 operations

**Implemented and isolated-tested**

- Practitioner login is separate from practitioner identity and qualification status. Operational eligibility requires a verified profile and `operational_enabled=true`; a role string alone is insufficient.
- Patient-service enrollments and practitioner assignments have effective dates. Duplicate active patient/service enrollment is prevented by a PostgreSQL partial unique index. Assignment create/revoke and enrollment create/close produce append-only events.
- Appointment scheduling validates patient, active service enrollment, practitioner, assignment scope and effective dates. It serializes bookings for the patient and practitioner with PostgreSQL transaction advisory locks, then checks overlap using duration plus buffer. A true two-process conflict test accepted one request and rejected the other.
- Reschedule preserves the original appointment row, creates a replacement linked to it, and logs both events. Cancellation requires a reason. Attendance is unique per appointment; correction requires a reason and appends an immutable event.
- Administrative history is separate from clinical documents. An event and metadata-key allowlist rejects clinical payload keys and arbitrary long/multiline values. PostgreSQL prevents event update/delete.
- Appointment service enforces configurable weekly availability windows/time zone and practitioner overlap capacity when enabled; duration/buffer use configurable bounds. Configuration is disabled/empty by default, no clinic hours are inferred, and resource/room capacity remains unimplemented.

**Not implemented or not releasable**

- No appointment, attendance, enrollment, assignment, practitioner or patient-history HTTP CRUD API is registered. Services can only run under the isolated runtime gate.
- No real Admin/Terapis/Psikolog list/form workflow is wired to these services. Staging readiness is the only operational status surface.
- Waitlist, recurrence, room/resource scheduling, confirmed operating hours/capacity and final appointment transitions await JMC decisions.

### FT-03 clinical integration

**Implemented and isolated-tested**

- A draft document references Patient, optional appointment, practitioner profile, template version and current consent evidence.
- Draft creation requires an active, date-valid assignment, matching verified operational author, active patient/service enrollment, a current granted consent record and an approved/active/confirmed template version. FORM-015 is explicitly rejected.
- Draft content gets a version sequence and SHA-256 digest. PostgreSQL append-only triggers protect document versions and clinical audit records. Audit contains actor/event/result/time/reason/retention class, not clinical payload.
- Cross-practitioner clinical read access is denied, and access is denied once the assignment is revoked. No sign or amend method is present.

**Not implemented or not releasable**

- No patient-linked clinical API, persistence, signing, amendment or export is deployed to staging.
- Therapist and psychologist forms are not integrated with the draft service; supplied Figma/screenshots do not establish clinical field policies.
- Psychology-specific field masking, document-class permissions, guardian authority, reauthentication/co-sign, amendment semantics, audit-reader and retention rules remain pending.
- Isolated JSONB draft content is a technical test representation, not a safe store for real patient information.

### Patient, RM, payments and existing workflows

The FT-01 patient/RM foundation, registration flows, directory and admin reporting are documented in [FT01-JMC-UI-STAGING-DEPLOYMENT.md](FT01-JMC-UI-STAGING-DEPLOYMENT.md). The FT-01 deployment had **1,002 synthetic registrations, 0 patients and 0 RM records**. Registration confirmation, identity-field approval and RM-format approval were still `false / false / false`. This FT-02/03 work did not modify the official RM gate, patient records, payment behavior or production systems.

## 3. UI/API integration matrix

| Reference workflow | Current route/surface | API state | Status |
|---|---|---|---|
| Admin appointments/attendance | `/admin/appointments` | Read-only `/api/operations/readiness`; no record API | BLOCKED / gated |
| Admin patient detail and timeline | `/admin/patients/:patientId/report` | Existing administrative patient report; no operations timeline API | PARTIAL; staging has no Patient records |
| Therapist schedule and services | `/terapis/schedule`, `/terapis/services` | Read-only readiness only | BLOCKED / gated |
| Therapist notes/evaluation | `/terapis/session-notes`, `/terapis/evaluations` | Read-only clinical readiness only | BLOCKED / gated |
| Psychologist schedule/cases | `/psikolog/schedule`, `/psikolog/cases`, `/psikolog/cases/:caseId` | Read-only readiness only | BLOCKED / gated |
| Psychologist documents | `/psikolog/documents` | Read-only clinical readiness only | BLOCKED / gated |
| Patient registrations and directory | `/admin/registrations`, `/admin/patients` | Existing authenticated APIs | DEPLOYED / TESTED in prior FT-01 pass |
| Payments, WhatsApp, packages, exports | Existing preview/reference only | No new API integration | NOT IMPLEMENTED / separate decision gates |

Only the readiness client uses an operations API in these screens. It communicates actual blocker codes; it never presents synthetic fixture rows as patients. Typed clients and operational forms await API field/access contracts.

## 4. Data model / ERD

The complete provisional relationship graph and schema limitations are in [SITARA-FINAL-DATA-MODEL.md](../architecture/SITARA-FINAL-DATA-MODEL.md). New provisional tables:

- `practitioner_profiles`
- `patient_service_enrollments`, `patient_service_enrollment_events`
- `patient_practitioner_assignments`, `patient_assignment_events`
- `appointments`, `appointment_events`
- `appointment_attendance`, `appointment_attendance_events`
- `administrative_session_history`
- `patient_consents`
- `clinical_documents`, `clinical_document_versions`, `clinical_document_audit_events`

FKs point to existing `users`, `patients`, `service_catalog`, and template registry. Deletion is generally restrictive. Existing template metadata is preserved; the document references a template version rather than copying template definitions. Patient ID/RM rules, assignment policy, service eligibility, appointment/attendance business status, clinical content schema, consent classes and retention remain provisional.

## 5. API inventory and gates

| API/surface | Implementation | Gate/release state |
|---|---|---|
| `GET /api/operations/readiness` | Authenticated, throttled, no-store module/blocker metadata; no patient data | Read-only; previously deployed in FT-02 |
| Existing registration, patient directory/report APIs | FT-01 implementation | Staging deployed; RM activation closed |
| Provisional appointments, attendance, assignment, enrollment, history APIs | None registered | Not implemented; service layer only in isolated runtime |
| Clinical draft/read/sign/amend/export APIs | None registered | Not implemented; persistence service only in isolated runtime |

Feature gates:

1. Migration only runs in local/testing, with explicit opt-in and `_provisional` DB name. `down()` has the same guard.
2. Provisional services enforce the same runtime boundary; no route exposes them.
3. Practitioner actions require verified and operational profile plus dated object assignment.
4. Scheduling requires active patient/service enrollment and assignment; appointment conflicts serialize per practitioner.
5. Clinical draft requires current consent, approved template, active assignment/enrollment and author identity match.
6. RM issuance gate was not changed; all three FT-01 staging activation values remain closed.
7. Shared staging has readiness-only operational state. No payment API/functionality was enabled.

## 6. Security findings and limits

- User login is not treated as proof of professional qualification.
- Object access helpers bind to practitioner profile and active dated assignment; cross-practitioner tests deny access and revoke invalidates access.
- Server checks are inside transactional draft/scheduling logic; sensitive APIs have not been exposed over HTTP.
- Version, clinical audit, appointment lifecycle, attendance correction, assignment lifecycle and enrollment lifecycle events use append-only PostgreSQL triggers in the isolated schema.
- Administrative event metadata is allowlisted separately from clinical data.
- There is no approved field-level psychology policy, production consent basis, retention classification, audit-reader matrix or clinical export policy. Those gaps block any real patient use.
- New API CSRF/session tests are **not applicable yet** because there are no new HTTP mutation routes. Existing session/CSRF staging checks are prior FT-01/02 evidence only.

## 7. QA commands and evidence

The disposable test database was a new PostgreSQL 17 container on loopback with a temporary memory volume and database `sitara_provisional`; it contained only deterministic synthetic test identities. It did not use staging data.

| Validation | Result |
|---|---|
| Fresh migrations for framework/auth/admin/patient/template/provisional schema | PASS |
| Provisional migration rollback then reapply | PASS |
| `ProvisionalClinicalOperationsTest` | PASS — 9 tests / 34 assertions, including synthetic patient-to-appointment-to-attendance-to-clinical-draft flow and two-process schedule conflict |
| Backend selected regression: `vendor/bin/phpunit --exclude-group auth --exclude-group database --exclude-group integration` | PASS — 82 tests / 3,000 assertions |
| Protected auth group on its required disposable `sitara_p3_*` database | PASS — 19 tests / 117 assertions |
| Patient RM, patient registration, clinical template registry, and database integrity suites on their separate guarded disposable databases | PASS — 30 tests / 345 assertions total (7/91, 15/206, 5/32, 3/16) |
| Frontend `npm test` | PASS — 7 files / 46 tests |
| Frontend `npm run typecheck` | PASS |
| Frontend `npm run build` | PASS |
| Laravel Pint on FT-02/FT-03 code and tests | PASS |
| `git diff --check` | PASS |
| New feature workflow Playwright / responsive / accessibility audit | NOT RUN |
| Full suite as one invocation / `integration` group | NOT PASSING AS A SINGLE INVOCATION: the full suite on the FT provisional DB stops 24 cases at intentional database guards; purpose-specific auth and four database suites were then run separately and pass. Integration group remains unrun. |
| Current staging appointment/clinical workflow E2E | BLOCKED / no mutation route deployed |

The full QA matrix is [SITARA-FINAL-QA-MATRIX.md](../testing/SITARA-FINAL-QA-MATRIX.md). A separate [UAT scope and candidate scenario draft](../testing/SITARA-UAT-SCOPE-AND-SCENARIOS.md) defines a synthetic-data boundary and entry/exit criteria; its scenario IDs are engineering proposals, not official JMC UAT IDs. The isolated runs above do not prove shared staging readiness.

## 8. Staging deployment evidence

**New FT-02/03 implementation: NOT DEPLOYED.** There was no staging database migration, service/API mutation deployment, staging data write, service restart, or production change during this continuation. The existing staging baseline remains the earlier FT-01/FT-02 read-only deployment, with its health/route/E2E evidence in [FT01-JMC-UI-STAGING-DEPLOYMENT.md](FT01-JMC-UI-STAGING-DEPLOYMENT.md) and [FT02-CLINICAL-OPERATIONS-IMPLEMENTATION.md](FT02-CLINICAL-OPERATIONS-IMPLEMENTATION.md). Those prior reports do not validate the new local/provisional code.

## 9. Decision blockers and remediation register

The mandatory consolidated register is [SITARA-JMC-FINAL-REMEDIATION-AND-VERIFICATION.md](SITARA-JMC-FINAL-REMEDIATION-AND-VERIFICATION.md). It contains 23 individually tracked decisions across registration/identity, RM, services, practitioner credentials, assignment, scheduling, attendance/history, therapist/psychologist records, consent/guardian/privacy, RBAC, lifecycle/signing, form provenance/rights, package ledger, payments, WhatsApp, reporting/export, legacy import, audit/retention and final Figma verification. Every item remains **PENDING** because no approval evidence was delivered in the task attachment; the technical default is explicitly marked as a proposal.

Immediate release blockers include official RM/identity policy, verified practitioner source, approved patient-service eligibility and assignment scope, appointment availability/lifecycle, attendance vocabulary, clinical action/object/field RBAC, guardian consent and withdrawal, document signature/amendment/retention rules, source rights for clinical forms (especially FORM-015), and final Figma source/version confirmation.

## 10. Exact files changed for this FT-02/03 continuation

**New backend code:**

- `backend/config/provisional_operations.php`
- `backend/database/migrations/provisional/2026_11_09_000001_create_provisional_operations_and_clinical_foundation.php`
- `backend/app/Models/Operations/{PractitionerProfile,PatientServiceEnrollment,PatientPractitionerAssignment,Appointment,AppointmentAttendance,AdministrativeSessionHistory,PatientConsent}.php`
- `backend/app/Models/Clinical/{ClinicalDocument,ClinicalDocumentVersion,ClinicalDocumentAuditEvent}.php`
- `backend/app/Operations/{AppointmentScheduler,AppointmentLifecycle,AppointmentAccess,AttendanceRecorder,PatientServiceEnrollmentService,PractitionerAssignmentService,AdministrativeSessionHistoryRecorder}.php`
- `backend/app/Clinical/{ClinicalDraftService,ClinicalDocumentAccess}.php`
- `backend/tests/Feature/ProvisionalClinicalOperationsTest.php`
- `backend/tests/Support/concurrent-appointment-worker.php`

**Modified application/test code:**

- `backend/app/Http/Controllers/OperationsReadinessController.php`
- `frontend/src/router.ts`
- `frontend/src/workspaces.ts`
- `frontend/src/views/OperationsReadiness.vue`
- `frontend/tests/workspaces.test.ts`

**Reports and design evidence:**

- `docs/architecture/SITARA-FINAL-DATA-MODEL.md`
- `docs/testing/SITARA-FINAL-QA-MATRIX.md`
- `docs/testing/SITARA-UAT-SCOPE-AND-SCENARIOS.md` (proposed synthetic UAT boundary and scenario draft; not approved and not evidence of E2E completion)
- `docs/reports/FT02-OPERATIONS-ENGINEERING-COMPLETION.md`
- `docs/reports/FT03-CLINICAL-INTEGRATION-AND-QA.md`
- `docs/reports/SITARA-JMC-FINAL-REMEDIATION-AND-VERIFICATION.md`
- `docs/reports/SITARA-FAST-TRACK-02-03-FINAL-ENGINEERING-REPORT.md`
- `docs/reports/FT02-CLINICAL-OPERATIONS-IMPLEMENTATION.md` (marked as a historical snapshot and linked to current disposition)

## 11. Git status and release recommendation

Branch remains `main`. Worktree was already heavily dirty before this continuation; **192 status entries** are present now. Pre-existing changes were preserved. No commit, reset, clean, branch switch or force push was performed. The report’s exact-code list above identifies the FT-02/03 continuation files; it does not attribute every pre-existing dirty file to this task.

**Recommendation: not production-ready and not JMC-UAT-ready.** Keep the shared staging experience read-only. Before UAT, JMC must resolve the P0 decisions, the API/field access contracts must be approved, the frontend flows must connect to real isolated APIs with loading/error/empty states, the required CSRF/session/IDOR/retention and complete browser tests must pass, and a separate deployment plan must be reviewed. Never treat the disposable schema or supplied UI as business approval.

## 12. Limited local UAT continuation (9 Nov 2026)

This addendum supersedes earlier statements in this report that no operational write API or connected appointment UI exists. It records the latest local-only increment; historical FT-02/03 implementation notes above remain a snapshot of the earlier state.

- Added a fail-closed provisional UAT gate, local-only appointment endpoints, typed validation, role/assignment scoping, synthetic fixture selector, and an admin/therapist schedule panel. Capabilities exposed locally: list, create, attendance, reasoned reschedule, and reasoned cancellation.
- Added guarded synthetic seeding; generated admin and therapist test credentials are stored privately and were not disclosed in logs or this report.
- Browser Playwright: **1 end-to-end scenario passed** — admin creates appointment from assignment selection, conflicting booking is rejected, assigned therapist records attendance; the test also checks mobile viewport horizontal overflow.
- Backend provisional regression: **15 tests / 69 assertions passed** (clinical operations 9, API 6). Earlier exploratory runs against an already-seeded database produced expected count mismatches due to fixture contamination; rerunning against a fresh purpose-migrated disposable database passed.
- Frontend typecheck, Vitest (**7 files / 46 tests**), and build passed after the local UAT panel changes. PHP Pint passed on changed FT-02/03 paths. `git diff --check` passed.
- Route boundary check: `php artisan route:list --path=provisional-uat` under `APP_ENV=staging` returned no matching routes.
- Evidence screenshots: `docs/testing/evidence/provisional-uat/admin-synthetic-schedule.png` and `docs/testing/evidence/provisional-uat/therapist-mobile-schedule.png` (synthetic data only).

This is **isolated engineering UAT only**, not JMC acceptance and not a shared-staging UAT. Reschedule and cancellation have API coverage but were not exercised in the browser. Availability edge cases were backend-tested, not browser-tested. Clinical documents, payments, WhatsApp, package ledger, and psychology workflows are outside this limited pass. Shared staging was not changed. See [updated UAT scope](../testing/SITARA-UAT-SCOPE-AND-SCENARIOS.md) and [updated QA matrix](../testing/SITARA-FINAL-QA-MATRIX.md).
