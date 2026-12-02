> **Historical snapshot.** This report describes the FT-02 read-only slice before the provisional engineering work. The current implementation and QA supersede the earlier “no migration/models/services” statements: see [FT-02 Operations Engineering Completion](FT02-OPERATIONS-ENGINEERING-COMPLETION.md), [FT-03 Clinical Integration and QA](FT03-CLINICAL-INTEGRATION-AND-QA.md), and the [final engineering report](SITARA-FAST-TRACK-02-03-FINAL-ENGINEERING-REPORT.md). Provisional migration/services remain isolated and are not deployed.

# SITARA Fast Track 02 — Clinical Operations Backend & Frontend Integration

**Date:** 9 November 2026 (Asia/Jakarta)  
**Staging:** `https://stagging.sitaradev.my.id`  
**Release scope:** Safe, read-only readiness reporting and UI routes. Appointment, attendance, patient/practitioner assignment, and session-history operations remain blocked pending JMC decisions. This report does not claim clinical workflow completion.

## Executive summary

FT-02 started on `main` with **172 pre-existing modified or untracked status entries** from earlier tasks, including FT-01. They were preserved. No branch switch, commit, reset, cleanup, destructive migration, or write to staging patient records occurred.

Repository and decision-document review found no appointment/attendance, staff profile, practitioner assignment, patient-service assignment, availability, or administrative session-history tables, models, or APIs. More importantly, the required JMC rules for practitioner identity, assignment scope, schedule availability/duration, appointment transitions, attendance correction, object-level access, and audit retention remain explicitly pending. There is no approved basis for choosing those schema relationships or mutations.

The safe implementation in this pass is a protected `GET /api/operations/readiness` endpoint and JMC screens that consume it. The endpoint returns only blocker codes, never patient or appointment data. Navigation now reaches these read-only unavailable states for Admin Klinik, Terapis, and Psikolog. It registers no appointment/assignment/attendance mutation routes and creates no tables. This lets staff see the actual integration state without presenting fictional operational records.

## 1. Git baseline and preserved changes

- Branch: `main`.
- Status inventory at start: 172 modified/untracked entries; this was not a clean worktree.
- No unrelated files were reset, reverted, cleaned, or overwritten. FT-01 staging report/evidence and its prior changes remain present.
- New FT-02 files: `docs/architecture/FT02-OPERATIONS-DATA-CONTRACT.md`, `docs/reports/FT02-CLINICAL-OPERATIONS-IMPLEMENTATION.md`, `backend/app/Http/Controllers/OperationsReadinessController.php`, `backend/tests/Feature/OperationsReadinessTest.php`, `frontend/src/views/OperationsReadiness.vue`, and `frontend/e2e/ft02-operations-readiness.spec.ts`.
- Modified FT-02 files: `backend/routes/web.php`, `frontend/src/router.ts`, `frontend/src/workspaces.ts`, `frontend/src/components/AppLayout.vue`, `frontend/src/views/AdminPatientReport.vue`, and `frontend/tests/workspaces.test.ts`.

## 2. Architecture and data contract

The detailed contract and pending-decision table are in [FT02-OPERATIONS-DATA-CONTRACT.md](../architecture/FT02-OPERATIONS-DATA-CONTRACT.md). Repository inspection found:

- Existing administrative/auth foundation: `users`, `technical_roles`, `technical_user_roles`, `service_catalog`, administrative audit, patient and RM tables, registrations, and clinical template metadata/version registry.
- No physical appointment, attendance, staff/practitioner profile, availability, service assignment, practitioner assignment, or administrative session event table was present.
- `users` is a login identity, not evidence of a registered practitioner or qualification. `service_catalog` is not patient-service eligibility. Neither has been treated as a substitute.
- The clinical approval record states that role/action/object access, patient/practitioner assignment, consent, session eligibility and clinical audit/retention remain pending. FORM-013’s appointment/attendance requirement is unresolved.
- Staging remains at 1,002 synthetic registrations, 0 patients, 0 RM. The FT-01 RM gate was not changed.

The candidate physical graph is documented for review, but no migration was written. Adding FKs and uniqueness now would lock in unapproved identities/cardinalities and cannot be called a policy-neutral migration. No model or relationship was fabricated.

## 3. Database migrations and models

**FT-02 migrations applied: none.** Existing migrations are untouched. No appointment, assignment, availability, attendance, or session-history model exists after this pass. No fake RM or confirmed Patient was inserted.

The API/UI readiness slice has no database dependencies. No staging schema or volume change is needed for it.

