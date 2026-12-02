# S10 — Clinical Form Management System TODO

Tanggal audit: 2026-11-06
Status: **IN PROGRESS — Batch 2.6 safe renderer/API/RBAC preparation; Batch 3 clinical persistence blocked**
IDs below remain local planning identifiers. Notion contains a planned S10 sprint and linked work-item system, but no exact `S10-FORM-*` task mapping was located. No GitLab access or external task creation was performed.

Batch 2.5 runtime/source/RBAC/migration readiness evidence is in [S10-BATCH3-READINESS.md](S10-BATCH3-READINESS.md). Batch 2.6 API/RBAC proposals are in the companion contract documents below.

## Audit baseline

- Backend: Laravel 13 API foundation, health/auth/security audit, technical admin source, support/recovery endpoints. Batch 3.2C adds only Patient/RM physical models and migrations; no registration, appointment, attendance, clinical-document, signature, or clinical-policy API exists. The Admin foundation migration remains separate and was applied only in the disposable rehearsal.
- Frontend: Vue 3/Vite login, home, support, workspace preview and technical-admin sources. No clinical patient workspace, form renderer, appointment flow, or signing UI was found.
- Database: read-only inspection of local `sitara_dev` found only `failed_jobs`, `migrations`, `security_audit_events`, and `users`. The Batch 2 migration was executed only on a separate disposable database; `sitara_dev` and staging were not migrated.
- Sources: the local [logical ERD](../database/logical-erd-draft.md) and [data dictionary](../database/data-dictionary-draft.md) are drafts, not accepted physical schema. The Notion [Service & Form Catalogue](https://app.notion.com/p/6713179f7dbf8295807c0159d5961fb5) and [Product & User Flows](https://app.notion.com/p/0083179f7dbf82f2a2a001266790c043) were fetched; both report `verification.state=unverified` and last edit 2026-09-25. The catalogue summarizes source-form audits and records TKA evaluation mismatch. Original-form copies are now available under `docs/references/jmc/originals/`; their current/canonical approval remains unverified. The Notion [S10 — Biro Psikologi Dewasa & UAT Readiness](https://app.notion.com/p/61d3179f7dbf825ebef101a4fad52de9) page is Planned, not completed implementation evidence. The exact JMC Form-to-ERD Mapping Report dated 2026-10-28 and S10 task mapping were not found in local files, direct Drive searches, or exact-title Notion searches. S04-FS-05 exists as a work item, not an accepted ERD. Notion cross-app connector search was unavailable on the current plan; see the disclosure at the end.
- Boundaries: O-ADM-01 (matching/RM details), O-ADM-07 (fields/consent), O-CLN-01 (evaluation mismatch), O-CLN-03 (clinical access), O-PSY-01/03/04, and O-MGT-02 remain open or unverified. D-013 supports technical Template Family/version/provenance metadata and the Draft → Signed → Amended state contract, but does not itself approve form applicability, clinical fields, permissions, or activation.

## Database gap analysis

Inspected migrations/models/routes and the local `sitara_dev` catalog only; this is not an inspection of the staging database. “Batch 2 migration” rows exist in the disposable test database and source tree, not in `sitara_dev`.

| Entity | Existing table (`sitara_dev`) | Existing migration | Existing model | Required change | Dependencies | Approval status |
|---|---|---|---|---|---|---|
| `patients` | No in `sitara_dev`; present in Batch 3.2C disposable only | `backend/database/migrations/patient/2026_11_06_000001_create_patients_table.php` | `Patient` | Approved BIGINT identity shell and timestamps only; no invented demographics | Remaining identity fields and registration contract | IMPLEMENTED; DISPOSABLE PG VERIFIED |
| `guardians` | No | None | None | Define identity fields and relationship rules | O-ADM-07, O-PSY-04 | BLOCKED |
| `patient_guardians` | No | None | None | Define FK/cardinality/primary contact constraints | O-ADM-07, O-PSY-04 | BLOCKED |
| `rm_records` | No in `sitara_dev`; present in Batch 3.2C disposable only | `backend/database/migrations/patient/2026_11_06_000002_create_rm_records_table.php` | `RmRecord` | Approved separate RM table; unique patient FK; unique `VARCHAR(30) NOT NULL`; restrictive patient delete/update | Number format, generator, confirmation/idempotency, permission, audit | PHYSICAL CORE IMPLEMENTED; DISPOSABLE PG VERIFIED; OPERATION BLOCKED |
| `intake_submissions` | No | None | None | Define variants, source channel, lifecycle and patient-link rules | O-ADM-07; D-013 | BLOCKED for schema/fields |
| `intake_documents` | No | None | None | Define received/filed/returned states, file policy and patient link | O-ADM-07, O-MGT-02 | BLOCKED |
| `consent_records` | No | None | None | Define consent evidence, versions, exceptions and retention | O-ADM-07, O-MGT-02 | BLOCKED |
| `service_catalog` | No | `backend/database/migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php` (unrun) | No Eloquent service model; technical admin controller uses query builder | Review existing migration and service codes; do not create a duplicate | Service applicability and technical-admin migration review | Migration exists but is not applied; clinical mapping unconfirmed |
| `service_enrollments` | No | None | None | Define service/patient/practitioner relationship and state | Approved patient, service and access model | BLOCKED |
| `appointments` | No | None | None | Define states, ownership, service and patient links | Scheduling rules; assignment/access matrix | BLOCKED |
| `attendance_records` | No | None | None | Define attendance transitions and appointment uniqueness | Approved appointment lifecycle; O-CLN-03 | BLOCKED |
| `clinical_document_templates` | No | Added in Batch 2: `database/migrations/clinical/2026_11_05_000001_create_clinical_template_registry.php` | `ClinicalDocumentTemplate` | Metadata registry with mapping/approval/publication checks; no rows seeded | Auth `users` table; reviewed source/provenance before activation | Implemented/tested on disposable only; no approved templates |
| `template_versions` | No | Added in same Batch 2 migration | `TemplateVersion` | Versioned JSONB definition/validation, source hash and approver evidence | Template registry; approved schema and source artifact | Implemented/tested on disposable only; no versions seeded |
| `clinical_documents` | No | None | None | Define patient, optional appointment, practitioner/owner and state links | Patient/appointment schema, assignment/access matrix | BLOCKED |
| `clinical_document_versions` | No | None | None; `TemplateVersion` is not a document version | Define immutable signed document snapshots and amendment links | Clinical lifecycle, access and privacy review | BLOCKED |
| `document_signatures` | No | None | None | Define authenticated signer, staff profile and version binding | Staff profiles, clinical role/ownership, signature policy | BLOCKED |
| `care_recommendations` | No | None | None | Define recommendation types and links without inferring diagnosis | Approved clinical templates and workflow | BLOCKED |
| `audit_events` | No | No clinical audit migration | No clinical audit model; `App\\Security\\Audit` writes technical auth events | Add separate minimal clinical audit model only after event/access and retention policy | O-MGT-02, O-CLN-03 | BLOCKED; do not repurpose `security_audit_events` |

Related identity facts: `users` and `User` exist from the auth migration. `staff_profiles` and canonical clinical role/permission models do not. `security_audit_events` is a technical auth table. `administrative_audit_events` appears only in the unrun technical-admin migration; neither is a clinical audit trail.

## Implementation matrix

`Proposed` means source-controlled scaffolding only. It does not mean an approved operational template, permission grant, database record, or verified clinical workflow.

| Task ID | Module / form IDs | Database tables | API endpoints | Vue components | Priority / dependencies | Status / tests / evidence | Commit / known gaps |
|---|---|---|---|---|---|---|---|
| S10-FORM-A01 | Audit, source search and implementation matrix | None | None | None | P0; source discovery | DONE for this batch. The 24 backup form files are now copied byte-for-byte into `docs/references/jmc/originals/`; 17 unique SHA-256 values. Exact 28 Oct mapping report and accepted S04 ERD remain unavailable. | Local task IDs remain noncanonical. Notion cross-app search requires a Business plan; GitLab not accessed. |
| S10-FORM-A02 | Provisional registry + template/version storage, all 18 proposed IDs | `clinical_document_templates`, `template_versions` | No endpoint; read service exists internally | None; no template exposed to users | P0; D-013 metadata contract; exact codes/schema approval before insert/activation | IN PROGRESS. Metadata/version migration uses JSONB, source hash, approver FK, mapping/publication checks. Models and `FormTemplateService::published/findPublished` return only confirmed, approved active versions. Clinical DB suite rerun PASS on `sitara_batch2_ceea921ae0ac`: 5 tests / 30 assertions. | No registry/version rows seeded. Canonical code remains nullable; no clinical template is active. |
| S10-FORM-A03 | Server-owned form schema validation | Version schema columns only | No endpoint yet | Client feedback validator only; backend validator remains authoritative | P0; approved versioned schemas required before API connection | IN PROGRESS. Backend validator supports requested types and nested repeatable/table values, rejects unknown keys/fields and inactive/malformed templates. Backend regression 52/583 PASS; clinical DB test 5/30 PASS. Vue-side validator is explicitly UX-only. | No document API exists to connect persistence validation. |
| S10-FORM-A05 | Reusable clinical field renderer and validation summary | None | None; renderer accepts synthetic/template props only | `ClinicalFormRenderer`, `ClinicalFormField`, `FormValidationSummary` | P0; server registry/API and approval are dependencies | IMPLEMENTED for unconnected renderer. Responsive sections, keyboard tab navigation, progress, validation links, accessible labels, loading/empty/error/read-only states, and unsaved-change warning. Synthetic tests cover validation/types/nested rows/readonly/guard. Frontend 5 files / 34 tests PASS; typecheck and build PASS. | Not routed or connected; synthetic schemas only. No save/sign/draft API or dashboard integration. |
| S10-FORM-A06 | Proposed clinical API and authorization contracts | None | Proposed only; no registered routes | None | P0; accepted ERD, template mapping and approved RBAC policy required | PROPOSED in `S10-CLINICAL-API-CONTRACT.md` and `S10-CLINICAL-RBAC-TEST-MATRIX.md`; scenarios are not executable tests yet. | Local task ID only; reconcile with canonical S10 before external tracking. All clinical permissions remain blocked. |
| S10-FORM-A04 | Clinical document lifecycle, signing and audit | `clinical_documents`, versions, signatures, recommendations, audit events — candidates only | `/api/clinical-documents*` — proposals only | draft/save/sign/history/amend components — not built | P0; patient identity, ownership/access matrix, version rules, retention and audit policy | BLOCKED before storage/API: O-PSY-04/O-CLN-03/O-MGT-02 and reviewed schema absent. | Do not store clinical content or grant access before approval. |
| S10-FORM-B | Admin Klinik — FORM-001/002 and Patient/Guardian/RM/intake | Patient/RM core implemented; guardians/links/intake/consent remain candidates | `/api/patients`, `/guardians`, `/intakes`, `/medical-records` — proposals | registration, identity review, RM, intake — not built | P0; O-ADM-01/O-ADM-07, registration/RBAC/audit/numbering decisions | BLOCKED operational workflow. Patient/RM database core implemented and disposable-PG verified. | No automatic matching, sensitive identifiers, consent assumptions, confirmation endpoint, or live records. |
| S10-FORM-B2 | Services, enrollment, appointment and attendance | services exists only in unrun technical-admin migration; enrollment/appointments/attendance absent | proposed `/services`, `/service-enrollments`, `/appointments`, `/attendance` | scheduling/attendance — not built | P1; approved service catalog, transition rules and role/assignment matrix | BLOCKED pending schema/authorization review. | Daily report cannot be activated without eligible-attendance linkage. |
| S10-FORM-B3 | Admin clinical-document filing metadata | No approved clinical tables | No endpoint | No UI | P1; O-ADM-07/O-CLN-03; minimum disclosure matrix | BLOCKED. | Admin must not receive clinical content by default. |
| S10-FORM-C | Terapis: FORM-009–014, FORM-016 | No approved clinical tables | No endpoint | No form workflow | P1; approved original variants, role/ownership, appointment and signature rules | PROPOSED/INACTIVE in registry; no clinical form saved or signed. FORM-013 requires attended session; FORM-015 stays BLOCKED. | Source extraction and draft schemas in `docs/mapping/`; approval and service mapping still pending. FORM-015 remains blocked. Therapy code unresolved. |
| S10-FORM-D | Psikolog: FORM-003–008 | No approved clinical tables | No endpoint | No form workflow | P1; O-PSY-01/03/04, lifecycle and access review | PROPOSED/INACTIVE in registry. | External instrument rights/scoring not inferred; do not activate blocked workflows. |
| S10-FORM-D2 | External instruments: FORM-007, FORM-017A/B | External references/attachments/reviews are candidate tables only | Proposed external-doc endpoints only | Authorized attachment/review UI not built | P1; rights, consent, storage, review/access policy | BLOCKED. | No copyrighted prompts, automatic scores, or unauthorized uploads. |
| S10-FORM-E | Integration, security and release evidence | None added | None added | None added | P0 after each approved implementation batch | NOT STARTED for clinical flows. Existing baseline backend/frontend checks are in `docs/reports/local-runtime-readiness-2026-11-05.md`; they do not verify clinical functionality. | No deployment or public target changes. |

## Batch 2 result

- **Source-code changes:** PostgreSQL migration `backend/database/migrations/clinical/2026_11_05_000001_create_clinical_template_registry.php`; models `ClinicalDocumentTemplate` and `TemplateVersion`; stored-publication queries in `FormTemplateService`; a database feature test guarded to run only against `sitara_batch2_<12 hex>`.
- **Database migration created:** `clinical_document_templates` and `template_versions`. These tables store template family metadata, mapping/approval/publication states, versioned JSONB definition/validation, source reference/hash, and approver/time. The schema prevents active publication before approval and confirmed mapping, and prevents approved versions without source hash and approval evidence.
- **Database migration executed:** framework, auth and clinical registry migrations were run in a fresh local disposable PostgreSQL database `sitara_batch2_ceea921ae0ac`; the clinical migration was rolled back and reapplied there. The migration was not run against `sitara_dev` or staging. `sitara_dev` still has only `failed_jobs`, `migrations`, `security_audit_events`, `users`.
- **Template data:** no template rows or versions were inserted. Provisional codes are not persisted and no form is active.
- **Endpoints:** none added. API reads/writes need a clinical role/assignment policy and Form Requests; those are not approved.
- **Dashboard:** renderer remains unrouted/unconnected. No role dashboard can open clinical content; no approved template exists.
- **QA, prior verified run:** backend regression **52 tests / 583 assertions PASS**; disposable migration feature tests **4 / 24 PASS**; migration up/rollback/reapply PASS; Pint PASS; frontend **29 tests PASS**, `vue-tsc -b && vite build` PASS. The earlier clinical DB run used synthetic-only rows and rolled its transaction back.
- **QA, Batch 2.5:** the repo-defined backend regression command passed **52 tests / 583 assertions** using `/home/partrick/.local/bin/sitara-php`; the clinical DB suite passed **5 tests / 30 assertions** against existing disposable database `sitara_batch2_ceea921ae0ac`; Pint and frontend tests/build passed in the prior rerun. The latest `TemplateVersion` section/schema guard and approved-content immutability checks are covered by the 5 clinical tests. Bare `/usr/bin/php` still has no PDO drivers; use the SITARA wrapper. No new migration was run in Batch 2.5 and no DB was changed by the tests (test data rolls back).
- **Runtime finding:** repo README specifies the pinned PHP 8.4 Docker Compose backend for project checks; its Dockerfile installs `pdo_pgsql` but not `pdo_sqlite`, which the full documented regression suite needs for SQLite-backed `TechnicalAdminTest`. The SITARA host wrapper supplies both database PDO extensions to PHP 8.5.12 and is the safe runtime used for this verification. SITARA Compose services were not running. An attempted image build stalled at Alpine package downloads and was interrupted; Dockerfile was restored unchanged. No host PHP configuration was changed.
- **Git:** no commit created; existing worktree modifications remain preserved.

## Batch 2.6 result

- **Renderer:** improved the unconnected Vue renderer for responsive sections, keyboard-operable section tabs, progress, nested validation links, associated control labels, loading/empty/error states, read-only documents, and unsaved browser-unload warning. An invalid or unapproved template remains unavailable.
- **Synthetic frontend tests:** expanded to validate required fields, text length, number range, select/radio/checkbox options, repeatable groups, structured tables, nested errors, renderer accessibility/read-only output, invalid schema rejection, unapproved template rejection and progress. **34 frontend tests PASS**.
- **Proposed contracts:** added [clinical API contract](S10-CLINICAL-API-CONTRACT.md) and [RBAC test matrix](S10-CLINICAL-RBAC-TEST-MATRIX.md). No API route, policy, test fixture, clinical endpoint, or database migration was created for this batch.
- **Verification:** backend regression via SITARA wrapper **52/583 PASS**; clinical DB tests **5/30 PASS**; frontend **34 PASS**; TypeScript check and Vue build PASS; Pint PASS; `git diff --check` PASS.
- **Limit:** API/RBAC matrix is proposal only. No template activated, renderer routed, clinical data persisted, migration executed, or deployment changed.

## Source artifacts and task reconciliation

- **Found:** Notion [Service & Form Catalogue](https://app.notion.com/p/6713179f7dbf8295807c0159d5961fb5) (last edited 2026-09-25, `verification.state=unverified`) summarizes an audited catalogue. It describes four identical generic TKA daily-report copies and flags the copied OT evaluation used in Wicara/Perilaku folders as a source mismatch; it does not supply original form files or a field-to-ERD mapping. The [Product & User Flows](https://app.notion.com/p/0083179f7dbf82f2a2a001266790c043) snapshot states the D-013 clinical document lifecycle and assigned clinical owner, also `unverified` in Notion metadata.
- **Found but not accepted:** Notion [S04-FS-05](https://app.notion.com/p/8333179f7dbf83adb21481b577986756) is a work item for documenting architecture/ERD/dictionary, not the accepted ERD artifact. [S10 — Biro Psikologi Dewasa & UAT Readiness](https://app.notion.com/p/61d3179f7dbf825ebef101a4fad52de9) is Planned, not completion evidence. The local `docs/database/logical-erd-draft.md` and `data-dictionary-draft.md` are drafts.
- **Not found:** exact JMC Form-to-ERD Mapping Report dated 2026-10-28; original JMC form documents; accepted S04 ERD/data dictionary; an S10 form-specific task map. Direct Google Drive searches and exact-title Notion searches returned no exact artifact. The workspace file search found no matching PDF/DOC/DOCX/XLS/XLSX/CSV source files. The source catalogue is not a substitute for the originals.
- **Task IDs:** local `S10-FORM-*` rows were retained and updated; no new task ID or canonical task was created. Notion exposes a Work Board/S10 sprint, but no exact local identifiers were reconciled to its issue rows. Internal GitLab was not accessed.
- **Search limit:** Notion cross-app search (such as Slack/GitHub) requires a Business plan or higher; the direct Notion and Google Drive search tools were used instead. [Notion MCP access/trial](https://app.notion.com/notion-mcp-chatgpt?source=mcp_tool_upsell&tool=connector_search&product=business&mcpRequestId=0fec332a-ce37-4c88-95db-326e97455ea5&mcpUpsellOpportunityId=94b491e0-65d9-43fc-8844-31bd1f476111&mcpClickSource=markdown_link&spaceId=1913179f7dbf-814e-9b2d-00034a092130&notionAccountId=36cd872b-594c-8184-a66d-0002cf128ee4).

## Form registry snapshot

All entries have `version=0.1-proposal`, `approval_status=unapproved`, empty `field_schema` and `validation_schema`, and cannot activate. Role names and categories are candidate metadata only. `FORM-015` is explicitly `blocked`. `FORM-013` carries the supplied attended-appointment requirement. External instrument entries contain no assessment items or scoring logic.

| Code | Proposed name | Current state | Evidence needed before activation |
|---|---|---|---|
| FORM-001 | Preliminary Anak | Proposed; source extracted; approval pending | Source copy is present; confirm canonical revision, field/consent review, approved code |
| FORM-002 | Data Pasien Baru Dewasa | Proposed; source extracted; approval pending | Source copy is present; confirm canonical revision, field/consent review, approved code |
| FORM-003 | Assessment Psikolog Anak | Proposed / inactive | Validated template, O-PSY access/lifecycle review |
| FORM-004 | Hasil Assessment Tumbuh Kembang Anak | Proposed / inactive | Validated template and recommendation policy |
| FORM-005 | Pemeriksaan Awal Psikologi Dewasa | Proposed / inactive | Validated template and O-PSY access/lifecycle review |
| FORM-006 | Rekam Psikologis Dewasa Lanjutan | Proposed / inactive | Validated template and amendment/ownership policy |
| FORM-007 | ADHD Self Report Scale | Proposed; external reference only | Instrument rights, consent, score/review policy |
| FORM-008 | Asesmen Psikologis ADHD Dewasa | Proposed / inactive | Validated template, consent and O-PSY access review |
| FORM-009 | Assessment Terapi Okupasi | Proposed / inactive | Original mapping; review sensory indicator interpretation |
| FORM-010 | Assessment Terapi Perilaku | Proposed / inactive | Original mapping and behavior-field definitions |
| FORM-011 | Assessment Terapi Wicara | Proposed / inactive | Original mapping and clinical field definitions |
| FORM-012 | Assessment Pedagogik | Proposed / inactive | Original mapping and signature requirement |
| FORM-013 | Laporan Terapi Harian | Proposed / inactive | Attended-session source, configurable code dictionary, ownership/signature rules |
| FORM-014 | Evaluasi Terapi Okupasi | Proposed / inactive | Original mapping and initial/final ability definitions |
| FORM-015 | Evaluasi Wicara dan Perilaku | **Blocked** | Correct approved speech and behavior templates |
| FORM-016 | Evaluasi Pedagogik | Proposed / inactive | Original mapping and signature requirement |
| FORM-017A | Tes Artikulasi | Proposed; external reference only | Instrument rights, attachment and review policy |
| FORM-017B | Evaluasi Kemampuan Bahasa | Proposed; external reference only | Instrument rights, attachment and review policy |

## Next batch and required evidence from Mugni

The next safe batch is to reconcile the approved template code and source mapping, then implement the patient/document relationship and authorized read API against the accepted ERD. Until those inputs arrive, keep document persistence, signing, amendment and dashboard routes blocked.

Required files/evidence:

1. The **JMC Form-to-ERD Mapping Report dated 28 October 2026**, as a local file or direct Google Drive/Notion link, including its revision and reviewer/approval status.
2. The **accepted S04 logical ERD and data dictionary** (GitLab Wiki page/export or approved files) with revision, owner/reviewer, and acceptance evidence. Current draft files and the S04-FS-05 work item do not satisfy this.
3. The **S10 work-item/task mapping** with canonical task IDs and statuses, so these local planning IDs can be reconciled before canonical work is tracked.
4. **Original JMC source forms and form-to-service variants**, including version/date and clinical owner confirmation. Prioritize the Daily Report, OT/sensory, behavior, speech, pedagogy assessments/evaluations, psychology forms, and the copied evaluation mismatch. External instruments need rights/consent and attachment guidance; do not send copyrighted question text unless authorized.
5. Signed-off **patient identity/RM matching, intake field and consent matrix** (O-ADM-01/O-ADM-07), plus **action × object × role × assignment × field access**, signing/amendment, disclosure, audit and retention decisions (O-CLN-03/O-PSY-04/O-MGT-02).
6. Approved daily-report eligibility/attendance linkage, service-code dictionary, and exceptions; the current brief does not define how to map `therapy code` or who may access an absent/ineligible session.


## Batch 2.8 source extraction and mapping result

- **Integrity:** 24/24 reference files verified against the available backup source bytes; 17 unique SHA-256 values. Four duplicate clusters are recorded in `docs/mapping/S10-JMC-FORM-SOURCE-MATRIX.md`. This proves copy integrity only, not clinical approval.
- **Field extraction:** `docs/mapping/S10-JMC-FIELD-DICTIONARY.md` documents 467 schema property rows (429 unique rows after excluding the repeated blocked FORM-015 mapping) with source locator/hash, original label, proposed key/type, options, source requiredness, sensitivity, candidate entity/API/UI mapping, and review status. Container properties are included in the count. Item-level ASRS, articulation stimuli, and copyrighted language checklist content were intentionally omitted.
- **Deliverables:** source matrix, database mapping, dependency matrix, and 18 JSON Schema draft files are under `docs/mapping/`. All schemas are marked `DRAFT / NOT CLINICALLY APPROVED`; FORM-015 is marked BLOCKED.
- **Registry reconciliation:** discrepancies are documented; `FormRegistry.php` remains unchanged: all entries are still `0.1-proposal`, cite the implementation brief, and have empty `field_schema`/`validation_schema`; no template activated. FORM-001 and FORM-002 contain substantial source-supported fields missing from the coarse registry; FORM-008–014 also have finer structure than registry summaries. FORM-015 has no distinct speech/behavior source; the shared evaluation files are identical OT-title copies.
- **Database review:** existing schema/models contain no patient, guardian, RM, appointment, attendance, assignment, or patient-linked clinical-document records. Existing template registry/version tables describe templates, not patient answers. No migration, endpoint, or patient-linked storage was added.
- **QA:** source/hash accounting, JSON syntax, field source-reference coverage, registry code coverage, and inactive status are checked. No application tests were needed because no application source code changed.
- **Blockers:** canonical source revision/approval, 28 Oct mapping report, accepted S04 ERD/data dictionary, service/form ownership, patient/RM/guardian/consent policy, RBAC/assignment, signature/amendment, audit/retention, and external instrument rights.


## Batch 2.9 — Clinical implementation blueprint (2026-11-06)

| Work | Status | Evidence / limitation |
|---|---|---|
| Reconcile 18 proposal registry entries to recovered source hashes and draft schemas | **DOCUMENTED / PROPOSED** | `docs/architecture/S10-CLINICAL-IMPLEMENTATION-BLUEPRINT.md`; `FormRegistry.php` unchanged; all unapproved and inactive; FORM-015 blocked. |
| FORM-013 source vs appointment/attendance workflow review | **DOCUMENTED / PENDING DECISION** | Source fields have no appointment/attendance/enrollment/assigned therapist ID; prior attended-session requirement remains proposed, not approved. |
| FORM-015 source conflict | **BLOCKED** | Identical OT evaluation copies; exact unblocking evidence recorded in blueprint. |
| Clinical migration and FK/index plan | **PROPOSED / NOT EXECUTED** | `docs/architecture/S10-CLINICAL-MIGRATION-PLAN.md`; depends on accepted S04 ERD, canonical assignment and approval gates. |
| Clinical API contract matrix | **PROPOSED / NOT REGISTERED** | `docs/architecture/S10-CLINICAL-API-MATRIX.md`; no clinical routes/controllers added. |
| Renderer and form-schema mapping | **DOCUMENTED / NOT ROUTED** | `docs/architecture/S10-CLINICAL-FRONTEND-MATRIX.md`; only reusable component capability reviewed. |
| Security/lifecycle/migration QA specifications | **PROPOSED / POLICY TESTS PENDING** | `docs/architecture/S10-CLINICAL-QA-PLAN.md`; synthetic tests only; no claimed runtime test results. |
| Approval gates | **BLOCKED FOR BATCH 3 CLINICAL PERSISTENCE** | Checklist statuses unchanged; no gate marked PASS. |

**Batch 2.9 changes:** documentation only. No migrations/endpoints/patient-linked storage/templates activation or deployment. **Recommended next batch:** obtain and record G1–G9 approvals (prioritize canonical S04 ERD, signed mapping and RBAC/assignment); then implement one approved additive persistence slice against disposable PostgreSQL with migration and IDOR/lifecycle tests.

## Batch 3 Phase 0 — approval verification (2026-11-06)

- **Status: AWAITING EVIDENCE; no clinical implementation started.** The reported blanket approval is not present as dated/versioned scope evidence.
- **Partial approved internal baseline:** Notion D-013 is ACTIVE under Juan / Product Lead + SITARA delivery team (effective 2026-09-19). It approves separation of operational objects and the internal explicit-sign lifecycle direction. It does not approve form content/service mapping, patient ERD, clinical authorization, consent, retention, or production scope. O-CLN-03 remains IN VALIDATION.
- **Read-only implementation inventory:** existing template registry/version migration/models and validator foundations exist; no patient/appointment/assignment/clinical-document persistence, clinical policy, or clinical endpoint exists in inspected code. Vue renderer remains un-routed. No approved ERD was available for physical schema comparison.
- **Gate-by-gate evidence and exact consolidated confirmation request:** [`S10-BATCH3-APPROVAL-VERIFICATION-2026-11-06.md`](../decisions/S10-BATCH3-APPROVAL-VERIFICATION-2026-11-06.md).
- **Blocked pending evidence:** migrations, document API, role grants, signing/amendment, clinical dashboard routes, and all form activation. FORM-015 remains blocked; external instrument item content remains excluded.
- **Connected-source limitation:** available workspace could not search Drive/GitHub/Slack/Teams/Gmail because connector search requires a Business plan or higher. No retry was made.

## Batch 3 implementation progress — reported development baseline

- **Governance:** user reports approval by the Project Lead and authorized JMC representatives for the documents as a development baseline; UAT remains after internal QA. No approval date, signatures, or evidence link were supplied. See [baseline record](../decisions/S10-BATCH3-DEVELOPMENT-BASELINE.md).
- **Implemented:** FormRegistry now identifies each source backup copy and draft schema by reference and SHA-256. Entries remain unapproved and non-activatable; FORM-015 is blocked; FORM-013 appointment context remains unresolved rather than required.
- **No patient-linked persistence or role-facing clinical routes added:** local S04 ERD/data dictionary explicitly remain draft; canonical patient keys, consent, assignment, clinical role/field access, and lifecycle exceptions are not defined sufficiently for those features.
- **Next implementation slice:** test registry/provenance changes, then add further source-independent backend foundations. Keep persistence/API/dashboard operations that depend on patient identity/assignment or clinical authorization isolated until those specific contracts exist. Prepare synthetic role-based UAT scenarios after internal QA, without claiming UAT acceptance.

## Batch 3 implementation progress — provenance and UAT preparation

- **Registry implementation:** `FormRegistry.php` now carries SHA-256 and repository-relative references for each recovered source copy and its corresponding draft schema. These hashes identify the copied bytes and do not establish canonical revision or clinical approval. All schemas remain DRAFT / NOT CLINICALLY APPROVED; no form is activatable from these registry entries.
- **FORM-013:** appointment context is represented as unresolved (`null`); the registry no longer asserts that an appointment is required pending a business decision.
- **FORM-015:** remains blocked; its source conflict is unchanged.
- **UAT preparation:** [`S10-BATCH3-UAT-PREPARATION.md`](S10-BATCH3-UAT-PREPARATION.md) contains a feature/form inventory, proposed role scenarios, synthetic identity plan, defect template, and evidence checklist. No UAT accounts have been created; UAT acceptance is not claimed.
- **Verification:** Frontend Vitest **34/34 passed**; TypeScript check **passed**; production build **passed**. Backend PHP 8.4 image built. Backend regression **37 passed / 16 failed (53 total)**: FormRegistry and FormSchemaValidator tests pass; failures are existing `FoundationMigrationGuardTest` output expectation and technical-admin HTTP tests receiving 419 CSRF instead of expected 403/201. The separate `FoundationMigrationGuardTest` run reproduced its 1/3 failure. Pint **passed** for the two changed PHP files. No clinical DB migration test was run because this batch adds no migration and no approved clinical physical schema exists. No migrations were executed.
- **Implementation boundary:** no clinical migrations, patient-linked persistence, clinical API, role authorization, dashboard workflow, template activation, staging/production operation, or deployment is claimed. The current S04 files remain draft and patient/consent/assignment/access decisions still determine safe FK and authorization behavior.

## Batch 3.1 — backend stabilization and safe clinical foundation

- **Regression root cause:** all initial 16 failures came from the test application booting with Compose's `APP_ENV=local`. CSRF middleware correctly returned 419 before admin/auth endpoints; the migration guard proceeded to its local verification path instead of refusing as a test environment. Details for each test, expected/actual status, stack location, correction, runtime comparison and security checks are in [S10-BATCH3.1-BACKEND-FAILURE-ANALYSIS.md](../testing/S10-BATCH3.1-BACKEND-FAILURE-ANALYSIS.md).
- **Fix:** `backend/phpunit.xml` now forces `APP_ENV=testing` in both the server and env namespaces. Production/runtime CSRF and migration guards are unchanged. The explicit synthetic CSRF test still proves no-token requests return 419 and valid session/header token requests succeed.
- **Backend regression:** **57 tests / 823 assertions PASS** using PHP 8.4.26 container. This includes FormRegistry, FormSchemaValidator, DevelopmentDatabaseIdentity, FoundationMigrationGuard, Health, and TechnicalAdmin tests. The documented regression selection excludes DB/integration/auth groups that require separately provisioned disposable services; those groups were not run.
- **Clinical foundation:** added `FormProvenanceVerifier` to verify relative source/schema paths and SHA-256, including missing/changed files, path traversal, and symlink escape cases. Four unit tests use synthetic files. It is an integrity check only and does not approve or activate a template.
- **Frontend:** Vitest **34/34 passed**; TypeScript check and production build passed. Pint passed for the changed PHP files after formatting. No migrations/API/patient-linked clinical data/template activation were added.
- **Runtime difference:** host PHP 8.5.12 lacks `pdo_pgsql`, `pdo_sqlite`, and `sqlite3`; test image PHP 8.4.26 includes these. Backend testing stayed in the project container.
- **Clinical decision boundary:** accepted physical patient/clinical schema, consent, RM matching, assignment, clinical role/access, and lifecycle/retention rules remain unavailable or pending; see current S04 draft and S10 approval artifacts. Only source-independent integrity verification is implemented in this batch.
- **Registry bytes:** the new verifier checked all 18 live registry entries against the recovered sources and draft schemas in the workspace; all references and SHA-256 values matched.

### Clinical foundation classification

| Class | Supported scope in this batch |
|---|---|
| **A. Development baseline** | User-reported approval authorizes implementation/internal QA against project documents; UAT follows internal QA. The recovered form mapping, schemas, RBAC and lifecycle artifacts remain proposals/drafts in the repository; governance clarification does not itself make every form or policy clinically approved. |
| **B. Safe technical foundation** | Existing Laravel template/version registry and server-owned schema validation; inactive proposal registry with source/schema provenance; checksum/path integrity verifier; synthetic tests for approval enforcement and provenance tampering. |
| **C. Unresolved clinical/policy scope** | Accepted S04 physical ERD, patient/RM/guardian identity, consent, practitioner assignment, patient-level and cross-role access, psychology confidentiality, signer/amendment authority, audit/retention/archival, FORM-013 eligibility/code meaning, FORM-015 source conflict, and external instrument rights. No dependent persistence, routes or activation implemented. |

## Batch 3.2 — Patient and clinical domain contract reconciliation

- **Existing supported schema:** technical `users`, technical `security_audit_events`, `clinical_document_templates`, and `template_versions` are documented with their migration-defined keys/relationships. Template registry/version rows do not represent patient answers; `users.id` is not a patient or proof of practitioner credentials.
- **Domain contracts:** [S10-BATCH3.2-DOMAIN-CONTRACTS.md](../architecture/S10-BATCH3.2-DOMAIN-CONTRACTS.md) classifies source-backed requirements, existing technical infrastructure, and unresolved identity/RM/staff/assignment/consent/document/lifecycle/access rules. It does not assign fake PK/FK types or cardinalities.
- **Migration proposal:** [S10-BATCH3.2-MIGRATION-PROPOSAL.md](../architecture/S10-BATCH3.2-MIGRATION-PROPOSAL.md) records dependency order and unresolved constraints. No executable patient-linked migration was created or run.
- **Default-deny guard:** `ClinicalRoutesRemainUnavailableTest` verifies proposed clinical template/document/create/update/sign/amend routes remain 404 until approved contracts and route policies exist. No clinical route was added.
- **Policy-dependent security cases:** [S10-BATCH3.2-SECURITY-TEST-MATRIX.md](S10-BATCH3.2-SECURITY-TEST-MATRIX.md) leaves IDOR, assignment, ownership, sign/amend, consent, sensitive psychology and domain audit outcomes explicitly PENDING.
- **Lifecycle:** no transition validator added because the JMC lifecycle approval document still marks actor, consent, version, signing and amendment semantics pending. Existing template-version content immutability is not patient-document lifecycle policy.
- **Next gate:** approve the physical S04 patient key/model and RM contract first; then approve verified staff identity and assignment lifecycle; then consent and action/field access; only then finalize document/version/signature/audit FKs and rehearse additive migrations on a pinned disposable PostgreSQL database.
- **Batch 3.2 verification:** backend regression **58 tests / 830 assertions PASS** on PHP 8.4.26; new unavailable-route test is included. Frontend **34/34**, TypeScript, Vue build, Pint, and `git diff --check` passed. No patient-linked database tests were applicable because this batch creates no patient/document migration; no database was started or modified.

## Batch 3.2A — S04 physical database contract and RM correction (2026-11-06)

- **New approval package:** [S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md) enumerates recommended PK/FK, nullability, uniqueness/indexes and cardinality for `patients`, `rm_records`, `staff_profiles`, `practitioner_assignments`, `consent_records`, `clinical_documents`, and `clinical_document_versions`, with migration compatibility and explicit decision status.
- **Reported Product Owner correction:** successful registration confirmation automatically issues or reuses one unique permanent RM. Intake alone issues none; retries are idempotent; operation is atomic, concurrency-safe, and audited; no auto-merge or appointment/payment/clinical-document side effects. Historical manual issuer/pending-RM behavior is superseded for current development and remains in original evidence as history.
- **Physical contract:** **PENDING**. The S04 ERD/data dictionary remain drafts. No migration, model, patient persistence, or database operation was created or executed.
- **Exact decisions to close:** canonical S04 revision and approval; Patient PK and approved identity fields; separate `rm_records` shared PK/FK versus unique `patients.rm_number`; RM format/length/scope/reset/gap/reissue/legacy import; registration-confirmation row/key and authorized confirmer; retry/idempotency subject; RM audit event shape, actor and retention. Staff/profile, assignment, consent and document/version contracts remain separate pending gates.
- **Recommended implementation after approval:** one transaction in a `ConfirmPatientRegistration` service; lock the canonical confirmation subject, reuse a resolved existing patient RM, create a new Patient+RM atomically, enforce unique Patient and RM constraints, and append the approved issuance audit event. Generator remains injected until format/allocator policy is decided. Roll back all created domain rows on failure.
- **Verification:** documentation-only updates; no application regression suite was required or run. `git diff --check` and changed-document consistency checks are recorded in the task report. No staging/production or disposable database was touched.
- **Next executable task:** obtain explicit decisions against the approval fields in the S04 package. Once the minimum Patient/RM/confirmation/idempotency/audit contract is accepted, implement and test only that additive registration+RM slice on disposable PostgreSQL; keep clinical document, consent, staff and assignment migrations gated by their own contracts.

## Batch 3.2B — automatic RM after authorized registration confirmation (2026-11-06)

- **Business decision:** user explicitly reports that the Product Owner confirmed the workflow: registration begins `PENDING_VERIFICATION`; an authenticated Admin Klinik with the approved registration-confirmation permission explicitly confirms; the backend creates a verified Patient and one unique RM together or reuses the verified Patient's RM. Intake alone never issues an RM. Retries/concurrency are idempotent; actor and event are audited; no auto-merge or appointment/payment/clinical-document side effects.
- **Supersession:** the former manual RM issuer/pending-RM workflow is superseded for current development; original source snapshots remain historical evidence.
- **Implementation status: BLOCKED ON PHYSICAL CONTRACT AND RBAC MAPPING.** No `patients`, `rm_records`, intake/registration table, Admin Klinik role, or registration-confirmation permission exists in the Laravel migrations/RBAC. Existing technical `admin`/`users.write` grants are not equivalent and will not be reused as a shortcut. The existing administrative audit table is a candidate only; it is not yet approved as the domain event target.
- **Remaining decisions:** Patient key and minimum fields; registration table/key/status transitions and stable idempotency subject; separate `rm_records` versus patient RM column; RM format/length/scope/gap/reset/legacy/correction rules; exact permission key and Admin Klinik role assignment; audit table/actor FK/event fields/readers/retention; match/re-register criteria and behavior for legacy patients without RM.
- **Code/migrations:** none created. No staging, production, or disposable database was touched. RM workflow tests were not executable because no registration/patient/RM schema, endpoint, or dedicated authorization mapping exists; no RM persistence is claimed.
- **Regression verification:** backend regression **58 tests / 830 assertions PASS** using the SITARA PHP wrapper; frontend **34/34 PASS**; Pint `--test` PASS; `git diff --check` PASS. These verify existing foundations only and do not cover automatic RM behavior. UAT readiness is not claimed.
- **Next implementation slice:** approve the minimum Patient + registration confirmation + RM + permission mapping + transactional audit contract as an exact S04 revision/package. Then add only those migrations/models/service/policy and execute the specified concurrency, rollback, authorization, audit, and no-side-effect tests on a pinned disposable PostgreSQL database.

## Batch 3.2C — approved Patient/RM physical core (2026-11-06)

- **Decision provenance:** Technical Lead approval is recorded as communicated through the user-provided project conversation in [S04 physical contract package](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md). Scope: `patients.id BIGINT` auto-increment; separate `rm_records`; unique FK `patient_id`; `rm_number VARCHAR(30) NOT NULL UNIQUE`; no auto-merge; preserve existing RM. This is not JMC UAT acceptance.
- **Migrations:** `2026_11_06_000001_create_patients_table.php` creates only id and timestamps; `2026_11_06_000002_create_rm_records_table.php` creates a BIGINT surrogate id, unique Patient FK, unique 30-character RM and timestamps. Patient delete and key update are restricted while an RM exists. No demographic fields or other domain tables were added.
- **Models:** `Patient::rmRecord()` and `RmRecord::patient()`; both models deny mass assignment. `MedicalRecordNumberGenerator` is an interface only; no format-specific implementation is present.
- **Disposable PostgreSQL:** fresh ephemeral PostgreSQL **17.11** container/database `sitara_32c_3b2a71c4e93f`, with both database name and `pg_control_system()` cluster identifier asserted by the test guard. Applied framework, auth, admin, template-registry and patient migrations in order. Patient migrations rolled back (both tables removed while prior foundation tables remained) and reapplied. Patient/RM tests: **7 passed / 91 assertions**, covering BIGINT/VARCHAR(30)/NOT NULL, uniqueness, invalid/null FK, restricted delete/update, model relations, mass-assignment protection and existing table compatibility. The ephemeral container was stopped afterward.
- **Regression:** backend regression **58 tests / 830 assertions PASS**; frontend **34/34 PASS**; Pint `--test` PASS; `git diff --check` PASS.
- **Not implemented:** registration table/status persistence, confirmation endpoint/service, Admin Klinik permission mapping, number format/generator, idempotency anchor, transactional audit. Automatic RM issuance is **not operational**; no staging/production migration or UAT claim.
- **Next slice:** approve registration/idempotency and permission mapping, RM format/allocator and audit target/schema; then build the server-side confirmation transaction and concurrency/rollback/authorization/end-to-end tests on disposable PostgreSQL.

## Batch 3.2D — registration confirmation technical decision (2026-11-06)

- **Decision package:** [S04-REGISTRATION-CONFIRMATION-TECHNICAL-DECISION.md](../decisions/S04-REGISTRATION-CONFIRMATION-TECHNICAL-DECISION.md) inventories current Laravel RBAC/audit evidence and provides recommended options for registration persistence, row-lock/idempotency, Admin Klinik mapping, `patients.registration.confirm`, RM format/sequence, audit storage, identity fields, and legacy records.
- **Implementation status:** operational confirmation remains **BLOCKED**. The repository has no registration table or endpoint, no Admin Klinik permission mapping, no approved RM format/concrete generator, and the technical audit helper does not accept registration events. Identity fields and legacy handling are also unresolved.
- **Scope preserved:** Batch 3.2C Patient/RM migrations/models remain implemented and PostgreSQL-tested. No new migration, endpoint, role grant, generator implementation, or audit behavior was added in 3.2D. No database or deployment was touched.
- **Next step:** record the eight requested decisions with authorized approvers in the new package. Then implement only the approved registration confirmation slice and test it on a pinned disposable PostgreSQL cluster.
# Batch 3.2D — registration/RM foundation

| Task | Status | Evidence / notes |
|---|---|---|
| Record reported Technical Lead contract approval | IMPLEMENTED | `docs/decisions/S04-REGISTRATION-CONFIRMATION-TECHNICAL-DECISION.md`; provenance is user-reported conversation only, no fabricated signature/date. |
| Add dedicated Admin Klinik role and confirmation permission | IMPLEMENTED | `TechnicalAccess`; additive admin migration. Server denies unless both role and permission are present. |
| Add patient registration, RM sequence and append-only audit schema | IMPLEMENTED | Additive patient migration; PostgreSQL-only sequence and audit immutability trigger. |
| Implement confirmation service and protected endpoint | IMPLEMENTED | Transaction + row lock, idempotent retry, explicit verified-patient link, RM sequence, audit. |
| Configure official JMC RM format | BLOCKED | No official format supplied; issuance configuration defaults disabled. |
| Approve mandatory patient identity field set | BLOCKED | Source-derived candidates are nullable; exact required keys unconfirmed, so issuance defaults disabled. |
| Disposable PostgreSQL 17 and regression verification | TESTED | Patient-registration suite 9 tests / 102 assertions passed; backend regression 58 tests / 831 assertions; frontend 34/34; Pint and `git diff --check` pass. Migration up/down/reapply passed on ephemeral PostgreSQL 17. No staging/production migration. |
| Intake submission integration | BLOCKED / NEXT | No current intake/registration submission endpoint exists. Confirmation consumes a pending registration row and does not expose public intake submission. Add the intake source in a separately scoped implementation with its own validation/privacy rules. |

## SITARA Fast Track FT-01 — Patient intake verification (2026-11-06)

This status supersedes the historical “intake submission integration blocked / next” row above. It records the implementation status only; it does not upgrade source-derived field mappings to approved JMC forms or claim UAT acceptance.

| Item | Status | Evidence |
|---|---|---|
| FORM-001/002 source-bound administrative field registry | IMPLEMENTED; SOURCE VERIFIED; FORM APPROVAL NOT VERIFIED | `PatientIntakeFormRegistry`; source SHA-256 values match recovered copies. Restricted identifiers and clinical assessment fields are excluded. |
| Pending registration APIs | IMPLEMENTED | Authenticated Admin Klinik endpoints: form metadata, pending list, create (idempotency key), detail, and pending-answer update. |
| Admin Klinik registration screen | IMPLEMENTED; BUILD VERIFIED | `/admin/registrations`; responsive create/list/detail/edit, validation and error messaging, and explicit confirmation gate state. No clinical assessment is shown. |
| Authorization | TESTED | Server requires `admin_klinik` role plus route-specific permission; Therapist, Psychologist, and technical admin denial covered on list/forms/create/detail/update. |
| Intake side-effect boundaries | TESTED | Intake creates only pending registration and append-only intake event. Tests confirm no Patient or RM; this migration set has no appointment/payment/clinical-document tables or writes. |
| PostgreSQL 17 registration/confirmation integration | TESTED | Disposable PostgreSQL 17.11; **14 tests / 192 assertions** after latest authorization and validation cases. Includes duplicate retry/conflict, closed gate, rollback, audit immutability, and concurrent confirmation. |
| Other PostgreSQL domain regression | TESTED | Clinical registry **5/30**, Patient/RM **7/91**, framework integrity **3/16**. Migration `000007` up, empty rollback, and reapply verified. |
| Backend regression | TESTED | PHP 8.4.26 container; 62 non-auth/non-database tests passed, 19 auth tests passed, and 29 database tests passed across their required isolated disposable DBs: **110 passed / 1 intentional skip / 1,330 assertions**. |
| Frontend regression | TESTED | Vitest **39/39**, including five DOM interaction tests for registration list/detail, edit, validation errors, loading, authorization denial, and the closed RM gate; TypeScript check and Vue production build passed. |
| Formatting / whitespace | TESTED | Pint and `git diff --check` passed. |
| RM issuance | BLOCKED / FAIL-CLOSED | Official RM format/scope/gap policy and required identity keys are pending in [S04 activation request](../decisions/S04-PATIENT-INTAKE-RM-ACTIVATION-REQUEST.md). No staging/production migration or activation. |
| Clinical form approval / UAT | NOT CLAIMED | Source integrity is not clinical approval. FORM-001/002 remain approval-unverified; UAT is a later phase. |

**Defects fixed during FT-01 verification:** corrected a test fixture that asserted a closed gate while explicitly configuring the gate open; imported `TechnicalAccess` in the development account seeder; changed the PostgreSQL JSONB rollback guard to use `jsonb_exists` so `?` is not interpreted as a PDO placeholder.

**FT-01 status:** intake foundation verified for the tested development scope; **not full end-to-end completion while RM issuance is disabled**. Next: provide the exact pending values in the S04 request, enable the gate only in an approved environment, then start FT-02 for internal end-to-end QA/UAT preparation.

