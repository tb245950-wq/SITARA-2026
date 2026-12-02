# SITARA UAT Data Model

## Isolation rules

Provisional migrations require local/testing environment, PostgreSQL, explicit UAT and synthetic flags, and a database name ending `_provisional`. Never apply this schema to shared staging or production. UAT IDs and operational records are synthetic. Existing canonical patient/appointment/user/service tables are referenced but no official RM is issued by the UAT confirmation path.

## Tables and relationships

| Table | Purpose and main relationships |
|---|---|
| `uat_patient_profiles` | One-to-one patient extension with unique `DEMO-UAT` code and synthetic identity summary |
| `uat_patient_guardians` | Patient guardian/contact rows; primary marker and reminder consent state |
| `uat_practitioner_services` | Practitioner profile ↔ service qualification metadata; evidence is labeled synthetic |
| `uat_practitioner_availability` | Effective-dated weekday/minute availability for synthetic practitioners |
| `uat_package_catalog` | Synthetic service package templates; session count, optional validity and active state |
| `uat_therapy_packages` | Patient/service/catalog allocation, session count, effective dates and expiry |
| `uat_package_ledger_events` | Package ledger deltas; optional appointment, actor, reason, idempotency key |
| `uat_package_admin_events` | Append-only reasoned package/catalog edits and before/after state |
| `uat_invoices` | Patient/service synthetic invoice total/status |
| `uat_payment_simulations` | Invoice-linked simulated amount/method/status and verifier metadata; no real payment table |
| `uat_reminder_simulations` | Appointment-linked recipient preview, consent snapshot, template, result and actors |
| `uat_import_batches` | Import metadata, column mapping, status, creator/commit/revert actors and timestamps |
| `uat_import_rows` | Per-row synthetic payload/errors/status and optional created patient reference with DEMO code |
| `uat_settings` | Keyed JSON policy settings and updating actor |
| `uat_notification_preferences` | Per-user in-app activity-feed preference; external delivery channels are disabled |
| `uat_notification_reads` | Per-user read receipts for immutable administrative activity-history events |
| `uat_registration_details` | One-to-one registration extension for requested service, request summary and reminder consent |
| `uat_registration_drafts` | Local-only anonymous resumable intake drafts; SHA-256 token digest, allowlisted partial answers, and 72-hour expiry; no patient/registration foreign key by design |
| `uat_payment_refund_simulations` | Append-only, idempotent synthetic partial-refund ledger linked to a verified simulated payment; bounded by remaining verified amount |
| `clinical_documents` | Synthetic document header, current workflow status/version, assigned patient/practitioner/appointment and consent reference |
| `clinical_document_versions` | Append-only content/hash snapshots; simulated signature actor/time and explicit amendment lineage (`amends_version`, reason) |
| `clinical_document_audit_events` | Append-only actor, time, event, result and reason for draft, restore, signature-simulation and amendment actions |

## Core links

`patients → uat_patient_profiles → guardians/enrollments/assignments/packages/invoices`; service-enrollment status/effective-date changes append actor/reason events to `patient_service_enrollment_events`; closing an enrollment bounds future scheduling while preserving historical records; appointment references patients, practitioners and services; package ledger optionally references appointment; invoice has many simulated payments; reminder belongs to appointment; registration references created patient only after confirmation. A temporary UAT draft is isolated from the registration lifecycle and stores no raw resume token. Clinical records use existing clinical/document structures plus scope enforcement in the provisional clinical service. Synthetic template definitions are profession-scoped at the API boundary, and the service binds each document kind to its exact template version. Signing in UAT appends a `uat_signed` snapshot; amendment creates a new draft version linked to its prior signed version. Neither action alters earlier version content. Professional/legal signature is not represented.

Notification read receipts are keyed by authenticated user and administrative-history event. The center only returns events where the user is the recorded actor; reads are idempotent and cannot alter the append-only source history. External notification delivery is unavailable.

## Integrity and lifecycle

Foreign keys generally restrict deletion to preserve audit history. Unique constraints protect demo identifiers, package catalog codes, package/invoice/payment references, registration idempotency in the canonical intake schema, package-event idempotency, and import row numbers. Import rollback clears the import row patient reference and only removes created patients without linked operational relationships. Payment and reminder rows intentionally identify themselves as simulations. Consent defaults to `unknown`; reminder simulation only proceeds for explicit synthetic opt-in.
