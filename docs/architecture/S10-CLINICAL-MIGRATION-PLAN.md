# S10 Clinical Migration Plan

**Status:** PROPOSED DESIGN ONLY · **Not executable** · No migration was created or run.

## Current-schema boundary

Batch 2.8 review found existing `users` and technical `security_audit_events`; the clinical template registry migration defines `clinical_document_templates` and `template_versions` for approved template metadata/schema. It did not establish patient, guardian, RM, service enrollment, appointment, attendance, practitioner profile/assignment, clinical documents, document versions, or clinical signatures. Reuse the accepted canonical entities once S04 is supplied. Do not create duplicate patient or template tables. Exact column names, PK types, namespaces, and migration filenames must be reconciled with current checked-out migration state before implementation.

## Dependency order and gates

| Order | Design unit | Depends on | Gate / status |
|---:|---|---|---|
| 0 | Freeze accepted S04 ERD/data dictionary and PK/FK conventions | Accepted artifacts and canonical mapping | G3 BLOCKED |
| 1 | Resolve canonical patient, RM, staff profile, practitioner assignment, service enrollment, appointment and attendance entity names | G2/G3/G4/G6; identity and assignment rules | BLOCKED/PENDING |
| 2 | Verify template registry/version tables and approved code/version uniqueness | G1/G2; approval lifecycle | Existing template infrastructure only; clinical activation unapproved |
| 3 | Clinical documents parent | Orders 0–2; role, patient scope, context rules | BLOCKED |
| 4 | Immutable document versions/content | Parent; content schema, amendment contract, retention | BLOCKED |
| 5 | Signature evidence | version table; signer identity/authority and signature meaning | G7 PENDING |
| 6 | Clinical audit events | actor, event vocabulary, read scope, retention | G8 PENDING |
| 7 | Assignment FK/constraint wiring and integration indexes | canonical assignment schema and access policy | G6 BLOCKED |
| 8 | Disposable-DB migration rehearsal and tests | approved schema + migration rollback behavior | Not started for clinical persistence |

## Candidate PostgreSQL DDL shape (pseudocode; deliberately non-executable)

Names and FK target placeholders below are illustrative design points. Replace with accepted S04 entities and key types before writing migrations. No command in this section is to be executed against staging or production.