## 4. APIs and access control

### Implemented

- `GET /api/operations/readiness` — authenticated, throttled, `Cache-Control: no-store`.
- Allows the recognized `admin_klinik`, `terapis`, or `psikolog` workspace role. Admin Klinik additionally requires current `patients.read` permission. Unrecognized roles receive `403`; guests receive `401`.
- Response lists module blocker codes, `Asia/Jakarta` display context, `mutations_enabled: false`, and `patient_data_included: false`.
- The endpoint performs no patient/appointment query and returns no patient names, IDs, RM values, schedule data, or clinical information.
- `POST /api/appointments` remains unregistered and returns `404`. No mutation surface was added for scheduling, attendance, services, or assignment.

This endpoint is only a readiness/status resource. It does not grant patient access or make any operational module available.

### Not implemented (blocked)

- Appointment list/detail/create/reschedule/cancel APIs.
- Patient-service and patient-practitioner assignment APIs.
- Practitioner availability or verified practitioner profile.
- Attendance read/write/correction API.
- Patient-linked administrative session-history API.
- Resource-level policies for operational records; there are no such records to authorize yet.

## 5. State machines and integrity

No appointment or attendance state machine is implemented. Candidate lifecycle separation is documented, but allowed states and transitions are **PENDING** JMC decisions. No time-range or conflict rule can be enforced without approved duration, availability, clinic/resource calendars, buffer, overbooking and cancellation behavior. The API deliberately does not accept or store appointment requests.

The future attendance model must decide whether one current attendance record per appointment is correct, how corrections are versioned, and who may record them. No schema uniqueness or correction semantics are guessed now.

Practitioner assignment likewise remains blocked until JMC defines verified profile identity, service qualification, assigner, validity, delegation, revocation, team visibility, and whether assignment is per patient, service, or appointment. An authentication role is not used as a clinical qualification.

## 6. Frontend screens

The shared `OperationsReadiness.vue` view fetches the protected endpoint, displays loading/error/empty/blocker states, and offers no write actions. Links were added to the existing JMC navigation. Patient detail links to the readiness screen instead of presenting a working “create appointment” action.

| Target screen | Route | Implementation status | Operational status |
|---|---|---|---|
| Admin Klinik — Janji & Kehadiran | `/admin/appointments` | **IMPLEMENTED** read-only API status UI | **BLOCKED** pending appointment, scheduling, attendance, practitioner rules |
| Admin Klinik — Patient Detail | `/admin/patients/:patientId/report` | Existing administrative patient API; appointment link now opens readiness | **PARTIAL**; no patient assignment/session history, staging has no patients |
| Terapis — Jadwal Saya | `/terapis/schedule` | **IMPLEMENTED** readiness screen | **BLOCKED**; no assigned schedules or patient records returned |
| Terapis — Detail Layanan TKA | `/terapis/services` | **IMPLEMENTED** readiness screen | **BLOCKED**; no patient service assignment API/rules |
| Psikolog — Jadwal Saya | `/psikolog/schedule` | **IMPLEMENTED** readiness screen | **BLOCKED**; no assigned schedules or patient records returned |
| Psikolog — Detail Kasus (administrative only) | `/psikolog/cases`, `/psikolog/cases/:caseId` | **IMPLEMENTED** readiness screen and routing | **BLOCKED**; session event allowlist, assignment scope and privacy/retention pending |

All those pages call an actual backend readiness endpoint. None displays synthetic appointments, patients, attendance, or clinical content. Existing clinical-document tabs and payment functionality remain unavailable.

## 7. Tests and validation

### Completed

- `OperationsReadinessTest`: **PASS — 1 test, 33 assertions**. Covers guest denial, allowed roles, unrecognized role denial, no-store response, blocker state, no patient/schedule fields, and absence of an appointment mutation route.
- Backend regression excluding `integration`, `database`, and `auth` groups: **PASS — 73 tests, 2,966 assertions**. This is a selected regression set, not the entire backend suite.
- Laravel Pint: **PASS — 113 files**.
- Frontend Vitest: **PASS — 7 files, 46 tests**.
- TypeScript check: **PASS**.
- Vue production build: **PASS**.
- Staging Playwright E2E: **PASS — 3 tests** for Admin Klinik, Terapis, and Psikolog. Verified API response, pending blockers, no patient/jadwal data or mutation actions, and logout.
- Staging route/health smoke: **PASS — seven HTTPS routes 200; six Compose services healthy**.
- Login HTML-referenced JS/CSS assets: **PASS — 200**. Unauthenticated `GET /api/operations/readiness`: **401**.
- Evidence screenshot: `docs/testing/evidence/ft02/admin-appointments-blocked.png` (contains no patient records; only the staging test-account label).
- Backend tests and Pint ran in a separately built disposable test image. The host PHP runtime has no PDO SQLite extension; this was handled without touching a staging database.

