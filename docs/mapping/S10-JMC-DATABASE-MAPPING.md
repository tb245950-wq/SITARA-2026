# S10 JMC Database Mapping

**Status:** Technical candidate mapping only. No migrations or patient-linked persistence created in Batch 2.8. The accepted S04 ERD and physical data dictionary are still missing.

## Existing SITARA structures inspected

- Auth migration creates `users` and `security_audit_events`; `User` is the only relevant identity model. Neither represents a patient, guardian, RM record, appointment, attendance, service enrollment, or practitioner assignment.
- The clinical registry migration defines `clinical_document_templates` and `template_versions` (JSONB definition and validation schema) for versioned templates. They are source files and were tested on a disposable DB in earlier batch; the local `sitara_dev` snapshot in readiness docs did not include them. They store template definitions, not patient document data.
- No migration/model exists for `patients`, `guardians`, `patient_guardians`, `rm_records`, `intake_submissions`, `consent_records`, `service_enrollments`, `appointments`, `attendance_records`, `clinical_documents`, `clinical_document_versions`, `document_signatures`, `care_recommendations`, or clinical `audit_events`.
- `security_audit_events` is technical authentication audit, not a clinical audit store. The unrun technical-admin service catalogue migration is not a JMC-approved clinical service catalogue.

## Classification counts

Counts include schema group/container properties. `FORM-015` deliberately repeats the blocked duplicate source shape so its blocker is explicit; unique source-field count excludes those duplicate properties. Classification is from each schema field’s `x-database-mapping` extension.

| Classification | Count | Interpretation |
|---|---:|---|
| Existing database column | 0 | No source-derived form fields currently map to an existing patient/clinical column. |
| Existing relationship | 0 | No relevant patient, RM, appointment, service, attendance, or staff assignment relationship exists in migrations/models inspected. |
| Proposed clinical JSONB field | 291 | Candidate `clinical_documents.content`; requires accepted ERD, template mapping, access, lifecycle and retention rules. |
| Proposed normalized table / intake storage | 109 | Candidate patient/guardian/RM/consent/intake entities; all are absent locally and require accepted ERD/business rules. |
| External attachment/reference | 24 | External instrument metadata or authorized source reference only; no item content or score calculations. |
| Unresolved | 43 | Storage or identity boundary cannot be chosen from source alone; do not persist. |

## Form-level proposed mapping

| Form | Source-derived content | Candidate destination / class | Existing column/relationship? | Required decision |
|---|---|---|---|---|
| FORM-001 | 109 schema properties; see field dictionary | Proposed normalized table/intake storage: 83 schema properties; Proposed clinical JSONB field: 26 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-002 | 23 schema properties; see field dictionary | Proposed normalized table/intake storage: 23 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-003 | 9 schema properties; see field dictionary | Unresolved: 5 schema properties; Proposed clinical JSONB field: 4 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-004 | 14 schema properties; see field dictionary | Proposed clinical JSONB field: 14 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-005 | 43 schema properties; see field dictionary | Proposed clinical JSONB field: 37 schema properties; Unresolved: 6 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-006 | 8 schema properties; see field dictionary | Proposed clinical JSONB field: 8 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-007 | 7 schema properties; see field dictionary | External attachment/reference: 7 schema properties | No patient/clinical fields exist | Instrument rights, attachment policy, review/access, consent and retention |
| FORM-008 | 49 schema properties; see field dictionary | Proposed clinical JSONB field: 49 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-009 | 18 schema properties; see field dictionary | Unresolved: 6 schema properties; Proposed clinical JSONB field: 12 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-010 | 22 schema properties; see field dictionary | Unresolved: 6 schema properties; Proposed clinical JSONB field: 16 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-011 | 43 schema properties; see field dictionary | Unresolved: 5 schema properties; Proposed clinical JSONB field: 38 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-012 | 10 schema properties; see field dictionary | Unresolved: 3 schema properties; Proposed normalized table/intake storage: 1 schema properties; Proposed clinical JSONB field: 6 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-013 | 8 schema properties; see field dictionary | Proposed normalized table/intake storage: 2 schema properties; Proposed clinical JSONB field: 6 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-014 | 38 schema properties; see field dictionary | Proposed clinical JSONB field: 32 schema properties; Unresolved: 6 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-015 | 38 schema properties; see field dictionary | Proposed clinical JSONB field: 32 schema properties; Unresolved: 6 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-016 | 11 schema properties; see field dictionary | Proposed clinical JSONB field: 11 schema properties | No patient/clinical fields exist | Identity/RM, ERD, mapping, RBAC, consent, lifecycle, audit/retention |
| FORM-017A | 13 schema properties; see field dictionary | External attachment/reference: 13 schema properties | No patient/clinical fields exist | Instrument rights, attachment policy, reviewer authority, consent and retention |
| FORM-017B | 4 schema properties; see field dictionary | External attachment/reference: 4 schema properties | No patient/clinical fields exist | Copyright/rights, source owner, attachment policy, reviewer authority and consent |

## Field-level classification source

Each field property’s proposed destination, API field, type, sensitivity, source locator, and status is in the [`field dictionary`](S10-JMC-FIELD-DICTIONARY.md) and matching [`draft JSON schema`](schemas/). No field is classified as already persisted in a patient or clinical table. Candidate data should not be copied into `template_versions.definition`; that table is for schema/template definitions, not patient answers. The source contains highly sensitive patient/family identity numbers; these are not approved for collection and must stay blocked until JMC/privacy approval.

