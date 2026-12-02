# S10 Clinical Decision Register — Approval Draft

**Prepared:** 2026-11-06
**Audience:** Mugni, Juan, and authorized JMC representatives
**Status:** Review package only. No clinical decision is approved by this document.

**RM rule supersession (reported Product Owner clarification, 2026-11-06):** The historical Admin-manual/pending-RM behavior cited by older evidence is superseded for the current development baseline. Intake alone issues no RM; successfully confirmed registration automatically issues or reuses one unique permanent RM, atomically, idempotently, and with an audit record. This is a conversation-reported business requirement, not a fabricated signed approval artifact. Physical keys, number format/allocator, idempotency anchor, audit schema, legacy exceptions, and duplicate matching remain pending. See [S04 physical database contract package](S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md).

**Batch 3.2B authorization clarification (reported Product Owner confirmation, 2026-11-06):** registration starts in `PENDING_VERIFICATION`; only an authenticated Admin Klinik with `patients.registration.confirm` may explicitly confirm it. The reported Technical Lead-approved 3.2D contract is implemented with a dedicated `admin_klinik` role, server-side permission checks, database-backed registration/idempotency, and append-only confirmation audit. Do not substitute technical `admin` or `users.write`. RM format and mandatory identity keys remain fail-closed configuration gates.

**FT-01 implementation status (2026-11-06):** source-bound administrative intake for FORM-001/002, Admin Klinik list/detail/edit screens, and authenticated intake APIs are implemented and regression-tested. Recovered source checksums are verified; FORM-001/002 approval status remains unverified. Intake itself creates no Patient or RM. See the FT-01 section in [S10 TODO](../tasks/S10-CLINICAL-FORMS-TODO.md) and [S04 activation decision request](S04-PATIENT-INTAKE-RM-ACTIVATION-REQUEST.md). This status update does not approve clinical templates or imply UAT acceptance.

## Important ID note

No canonical definitions for **ER-01 through ER-12** were found in the inspected repository, available Notion references, or targeted Drive searches. The ER IDs below are therefore preserved as **placeholders**. The topics are proposed questions to make review concrete; they do not assert the intended meaning of any canonical ER ID. Please provide the canonical ER register or confirm these topic assignments before importing them into a project board. Existing `JMC-DEC-01..17` IDs are a separate open decision register and are not aliases for ER IDs.

## Decision entries

Unless otherwise evidenced below, status is **PENDING — no approval evidence**. Recommendations are safety-oriented proposals, not business rules. Where JMC choice is required, the safe interim behavior is deny/defer and keep clinical persistence and templates inactive.

### ER-01 — Original form provenance and template identity *(proposed placeholder topic)*

- **Question:** Which original JMC form revision, official code, and approval state defines each proposed template?
- **Current evidence:** 24 reference files have now been copied unchanged from the user-designated backup tree to [`docs/references/jmc/originals/`](../references/jmc/originals/); see its manifest for hashes and available file metadata. Canonical/current revision and JMC approval are still unverified. `FormRegistry.php` remains `0.1-proposal` and `unapproved`; the 2026-10-28 mapping report is still missing. Notion Service & Form Catalogue is a summary with `verification.state=unverified` (last edit 2026-09-25).
- **Options:** (a) supply approved originals and code/version list; (b) approve a controlled transcription/mapping exercise; (c) defer affected templates.
- **Recommendation:** (a), then review each mapping; defer until evidence exists.
- **Database impact:** approved template/version provenance and effective dates; no template persistence until approved.
- **API impact:** approved templates only; currently no live clinical API.
- **UI impact:** show unavailable/awaiting approval; no entry form.
- **Security/privacy impact:** prevent use of unlicensed or unapproved content and accidental disclosure.
- **Required approver:** authorized JMC clinical template owner; approver name to be designated.
- **Approval status / evidence:** **PENDING**; no signed source or approval record found.

### ER-02 — Form-to-service and practitioner mapping *(proposed placeholder topic)*

