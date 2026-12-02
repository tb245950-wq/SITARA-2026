# S10 Batch 3.2 — Patient and Clinical Migration Proposal

**Status:** Scoped Technical Lead approval, as reported by the user, authorizes additive Patient/RM core tables only. Registration, authorization, numbering, idempotency, and audit workflow remain proposal-only. See the [S04 physical contract approval package](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md) for decision provenance and boundaries.

The specific pending choices for registration/RM operation are collected in [S04 Registration Confirmation Technical Decision](../decisions/S04-REGISTRATION-CONFIRMATION-TECHNICAL-DECISION.md). Its recommendations have not been treated as approvals.

## Product Owner RM correction (reported)

The older source-backed workflow described Admin manually issuing a pending/issued RM. The user explicitly reports Product Owner confirmation of this corrected business rule: registration is `PENDING_VERIFICATION`; an authenticated Admin Klinik with the approved registration-confirmation permission explicitly confirms; then the backend creates a new Patient+one permanent unique RM atomically or reuses the existing verified patient's RM. Retry/concurrent requests are idempotent; actor and event are audited; no auto-merge or appointment/payment/clinical-document side effects; Intake alone issues no RM. The older manual issuer/pending-RM behavior is **SUPERSEDED for development**. Original source snapshots remain unchanged as historical evidence.

The following Patient/RM physical details are approved: BIGINT auto-increment Patient PK; separate `rm_records`; unique patient FK; unique non-null `VARCHAR(30)` RM. Batch 3.2C implements these only. Workflow choices remain pending: registration state entity/key, exact permission key and Admin Klinik role mapping, RM format/generator/scope/reset/gap/collision policy, legacy exceptions, idempotency anchor, and audit target/schema. Existing technical role `admin`, `users.write`, and administrative audit storage are not silently promoted to this operation.

## Existing migration foundations

- `users` and `security_audit_events` exist in the technical authentication migration. `users.id` is a bigint login identity, not a patient or verified staff identity.
- `clinical_document_templates` and `template_versions` exist in the clinical template registry migration. They store catalog/version/schema metadata only; no patient answers.
- Neither source migration creates `patients`, RM records, practitioner profiles/assignments, consent records, clinical documents, patient-document versions, signatures, or domain audit events.
- The database schema report available in the repository is read-only historical evidence, not a fresh inspection of staging. No database was contacted for this proposal.

## Candidate dependency graph

```text
Accepted S04 patient identity + keys
             ├── RM physical representation, format and uniqueness
             │       └── registration-confirmation idempotency + audit event
             ├── practitioner identity + verified staff reference
             │       └── assignment object and lifecycle
             ├── consent evidence and processing gates
             └── clinical document patient relationship
                      ├── template_versions FK (existing template key)
                      ├── document version chain
                      ├── authenticated signature attribution
                      └── minimal domain audit event contract
```

This graph is a dependency proposal, not an approved sequence of schema decisions.

## Proposed migration order and blockers

| Order | Candidate migration/table | Required approved contract before executable DDL | Key/index decisions still pending | Current status |
|---:|---|---|---|---|
| 0 | No-op baseline verification | Accepted S04 ERD revision; compare only against an explicitly disposable PostgreSQL DB | Existing physical schema and migration provenance | **BLOCKED** until accepted ERD and disposable DB selection |
| 1 | Intake/registration confirmation | Confirmed `PENDING_VERIFICATION` then explicit authorized Admin Klinik confirmation | Canonical table/PK, status vocabulary/transitions, identity payload/requiredness, permission key/role mapping, stable confirmation subject | **BLOCKED** |
| 2 | `patients` | BIGINT auto-increment PK approved; minimal empty identity core implemented | Identity fields remain pending; no uniqueness beyond PK inferred | **IMPLEMENTED IN 3.2C** |
| 3 | `rm_records` | Separate table, unique Patient FK and unique `VARCHAR(30) NOT NULL` No. RM approved and implemented | Format/allocator/scope/reset/gap/collision policy, issuance state/audit/idempotency remain pending | **PHYSICAL CORE IMPLEMENTED IN 3.2C; OPERATION BLOCKED** |
| 3 | Practitioner identity reference | Whether `users` is linked to a separate `staff_profiles` entity; verification/credential lifecycle | Staff PK/FK type, nullable auth linkage, uniqueness, deactivation semantics | **BLOCKED** |
| 4 | Practitioner-patient/service assignment | Assignment owner/assigner, scope, temporal validity, revoke/reassign/delegate semantics | Entity names, keys, overlap uniqueness, service FK, historical retention | **BLOCKED** |
| 5 | Consent evidence | Consent classes, subject/signatory authority, evidence version, withdrawal and exceptions | Record multiplicity, links to intake/patient/guardian, requiredness, retention | **BLOCKED** |
| 6 | `clinical_documents` | Patient, template version, author/owner, assignment, appointment requirements and accessible fields | FK types/targets, nullable context, status vocabulary, unique business key, indexes | **BLOCKED** |
| 7 | `clinical_document_versions` + signatures | Approved lifecycle, exact signing evidence, amendment authority/reason/re-sign rules | Version sequence uniqueness, immutable content/hash storage, actor FK, parent chain | **BLOCKED** |
| 8 | Clinical `audit_events` | Event allowlist, readers, minimum actor/object/action/result/reason metadata, retention | FK vs durable reference, partition/index policy, append-only/retention behavior | **BLOCKED** |

