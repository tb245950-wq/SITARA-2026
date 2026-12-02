# FT-03 Clinical Integration and QA

**Date:** 2026-11-09 · **State:** PROVISIONAL FOUNDATION IMPLEMENTED AND ISOLATED-TESTED / CLINICAL RELEASE BLOCKED

## Implemented foundations

- `clinical_documents` links Patient, optional appointment context, assigned practitioner profile, template version and optional consent record.
- `clinical_document_versions` stores draft version sequence, author profile, structured content and SHA-256; `(document, version)` is unique.
- PostgreSQL append-only triggers protect document versions and clinical audit events from UPDATE/DELETE. Audit captures actor, event, result, reason, timestamp, and a provisional retention class, with no clinical payload.
- Draft creation checks a current granted consent record, active patient/practitioner assignment, and active approved/confirmed template metadata. FORM-015 is explicitly excluded. Psychologist and therapist cross-practitioner access defaults to deny; isolated read access is limited to the verified operational author profile.
- No sign or amend method/API exists. No restricted instrument content or scoring was added. Existing source/schema registry provenance is not overwritten.

## Not implemented or not approved

Clinical field-level permissions, consent class and guardian authority, document author/signer authority, appointment/attendance prerequisite, amendment reason and re-sign lifecycle, reauthentication/co-sign requirements, audit readers/retention/archive, approved patient-safe export, form canonical source/version, and practitioner assignment rules remain unresolved. Draft content storage is JSONB only in a disposable provisional PostgreSQL database; it is unsuitable for real patient data. No clinical routes or persistent clinical workflow are deployed to staging.

## UI integration

The therapist session/document workspace and psychologist examination/case workspace references are not wired to these foundations. Shared staging uses existing gated workspace/readiness states. There are no fake live patient records. This is **PARTIAL**, pending approved API field contracts and implementation of frontend clients/forms.

## QA status and release gate

The PostgreSQL migration fresh apply, rollback and reapply passed. Isolated clinical draft tests passed for consent denial, approved template gate, author/assignment scope, version content hash, and cross-practitioner denial. Version/audit append-only triggers were exercised. No clinical browser E2E or shared-staging persistence was tested. See [SITARA-FINAL-QA-MATRIX.md](../testing/SITARA-FINAL-QA-MATRIX.md). FT-03 is not UAT-ready. Clinical persistence, signature, amendment, and instrument forms remain unavailable in shared staging until approvals and end-to-end verification are complete.