- **Question:** Which service, patient category, qualified practitioner, and workflow owns each form, including evaluation variants?
- **Current evidence:** proposed categories/roles in the registry derive from the implementation brief. Notion catalogue reports identical OT-header evaluation files in OT/Wicara/Perilaku folders; O-CLN-01 remains open.
- **Options:** approved service/form catalogue; separate templates per service; shared template only with explicit JMC confirmation; defer disputed forms.
- **Recommendation:** use a signed per-code mapping; keep FORM-015 blocked until source conflict is resolved.
- **Database impact:** template-service association and allowed practitioner scope.
- **API impact:** template listing/filtering and authorization depend on approved mapping.
- **UI impact:** role dashboard availability and patient context.
- **Security/privacy impact:** wrong specialty access or clinical content presented in the wrong workflow.
- **Required approver:** JMC clinical/service leads; Juan for product mapping if delegated.
- **Approval status / evidence:** **PENDING**; catalogue is unverified and not a signed mapping.

### ER-03 — Patient identity, matching, and RM reference *(proposed placeholder topic)*

- **Question:** What are the authoritative patient-matching, duplicate resolution, guardian, and RM issuance rules?
- **Current evidence:** the user explicitly reports PO confirmation of pending verification followed by explicit, permission-checked Admin Klinik confirmation; atomic Patient/RM create-or-reuse; idempotency/concurrency; no auto-merge or operational side effects; and actor/event audit. This supersedes historical manual issuance. Batch 3.2C/3.2D user-reported Technical Lead approvals cover the scoped Patient/RM and registration/permission technical foundations; those migrations and services exist. Local JMC-DEC-04 and O-ADM-01 remain open/in validation; the full S04 ERD remains draft. Exact mandatory identity keys and official RM formatting/scope/gap policy remain unconfigured.
- **Options:** provide the approved RM formatter/scope/gap behavior and required identity keys per form; or keep confirmation disabled while intake remains pending. Resolve exceptional legacy/duplicate cases explicitly; never auto-merge.
- **Recommendation:** preserve the confirmed business behavior and leave issuance closed until the exact values in the S04 activation request are supplied. Do not collect sensitive identity numbers absent approval.
- **Database impact:** canonical patient FK, unique RM constraints, merge/history rules.
- **API impact:** patient lookup/create and document patient reference.
- **UI impact:** registration, duplicate review, guardian linkage.
- **Security/privacy impact:** wrong-patient chart linkage is high severity; minimize collected data.
- **Required approver:** JMC registration/medical-record authority and privacy owner.
- **Approval status / evidence:** RM business behavior is **CONFIRMED PER USER-REPORTED PO DECISION**. Technical Lead approvals reported in the conversation cover the scoped Patient/RM and registration-confirmation technical foundations; see [S04 package provenance](S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md) and [registration decision](S04-REGISTRATION-CONFIRMATION-TECHNICAL-DECISION.md). FORM-001/002 source-field approval is unverified. Required identity keys and official format/scope/gap policy remain **PENDING**, so production confirmation stays disabled. This is not JMC UAT acceptance.

### ER-04 — Appointment and attendance linkage *(proposed placeholder topic)*

- **Question:** Which documents require an appointment, an attended session, or neither, and what makes a session eligible?
- **Current evidence:** registry proposes FORM-013 requires appointment context and an attended session; that field is proposal metadata. D-013 separates Appointment, Attendance, and Clinical Document.
- **Options:** required appointment FK per template; optional contextual FK; no appointment for assessment; prohibit reports for absent sessions.
- **Recommendation:** decide per template; require eligible attended session for FORM-013 only if JMC confirms; never auto-create report for absence.
- **Database impact:** appointment/attendance FK and eligibility constraints.
- **API impact:** draft creation must validate session eligibility.
- **UI impact:** choose eligible session or show unavailable state.
- **Security/privacy impact:** prevent documentation against wrong visit or absent patient.
- **Required approver:** JMC clinical operations and scheduling owner.
- **Approval status / evidence:** **PENDING**; D-013 is an internal state contract, not session eligibility approval.

### ER-05 — Practitioner identity, ownership, and assignment *(proposed placeholder topic)*

