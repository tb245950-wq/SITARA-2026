# S10 Batch 3 Approval Checklist and Source Inventory

**Prepared:** 2026-11-06 · **Audience:** Mugni, Juan, authorized JMC representatives
**Purpose:** Review and collect evidence before patient-linked clinical persistence. No approval is claimed.

## Source inventory

| Source | File / URL | Version | Author | Reviewer | Approval status | Last update | Related forms / relevance |
|---|---|---|---|---|---|---|---|
| Original JMC forms | [`docs/references/jmc/originals/`](../references/jmc/originals/) (24 files copied unchanged from the backup folder; see [`manifest.tsv`](../references/jmc/manifest.tsv)) | Mixed; per-file metadata is recorded in manifest; dates range across 2020–2026 | Mixed; e.g. Galih Widhi Priawan, Lisa BMDJMC, jmc jogja; unknown for some | Unknown; metadata last-editor is not a reviewer | **FOUND — APPROVAL/CANONICAL STATUS NOT VERIFIED** | Per-file metadata varies; exact values in manifest | FORM-001–FORM-017B; some forms absent or ambiguous, see mapping review |
| JMC Form-to-ERD Mapping Report (28 Oct 2026) | No matching file in inspected repo, Drive, or Notion exact-title search | Unknown | Unknown | Unknown | **MISSING** | Unknown | All forms and form-to-service/entity mapping |
| S04-FS-05 accepted logical ERD | Accepted artifact not found. Work item: [S04-FS-05](https://app.notion.com/p/8333179f7dbf83adb21481b577986756) | Accepted revision unknown | Work item owner: Mugni; artifact author unknown | Work item reviewer: Juan; artifact review evidence absent | **NOT VERIFIED**; task status “Ready” is not artifact acceptance; Evidence ID/GitLab ref empty | Work item last updated 2026-09-22; due 2026-09-24 | Patient, guardian, RM, intake, clinical relationships |
| Local logical ERD draft | [`docs/database/logical-erd-draft.md`](../database/logical-erd-draft.md) | 2026-10-20 draft | Not stated | Not stated | **DRAFT FOR REVIEW; implementation gate closed** | 2026-10-20 | Patient/guardian/RM/intake concepts; not accepted clinical ERD |
| S04 data dictionary | Accepted version missing. Local [`data-dictionary-draft.md`](../database/data-dictionary-draft.md) | 2026-10-20 draft | Not stated | Not stated | **DRAFT; explicitly no clinical schema approved** | 2026-10-20 | Identity/intake concepts; physical schema and clinical fields unresolved |
| S04-FS-05 baseline note | [`docs/phase-0-s04-fs-05-baseline.md`](../phase-0-s04-fs-05-baseline.md) | Local baseline snapshot | Not stated | Not stated | Records canonical acceptance as **NOT VERIFIED** | Local file date not established in this review | S04 artifact status |
| S10 canonical Work Board | [S10 sprint page](https://app.notion.com/p/61d3179f7dbf825ebef101a4fad52de9) and linked Work Items below | Sprint planned/provisional | Work-item owners listed below | Reviewers null on linked S10 items | **Unverified/planned**, not clinical approval | Sprint page last edit 2026-09-25 | Adult Biro/UAT scope; no canonical S10-FORM task found |
| Service & Form Catalogue | [Notion page](https://app.notion.com/p/6713179f7dbf8295807c0159d5961fb5) | Snapshot as of 2026-09-25 | Not stated | Not stated | `verification.state=unverified`; summary, now cross-checkable against some originals but not an approved mapping | 2026-09-25 | Daily report copies; evaluation source mismatch relevant to FORM-013/015 |
| Product & User Flows | [Notion page](https://app.notion.com/p/0083179f7dbf82f2a2a001266790c043) | Snapshot as of 2026-09-25 | Not stated | Not stated | `verification.state=unverified` | 2026-09-25 | Proposed F01–F14 and internal/product decisions; no form approvals |
| D-013 | [Notion decision](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5) | Effective 2026-09-19 | Authority recorded: Juan / Product Lead + SITARA delivery team | Not stated | Status ACTIVE internally; page verification `unverified`; **not JMC clinical approval** | 2026-09-25 | Lifecycle separation; no form fields, role grants, signer authority, or retention |
| JMC decision register | [`docs/business-process/jmc-decision-register.md`](../business-process/jmc-decision-register.md) | TASK 002, 2026-10-22 | Not stated | Not stated | JMC-DEC-01..17 OPEN / formal JMC approval required | 2026-10-22 | Identity, form catalogue, assessment, access, retention, governance |
| JMC RBAC proposal | [`docs/business-process/validation/jmc-rbac-proposal.md`](../business-process/validation/jmc-rbac-proposal.md) | TASK 003 draft, 2026-10-22 | Not stated | Not stated | Draft; proposed/blocked cells, no sign-off | 2026-10-22 | Roles and access; no permissions granted |
| Near-match progress report | [Laporan_SITARA_Revisi](https://docs.google.com/document/d/1xQQDDvRyXQBYIb-ypzpYaHSsg7jYM2mq2BidBANKtc0/edit?usp=drivesdk) | Progress through Sprint 06; cut-off 2026-10-18 | Muhammad Mughni Ishfi Pratama | Not stated | Progress report; not accepted ERD or mapping report | Drive updated 2026-10-19 | Historical implementation status; no verified form mapping |

### Canonical S10 work items found

The S10 sprint’s linked canonical Work Items query returned these four items. None is a form-to-ERD mapping approval task; all were **Backlog**, reviewers were unset, and no evidence reference was recorded at the time inspected.

| Canonical ID | Title | Owner | Reviewer | Status / priority | Link |
|---|---|---|---|---|---|
| S10-UX-01 | Design adult & document-assisted Biro workflows | Darrel | Not set | Backlog / P1 | [Work item](https://app.notion.com/0863179f7dbf83238b3901e03c7bc6e2) |
| S10-L-01 | Lock adult Biro scope & UAT entry criteria | Juan | Not set | Backlog / P1 | [Work item](https://app.notion.com/4043179f7dbf8228a697819ff98dd078) |
| S10-QA-01 | Run integrated QA & UAT pre-flight | Raihan | Not set | Backlog / P1 | [Work item](https://app.notion.com/5cd3179f7dbf826ca87501c4a25beecd) |
| S10-FS-01 | Implement adult Biro core & document-assisted capability | Mugni | Not set | Backlog / P1 | [Work item](https://app.notion.com/p/bff3179f7dbf82dda32a818aa020f3cb) |

The local `S10-FORM-*` labels in the implementation TODO are planning IDs only; reconcile or link them to canonical work items before treating them as board IDs.

## Explicit approval gates

“Approver” is the authority required, not a person already authorized. Dates remain blank until evidence is received.

| Gate | Required evidence | Status | Evidence currently available | Approver | Approval date |
|---|---|---|---|---|---|
| **G1 — Original forms verified** | Original blank forms, provenance, revision, usage rights, clinical owner verification | **PENDING** | 24 source files copied unchanged and source/copy hashes verified; 17 unique hashes; source structures extracted. Canonical revision, blank/current status, usage rights, and JMC approval still unconfirmed. | JMC clinical template owner, to be named | — |
| **G2 — Mapping reviewed** | Signed form ID ↔ source/version ↔ service ↔ practitioner ↔ data mapping, including disputed evaluations | **BLOCKED** | 28 Oct mapping report missing; O-CLN-01 mismatch remains | Authorized JMC clinical/service leads | — |
| **G3 — S04 ERD accepted** | Accepted S04-FS-05 ERD and data dictionary with revision and evidence | **BLOCKED** | Only 2026-10-20 drafts; Work Item Ready is not acceptance | Juan/reviewer and authorized architecture approver, to confirm | — |
| **G4 — Identity/RM rules approved** | Matching, duplicate handling, guardian authority, registration confirmation authorization, automatic RM issuance, format and physical keys | **PARTIAL — PATIENT/RM CORE APPROVED; OPERATIONAL GATE PENDING** | Technical Lead approval reported for Patient BIGINT auto-increment; separate `rm_records`; unique Patient FK; unique non-null `VARCHAR(30)` RM. PO behavior remains user-reported. Registration table, identity fields/matching, RM format/allocator, permission/role mapping, idempotency/audit schema and legacy exceptions remain open. See [S04 package](S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md). | Technical Lead for scoped physical core (as reported); Product Owner/JMC registration authority/RBAC approver for remaining decisions | Batch 3.2C |
| **G5 — Consent approved** | Required consent, guardian/signatory, purpose, withdrawal, exception evidence | **PENDING** | O-ADM-07 remains in validation | JMC privacy/legal and clinical authority | — |
| **G6 — Assignment/RBAC approved** | Role/action/object/field matrix, assignment lifecycle, ownership, sensitive psychology rules | **BLOCKED** | RBAC proposal is draft; O-CLN-03/O-PSY-04 unresolved | JMC clinical governance and privacy/security authority | — |
| **G7 — Signing/amendment approved** | Signer authority, attribution, immutable version, amendment/review/correction rules | **PENDING** | D-013 is an internal product contract; JMC-DEC-06/O-CLN-03 not closed | JMC clinical governance / authorized signatories | — |
| **G8 — Audit/retention approved** | Audit event/reader policy, record retention, archive, legal hold, disposition | **PENDING** | O-MGT-02 open; no clinical retention duration found | JMC privacy/security and records authority | — |
| **G9 — Canonical S10 task IDs reconciled** | Approved mapping of local planning tasks to canonical Work Board IDs and owners/reviewers | **PENDING** | Four canonical S10 items found; no canonical S10-FORM mapping task found; local IDs are planning labels | Juan / Work Board owner, if authorized | — |

## Batch 2.8 source-analysis evidence

- 24/24 copied files were verified byte-for-byte against the backup source; 17 unique SHA-256 values. The source matrix records duplicate clusters and metadata.
- 18 draft schemas and a 467-property field dictionary were produced (429 unique field rows after removing blocked FORM-015 duplicate mapping). The count includes object/array group properties and the blocked FORM-015 duplicate structure; third-party item-level instrument content is excluded.
- These outputs are technical proposals; none closes G1/G2, changes template approval, or activates a clinical template.

## Open questions and dependencies

1. Mugni/JMC to confirm that the 24 backup-folder files are the authoritative blank/current forms, and provide approval/revision/usage-right evidence plus the 28 October mapping report. Review the extracted matrix and explicitly resolve the shared OT-title evaluation copies.
2. Juan to provide the canonical ER-01..ER-12 definitions and reconcile local S10-FORM tasks to canonical Work Board items.
3. JMC to designate clinical template, service, privacy/records, identity/RM, consent, and signer approvers.
4. Resolve O-CLN-01 evaluation-source conflict and O-PSY-01/O-PSY-03 instrument/workflow authority before activating psychology or external-instrument workflows.
5. Supply the accepted S04-FS-05 ERD and data dictionary. Current local drafts explicitly do not approve clinical schema.

## Risks

- Wrong-patient association or duplicate RM if identity rules are guessed.
- Unauthorized disclosure if assignment, role, or psychology confidentiality is inferred from role labels.
- Invalid clinical attestation if signature authority or immutable version semantics are assumed.
- Unlawful or inappropriate collection/retention if consent and retention are invented.
- Incorrect form/service behavior if summaries or copied evaluation files are treated as official templates.

## Batch 3 readiness

**Verdict: BLOCKED for clinical persistence and workflow implementation.** Original reference files are now available, but their authority and approval are unverified; G1 remains PENDING, G2/G3/G6 remain BLOCKED, and no gate is PASS. Proceed with source validation and approval workshops; after gates close, reconcile the accepted ERD/data dictionary and form mappings, then design additive migrations and authorization tests. Do not activate templates or create patient-linked clinical records before the relevant approvals and evidence are recorded.


## Batch 2.9 blueprint evidence (2026-11-06)

- Added [implementation blueprint](../architecture/S10-CLINICAL-IMPLEMENTATION-BLUEPRINT.md), [migration plan](../architecture/S10-CLINICAL-MIGRATION-PLAN.md), [API matrix](../architecture/S10-CLINICAL-API-MATRIX.md), [frontend matrix](../architecture/S10-CLINICAL-FRONTEND-MATRIX.md), and [QA plan](../architecture/S10-CLINICAL-QA-PLAN.md).
- Registry reconciliation now identifies all 18 codes, candidate source filenames/checksums, schema paths, metadata candidates, conflicts, and approval states. It is documentation only; registry file/version remains unchanged.
- FORM-013 source fields are separated from the attended-session workflow proposal; appointment requirement remains unresolved and is not promoted to approved context.
- FORM-015 remains BLOCKED because all three copies are byte-identical OT evaluation content. Distinct approved sources or a signed shared-template decision plus mapping evidence are required.
- Database DDL is non-executable pseudocode with S04-dependent FK placeholders. API is not registered; renderer remains unrouted. No migration was created or executed, and no patient-linked persistence was added.
- **Gate statuses unchanged:** G1 PENDING, G2 BLOCKED, G3 BLOCKED, G4 PENDING, G5 PENDING, G6 BLOCKED, G7 PENDING, G8 PENDING, G9 PENDING. No approval evidence or approver/date was added by Batch 2.9.

## Batch 3 Phase 0 approval verification (2026-11-06)

See the detailed [Batch 3 approval verification report](S10-BATCH3-APPROVAL-VERIFICATION-2026-11-06.md). The reported Juan/JMC approval was not found as a dated, scope-specific approval artifact in the local package or available Notion registers. Do not change any gate to PASS on the basis of the report alone.

| Gate | Phase 0 verification | Status for implementation | Evidence / outstanding item |
|---|---|---|---|
| G1 | Source hashes verified; canonical revision, rights and JMC owner sign-off absent | AWAITING EVIDENCE | Manifest calls approval unverified; obtain approved source revision and rights. |
| G2 | D-013 allows technical registry capability; clinical mapping still open | AWAITING EVIDENCE | O-CLN-01/O-PSY-01/O-PSY-03 remain in validation; FORM-015 conflict and service mappings unresolved. |
| G3 | No accepted S04 ERD/data dictionary located | AWAITING EVIDENCE | S04-FS-05 has no Evidence ID/GitLab ref; local ERD/dictionary are drafts. |
| G4 | Some operational RM facts verified; matching/identity model unresolved | AWAITING EVIDENCE | O-ADM-02 resolved; O-ADM-01 remains in validation; accepted ERD absent. |
| G5 | No approved consent policy | AWAITING EVIDENCE | O-ADM-07 remains in validation. |
| G6 | RBAC and assignment not approved | AWAITING EVIDENCE | O-CLN-03 in validation; O-PSY-04 open; E-15-VN-D only partial. |
| G7 | D-013 internal lifecycle baseline is active; JMC clinical details remain open | PARTIAL — AWAITING JMC EVIDENCE | Co-sign, signer authority, correction, read/history, amendment exceptions unresolved under O-CLN-03. |
| G8 | No clinical audit/retention policy | AWAITING EVIDENCE | O-MGT-02 remains open. |
| G9 | Canonical S10 task mapping absent | AWAITING EVIDENCE | Reconcile local planning IDs with canonical board IDs and owners/reviewers. |

**Phase 0 decision:** Do not implement patient-linked clinical persistence or expose clinical workflows until the evidence request in the verification report is answered. The connector search for Drive/GitHub/Slack/Teams/Gmail could not run because workspace entitlement requires Business or higher; Notion sources were fetched and their verification/current-state limits are documented.

## Reported development-baseline decision

The user subsequently clarified that the Project Lead and authorized JMC representatives approved the project documents **as the development baseline**, and that JMC UAT follows implementation and internal QA. This is recorded without a fabricated date, signature, or evidence URL in [S10 Batch 3 Development Baseline](S10-BATCH3-DEVELOPMENT-BASELINE.md). It authorizes development against the documents; it does not claim UAT acceptance or erase specific unresolved source, schema, consent, assignment, access, retention, or FORM-015 conflicts. Gate PASS states and template activation still require their specific criteria.
