# S04 Physical Database Contract — Approval Package

**Status: PARTIAL TECHNICAL APPROVAL RECORDED — Patient/RM core and Batch 3.2D registration foundation.** The user reports Technical Lead approval for the Patient/RM core and Batch 3.2D registration-confirmation technical contract in the project conversation. This records the reported role and provenance without inventing a name, signature, signing date, or external evidence locator. The RM format and required patient identity fields remain configuration gates. Consent, staff, assignment, and clinical-document contracts remain pending. This is not JMC UAT acceptance or approval of the entire S04 ERD/data dictionary.

The scoped registration decision and remaining format/identity gates are organized in [S04 Registration Confirmation Technical Decision](S04-REGISTRATION-CONFIRMATION-TECHNICAL-DECISION.md). The confirmed endpoint is available to authorized Admin Klinik users but returns unavailable while either approval gate is closed.

**Batch 3.2D reconciliation:** The earlier “proposed” registration, idempotency, role/permission, sequence allocator, and audit recommendations below are superseded where they conflict with the approved Batch 3.2D contract reported by the user from the Technical Lead decision. Implemented scope: `patient_registrations` with three approved states; row-locked transactional confirmation/idempotency; dedicated `admin_klinik` plus `patients.registration.confirm`; PostgreSQL sequence allocator with injectable formatter; append-only `application_audit_events`; source-derived nullable patient fields; explicit verified-patient reuse and no auto-merge. Remaining gates: official RM format and exact mandatory identity fields. Sequence gaps may occur; there is no user-approved formatting, start/reset, or exception policy. Staff, consent, practitioner assignment, clinical documents, and UAT remain out of scope.

## Business rule now used for development

1. Intake alone creates no Patient or RM.
2. A successfully confirmed registration creates/reuses the verified Patient and ensures one permanent RM.
3. A new Patient receives an RM in the same atomic confirmation operation.
4. A registration for an already verified Patient returns/reuses that Patient's existing RM.
5. Potential duplicates remain separate pending manual review; no auto-merge or demographic-only matching.
6. RM issuance is database-unique, concurrency-safe and retry-idempotent; the issuance event is auditable.
7. RM issuance has no appointment, payment, or clinical-document side effects.
8. Only an authenticated user granted the approved Admin Klinik registration-confirmation permission may confirm. Server-side authorization is mandatory; the actor and confirmation event must be auditable.

The older “Admin manually issues RM” rule is **SUPERSEDED for the development baseline** by the reported Product Owner correction. Historical source snapshots are retained as evidence of the prior rule and must not be implemented as the current default. The No. RM format and historical exceptions are not specified.

## Exact entity decision table

The rows marked APPROVED below are the scoped Technical Lead decisions communicated for Batch 3.2C. Any additional implementation detail is labeled as such and does not expand that approval. Existing schema facts come from repository migrations. No live/staging database was inspected for this package.