## Deliberately unresolved DDL outside Batch 3.2C

Batch 3.2C implements only the approved `patients` and `rm_records` core. The following remain intentionally unspecified:

- Any intake/registration confirmation table or operational status-transition schema.
- Patient identity/demographic fields and match/dedupe indexes.
- RM allocator/counter tables, number-format validation, reset or correction rules.
- Staff, assignment, consent, clinical document, signature, or domain audit tables.
- Clinical payload JSONB shape, document version storage, and clinical retention/deletion behavior.

The approved RM storage invariants are physical: one unique `rm_records.patient_id` FK and unique non-null `rm_number VARCHAR(30)`. No canonical number format may be inferred from historical source phrases mentioning registration month. A PostgreSQL sequence is a concurrent-safe option but consumes values on rolled-back transactions; a locked counter supports scoped numbering but serializes allocation. Acceptable gaps, scope, and correction/reissue policy must be decided before choosing an allocator.

## Recommended RM application contract (workflow not yet implemented)

- `ConfirmPatientRegistration` (proposed service) authenticates the actor and enforces the dedicated approved permission, locks the registration confirmation, resolves identity only through approved review, creates patient when needed, allocates/inserts RM, and writes durable actor/event audit in one transaction. Audit failure rolls back Patient and RM together.
- Lock the approved registration-confirmation row first, then lock the verified patient row. For an existing patient, return the existing RM. For a new patient, create Patient+RM atomically. A unique Patient FK and unique RM number are the final database barriers.
- Retry returns the existing RM for that confirmed patient; a stable registration idempotency subject/key is required. Its canonical table/key has not been approved.
- `MedicalRecordNumberGenerator` interface now isolates number format from transaction/policy code. It has no concrete implementation; do not generate live RM values until the Product Owner/JMC selects a format.
- Duplicate candidate review is a separate manual decision. Never create a second patient/RM to bypass unresolved identity matching; never auto-merge.
- Emit no appointment, payment, or clinical-document side effects.

## Required RM tests after approval

1. Intake-only submission creates no Patient/RM.
2. Successful new registration creates one Patient, one unique RM, and one audit event atomically.
3. Repeating the same confirmation returns the same RM and creates no second RM/issuance event.
4. Concurrent same-subject confirmations create/reuse exactly one RM; concurrent different patients cannot collide on RM number.
5. An existing verified patient reuses their RM; potential duplicate remains pending manual review.
6. Failing patient/RM/audit writes leaves no partially confirmed patient or RM record (an allocated sequence value may gap if that approved strategy is selected).
7. No appointment, payment, or clinical document is created as a confirmation side effect.

## Disposable database rehearsal gate

Batch 3.2C migration rehearsal used a fresh ephemeral PostgreSQL 17.11 container/database. This cluster was stopped after testing. Future workflow migrations require a separately named disposable target and the unresolved contracts above. Never use `sitara_dev`, staging, or production as a substitute.
# Batch 3.2D approved additive implementation

Implemented by additive migrations under `backend/database/migrations/admin` and `patient` (this Batch 3.2D section supersedes earlier proposal rows that showed registration as blocked):

- Add `admin_klinik` and `patients.registration.confirm` to existing technical RBAC storage. Generic `admin` and `system-administrator` defaults explicitly exclude the confirmation permission.
- Add nullable source-derived identity attributes to `patients`; no identity-number column, mandatory demographics, or demographic uniqueness constraints.
- Add `patient_registrations` with state check, JSONB identity values, explicit verified Patient selection, resulting Patient link, confirmation actor/time, and row/status indexes.
- Add PostgreSQL `rm_number_sequence` and a configurable formatter seam. Feature gate remains off by default until the official RM format is approved/configured and mandatory identity keys are approved/configured.
- Add `application_audit_events` with restrictive references and unique successful confirmation per registration; a trigger rejects UPDATE/DELETE. Event stores no sensitive content.

These migrations are additive and have not been run against staging or production. See S04 registration technical decision for approval provenance and residual gates.