- **Question:** What records establish practitioner identity, service qualification, assignment, ownership, delegation, and revocation?
- **Current evidence:** no approved staff/assignment model was found in S04 accepted artifacts; local RBAC is explicitly a draft. O-CLN-03 and O-PSY-04 remain unresolved.
- **Options:** assignment to appointment; service enrollment; explicit patient assignment; combinations with temporal validity and revocation.
- **Recommendation:** fail closed unless a current, server-verifiable assignment and practitioner identity are established; do not infer qualification from a role label.
- **Database impact:** FK to approved staff profile and assignment source.
- **API impact:** every read/write/sign check must verify ownership and assignment.
- **UI impact:** assigned-patient lists and reassignment behavior.
- **Security/privacy impact:** blocks cross-patient and cross-service access.
- **Required approver:** JMC clinical governance and HR/credentialing authority.
- **Approval status / evidence:** **PENDING**; no approved assignment contract.

### ER-06 — Admin Klinik metadata and content boundary *(proposed placeholder topic)*

- **Question:** Which exact document metadata may Admin Klinik see, and which clinical fields/attachments remain confidential?
- **Current evidence:** implementation brief asks for administrative status without automatic content access; local RBAC proposal says metadata-only but remains draft. O-PSY-04 is open.
- **Options:** (a) deny all document access; (b) approved metadata allowlist; (c) broader access only under separately approved exception.
- **Recommendation:** deny clinical content; allow no metadata until an explicit field/status allowlist is approved.
- **Database impact:** metadata/status fields must be separable from protected payload.
- **API impact:** separate metadata and content projections with policy checks.
- **UI impact:** admin status view only after allowlist approval.
- **Security/privacy impact:** protects clinical confidentiality, especially psychology documents.
- **Required approver:** JMC privacy owner and clinical governance.
- **Approval status / evidence:** **PENDING**; no approved allowlist.

### ER-07 — Role, assignment, and object authorization *(proposed placeholder topic)*

- **Question:** Which role/action/object/field combinations are permitted for Admin Klinik, Terapis, and Psikolog, including sensitive psychology documents?
- **Current evidence:** local RBAC proposal is DRAFT; O-CLN-03/O-PSY-04 open. No clinical policy/endpoint is implemented.
- **Options:** explicit deny-by-default matrix by role, service, assignment, ownership, template, state, and field; narrowly scoped delegated access if approved.
- **Recommendation:** default deny; approve matrix before endpoints or grants.
- **Database impact:** assignment and role references; avoid embedding authorization in client state.
- **API impact:** Laravel policy checks for every list/detail/version/action.
- **UI impact:** menus reflect access but are not authority.
- **Security/privacy impact:** prevents IDOR, cross-role and cross-service disclosure.
- **Required approver:** authorized JMC clinical/security authority; Juan to record product contract.
- **Approval status / evidence:** **PENDING**; no signed matrix or test acceptance.

### ER-08 — Draft ownership and editing *(proposed placeholder topic)*

- **Question:** Who may create, read, edit, transfer, or abandon a draft, and how are concurrent edits handled?
- **Current evidence:** D-013 defines a Clinical Document as a separate entity and internal lifecycle direction; it does not settle ownership, concurrency, delegation, or field access. Batch 2.6 has no patient-linked persistence.
- **Options:** owner-only; assigned care team; explicit delegate; version/lock policy.
- **Recommendation:** draft remains private to authenticated authorized owner and approved assignment until JMC decides broader team access; use concurrency protection.
- **Database impact:** owner/assignment references, status, optimistic version/lock metadata.
- **API impact:** owner checks on create/update; conflict response for stale revision.
- **UI impact:** draft save indicator and conflict recovery.
- **Security/privacy impact:** limits draft exposure and overwrite.
- **Required approver:** JMC clinical governance and operational owner.
- **Approval status / evidence:** **PENDING**; no approved draft access rule.

### ER-09 — Signing authority and attribution *(proposed placeholder topic)*

