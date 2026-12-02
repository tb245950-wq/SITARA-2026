# S10 Clinical Frontend Matrix

**Status:** Renderer components exist as un-routed shared UI; draft schemas remain unapproved. No clinical form route/dashboard activation is proposed here.

## Component capability from code

`ClinicalFormRenderer.vue` supports section grouping/navigation, progress, validation summary, loading/empty/error states, read-only prop, unsaved-change warning, and keyboard section navigation. `ClinicalFormField.vue` supports `text`, `textarea`, `date`, `number`, `select`, `radio`, `checkbox` (multi-option array), `boolean`, `repeatable_group`, `structured_table`, and `clinical_notes`; nested group/table fields render recursively. These match the current server validator’s type list. Accessibility includes labels/fieldset/legend, `aria-invalid`, status/error regions, and table headers. The renderer has no trusted route/data source and must receive only a server-returned approved template. Do not use these proposals as a demonstration route.

| Form/schema | Expected reusable UI composition from schema | Unsupported / conditional / review needs | Status |
|---|---|---|---|
| FORM-001 | `Preliminary Anak` · `array`, `integer`, `number`, `object`, `string` | Identity numbers and guardian fields sensitive; do not collect without identity/privacy and consent approval. | DRAFT / NO ROUTE |
| FORM-002 | `Data Pasien Baru Dewasa` · `string` | Identity numbers and guardian fields sensitive; do not collect without identity/privacy and consent approval. | DRAFT / NO ROUTE |
| FORM-003 | `Assessment Psikolog Anak` · `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-004 | `Hasil Assessment Tumbuh Kembang Anak` · `array`, `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-005 | `Pemeriksaan Awal Psikologi Dewasa` · `array`, `boolean`, `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-006 | `Rekam Psikologis Dewasa Lanjutan` · `array`, `integer`, `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-007 | `ADHD Self Report Scale` · `string` | Reference/attachment metadata only; copyrighted questions, stimuli, checklist and automatic scoring excluded. | DRAFT / NO ROUTE |
| FORM-008 | `Asesmen Psikologis ADHD Dewasa` · `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-009 | `Assessment Terapi Okupasi` · `array`, `boolean`, `string` | Sensory-domain positive values need explicit semantics; no general “positive=normal” logic. | DRAFT / NO ROUTE |
| FORM-010 | `Assessment Terapi Perilaku` · `array`, `boolean`, `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-011 | `Assessment Terapi Wicara` · `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-012 | `Assessment Pedagogik` · `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-013 | `Laporan Terapi Harian` · `array`, `integer`, `string` | Repeated dated rows/table; paraf is source text, not authenticated signature. Appointment/attendance not in source. | DRAFT / NO ROUTE |
| FORM-014 | `Evaluasi Terapi Okupasi` · `array`, `integer`, `string` | Repeated initial/final ability domains; preserve approved labels and sensory interpretation only after clinical review. | DRAFT / NO ROUTE |
| FORM-015 | `Evaluasi Wicara dan Perilaku (unverified candidate)` · `array`, `integer`, `string` | Do not render: copied OT source, blocked. | BLOCKED |
| FORM-016 | `Evaluasi Pedagogik` · `string` | Conditional visibility and requiredness are not implied unless source and clinical reviewer confirm; inspect field dictionary for exact locators. | DRAFT / NO ROUTE |
| FORM-017A | `Tes Artikulasi` · `string` | Reference/attachment metadata only; copyrighted questions, stimuli, checklist and automatic scoring excluded. | DRAFT / NO ROUTE |
| FORM-017B | `Evaluasi Kemampuan Bahasa` · `string` | Reference/attachment metadata only; copyrighted questions, stimuli, checklist and automatic scoring excluded. | DRAFT / NO ROUTE |

## Renderer gaps before approved integration

- Component currently renders schema section grouping, but no explicit schema-driven conditional visibility/dependency rules are supported. Any conditional questions need an approved expression format, server validation parity, and safe handling of hidden values.
- Read-only mode disables inputs, but it is not a server authorization boundary and does not itself make a document immutable. Server must enforce signed-version immutability.
- SignatureConfirmation, PatientContextHeader, AppointmentContextHeader, DraftSaveIndicator, DocumentVersionHistory, AmendmentEditor and ClinicalAttachmentViewer are not established as an integrated clinical workflow by this matrix; build only after corresponding policy/API approvals.
- No dashboard route should list draft forms or let users choose unapproved schemas. When no approved template is available, present the existing awaiting-approval empty state.
- Source-specific static tables/columns can use `structured_table`; confirm keyboard access, narrow-screen horizontal scrolling, row requiredness and validation before real clinical use.
- External instruments need a secure authorized attachment/review flow; do not reproduce or calculate assessment content.

Full source fields, options and locators remain in [field dictionary](../mapping/S10-JMC-FIELD-DICTIONARY.md); schema references and status are in the [implementation blueprint](S10-CLINICAL-IMPLEMENTATION-BLUEPRINT.md).
