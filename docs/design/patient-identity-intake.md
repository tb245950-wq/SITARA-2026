# Patient Identity & Intake — bounded source-based design

2026-10-20. **DRAFT FOR REVIEW; NOT APPROVED FOR IMPLEMENTATION.** Phase 4B is limited to concepts/guardrails actually recovered from Notion. Eight Identity/RM + Intake FR were read and cross-checked; open authority/field/access decisions prevent a final schema/API/UI. Local acceptance for all 37 FR stays NOT VERIFIED. [Sources](../requirements/sources/README.md), [exact register](../requirements/verification-register.md), [gate](../requirements/open-decisions.md).

**Later Product Owner correction (reported by user):** successful registration confirmation, not manual Admin issuance, automatically issues or reuses one unique permanent RM. Intake alone still creates no final Patient/RM; duplicate candidate review remains manual/no-auto-merge. This supersedes this historical draft's pending/manual RM behavior for development; physical key/table/numbering/idempotency and authorization decisions are still pending. See [S04 contract decision package](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md).

## Design basis and boundary

| Topic | Supported source contract | Open / intentionally unspecified |
|---|---|---|
| Patient identity | Verified service recipient; Patient, Guardian, RM separate — R02.1, D-003, glossary | Final identity fields and required evidence; identifier/unique/check choices and review approval |
| Registration | Intake Submission is preliminary; Admin verification precedes final Patient/RM objects — R04.1/2, D-003, F01 | Exact registration-fix eligibility, retry/re-entry and transactional/idempotency contract |
| Intake | Web plus Admin WA/phone/walk-in channels, explicit channel and shared lifecycle — R04.1, D-013 | Public release/authentication/anti-abuse model, per-channel minimum fields/consent O-ADM-07 |
| Patient identifier | One verified Patient has one permanent RM across services; automatically issue/reuse at successful registration confirmation — reported PO correction supersedes prior R02.2/F01 manual issuer | No. RM format, storage, uniqueness scope, corrections/reissue, collision/gap handling, confirmation idempotency and matching threshold; technical internal ID distinct from RM |
| Duplicate prevention | Manual review, no auto-merge; candidate stays separate until decision and audit — R02.3, D-003/006 | Candidate generation/matching signals/threshold, re-register exception and approval O-ADM-01 |
| Guardian/relationship | Separate Guardian; relationship must represent child and primary contact — R02.1, glossary | Relationship types, legal authority, cardinality, primary-contact enforcement, contact reuse and consent delegation |
| Ownership/access | Deny-by-default, object-level checks, minimum access — R01.2/R07.3, D-006, F13 | Approved patient visibility/field/action matrix O-PSY-04; co-sign/read/correction O-CLN-03; no new clinical roles implemented |
| Audit | Traceable actor/time/object/action/result/reason — R01.3, D-006 | Domain event schema, reason requirements, sensitive-diff minimization, retention and read permissions; Phase 3 audit does not satisfy all fields |
| Retention/privacy | Private external documents/access audit; synthetic-only delivery — R03.1/R15.3, D-010/011 | Consent/privacy/retention O-ADM-07/O-MGT-02; no patient retention duration inferred from 90-day security-log draft |

The sources name Admin, professional and patient/guardian actors. This document quotes those responsibilities; it does not provision roles, seed permissions, infer that Patient/Guardian must have login accounts, or grant all authenticated users patient access. “Self-registration” in glossary refers to submitting intake, not public account registration. Phase 3's absence of public user registration remains compatible.

## Conceptual identity and relationship map

The [logical ERD](../database/logical-erd-draft.md) shows the recovered concepts, sourced relationship existence, and unresolved cardinalities separately. The [dictionary](../database/data-dictionary-draft.md) distinguishes existing technical columns, source-described intake data, and undecided physical fields. A candidate table name from the canonical flow addendum is not an approved migration.

