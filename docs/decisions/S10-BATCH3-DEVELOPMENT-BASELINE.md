# S10 Batch 3 Development Baseline — Reported Governance Decision

**Status:** Development authorization reported by the project owner in this conversation. This record documents the report only; it is not a signed approval artifact.

## Reported decision

The user states that the SITARA Project Lead and authorized JMC representatives have approved the project documents as the development baseline. Implementation and internal QA should proceed against that baseline. JMC UAT will occur after implementation/internal QA to verify conformance, report defects, and request corrections. UAT acceptance is not a prerequisite for development and has not been claimed.

The user did not provide an approval date, signatures, named JMC representatives, exact per-document approval revisions, or evidence URLs. This record intentionally does not invent those details.

## Baseline documents reconciled

- S10 decision and approval package in `docs/decisions/`.
- JMC source manifest and backup copies in `docs/references/jmc/`.
- Source field dictionary, mapping matrices, and 18 draft schemas in `docs/mapping/`.
- Batch 2.9 blueprints in `docs/architecture/S10-CLINICAL-*.md`.
- Existing Laravel registry, template version model/migration, Vue renderer, and repository security/phase guidance.
- Local S04 ERD and data dictionary are still labelled draft and explicitly say the implementation gate is closed; treat them as design evidence, not a final physical schema.

## Constraints that remain in force

1. This governance decision authorizes development and internal QA against the documents. It does not make UAT pass or claim operational acceptance.
2. Each JMC source file remains a verified backup copy; its canonical revision, rights, and clinical approval status remain unresolved in its manifest.
3. Generated field schemas remain `DRAFT / NOT CLINICALLY APPROVED`. Do not activate a form solely because its schema is now connected to source-control metadata.
4. FORM-015 remains blocked because its candidate source is byte-identical OT evaluation content. Do not reuse it for Speech or Behavior.
5. FORM-013 appointment/attendance/enrollment requirements remain unresolved. The source has no appointment/attendance identifiers; do not require an appointment from the source alone.
6. External instrument question/item content, stimuli, norms, or scoring remain excluded unless rights and reproduction scope are documented.
7. Patient identity, consent, practitioner assignment, role/action/field access, signature exceptions, and audit/retention decisions remain limited to evidence already present. Implement independent foundations; isolate dependent functions until their rules are specified.
8. Do not touch staging/production data or deploy without separate authorization.

## Initial implementation slice

The first source-code slice records per-form source paths and SHA-256 checksums plus draft-schema references/checksums in `FormRegistry`. It keeps approval states inactive, preserves FORM-015 blocked, and changes FORM-013's appointment requirement to unresolved (`null`) in line with the Batch 2.9 context review. It creates no patient-linked persistence or user-facing clinical access.

## Evidence record

| Attribute | Recorded value |
|---|---|
| Decision source | User confirmation in this conversation |
| Approval date | Not supplied |
| Approver names/roles beyond description | Project Lead and authorized JMC representatives, as reported by user; names not supplied |
| Signatures / evidence URLs | Not supplied |
| Scope | Development and internal QA against the project document baseline; later JMC UAT |
| UAT outcome | Not yet performed; no acceptance claimed |
