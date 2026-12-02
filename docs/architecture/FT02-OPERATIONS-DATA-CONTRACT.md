# FT-02 Operations Data Contract

**Status:** Technical contract draft; workflow approvals **PENDING**.  
**Scope:** Administrative appointments, attendance, practitioner/service assignment and administrative session history. This document is a decision record for implementation boundaries; it does not approve clinical or JMC business rules.

## Evidence and existing foundation

- Branch was `main`; 172 pre-existing modified/untracked status entries were present at FT-02 start. All have been preserved. No branch switch, cleanup, commit, or reset was done.
- Existing physical tables are `users`, `technical_roles`, `technical_user_roles`, `service_catalog`, `patients`, `rm_records`, `patient_registrations`, `application_audit_events`, technical audit tables, and clinical template metadata/version tables.
- No `appointments`, attendance, staff profile, patient-service assignment, practitioner assignment, availability, or session-history table/model/API exists.
- `users` is an authentication principal. Its roles (`terapis`, `psikolog`, occupational/speech/behavioral/pedagogy therapist labels, etc.) are not a verified staff profile or credential.
- `service_catalog` has technical codes and active flags only. It does not establish patient eligibility, practitioner qualification, session duration, or schedule availability.
- Current staging has 1,002 synthetic registrations, 0 patients, and 0 RM records. The FT-01 RM gate remains closed.
- Decision evidence in `docs/decisions/S10-BATCH3-APPROVAL-VERIFICATION-2026-11-06.md`, `docs/decisions/S10-CLINICAL-RBAC-APPROVAL.md`, `docs/decisions/S10-CLINICAL-LIFECYCLE-APPROVAL.md`, and `docs/requirements/open-decisions.md` keeps practitioner identity, assignment/RBAC, consent, clinical audit/retention, and appointment/form eligibility unresolved. The FT-02 execution request does not supply signed JMC decisions resolving these items.

## Data contract matrix

| Concept | Candidate lifecycle/dependency | Current implementation status | Required JMC decision |
|---|---|---|---|
| Patient lifecycle | A confirmed Patient with an issued/reused RM is a possible prerequisite for an appointment. Registration alone is not a Patient. | Existing Patient/RM foundation; RM issuance configuration-gated. No appointment FK exists. | Whether a Patient without an RM can be scheduled; which registration/patient states qualify; identity and consent gates. **PENDING** |
| Service eligibility | Active service catalog entry may be selected only after patient/service eligibility is defined. | `service_catalog` read-only to clinical role by limited permission. No patient-service relationship. | Whether services are enrollments, per-visit choices, or both; eligibility and start/end rules. **PENDING** |
| Practitioner identity | Login account must be linked to a separately verified staff/practitioner profile. | No staff profile or qualification registry. Never infer qualification from role label or typed name. | Profile key/cardinality, credential evidence, profession, active status, service qualification and revocation. **PENDING** |
| Patient-practitioner assignment | Candidate time-bounded assignment linking a patient to a verified practitioner, optionally scoped to service/team. | No assignment entity or route. All access to patient lists remains denied for clinical staff. | Assignment scope/cardinality, assigner, effective dates, delegation, revocation, team/supervisor access, reassign history. **PENDING** |
| Appointment lifecycle | Candidate `scheduled → rescheduled/cancelled/completed` plus separate attendance facts; no final states chosen. | No table, service, route, permission, or mutation. Readiness endpoint only reports the blocker. | State list/transitions, creator/manager, cancellation/reschedule rules, walk-in/recurrence, overbooking, late arrivals and deletion policy. **PENDING** |
| Availability and duration | Appointment conflict checking requires schedule, operating hours, duration, buffers, rooms/resources and timezone. | No availability table. No default duration/opening hours inferred. | Clinic calendar, practitioner availability, service duration, buffers, location/resources, holidays, timezone policy. **PENDING** |
| Attendance | Candidate unique attendance fact for an appointment; check-in/no-show are separate from appointment state. | No attendance table or mutation endpoint. | Allowed values, eligible actor, correction reason, duplicate handling, timestamp source and relation to clinical session. **PENDING** |
| Administrative session history | Read-only projection of appointment/attendance and administrative changes; it is not a clinical note. | No event projection or patient-linked timeline. Technical security audit is not a domain history. | Event allowlist, visibility, correction display, ordering, data minimization, retention and reader roles. **PENDING** |
| Ownership and authorization | Deny access unless active user, verified profile, current assignment and requested object scope are all proven server-side. | Existing Admin Klinik can read patient administration; therapists/psychologists have no patient access. No clinical policies. | Signed role × action × object × assignment × field matrix, including psychology confidentiality and exceptions. **PENDING** |
| Audit and retention | Domain event should be append-only and actor-attributed; no clinical payload in technical logs. | Existing `security_audit_events` and `administrative_audit_events` have distinct technical/administrative scopes. Neither is an approved session-history ledger. | Event schema, readers, tamper evidence, export, retention classes, legal hold, archival and disposition. **PENDING** |

