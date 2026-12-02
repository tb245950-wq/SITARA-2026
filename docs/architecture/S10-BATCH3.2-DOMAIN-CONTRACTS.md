# S10 Batch 3.2 — Patient and Clinical Domain Contract Review

**Status:** Batch 3.2C records scoped Technical Lead approval of the minimum `patients` and `rm_records` physical core, communicated through the project conversation. Only those two tables and their Eloquent relationship are executable in this slice. Registration/intake schema, RM numbering, permission mapping, idempotency anchor, audit design, and all other clinical contracts remain unresolved.

## Evidence classification

### A. Requirements supported for development

- The current technical `users` table is authentication identity, not a patient, guardian, or verified practitioner profile. It has a `bigint` identity, unique email, password hash, technical `permissions` JSONB, and timestamps.
- The recovered S04 requirements distinguish intake submissions from manually verified Patient identity. Candidate duplicates must be reviewed; no automatic merge or identity match by name/phone is specified.
- **Confirmed PO business rule (user-reported):** before confirmation a registration is `PENDING_VERIFICATION`; only an authenticated Admin Klinik with the approved registration-confirmation permission may explicitly confirm it. The server then atomically creates a new verified Patient+one unique permanent RM or reuses the RM of an existing verified Patient. Retries/concurrent calls must not duplicate issuance; audit records the actor/event; similar names/DOB never trigger merge; Intake alone issues no RM; no appointment/payment/clinical-document side effects. This supersedes the historical manual-RM workflow. It does **not** approve physical table/key/field details or an actual role-permission assignment.
- **Scoped technical approval (user-reported):** `patients.id` BIGINT auto-increment; separate `rm_records`; `patient_id` BIGINT FK to `patients.id` with UNIQUE; `rm_number VARCHAR(30) NOT NULL UNIQUE`. The implementation adds only timestamps and restricts parent delete/key update. No identity/demographic columns are added because their required dictionary fields remain unapproved. This is not JMC UAT acceptance or approval of the remaining S04/S10 contracts.
- The Patient/RM key relationship and column size are approved. The No. RM format/allocator/scope/gap/reset rules, legacy exceptions, Patient identity fields, registration state table, confirmation/idempotency subject, exact permission key and Admin Klinik role mapping, and audit schema remain for explicit S04/RBAC approval.
- Initial-record tracking vocabulary is `required`, `received`, `filed`, `returned`; completion is not an appointment-creation blocker.
- The development baseline says implement and internally QA before JMC UAT. It is not UAT acceptance and does not by itself approve every clinical field or access grant.
- D-013 supplies an internal object-separation/state direction and explicit signature action. The available S10 lifecycle approval request still marks clinical signing authority, amendment authority, consent, retention, and archive rules pending.
- Deny-by-default is the safe current behavior. The S10 RBAC document is an approval request, not a permission grant.

### B. Existing technical infrastructure

| Existing item | Actual scope | Not established by it |
|---|---|---|
| `users` / auth migration | Technical login principal and technical permissions; migration contains `id`, `email`, `password`, `permissions`, timestamps | Patient identity, verified staff credentials, clinical profession, or clinical authorization |
| `security_audit_events` | Technical security event, nullable `actor_id`, timestamp | Clinical audit contract, patient/document linkage, reader permission, or retention policy |
| `clinical_document_templates` | Template catalog metadata, candidate/approval/status constraints and publication index | A patient document or patient relationship |
| `template_versions` | Versioned template definition/schema, unique `(clinical_document_template_id, version)`, approval evidence, and restrictive template/user FKs | A clinical response, signer authority, patient link, or consent evidence |
| `FormSchemaValidator`, `FormRegistry`, `FormProvenanceVerifier` | Server-side proposal schema validation, inactive proposal registry, source/schema byte integrity checks | Approval of schema content or permission to persist patient answers |

The template registry migration is not a patient-document schema. Batch 3.2C adds only `Patient` and `RmRecord` models/migrations. No registration, staff profile, assignment, consent, clinical document/version/signature, or clinical Policy model/migration exists. No clinical routes are registered.

### C. Unresolved requirements