Patient identity must not be derived solely from a submitted name, age, telephone, household, or uploaded file. None of the read requirements approves a national identifier, phone uniqueness, a name/date-of-birth deduplication key, automatic merge, auto-generated RM format or age threshold defining child/adult. Those choices remain OPEN, not silently turned into constraints. A technical surrogate ID may be selected under the existing database conventions after review; it never replaces/defines the operational RM.

“One patient uses one RM” is a source business invariant (R02.2). Whether pending is an RM row without number, a separate issuance task, or an identity state is a physical design decision awaiting review. No nullable-number or automatic counter rule is adopted. Similarly, Guardian is a person/contact concept distinct from Patient; neither a global one-guardian-only constraint nor a full many-to-many cardinality is approved by the available source. D-004's one reminder number does not establish a global one-guardian identity constraint.

## Intake and verification contract

```mermaid
flowchart TD
    Contact["Web / Admin input WA, phone, walk-in — R04.1"] --> Received["Intake Submission: Received — D-013"]
    Received --> Review["Admin checks child/adult source variant and completeness — F01"]
    Review --> More["Needs Information — R04.1"]
    Review --> Duplicate["Duplicate Review; keep candidates separate — R02.3"]
    Review --> Verified["Verified only by explicit reviewed action — R04.2/F01"]
    Duplicate --> Decision["Manual decision + reason/audit; match threshold OPEN O-ADM-01"]
    Decision --> Verified
    Verified --> Identity["Explicit verified Patient / Guardian linking; no creation on submit — D-003"]
    Identity --> Confirm["Successful registration confirmation — reported PO correction"]
    Confirm -->|"new verified patient: issue unique RM atomically"| RM["One permanent RM"]
    Confirm -->|"existing verified patient: reuse"| RM
    RM --> Route["Routed / Withdrawn vocabulary — R04.1; detailed transition guards OPEN"]
    Verified --> Fixed["Admin marks registration fixed — R02.4/F02"]
    Fixed --> Required["Initial Record Required; child/adult variant — O-ADM-02 RESOLVED"]
    Required --> ReceivedRecord["Received + provenance/actor/time — F02"]
    ReceivedRecord --> Filed["Filed in RM or returned to Admin — F02"]
```

Diagram branches express source flow and guardrails, not a complete executable transition table. Re-entry from Needs Information, whether Withdrawn is reachable before Verified, undo/reopen, concurrency/idempotency and fixed-registration criteria are not resolved by a list of lifecycle words. These must be reviewed before implementation. No invented transitions are installed.

At submission time **no automatic Patient, RM, enrollment, final appointment or Payment Request** (D-003, R04.2, PRD). On successful registration confirmation, the reported PO correction requires the system to issue one RM for a new verified Patient or reuse the existing RM. The old manual Admin issuer and `pending` RM state are superseded. Duplicate matching/re-register thresholds remain open; candidate patients must not be auto-merged. Atomicity, retry identity, number format, allocation scope and audit schema require the S04 physical decision package before implementation.

After Admin marks registration fixed, initial record is mandatory for both variants, persists even if service is not continued, and may be completed while service proceeds. F02 is **not a booking or payment gate** (R02.4, F02, O-ADM-02 RESOLVED). No appointment implementation is authorized here. Clinical assessment/evaluation/special test mapping remains separate from this initial record; a sensitive child form is not copied wholesale to adult intake.

## Source-described intake information

R04.3 and E-18-CHAT-INTAKE describe child information (child identity, school/class, guardian, contact, residence, complaint, therapy history) and adult information (name, age, place/date of birth, address). This demonstrates variant differences, not a finalized required field list or permission to collect every field. O-ADM-07 expressly leaves mandatory/optional, per-channel minimization and consent unresolved. The dictionary therefore records information concepts without guessed database types, max lengths, enum values, mandatory flags or copying all source-form health history into structured storage.

No legal statement, consent checkbox wording, guardian authority rule, national ID, sex/gender classification, contact normalization algorithm or patient age boundary is invented. A signature on a source form does not prove lawful/final digital consent. Guardian linkage is not proof of legal decision authority.

## Access and ownership review inputs

