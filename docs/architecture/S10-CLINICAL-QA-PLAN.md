# S10 Clinical QA Plan

**Status:** EXECUTABLE SPECIFICATIONS FOR FUTURE APPROVED IMPLEMENTATION · no patient-linked clinical feature is currently under test here. Use only synthetic identities and a disposable PostgreSQL database. Do not run these against staging/production.

| ID | Test specification | Expected result | Status / dependency |
|---|---|---|---|
| Q-SCHEMA-01 | Given each approved template version and synthetic valid payload, validate on server against stored schema; include every supported field type and boundary. | No errors for valid values; schema/version is server-owned. | TEST WHEN IMPLEMENTED; schemas currently drafts |
| Q-SCHEMA-02 | Submit missing required values, wrong scalar types, unsupported select/radio/checkbox options, unknown keys, invalid date/range, malformed repeatable/table row and nested invalid values. | Field-path errors; no submitted PHI echoed; no write on invalid payload. | TEST WHEN IMPLEMENTED |
| Q-TEMPLATE-01 | List/read a proposed, blocked, inactive, unknown or unapproved template. | Unapproved/blocked absent from list; detail returns unavailable response; cannot create draft. | Existing registry unit checks cover activation guard; API test pending route |
| Q-PATIENT-01 | User with patient A scope requests patient B list/detail/create/update/version/sign/amend using B's known ID. | Deny at every path; no clinical content or existence leak beyond approved error convention. | PENDING G4/G6/disclosure policy |
| Q-ROLE-01 | Admin Klinik requests a document detail, version or attachment with clinical content. | Only explicitly approved metadata projection; default deny for clinical content. | PENDING G6 metadata allowlist |
| Q-ROLE-02 | Terapis attempts psychology docs and Psikolog attempts therapy docs without approved cross-service grant. | Deny; frontend hidden state is insufficient. | PENDING G6 role/service matrix |
| Q-ASSIGN-01 | Assigned practitioner reads eligible patient/doc; another same-role practitioner without assignment attempts same operations. | Assigned access only within approved scope; unassigned denied. | PENDING canonical assignment, G6 |
| Q-ASSIGN-02 | Assignment expires/revokes/reassigns while draft or signed history exists. | Access follows approved continuity/ownership policy; audit captures policy-relevant change. | PENDING assignment lifecycle, G6/G8 |
| Q-LIFE-01 | Authorized actor creates draft using approved schema and valid patient context. | Draft stored with server actor, template version and allowed context; create audit event. | PENDING migrations/API and G1–G6/G8 |
| Q-LIFE-02 | Authorized draft owner changes valid content; concurrent stale ETag/version update follows race policy. | Current draft updates; stale request receives conflict; no lost update. | PENDING ownership/concurrency decision |
| Q-LIFE-03 | Attempt update/delete of a signed version through every edit path. | Denied/conflict; bytes/content hash and prior version unchanged. | PENDING G7 immutable contract |
| Q-LIFE-04 | Sign a valid draft; try missing required values, unauthorized signer, stale version, typed-name-only, replay/double-sign. | Only approved authenticated signer can sign exact version once; invalid transition rejected and audited. | PENDING G6/G7 signature evidence |
| Q-LIFE-05 | Amend signed version with valid/invalid reason and content; inspect prior version. | New linked version only; original remains immutable; invalid reason/role denied. | PENDING amendment/reason/co-sign decisions G7 |
| Q-AUDIT-01 | Create/read/update/denial/sign/amend/export (if added) each emits server-derived event with minimal metadata. | Approved event vocabulary and actor/result recorded; no clinical content or secrets in metadata. | PENDING G8 event/read/retention policy |
| Q-CONTEXT-013 | FORM-013 draft with no appointment; with attended appointment; absent/cancelled/unfinalized session; mismatched service/enrollment/patient. | Outcome matches explicit approved eligibility matrix; no implicit appointment requirement or auto-report on absence. | PENDING JMC decision + G2/G3/G6 |
| Q-DB-01 | Migrate up/down on empty disposable Postgres; inspect FK/index/unique constraints and data preservation on existing synthetic template tables. | Additive tables only, rollback drops only new tables, no cascade to master/template entities. | PENDING accepted DDL/G3 |
| Q-UI-01 | Renderer: keyboard navigation, labels/errors, nested schema, read-only, invalid schema and unapproved-template empty state across responsive widths. | Accessible operation; never expose or activate unapproved schema. | Existing synthetic UI tests exist; extend against approved contract |

## Fixture and evidence rules

Use synthetic patients with clearly fictional names/IDs, synthetic users per role, explicit assigned/unassigned pairs, and an approved test-only schema fixture that cannot be loaded in production. Tests of clinical policies stay marked pending until their expected allow/deny result is signed off. Capture migration output, HTTP status/body shape, database version-row comparisons and audit event assertions without retaining real PHI.

## Release criteria

No clinical persistence release until G1–G9 evidence and applicable field/service approvals are recorded, all policy-dependent tests have non-PENDING expected results, database rehearsal passes, and route/controller/policy/Form Request/DTO code has regression and IDOR coverage. Batch 2.9 itself makes no clinical runtime changes; therefore no backend/frontend application test suite is claimed here.