The local S04 ERD and data dictionary remain **DRAFT FOR REVIEW** outside the scoped Batch 3.2C Technical Lead approval. Patient identity attributes/matching; RM format/allocator; registration authorization/idempotency; guardian cardinality/authority; practitioner identity/credential verification; assignment object/cardinality/effective dates/revocation; document owner vs assigned practitioner rights; consent prerequisites and withdrawal; clinical field visibility; signer/re-auth/co-sign rules; amendment authority/reason; audit event/read access; retention/archive/deletion; and FORM-013 appointment/attendance eligibility remain unresolved. FORM-015 remains blocked by the source conflict.

## Minimum entity contract matrix

`UNRESOLVED` means no field, key, nullability, unique index, FK action, or cardinality should be committed to a migration until its named decision is resolved.

| Entity | Canonical/physical status | PK / FK | Required and nullable fields | Unique/cardinality contract | Invariant and implementation status |
|---|---|---|---|---|---|
| `users` | Existing technical entity | `users.id` is bigint in current migration; no patient FK | Email, password, technical permissions, timestamps as existing migration defines | Unique email | Do not repurpose as Patient or clinical staff profile. |
| `patients` | **Scoped Technical Lead approval recorded** | `id BIGINT` auto-increment PK; no FK targets in this slice | `id`, Laravel timestamps only; no required identity fields invented | PK | Patient identity matching and merge rules remain separate. Patient model/migration added in Batch 3.2C; does not persist intake demographics. |
| `rm_records` | **Scoped Technical Lead approval recorded** | `patient_id BIGINT` FK to `patients.id`, UNIQUE, `RESTRICT` delete/update; implementation uses separate BIGINT auto-increment `id` | `rm_number VARCHAR(30) NOT NULL`; Laravel timestamps | UNIQUE patient_id and UNIQUE rm_number | Enforces one RM per Patient and no number duplicates. RM format, allocator, and issuance lifecycle remain pending. Model/migration added in Batch 3.2C. |
| Intake/registration confirmation | No physical contract | Entity/key/actor relation unresolved | `PENDING_VERIFICATION` is a business status; other states/fields pending | Idempotency anchor unresolved | No migration/model/route. |
| Practitioner/staff profile | No canonical entity found | `users.id` may be an auth principal only; staff FK and credential reference unresolved | Profession, staff number, credential and active state undefined | Unresolved | A login account is not proof of practitioner identity/qualification. No profile or model. |
| Practitioner assignment | Candidate relationship only | Candidate practitioner/patient FKs and key types unresolved | Assigner, service, start/end, revocation, delegation fields unresolved | Cardinality and overlap rules unresolved | No access from clinic membership or guessed patient ID. No assignment table/model. |
| Consent evidence | Candidate concept only | Patient/intake/signatory links unresolved | Scope, form revision, authority, timestamp, withdrawal fields unresolved | Multiplicity/versioning unresolved | No universal consent boolean or inferred gate. Consent policy must precede patient-linked processing. |
| `clinical_document_templates` | Existing template catalog migration/model | `id`; no Patient FK | Exact fields in existing migration | Nullable unique proposal code | Catalog only; publication constraints do not activate unapproved registry entries. |
| `template_versions` | Existing template-version migration/model | `id`; template FK; nullable approver FK to technical user | Definition/schema and provenance in existing migration | Unique `(template_id, version)` | Template definition only, not a patient answer. Existing approved-version immutability applies to template content. |
| `clinical_documents` | Candidate only; no physical contract | Candidate patient, template-version, author/owner, appointment/session FKs all unresolved | Status/content/timestamps and nullable context unresolved | Document multiplicity and external ID policy unresolved | No patient-linked persistence until identity, consent, assignment and lifecycle rules are settled. |
| `clinical_document_versions` | Candidate only | Candidate document FK, version ID/sequence, signature link unresolved | Content representation/hash, actor, timestamp and amendment reason unresolved | Version uniqueness and parent chain unresolved | Signed-version immutability is a proposal requiring approved lifecycle/authority. |
| `document_signatures` | Candidate only | Candidate version and authenticated principal/staff FK unresolved | Signature evidence, re-auth and co-sign fields unresolved | Signature count/cardinality per version unresolved | Typed name is not authenticated attribution; no signer policy implemented. |
| Clinical audit | Domain concept; current technical table is separate | Actor and document/patient FK types unresolved | Action/result/reason and minimal metadata contract not fully approved | Event uniqueness/order/partitioning unresolved | Do not reuse technical security audit or log clinical payload; retention/readers pending. |