| Operation / object | Source responsibility / prohibition | Implementation readiness |
|---|---|---|
| Submit initial information | Patient/guardian web or Admin input existing channels, R04.1 | Public submission access, abuse limits and permitted payload pending approved contract; no endpoint built |
| Verify/match/link identity; confirm registration and ensure one RM | Manual duplicate review/no auto-merge remains supported; RM creation/reuse at successful confirmation is the reported PO correction superseding manual issuance | Confirmation authority, stable idempotency subject, data scope, number format, exceptions and record-access rules require approval |
| Mark registration fixed / manage initial record | Admin operational handoff, R02.4/F02/O-ADM-02 | Completion criteria, visibility, privacy and lifecycle review needed |
| View patient/RM/guardian/intake | Minimum necessary, object authorization, deny if unresolved, D-006/R01.2 | O-PSY-04 unresolved; no global role permission or case ownership inferred |
| Edit/sign clinical content | Clinical owner responsibility; Admin does not sign clinical content, R07.3 | Quoted boundary only; clinical document implementation out of Phase 4 scope |
| Download/export external file or patient data | Private access and audit, R03.1/F13 | O-MGT-02/rights/read scope pending; no upload/download feature built |
| Correct/delete/link/merge records | No auto-merge and traceability, R02.3/R01.3 | Detailed approved operations/retention not available; no destructive operation permitted |

A future matrix must state action, object, assigned/owner/case scope, allowed fields, actor, preconditions, denial behavior and evidence. Positive professional/cross-service access cannot be inferred from having an account or from Phase 3's technical audit permission. Unauthorized paths must yield 401/403 independently of UI hiding; all current proposed patient actions remain unimplemented.

## Auditability, minimization and retention

Planned sensitive actions include verification, identity link/match/re-register decision, RM issuance, initial-record handoff and patient-data access. They are derived from R02.2/3/4, R03.1 and R01.3; event names/storage columns remain unapproved until the domain audit contract is reviewed. At minimum the source requires actor/time/object/action/result/reason; payload differences must not copy unnecessary health/contact text into logs. Phase 3 security audit stores a smaller event/actor/time subset and must not be represented as complete clinical audit coverage.

Retention periods, correction/deletion rules, file export/download, backup copies, consent evidence owner and exceptional access all need authority under O-ADM-07/O-MGT-02/O-PSY-04. The Phase 3 90-day security-audit draft cannot be reused as patient/RM/intake retention. No real records or restricted original artifacts were read or created; test designs use fully fictional cases only.

## Implementation gate and review handoff

[Planned test cases](../testing/patient-identity-intake-cases.md) link each expectation to requirement/decision and mark blocked assertions. Review this document, ERD, dictionary, field/identifier policy and access matrix as one revision. Reviewer/authority identities must be explicitly supplied; Notion work-item role metadata is not a sign-off on this independent draft.

Current result: **source recovery complete; bounded design PARTIAL; implementation BLOCKED**. No migration, model, patient API, frontend module or data write is made. The [open decision packet](../requirements/open-decisions.md) is prepared locally and has not been sent to any stakeholder. Phase 5 requires separate authorization.

## Phase 4B review-only addendum

The [decision package](../reviews/phase-4b-decision-package.md) reviews matching scenarios (DP-01), field/consent policy (DP-02), patient action/object access (DP-03), privacy (DP-04), physical-model alternatives (DP-05), state/audit/idempotency (DP-06), source reconciliation (DP-07) and implementation authorization (DP-08). These are PROPOSED/NEEDS APPROVAL or BLOCKED, not accepted policy. Manual merge/unmerge are not established operations in the recovered FR and are excluded from the proposed baseline pending a separate approved requirement. Five inherited blocker groups remain open; zero are newly resolved by document review. User authorization is REVIEW ONLY, not Phase 4C approval.

Figma is an intended visual reference but [access remains blocked](../frontend/figma-screen-inventory.md). No screen can define a patient field, uniqueness key, consent rule or clinical permission. Current conceptual relationships and unspecified physical constraints remain unchanged; the package supplies alternatives and consequences for review rather than selecting them silently.
