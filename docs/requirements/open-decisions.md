# Phase 4 — open decisions, conflicts and implementation gate

2026-10-20. Canonical statuses are copied unchanged. Local blocker IDs below are documentation findings, not invented FR IDs or new canonical validation entries. Sources: [register](verification-register.md), [snapshots/index](sources/README.md), [design](../design/patient-identity-intake.md).

## Blocking Identity/Intake implementation

| Local ID | Canonical dependency / status | Concrete missing decision | Source / affected scope | Closure evidence required |
|---|---|---|---|---|
| P4-B01 | [O-ADM-01](https://app.notion.com/p/f783179f7dbf8302a4d801f616b9fd9d), IN VALIDATION | Minimum matching signals, sufficient match vs re-register, duplicate-review exceptions, legacy correction, RM numbering format/scope, registration physical key/idempotency, and Admin Klinik confirmation permission mapping | User-reported explicit PO decision: `PENDING_VERIFICATION`; authenticated Admin Klinik with approved server-side registration-confirm permission explicitly confirms; system creates/reuses unique permanent RM atomically/idempotently/audited. Supersedes historical manual Admin issuer. Batch 3.2C Technical Lead approval closes only Patient BIGINT PK and separate RM table/unique FK/unique `VARCHAR(30)` shape; internal key remains distinct from No. RM. | Confirm identity match/re-register and legacy exception criteria; select No. RM format/scope/gap/reset policy; approve registration schema/idempotency anchor and dedicated confirmation permission/role assignment; decide audit target; record exact authority/revision |
| P4-B02 | [O-ADM-07](https://app.notion.com/p/9273179f7dbf8272929f81ec5fad0d7a), IN VALIDATION | Child/adult required/optional fields per channel, privacy notice, valid consent evidence, retention/privacy owner | R04.3/R02.4; source form is not legal consent approval | Approved field/consent/minimization matrix; no copying sensitive form fields by assumption |
| P4-B03 | [O-PSY-04](https://app.notion.com/p/1363179f7dbf8213918b015144737e02), OPEN; [O-CLN-03](https://app.notion.com/p/59b3179f7dbf825e94578116b36fde7e), IN VALIDATION | Patient/RM visibility, minimum Admin disclosure, professional scope, exceptional access/amendment | R01.2/R07.3/R03.1, F13; Phase 3 technical Gate is not a patient access matrix | Explicit action × object × role/assignment × scope × data disclosure matrix approved by clinical/privacy authority |
| P4-B04 | [O-MGT-02](https://app.notion.com/p/cc03179f7dbf828fb0d781bdf983f9df), OPEN | Final retention, export/download, correction/deletion, backup/privacy ownership, real-data authorization | R03.1/R15.2/R15.3; production blocker canonically; unresolved privacy constraints recorded for draft | Data policy decision with authority, retention classes and exceptions; synthetic-only continues regardless |
| P4-B05 | Phase 4C user gate, review absent | Logical ERD/data dictionary, identifier choices and full transition/access specification have no recorded review approval | All Identity/Intake implementation | Review outcome for exact revision, outstanding changes closed, explicit access approval and allowed implementation scope |

O-ADM-02 (initial record after fixed registration, not a booking gate) and O-ADM-08 (routine Admin routing) are **RESOLVED** in the recovered Validation Register. Do not ask them as wholly unresolved again. They do not close O-ADM-01/07, access policy, or special clinical mapping.

The canonical packet permits synthetic/manual fallback where specific rules remain open. That does not satisfy the user's stricter Phase 4C approval/review gate. We therefore prepare bounded design and tests but do not implement even a guessed synthetic patient schema. O-MGT-02 alone is not described as blocking all synthetic development; the absent review/access approval and unfinished identity/intake rules independently keep Phase 4C closed.

## Source conflicts requiring reconciliation

| Local ID | Finding with sources | Consequence / handling |
|---|---|---|
| P4-C01 | PRD v1.1 groups R01 as Intake and R13 as Security; atomic register uses R01.1–3 Security, R04.1–3 Intake, R13.1–3 Migration/Reporting, and R15.3 Security. Other groups also drift. | Preserve all 37 actual IDs and domains; reference atomic URL/row, not inferred PRD ranges. Product owner must approve normalization; no IDs renamed here. |
| P4-C02 | R08.3 Supported/Active permits shared Okupasi/Wicara/Perilaku evaluation/label normalization; D-013 body explicitly forbids treating mismatch as shared applicability, and catalogue/O-CLN-01 remain conflicted/IN VALIDATION. | Recorded semantic conflict; clinical binding remains blocked. Does not invent a new patient identity rule; do not mark R08.3 resolved/implemented. |
| P4-C03 | Six ID-text/relation discrepancies: R09.1 E-18-CHAT-INTAKE lacks relation; R07.1 O-ADM-03 lacks relation; R06.5/R04.3/R02.3 have E-18-VN-ADMIN-OPS relations absent from text; R13.3 has E-09-OPS-ARTIFACTS relation absent from text. | [Exact diff](sources/link-reconciliation.json). Keep text and relations separate; missing relation is not absent source content or evidence failure. Owner review before canonical repair. |
| P4-C04 | D-012 still calls PRD v1.0 the active baseline; PRD body says v1.1 effective 19 Sep and supersession line names v0.1–v0.4. | Both copied; v1.1 is the retrieved document's declared contract, not an inferred supersession update to D-012. Confirm current version in review. |
| P4-C05 | D-007 and engineering contract require private GitLab/Wiki/MR/CI as engineering record; user explicitly authorizes independent local Git and prohibits internal GitLab. | User scope governs this execution. Deliver local docs/commits/evidence; do not claim corporate GitLab DoD/CI/Wiki satisfied or change D-007. |
| P4-C06 | Canonical Supported/Active is not synonymous with no blocker: R01.2, R05.2, R06.3, R07.3 still list bounded validations. | Use each blocker scope; never use status alone as automatic implementation permission. |

Canonical Evidence Registry verification statuses were observed, not independently revalidated from restricted originals. Original patient forms/voice notes were not fetched. Expected tests/work-item evidence IDs are not passing test evidence. The local minimal audit implementation lacks the complete domain object/action/result/reason contract in R01.3; Phase 3 PASS remains technical foundation, and R01.3 local acceptance remains NOT VERIFIED.

## Review packet prepared, not sent

Follow [D-014](https://app.notion.com/p/b123179f7dbf8365a4c28109a613c700): one consolidated request through Admin JMC, with responsible internal clinical/privacy/management authority recorded. This document sends no message and updates no canonical record.

Required responses for this design: (1) O-ADM-01 match/re-register and RM decisions; (2) O-ADM-07 field/consent matrix and initial-record completion criteria; (3) patient action/read/export matrix and minimum disclosure; (4) privacy/retention owner and synthetic/production boundary; (5) approval of the exact local ERD/dictionary and proposed tests. Each answer should include authority/consulted role, date, decision, source, exceptions and affected FR/flow. No response is approval. Technical details without business authority are recorded as proposals until review.

## Phase 4C gate outcome

| User gate | Outcome at close |
|---|---|
| Identity/RM and Intake FR verified | SOURCE READ for 8 relevant rows; semantic readiness PARTIAL due O-ADM-01/07 and privacy/access gaps |
| Logical ERD and dictionary reviewed | NOT VERIFIED — bounded draft ready for review, no recorded approval |
| Patient access approved | BLOCKED — matrix absent; no new clinical roles assigned |
| Acceptance criteria and test cases | Source AC available and planned cases documented; incomplete decisions prevent final assertions; no execution claimed |
| No blocking requirement conflict | NOT SATISFIED — decisions/gate gaps above remain; broader source drift explicitly unresolved |

**Implementation gate CLOSED.** No patient migrations/models/APIs/frontend, DB operations, real-data processing or Phase 5. Phase 4 overall PARTIAL/BLOCKED. Continue only after the missing decisions and review are recorded plus user approval for the resulting scope; a generic request to proceed does not supply absent clinical policy.

## Phase 4B review-only disposition

[Decision package](../reviews/phase-4b-decision-package.md) is **REVIEW READY**, with five inherited gate groups OPEN and zero newly RESOLVED. DP-01–08 provide alternatives, recommended options, authority/evidence requirements and DB/API/frontend/test consequences. O-ADM-02/O-ADM-08 remain already-resolved source facts; this review creates no new canonical resolution or approval. No clinical migration or Phase 4C/5 implementation occurs. Existing technical-only disposable regression may run without introducing domain schema.

Separate [Figma audit](../frontend/figma-screen-inventory.md) is BLOCKED on source access; an installed connector alone did not expose callable readers. Visual exports/access are needed before actual frame/token inventory and comparison; patient policies cannot be inferred from design frames. No stakeholder request is sent by these documents.