| Entity / table | PK recommendation | FK recommendation | Nullability / required fields | Unique / indexes | Cardinality / status / compatibility |
|---|---|---|---|---|---|
| `patients` | **APPROVED:** `id BIGINT` auto-increment primary key | No approved Patient foreign keys in this batch | No identity/demographic fields added: the approved field dictionary does not define required physical Patient fields. Laravel timestamps are implementation metadata | PK index | One record per Patient identity; patient identity resolution/merge policy remains separate. Added in Batch 3.2C migration; disposable PostgreSQL verified. |
| `rm_records` | Separate table **APPROVED**. `id BIGINT` auto-increment is an implementation convention; only `patient_id` uniqueness is part of the explicit approval | **APPROVED:** `patient_id BIGINT → patients.id`; migration uses `ON DELETE RESTRICT` and `ON UPDATE RESTRICT` to preserve record identity | **APPROVED:** `rm_number VARCHAR(30) NOT NULL`. Timestamps are implementation metadata. No pending-RM row in the approved confirmation workflow | **APPROVED:** unique `patient_id`; unique `rm_number`; each creates its lookup index | One RM per Patient and unique RM number **APPROVED**. Batch 3.2C core and Batch 3.2D sequence allocation are implemented; issuance remains configuration-gated pending the official format and mandatory identity-field list. |
| `staff_profiles` | **Options:** (A) `id bigint` plus nullable unique `user_id`; (B) `user_id bigint` as shared PK/FK. **Recommend A** if staff may exist without login; **recommend B** if login is mandatory. Baseline does not choose. | Candidate FK to `users.id`, restrictive delete; target semantics pending | Credential, profession, staff number, verification and active fields not approved | No credential/staff-number uniqueness until scope is defined; unique auth link only if one user ↔ one profile is confirmed | No table/model/migration. Practitioner is not equivalent to a technical user. Cardinality and credential lifecycle **PENDING**. |
| `practitioner_assignments` | **Recommend** `id bigint` only if a first-class assignment object is approved | Candidate FKs to `staff_profiles` and `patients`; optional service/enrollment FK only after service model is accepted; all types/actions pending | Candidate `starts_at`, optional `ends_at`, assigner, status/revocation reason are **recommendations**, not source-approved fields | Proposed indexes `(patient_id, starts_at)` and `(practitioner_id, starts_at)`; overlap/active uniqueness policy undecided | No table/model/migration. Assignment cardinality, assigner, service scope, effective dates, revoke/reassign/delegate rules **PENDING**. |
| `consent_records` | **Recommend** `id bigint` only after consent event/version semantics are approved | Candidate links to intake/patient and authenticated/signatory identity; guardian linkage only after legal authority is approved | Consent class, purpose, source revision, subject/signatory, capture/withdrawal timestamps are candidates; no field or NOT NULL set is approved | No global unique or “one current consent” constraint approved; likely history must be preserved | No table/model/migration. Consent classes, legal authority, withdrawal effect and processing gates **PENDING**. |
| `clinical_documents` | **Recommend** `id bigint` using existing Laravel convention, subject to S04 review | Candidate patient FK; accepted `template_versions.id` FK; practitioner/owner/assignment/appointment FKs remain unresolved | Content/status/context nullability and clinical metadata are not approved. Do not infer JSONB until architecture accepts it | No business unique key/index approved; performance indexes depend on access/list contracts | No table/model/migration. Patient link, permitted context, owner and access policy **PENDING**. |
| `clinical_document_versions` | **Recommend** `id bigint` if append-only versions are approved | Candidate `clinical_document_id → clinical_documents.id`; signer/audit references remain pending | Content snapshot/hash, signer, signed timestamp, amendment reason and predecessor are proposals; requiredness awaits lifecycle decision | Proposed unique `(clinical_document_id, version_number)` and index on predecessor only after version chain is approved | No table/model/migration. Existing `template_versions` is for template definitions and is not reusable for patient answers. Lifecycle/immutability contract **PENDING**. |
| `intake_submissions` / registration | **Recommend** separate intake/registration identity; exact table and PK type undecided | Candidate patient FK after confirmation; confirmation actor FK to `users.id` only if that identity link is approved | `PENDING_VERIFICATION` is a confirmed workflow state; other status values, transition columns, required fields, and confirmation timestamp are not physically approved | A stable confirmation subject/key must be unique for retry idempotency; exact constraint depends on chosen entity | No intake/registration table/model found in current Laravel migrations. Confirmation subject, patient link, actor relation, and retry behavior require physical design. **PENDING**. |

### Existing migration compatibility

- Technical `users.id` is bigint with a unique email; `permissions` is technical JSONB. Batch 3.2C adds `patients` and `rm_records`; no staff-profile migration exists.
- `clinical_document_templates.id` and `template_versions.id` are Laravel bigint IDs. `template_versions` already restricts deletion of its parent template and optionally references the technical approving user. These are template governance tables only.
- `security_audit_events` is a technical security log with no domain object FK, result/reason contract, or approved clinical retention policy. It must not be repurposed as the RM issuance ledger.
- `administrative_audit_events` exists with nullable `actor_id`, action/entity/entity_id, JSON changes, and timestamp. It could be evaluated for a transactional registration-confirmation event, but suitability, actor FK/integrity, allowed metadata, and retention are not approved by its existence. Do not silently treat `users.id` as an Admin Klinik identity proof.
- Patient/RM migrations were tested after framework, auth, technical-admin, and template-registry migrations on a fresh disposable PostgreSQL 17 database. They do not decide identity fields/matching, registration authorization, consent, or RM format.