## Authorization and consent contract

| Boundary | Current safe behavior | Decision still required before allow |
|---|---|---|
| Patient/document routes | No routes are registered; proposed clinical routes remain unavailable | Accepted patient key, consent gate, assignment and resource disclosure convention |
| Admin Klinik | No clinical document access; deny by default | Exact administrative metadata fields, list/filter/export and exceptions |
| Terapis | No patient/document access | Canonical role and service mapping, assignment semantics, owner/team access, session eligibility |
| Psikolog | No patient/document access | Canonical role, assignment and sensitive psychology content/attachment access |
| Draft/sign/amend | No implementation; deny by absence | Owner, eligible signer, immutable version/evidence, amendment authority/reason/re-sign policy |
| Consent | No clinical processing gate can be inferred from form fields | Required consent class, subject/signatory authority, evidence, withdrawal and exceptions |

### Consent enforcement points to resolve

The contract must identify whether consent is required at each boundary: (1) collecting/submitting intake information, (2) manually linking a verified intake to a Patient, (3) creating or attaching a clinical document, (4) sharing a document with another practitioner/service, and (5) retaining or using an existing record after withdrawal. These are decision prompts, not assumed gates. The relevant consent class, guardian authority, evidence version, withdrawal effect, and exceptions at each point remain **PENDING**; no general consent flag or automatic transition is implemented.

### Audit requirements supported at the concept level

The recovered audit requirement calls for recording actor, time, object, action, result, and reason where applicable, with minimum necessary metadata and no clinical payload in technical logs. The physical event names, patient/document FK policy, authorized readers, integrity/tamper controls, and retention are unresolved. Existing `security_audit_events` remains technical and is not silently extended or reused for clinical records.

## Lifecycle disposition

The internal D-013 direction names `Draft → Signed → Amended` and explicit signing. The JMC lifecycle approval document still marks actor eligibility, signature evidence, version storage/immutability, amendment reason/authority, co-sign, exceptional correction, retention and archival as **PENDING**. Therefore no executable lifecycle transition validator is added in this batch: it would encode clinical authority or correction semantics that are not settled. Existing template-version immutability is template governance, not patient-document lifecycle behavior.

## Migration disposition

The scoped Patient/RM physical core is approved and implemented in Batch 3.2C. No registration confirmation, RM number generation, audit event, role mapping, consent, staff, assignment, clinical-document, or clinical authorization migration is implied. See [S04 Physical Database Contract Approval Package](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md) and [S10 Batch 3.2 Migration Proposal](S10-BATCH3.2-MIGRATION-PROPOSAL.md).
# Batch 3.2D technical-lead-approved registration baseline (reported conversation decision)

- `patient_registrations` stores `PENDING_VERIFICATION`, `CONFIRMED`, or `REJECTED`; confirmation locks the row and is idempotent on the registration identity.
- `admin_klinik` plus `patients.registration.confirm` are required server-side. Technical `admin` and `system-administrator` are not implicitly authorized.
- RM allocation uses a PostgreSQL sequence behind an injected formatter. The official JMC format is not supplied; configuration gate defaults closed.
- `application_audit_events` records authenticated actor and registration/Patient/RM references only, in the same transaction, with database-enforced append-only behavior.
- New Patient attributes are source-derived from the extracted JMC FORM-002 field dictionary. Identity values are nullable; sensitive identity-number collection is excluded. Confirmation stays disabled until the approved required-field list is configured.
- Existing-patient reuse requires an explicit verified Patient selection and an existing RM. No demographic matching or merge. No appointment, payment, or clinical-document side effect.
- Reported Technical Lead approval is conversation provenance only; no signature, date, or external evidence is asserted. This is not JMC UAT acceptance.