- **Question:** Who may sign which template, what constitutes a valid signature, and what identity/evidence must be recorded?
- **Current evidence:** D-013 says signature is explicit; it does not establish JMC signer authority. Registry signature metadata remains proposal. JMC-DEC-06 and O-CLN-03 are open.
- **Options:** authenticated practitioner action tied to version; additional re-authentication; co-signature where specifically required.
- **Recommendation:** never treat typed name as authenticated signature; require an authorized actor and immutable version binding after policy approval.
- **Database impact:** signer user/staff reference, timestamp, version reference, signature evidence metadata.
- **API impact:** explicit sign action; reject unauthorized/state-invalid requests.
- **UI impact:** confirmation and clear identity/version before signing.
- **Security/privacy impact:** nonrepudiation and proper signer authority; minimize signature data.
- **Required approver:** JMC clinical governance and authorized signatory authority.
- **Approval status / evidence:** **PENDING**; no approved signer matrix.

### ER-10 — Amendment, correction, and version immutability *(proposed placeholder topic)*

- **Question:** How are signed documents corrected, amended, voided, or superseded, and who may perform each action?
- **Current evidence:** D-013 proposes lifecycle Draft → Signed → Amended; local proposals call for immutable prior signed versions, but clinical correction semantics and authority are unresolved.
- **Options:** append-only amendment; separate correction note; void/reissue with linked history; combinations defined by reason.
- **Recommendation:** never overwrite a signed version; defer amendment endpoint until reason, authority, re-signing, and visibility rules are approved.
- **Database impact:** immutable version chain, parent/supersedes references and reason metadata.
- **API impact:** explicit amendment action; reject update to signed content.
- **UI impact:** history and clear amended/superseded labels.
- **Security/privacy impact:** preserve provenance while restricting history to authorized users.
- **Required approver:** JMC clinical governance and records authority.
- **Approval status / evidence:** **PENDING**; D-013 is not JMC approval.

### ER-11 — Clinical audit events *(proposed placeholder topic)*

- **Question:** Which clinical events are recorded, who may inspect them, what data is logged, and how is event integrity retained?
- **Current evidence:** O-MGT-02 remains open. Existing technical `security_audit_events` is not a clinical audit policy. No clinical audit table exists in Batch 2 scope.
- **Options:** event allowlist for create/read/update/sign/amend/export/denial; content-free metadata; restricted audit readers.
- **Recommendation:** record approved security-relevant actions with minimal metadata, never duplicate clinical payload into logs; define reader and retention before implementation.
- **Database impact:** separate clinical audit model/table and indexes/retention.
- **API impact:** audit generation for approved actions; no client-supplied actor identity.
- **UI impact:** no audit viewer absent reader approval.
- **Security/privacy impact:** accountability balanced against sensitive log exposure.
- **Required approver:** JMC privacy/security and records authority.
- **Approval status / evidence:** **PENDING**; no approved event/reader/retention policy.

### ER-12 — Consent, retention, archive, and deletion *(proposed placeholder topic)*

- **Question:** What consent evidence is required, how is it withdrawn, and how are documents retained, archived, exported, or deleted?
- **Current evidence:** O-ADM-07 consent/fields and O-MGT-02 retention/privacy remain open. No approved duration or archival rule found. Technical log retention is not a clinical records rule.
- **Options:** JMC-approved schedule by record type; legal hold/archive; correction/de-identification where legally permitted; documented consent states and scope.
- **Recommendation:** do not collect/persist clinical payload until approved retention and consent rules exist; do not invent a duration or destructive delete behavior.
- **Database impact:** consent evidence, retention class, archival state and restricted deletion semantics.
- **API impact:** consent/eligibility gates and controlled export/retention operations.
- **UI impact:** consent status and authorized record-status visibility.
- **Security/privacy impact:** lawful processing, minimization, child/guardian authority, and protection against irreversible loss.
- **Required approver:** JMC privacy/legal/records authority and authorized clinical representative.
- **Approval status / evidence:** **PENDING**; no signed policy or duration found.

## Requested action

1. Provide the canonical ER-01..ER-12 definitions and confirm whether this register is the right place to record them.
2. Name the authorized approver(s) for each decision.
3. Attach dated evidence referencing the exact source revision and decision scope.

Until then, these entries are proposals only; no migration, clinical endpoint, template activation, or clinical permission is authorized by this register.
