# Domain Glossary — recovered Phase 4 working view

2026-10-20. Read-only local view of [canonical glossary](https://app.notion.com/p/07b3179f7dbf8291aa4601f09921c5fc); [full snapshot](sources/glossary.md). Definitions below are paraphrases tied to source terms, not new clinical policy. Implementation acceptance remains NOT VERIFIED.

| Term | Meaning and boundary in recovered source | Requirement / decision reference |
|---|---|---|
| Intake Submission | Preliminary information from web or Admin's WA/phone/walk-in input; separate from verified Patient/RM, appointment and payment | R04.1/2, D-003/013, F01 |
| Patient | Verified individual receiving services; not every submitted contact | R02.1, D-003, F01 |
| Guardian | Responsible contact/guardian, separate from Patient; usually a primary contact is identified, without a finalized legal/cardinality rule | R02.1; glossary; O-ADM-07 |
| RM | One permanent, unique operational medical-record number per verified Patient; issued/reused automatically at successful registration confirmation, not on intake alone; distinct from technical ID and submission number | Later Product Owner correction reported by user supersedes historical R02.2/F01 manual pending/issued source wording; format/physical scope remains pending |
| Registration | Ambiguous general term: identify whether it means submission, verification, Patient creation or Admin marking fixed | R04.1/2, R02.4; glossary |
| Self-registration | User-entered web intake submission; does not imply user-account signup or automatic verification | R04.1/2, D-003 |
| Initial Record / Preliminary | Initial record required after registration is fixed; child/adult variants, received/filed/return tracking; not a booking gate | R02.4, F02, O-ADM-02 RESOLVED |
| External Clinical Document | Original outside document plus provenance/review state; not an internal diagnosis or automatic routing instruction | R03.1, D-013, F01/F13 |
| Service Enrollment | Relationship of Patient to a service; distinct from a single appointment | R06.1, F03; boundary only in Phase 4 |
| Appointment / Attendance | Scheduled service commitment vs actual presence; separate state/side effects | R05.1/R06.3, D-013; not implemented here |
| Clinical Document / Signature | Owner-authored draft, explicit sign, revision; administrative handling does not authorize clinical signing | R07.3, D-006/013 |
| Template Family / Template-backed | Versioned source-backed form family; availability does not approve all service mappings/fields | D-005/013; O-CLN-01/O-ADM-07 |
| Object-level Authorization | Actor must be permitted for a specific record/scope; login or hidden UI is insufficient | R01.2, D-006, F13 |
| Safe Fallback | Explicit provisional manual/restricted behavior; neither silence nor implementation shortcut is policy approval | Validation Register; D-011/014 |
| Source Artifact / Evidence | An artifact/claim with provenance and authority boundary; registry VERIFIED is not local UAT or proof of all downstream rules | Evidence Registry; R15.3 |
| Logical ERD / Data Dictionary | Reviewed model/field semantics and unknowns; source candidate table names do not mean a migrated schema | Engineering contract; Phase 4C user gate |

Full canonical glossary also covers TKA, Psychology, reminder, package and governance terms. Those definitions are preserved in the snapshot rather than expanding Phase 4 into future implementation. Original glossary's PII/de-identification phrasing is not treated as a legal determination; user constraints for this execution remain synthetic-only and no real patient data.