## Candidate physical design (not approved for migration)

Names are provisional. The draft below describes the minimum entity graph to review; it is not a request to apply schema yet.

- `practitioner_profiles`: verified staff identity referencing an auth user only if JMC approves the cardinality. Credential and qualification details must not be invented.
- `patient_service_assignments`: patient and service relationship with approved effective date/state and actor attribution.
- `patient_practitioner_assignments`: patient and verified practitioner relationship, optional service scope only if approved, validity/revocation history and assigning actor.
- `practitioner_availability`: practitioner/location/resource, timezone-aware interval and recurrence representation only after calendar rules are agreed.
- `appointments`: patient, service and verified practitioner references, start/end, timezone strategy, state, creator and timestamps. Avoid storing clinical content or payment data.
- `appointment_status_history`: append-only state transition, actor, reason and timestamp.
- `appointment_attendance`: at most one current attendance record per appointment enforced by a unique key; correction history retained according to policy.
- `administrative_session_events`: append-only projection/source event references, with an explicit allowlist of administrative metadata and retention class.

Prospective FKs should use restrictive delete/update behavior for identity-bearing records. Unique constraints and transaction/locking strategy must encode the approved cardinalities and overlap semantics. There is no migration in this pass because practitioner and appointment FK meanings, status rules, audit readers, and retention remain unresolved. Creating a partial schema now would freeze guesses into deployed tables.

## API contract boundary

Implemented in this safe slice: `GET /api/operations/readiness`. It returns only capability state and pending-decision codes for the three staff workspaces. It returns no patient, appointment, attendance, practitioner, or clinical data. The endpoint is session-authenticated, no-store, and limited to the explicitly recognized current workspace roles. A readiness response is not a permission grant.

These routes are **not implemented** while their business and authorization contracts are pending:

- `GET/POST/PATCH /api/.../appointments`, reschedule and cancel;
- assignment and availability reads/writes;
- attendance record/correction;
- patient-linked session timeline;
- patient-practitioner or service enrollment APIs.

The readiness client uses `GET` only. No mutation endpoint is registered. When JMC approves the unresolved contracts, implement validation requests, policies, resource-level ownership checks, serializable/row-lock conflict handling, idempotency, and domain audit in the same change as migrations and tests.

## UI behavior

The admin appointments/attendance route and the therapist/psychologist schedule and administrative-detail routes consume the readiness API and show a clear unavailable state with pending decision categories. They do not show fabricated records and provide no create, reschedule, cancel, check-in, or edit actions. Unsupported clinical tabs remain unavailable. The patient detail screen continues to show only administrative API fields; its unavailable service-history action remains disabled.

## Timezone, conflict, and state constraints

`Asia/Jakarta` is the expected operational timezone from the supplied reference, but storage, display, date-range boundary, daylight-saving (not currently applicable to Jakarta), recurrence, and cross-timezone staff behavior still require a time model decision. No appointment can be safely created until service duration, availability, slot granularity, resource capacity, conflict override, cancellation/reschedule transition, and concurrent booking policy are approved. Candidate PostgreSQL exclusion constraints or lock-based checks must be selected after interval/resource semantics are known; a simple application pre-check alone would not prevent concurrent double booking.

## Approval checklist — all pending

1. Verified practitioner profile and credential/active lifecycle.
2. Signed assignment and authorization matrix, including cross-practitioner denial and psychologist sensitivity.
3. Patient/service eligibility and RM/consent prerequisites.
4. Clinic hours, availability, duration, buffer, location/resource, timezone and recurrence.
5. Appointment states, transitions, conflict override, reschedule/cancel and walk-in behavior.
6. Attendance values, actor rights, correction reason and duplicate policy.
7. Administrative session timeline event allowlist and visibility.
8. Audit reader/tamper requirements and record-class retention/archive/disposition.
9. Explicit data-isolation approach for any staging demonstration patients; do not add them to operational staging without approval.