### Not applicable / still pending

- No PostgreSQL migration up/down test applies because this pass created no migration.
- No appointment concurrency test can exist yet because appointment creation is intentionally not implemented.

## 8. Security findings

- Readiness data is low sensitivity, role-limited, authenticated, throttled, and not cacheable. It contains no patient/clinical fields.
- Admin Klinik readiness also checks `patients.read`; role names alone do not enable the operation.
- Therapist/Psychologist routes are workspace-guarded and API roles are verified server-side. This narrow permission covers only readiness text, not patient objects.
- Unsupported operational endpoints stay absent, returning `404`; the UI cannot send a mutation through the new surface.
- RM issuance configuration, clinical persistence, signing, and payment flows were not changed.
- No staging operational data was written. No secrets or credentials are included in this report.

## 9. Staging release status

**Read-only FT-02 slice deployed: PASS.** Before deployment, the staging environment file and PostgreSQL dump were backed up under `.local/` with mode `0600`. Only backend and frontend images were rebuilt/recreated. No migration ran. PostgreSQL data volume, Redis, Nginx, and Cloudflare tunnel were left running; DNS, tunnel credentials, and Access policy were not changed. The existing stack noted Cloudflared as an orphan because this two-service rollout intentionally did not request/remove it.

After rollout, `/`, `/api/health`, `/admin/appointments`, `/terapis/schedule`, `/terapis/services`, `/psikolog/schedule`, and `/psikolog/cases` returned HTTPS `200`; all six staging services reported healthy. Browser E2E verified three roles and their readiness states. An unauthenticated readiness request is protected by session authentication; the only endpoint added is `GET`.

Staging data counts before and after rollout remain **1,002 synthetic registrations, 0 patients, 0 RM**. No operational patient, appointment, attendance, assignment, or clinical data was created.

The staging runtime values for registration confirmation, identity-field approval, and RM-format approval remain **false / false / false**.

## 10. Pending JMC approvals

1. Verified practitioner/staff identity, credential evidence, role-to-profession mapping and active/revoked state.
2. Patient/service eligibility and the RM/consent prerequisites for scheduling.
3. Signed role × action × patient/assignment × service × field authorization matrix, including cross-practitioner denial, supervisors/delegates and psychology sensitivity.
4. Appointment state set, allowed transitions, creation authority, rescheduling/cancellation, walk-ins, recurrence and conflict overrides.
5. Clinic hours, service duration, buffers, room/resource capacity, availability calendars and timezone/date-boundary rules.
6. Attendance values, check-in/no-show authority, correction reason/history, duplicate policy and relation to clinical session eligibility.
7. Assignment cardinality, service scope, assigner, effective dates, delegation, revocation and history.
8. Administrative session-history event allowlist, fields/readers, correction display, export, audit integrity and retention.
9. Consent and privacy policy, retention/archive/legal hold/disposition for the relevant record classes.
10. Explicit permission and isolation plan before inserting any patient fixtures into staging.

## 11. FT-03 blockers

Until the approvals above are recorded, FT-03 cannot safely enable operational appointments, assignments, attendance, practitioner schedules, or patient session timelines. Once decided, next work should add approved migrations/models, policies, transactional services with database-backed conflict controls, deterministic PostgreSQL fixtures, negative/cross-owner/concurrency tests, frontend API DTOs and role-based staging E2E. Clinical notes, assessments/signing, payments and RM gate changes remain separate approvals.

## Status summary

| Area | Status |
|---|---|
| Data contract and pending decision inventory | **IMPLEMENTED** (draft, pending JMC approval) |
| Read-only readiness API | **IMPLEMENTED / TESTED** |
| Read-only readiness UIs and role navigation | **IMPLEMENTED / BUILD PASS** |
| Appointment/attendance/assignment schemas and mutations | **BLOCKED** pending business rules |
| Clinical notes, evaluation, signing | **BLOCKED**; no change |
| Payment operations | **BLOCKED**; no change |
| Staging read-only readiness deployment / role E2E | **DEPLOYED / TESTED** |
| Operational appointment and attendance deployment | **BLOCKED** pending JMC approval |