## Recommended automatic RM implementation contract

### Laravel service and transaction boundary

Proposed service: `ConfirmPatientRegistration` (name is a technical recommendation). It receives a stable, authorized registration-confirmation subject and performs one database transaction:

1. Authenticate and authorize the actor against a dedicated server-side registration-confirmation permission. The canonical permission key and Admin Klinik role mapping must be defined in the existing RBAC contract; do not substitute generic technical `admin` or `users.write` access. Lock the registration-confirmation row (`SELECT ... FOR UPDATE`) once its canonical table/key is approved. Do not use an intake payload or client-supplied patient demographics as identity proof.
2. Resolve an existing Patient only through the approved identity-review result. Candidate duplicates remain unlinked until a human decision; never auto-merge.
3. For an existing Patient, lock that patient row and return its existing `rm_records` row. If a confirmed legacy Patient has no RM, stop with a reviewable conflict until a correction/backfill rule is approved; do not silently issue a second identity.
4. For a verified new Patient, create the Patient and RM in the same transaction. Lock the stable confirmation subject and enforce the unique `rm_records.patient_id` constraint.
5. Allocate the RM number through an injected `MedicalRecordNumberGenerator` / allocator. Do not hard-code a format. Candidate allocator choices: PostgreSQL sequence (concurrency-safe, gaps possible on rollback) or a locked counter row (supports scoped counters but serializes allocation). Format and acceptable gaps must be decided first.
6. Insert a minimal registration-confirmed/RM-issued audit event in the same transaction, with authenticated actor, subject, action, time, and outcome; no unnecessary clinical payload. The existing administrative audit table is a candidate, not an automatically approved target. Confirm event schema, actor relation, and retention before implementation.
7. Commit; only after commit return the issued/reused RM. Do not create appointment, payment, or clinical document records.

The shared patient key plus unique `rm_records.patient_id` makes retries for the same resolved Patient idempotent; locking the same confirmation subject serializes concurrent retries. A stable confirmation/idempotency key and its uniqueness/retention require an approved registration entity. A unique RM number remains the final database-level collision barrier. A number consumed from a PostgreSQL sequence may leave a gap if later transaction work fails; whether this is acceptable is an explicit approval question.

### Alternatives and trade-offs

| Choice | Recommendation | Alternative | Trade-off / decision still needed |
|---|---|---|---|
| Patient key | Bigint identity | UUID/ULID | Bigint matches existing Laravel schema; UUID can reduce guessability/distribute generation but changes FK/API conventions. Choose in accepted S04. |
| RM storage | Separate one-to-one `rm_records`, shared PK/FK to Patient | `patients.rm_number` unique column | Separate table keeps operational identifier distinct and allows issuance provenance; embedded column makes “one confirmed Patient has RM” easier to enforce but couples lifecycle. Select one; do not implement both. |
| Number generator | Injected DB-backed allocator behind a service | Application random ID | Sequence is simple/concurrent and globally unique but can gap; scoped counters avoid some gaps but serialize and need period/scope rules; random IDs may not match human-readable JMC usage. No format selected. |
| Audit | Append-only domain RM-issued event in the same transaction | Only `issued_at` columns | Event gives actor/action/result and retry provenance; requires approved audit schema/read/retention. Timestamp alone does not satisfy the reported audit requirement. |
| Idempotency | Lock approved registration-confirmation subject; return existing RM on retry | Client-only idempotency token | DB-backed lock and unique constraints survive process restarts; exact subject/key and dedupe retention depend on registration model. |

## Confirmed requirements versus remaining decisions