```sql
-- 3. Parent record. Choose UUID/BIGINT and exact table/columns only after G3.
CREATE TABLE clinical_documents (
  id <canonical_pk> PRIMARY KEY,
  patient_id <canonical_fk> NOT NULL REFERENCES <accepted_patient_table>(id) ON DELETE RESTRICT,
  template_id <canonical_fk> NOT NULL REFERENCES clinical_document_templates(id) ON DELETE RESTRICT,
  template_version_id <canonical_fk> NOT NULL REFERENCES template_versions(id) ON DELETE RESTRICT,
  service_enrollment_id <canonical_fk> NULL REFERENCES <accepted_service_enrollments>(id) ON DELETE RESTRICT,
  appointment_id <canonical_fk> NULL REFERENCES <accepted_appointments>(id) ON DELETE RESTRICT,
  owner_user_id <canonical_fk> NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  owner_staff_profile_id <canonical_fk> NULL REFERENCES <accepted_staff_profiles>(id) ON DELETE RESTRICT,
  state <approved_state_enum_or_check> NOT NULL,
  current_version_no integer NOT NULL DEFAULT 1,
  created_at timestamptz NOT NULL, updated_at timestamptz NOT NULL
);
CREATE INDEX clinical_documents_patient_state_idx ON clinical_documents(patient_id, state);
CREATE INDEX clinical_documents_owner_state_idx ON clinical_documents(owner_user_id, state);
CREATE INDEX clinical_documents_appointment_idx ON clinical_documents(appointment_id) WHERE appointment_id IS NOT NULL;

-- 4. Immutable snapshots. Content is patient-linked JSONB; only accepted schema is stored here.
CREATE TABLE clinical_document_versions (
  id <canonical_pk> PRIMARY KEY,
  clinical_document_id <canonical_fk> NOT NULL REFERENCES clinical_documents(id) ON DELETE RESTRICT,
  version_no integer NOT NULL,
  content jsonb NOT NULL,
  content_sha256 char(64) NULL,
  state <approved_state_enum_or_check> NOT NULL,
  previous_version_id <canonical_fk> NULL REFERENCES clinical_document_versions(id) ON DELETE RESTRICT,
  amendment_reason_code <approved_reason_code> NULL,
  created_by_user_id <canonical_fk> NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  created_at timestamptz NOT NULL,
  UNIQUE (clinical_document_id, version_no)
);
CREATE INDEX clinical_document_versions_parent_idx ON clinical_document_versions(clinical_document_id, version_no DESC);

-- 5. Signature attaches to an exact immutable version; evidence format awaits G7.
CREATE TABLE document_signatures (
  id <canonical_pk> PRIMARY KEY,
  clinical_document_version_id <canonical_fk> NOT NULL REFERENCES clinical_document_versions(id) ON DELETE RESTRICT,
  signer_user_id <canonical_fk> NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  signer_staff_profile_id <canonical_fk> NULL REFERENCES <accepted_staff_profiles>(id) ON DELETE RESTRICT,
  signed_at timestamptz NOT NULL,
  method <approved_signature_method> NOT NULL,
  signed_content_sha256 char(64) NULL,
  evidence_reference <approved_evidence_reference> NULL,
  created_at timestamptz NOT NULL,
  UNIQUE (clinical_document_version_id)
);

-- 6. Technical clinical audit (distinct from generic security events unless accepted design says otherwise).
CREATE TABLE audit_events (
  id <canonical_pk> PRIMARY KEY,
  actor_user_id <canonical_fk> NULL REFERENCES users(id) ON DELETE RESTRICT,
  subject_type varchar(<approved_limit>) NOT NULL,
  subject_id <opaque_subject_key> NOT NULL,
  event_code <approved_event_code> NOT NULL,
  outcome <approved_outcome> NOT NULL,
  occurred_at timestamptz NOT NULL,
  correlation_id <approved_correlation_key> NULL,
  metadata jsonb NOT NULL DEFAULT '{}'::jsonb
);
CREATE INDEX audit_events_subject_time_idx ON audit_events(subject_type, subject_id, occurred_at DESC);
CREATE INDEX audit_events_actor_time_idx ON audit_events(actor_user_id, occurred_at DESC) WHERE actor_user_id IS NOT NULL;
```

### Assignment relationship design

Do not assume that `users.role`, `staff_profiles`, or an appointment assignee alone represent patient access. Prefer the accepted S04 assignment/service relationship if one exists. If not, JMC must approve a new assignment entity before clinical access. Candidate logical relation: `(patient_id, practitioner_staff_profile_id, service_id, valid_from, valid_to, assigned_by_user_id, status)` with patient/practitioner/time indexes, audited grant/revoke, and no cascade deletion. The specific owner-vs-care-team model, delegation, service scope, expiration and reassignment behavior are PENDING. Avoid a new generic assignment table until canonical semantics are accepted.

## Constraints and decisions requiring accepted ERD

- All PK/FK data types and table names, including whether existing template registry IDs are UUID or bigint.
- `patient_id`, `service_enrollment_id`, `appointment_id`, staff profile and assignment references; whether appointment/context can be null per approved template.
- Whether documents retain template version FK and an immutable schema/content snapshot for long-term interpretation.
- State values, version numbering, concurrent edit/ETag, amendment reason, uniqueness for signatures, and any co-signing.
- Audit table name and relation to existing `security_audit_events`; do not duplicate the same event stream without an approved distinction.
- Deletion policy: default RESTRICT in proposal; retention/legal hold/archival/disposition remain unresolved.
- Index policy for admin metadata list, practitioner scope, service/category, status/date; do not index sensitive JSONB fields without approved query needs.
- Tenant/clinic scope if the accepted ERD includes it; no clinic ID is assumed here.

## Rollback and rehearsal

Design down-migrations to drop only newly introduced tables in reverse dependency order after a disposable DB rehearsal. Never cascade into patient/master/template tables. Before eventual implementation, verify migration `up` and `down` against a fresh disposable PostgreSQL database; preserve/compare existing tables and indexes. Clinical migrations must not run on development/staging/live until a separately authorized deployment task. Current Batch 2.9 executes none.
