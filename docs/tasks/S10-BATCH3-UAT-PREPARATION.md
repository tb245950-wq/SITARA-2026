# S10 Batch 3 — UAT Preparation

**Status:** Preparation only; internal QA is still in progress. This is not JMC UAT and does not represent UAT acceptance.

## Governance

The project owner reports that the Project Lead and authorized JMC representatives approved the project documents as the development baseline. JMC UAT is intended to follow implementation and internal QA. This report records no fabricated approval date, signature, evidence URL, or document-level approval. See [reported development baseline](../decisions/S10-BATCH3-DEVELOPMENT-BASELINE.md).

## Current feature inventory

| Area | Current state | UAT availability |
|---|---|---|
| Form source/schema provenance | Registry proposal entries reference recovered source copies and draft schemas with SHA-256 identifiers. Hashes establish byte identity only. | Internal QA only; source revision and clinical use remain unapproved. |
| Form activation | No form is activated. Entries remain proposals; FORM-015 remains blocked. | Not available for clinical UAT. |
| Shared Vue renderer | Reusable renderer exists, with synthetic-schema component tests. It is not a role-authorized clinical workflow. | Renderer interaction may be reviewed internally using synthetic schemas only. |
| Patient/document persistence and clinical API | Not implemented. Patient identity, accepted ERD, consent, assignment, and clinical access contracts are unresolved. | Not available. |
| Role dashboards | Existing application workspaces do not yet provide authorized clinical document workflows. | Not available. |

## Form implementation matrix

| Forms | Implementation state | UAT state |
|---|---|---|
| FORM-001–006, FORM-008–014, FORM-016 | Registry proposal/provenance only; no activated templates or patient-linked persistence. | Not ready. |
| FORM-007, FORM-017A, FORM-017B | External-instrument/reference scope only; no restricted instrument reproduction or unapproved scoring. | Not ready; rights and workflow decisions pending. |
| FORM-015 | Blocked due to duplicate OT evaluation source conflict; no approved distinct Speech/Behavior evaluation source. | Blocked. |

## Role-based scenario catalogue

These are proposed UAT scenarios for execution after implementation and internal QA. Expected authorization outcomes must match the approved RBAC matrix when one is finalized.

| ID | Persona | Scenario | Synthetic data / expected evidence |
|---|---|---|---|
| UAT-ADM-01 | Admin Klinik | Find a synthetic patient and review authorized administrative document status. | Synthetic patient `SYN-P-1001`; metadata-only view; verify clinical content is absent unless an explicit approved grant exists. |
| UAT-ADM-02 | Admin Klinik | Attempt to open a sensitive psychology document. | Synthetic document `SYN-D-2001`; expect the approved denial/metadata behavior and an audit trace. Do not assume access. |
| UAT-TER-01 | Terapis | Open a synthetic patient assigned to the therapist and an approved therapy template; save a draft. | Synthetic user `SYN-T-01`, patient `SYN-P-1002`; capture form, validation, and persistence evidence. |
| UAT-TER-02 | Terapis | Attempt access to another therapist's unassigned patient/document. | `SYN-T-02` requests `SYN-P-1002`; expect deny according to approved assignment policy. |
| UAT-PSY-01 | Psikolog | Open an assigned synthetic psychology case and save a draft of an approved template. | Synthetic user `SYN-PSY-01`, patient `SYN-P-1003`; capture authorized view and server validation. |
| UAT-PSY-02 | Psikolog | Attempt access to a therapy-only document without an explicit cross-service grant. | Synthetic document `SYN-D-2002`; expect deny unless the approved matrix explicitly grants access. |
| UAT-LIFE-01 | Authorized practitioner | Sign a draft and verify immutable version history; then create a permitted amendment. | `SYN-D-2003`; capture authenticated attribution, timestamps, old/new version identifiers, and audit events. Run only once lifecycle policy is approved. |
| UAT-013-01 | Therapist | Submit FORM-013 with and without appointment/attendance context. | Synthetic attended, absent, cancelled, and unlinked sessions; outcomes remain pending the FORM-013 eligibility decision. |
| UAT-015-01 | Therapist | Search for FORM-015. | Verify it remains unavailable while its source conflict is unresolved. |

## Test identities and data

No UAT users or accounts have been created. Once the role and assignment contract is approved, provision dedicated non-production accounts named `SYN-ADM-01`, `SYN-T-01`, `SYN-T-02`, `SYN-PSY-01`, and `SYN-PSY-02` through the application's approved identity process. Use fictional patients `SYN-P-1001`–`SYN-P-1003`, synthetic appointments/documents, and no real patient data. Do not reuse production credentials or send passwords through this document.

## Known issues and blockers

- The local S04 ERD and data dictionary are explicitly drafts; patient/RM keys and foreign-key targets are not an accepted physical contract.
- Consent requirements, practitioner assignment, cross-service access, Admin Klinik metadata allowlist, and sensitive psychology access need explicit policy outcomes.
- Signing/amendment attribution, reasons, concurrency, retention, archival, and audit vocabulary need implementation-level decisions where the baseline is silent.
- FORM-013 appointment/attendance eligibility and therapy-code meaning remain pending.
- FORM-015 has a source conflict and remains blocked.
- Recovered source files and generated JSON schemas are backup/draft material; integrity does not prove canonical revision or clinical approval.
- No clinical persistence, endpoint, role dashboard workflow, or activated form is currently claimed by this preparation document.

## Defect report format

For each issue record: UAT ID; build/commit; date and tester role (no secrets); page and action; synthetic record IDs; preconditions; numbered reproduction steps; expected behavior and source requirement; actual behavior; severity (Blocker/Critical/Major/Minor); frequency; screenshot/video/log evidence with PHI removed; request/response status and correlation ID where applicable; workaround; retest result and build. Never attach real patient content or credentials.

## Evidence checklist

- Build identifier, environment, deployment timestamp, and feature flags.
- Approved baseline revision and exact form source/schema revision under review.
- Synthetic user role and assignment setup, without password/token disclosure.
- Synthetic patient/document/session identifiers.
- Steps, expected and actual result, HTTP status, and correlation ID.
- Screenshots for responsive layout, validation, empty/error/unauthorized states, signed read-only state, and history where implemented.
- Internal QA suite result and unresolved defect list.
- UAT participants' outcome and corrections requested, recorded by the authorized project process; do not infer UAT acceptance from test execution.

## Readiness decision

**Not ready for clinical UAT.** The application must first implement the approved baseline, resolve or explicitly isolate the dependencies above, pass internal QA, and provide a non-production build with synthetic test accounts and data. UAT acceptance remains a later JMC decision.