**Confirmed business requirements (from the user's report of explicit Product Owner confirmation):** `PENDING_VERIFICATION` before review; explicit confirmation by an authorized Admin Klinik; authenticated server-side permission check; create Patient+unique RM together for new patients; reuse RM for an existing verified patient; no duplicate issuance on retry/concurrency; no auto-merge; audit actor and confirmation event; no appointment/payment/clinical-document side effects. Intake alone issues no RM.

**Historical technical recommendations:** earlier revisions proposed separate intake/registration storage, row-lock idempotency, an injected allocator, and a transactional audit event. Batch 3.2D now approves and implements those registration-scope choices as listed in the reconciliation notice above. They do not approve adjacent patient, consent, staff, assignment, clinical-document, or UAT policy.

**Exact decisions required to pass the physical implementation gate:**

1. **S04/JMC source:** the scoped technical decision is recorded here, but acceptance of the full S04 ERD/dictionary as the JMC business baseline remains separate.
2. **Patient residuals:** approve identity/demographic fields and requiredness, registration-time field policy, and patient lookup/re-registration rules. The BIGINT auto-increment key is approved; Batch 3.2C adds no demographic columns or demographic unique constraints.
3. **RM residuals:** separate `rm_records`, unique Patient FK, and unique non-null `VARCHAR(30)` are approved. Select actual number format/character set, global vs scoped uniqueness semantics, reset/gap policy, allocator, legacy import, collision, and correction/reissue exceptions. “Follows registration month” is not a format decision.
4. **Registration/idempotency:** choose intake/registration table and PK, state-transition fields, confirmation permission key/role assignment, canonical confirmation subject/key, retry behavior, and handling of existing confirmed patients without an RM.
5. **RM audit:** decide whether existing `administrative_audit_events` is suitable or approve a domain event table; define actor FK/identity, fields, allowed metadata, event readers, integrity, and retention. Audit must be atomic with Patient+RM creation.
6. **Other entities:** staff identity/link cardinality, assignment lifecycle/scope, consent authority/evidence, document owner/access, version lifecycle/signature. These remain separate pending contracts.

## Scoped approval provenance

| Decision/package revision | Selected options / approved scope | Approver name and role | Date | Evidence locator | Exceptions |
|---|---|---|---|---|---|
| S04 Patient/RM minimum physical contract; Batch 3.2C | Patient `id BIGINT` auto-increment; separate `rm_records`; unique FK `patient_id → patients.id`; `rm_number VARCHAR(30) NOT NULL UNIQUE`; automatic issuance after authorized confirmation; reuse for an existing verified Patient; no auto-merge; atomic/idempotent/concurrency-safe/audited | Name not supplied; Technical Lead (as reported by user) | No signing date supplied | User-provided project conversation; no external URL/signature supplied | Does not approve remaining clinical entities |
| Batch 3.2D registration-confirmation technical contract | Registration states, database-backed idempotency/row locking, dedicated Admin Klinik role/permission, sequence-based allocation with formatter seam, append-only application audit, source-derived nullable identity fields, explicit verified Patient reuse/no merge | Name not supplied; Technical Lead (as reported by user) | No signing date supplied | User-provided project conversation; no external URL/signature supplied | RM format and mandatory identity keys remain closed configuration gates; not JMC UAT |

The Product Owner business rule and Technical Lead's scoped decisions are recorded according to the user's report. No signature, approver name, signing date, or external evidence locator has been fabricated. The Batch 3.2C-only implementation statement below is historical; Batch 3.2D registration implementation is recorded in the S10 migration proposal and decision package.

## Proposed first implementation slice after approval

The approved executable slice in Batch 3.2C is limited to additive `patients` and `rm_records` storage, constraints, and Eloquent relationships. Operational registration confirmation, RM allocation/format, authorization, idempotency, and audit remain separate and must not be exposed until their contracts are resolved. Keep `staff_profiles`, assignments, consent, clinical documents, and versions out of these migrations.

## FT-01 implementation status (2026-11-06)

The previously approved Batch 3.2D foundation is now connected to a source-traceable administrative intake flow for FORM-001/002. `patient_registrations` stores the pending submission and answer snapshot; `registration_intake_events` records submission/update actor and timestamp. Patient/RM creation remains confirmation-only. This is an implementation status update, not a new approval of JMC form contents, identity requirements, or RM numbering. The deployment gate remains closed pending the values in [the FT-01 activation decision request](S04-PATIENT-INTAKE-RM-ACTIVATION-REQUEST.md).
