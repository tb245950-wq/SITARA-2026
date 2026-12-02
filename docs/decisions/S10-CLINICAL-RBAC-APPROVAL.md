# S10 Clinical RBAC — Approval Matrix

**Prepared:** 2026-11-05 · **Status:** DRAFT FOR JMC REVIEW · **Default:** DENY

This is an approval request, not an access grant. No patient-linked clinical endpoints or policies are implemented. The local RBAC proposal dated 2026-10-22 is expressly a draft; O-CLN-03 and O-PSY-04 remain unresolved in the available decision records. Admin Klinik is not a technical system administrator by virtue of this business role.

## Proposed matrix (all allow cells require approval)

| Actor / action | Patient administration | Initial-record tracking | Appointment management | Document metadata | Clinical content / draft | Signed document | Amend | Sensitive psychology documents |
|---|---|---|---|---|---|---|---|---|
| **Admin Klinik** | Pending field-level scope; default deny | Pending status-only fields and exceptions; content denied | Pending action/transition authority | Deny until exact allowlist approved; then allow only approved fields | Deny | Deny | Deny | Deny, including content and attachments |
| **Terapis** | Deny unless separately approved | Deny unless separately approved | Deny unless separately approved | Deny until assignment-scoped allowlist approved | Deny by default; candidate access only to approved therapy template/document and assigned eligible patient/session | Deny until signed-history rule approved | Deny until amendment authority approved | Deny unless explicitly assigned and separately approved |
| **Psikolog** | Deny unless separately approved | Deny unless separately approved | Deny unless separately approved | Deny until assignment-scoped allowlist approved | Deny by default; candidate access only to approved psychology template/document and assigned patient | Deny until signed-history rule approved | Deny until amendment authority approved | Deny until explicit sensitivity, assignment, and access rules are approved |

## Cross-cutting approval questions

| Subject | Proposed rule for review | Approval state |
|---|---|---|
| **Patient assignment** | JMC must identify the canonical assignment object, assigner, service scope, start/end time, revocation, delegation, and reassignment behavior. No access inferred from knowing a patient ID or working at the clinic. | PENDING |
| **Document ownership** | Define owner as a verified practitioner identity linked to the applicable assignment. Decide whether team members, supervisors, or delegates may read/edit. | PENDING |
| **Draft access** | Proposed owner-only while draft, with assignment recheck on every request. Broader access only through explicit approved matrix. | PENDING |
| **Signed access** | Decide whether the author, current assigned practitioner, supervisor, or care team may read historical signed versions. No implicit access from current assignment to unrelated service history. | PENDING |
| **Amendment** | Require explicit role/action, applicable assignment, reason, immutable prior version, and any review/co-sign step specified by JMC. Until defined, deny. | PENDING |
| **Administrative metadata** | JMC must enumerate each allowed field/status and filtering/export behavior. “Metadata” is not a blanket permission. | PENDING |
| **Sensitive psychology documents** | Require an explicit separate decision for list visibility, detail, attachments, recommendation visibility, export, and supervisory access. Default deny to Admin Klinik and Terapis. | PENDING |
| **Cross-role/cross-service** | Deny unless a specific, audited exception is approved. Do not use broad role inheritance. | PENDING |
| **Break-glass / emergency** | No access path proposed as active. If required, JMC must define reason, approval, time limit, notification, audit, and post-review. | PENDING |

## Required policy checks after approval

Every server request must validate active authenticated user, role and permission, patient/service assignment, practitioner ownership, approved template and version, document state, and appointment eligibility when applicable. Check list, detail, version history, attachments, sign, amend, export, and search paths. Unauthorized object access must be denied consistently (HTTP response convention to be decided in API contract); UI visibility is not enforcement. Never grant privileges based only on a frontend role label or a typed practitioner name.

## Approvers and evidence requested

JMC must designate the clinical governance approver, privacy/security approver, and operational owner. Juan may record the product decision if authorized, but that does not substitute for JMC clinical approval. Record named approver, role, date, exact matrix revision, scope, exceptions, and signed/minuted evidence. **No such approval evidence is currently attached.**
