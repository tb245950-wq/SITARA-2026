# Logical ERD draft — actual foundation and bounded Identity/Intake

2026-10-20, Phase 4. Status: **DRAFT FOR REVIEW; implementation gate CLOSED**. Actual foundation berasal dari Phase 2/3 migrations dan [read-only PostgreSQL metadata](../testing/evidence/phase-4-schema-readonly.json). Requirement source kini terbaca 37/37; local acceptance 37/37 tetap NOT VERIFIED. Konsep domain di bawah bersumber tetapi belum menjadi schema/migration yang disetujui. Ini bukan klaim S04-FS-05/GitLab Wiki telah direview atau selesai.

**Later business-rule correction (reported by user as Product Owner clarification):** successful registration confirmation automatically issues/reuses one permanent unique RM; Intake alone does not. This supersedes historical source-snapshot statements that Admin manually issues RM or that an RM may remain pending. It changes the business workflow, not this draft's unresolved PK/FK, RM representation, number format, indexes, or migration approval. See [S04 physical contract approval package](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md).

## Actual technical schema — existing Phase 2/3

```mermaid
erDiagram
    migrations {
        integer id PK
        varchar migration
        integer batch
    }
    failed_jobs {
        bigint id PK
        varchar uuid UK
        varchar connection
        varchar queue
        text payload
        text exception
        timestamp failed_at
    }
    users {
        bigint id PK
        varchar email UK
        varchar password
        jsonb permissions
        timestamptz created_at
        timestamptz updated_at
    }
    security_audit_events {
        bigint id PK
        varchar event
        bigint actor_id
        timestamptz created_at
    }
```

Tidak ada FK fisik pada empat tabel ini. security_audit_events.actor_id adalah referensi teknis nullable, sengaja tanpa FK/cascade; bukan patient identifier. Relasi bisnis tidak ditambahkan untuk menghubungkan diagram. TEMP tables pada integrity tests bukan schema aplikasi. users adalah akun authentication, bukan Patient/Guardian. Permissions teknis Phase 3 bukan role klinis.

Sumber framework: migration path `backend/database/migrations/framework`, manifest `backend/database/framework-migrations.json`, vendor stub failed_jobs dan DatabaseMigrationRepository::createRepository; [IND-012](../adr/IND-012-database-foundation.md). Auth/audit: migration `backend/database/migrations/auth/2026_10_20_000002_create_auth_foundation.php`, manifest auth-migrations.json dan [IND-013](../adr/IND-013-spa-security.md). Dictionary mencatat nullability/tipe tepat; diagram ini ringkasan.

## Recovered conceptual domain — not a physical schema

```mermaid
flowchart LR
    Intake["Intake Submission — R04.1/2; D-003/013"]
    Review["Manual verification / duplicate review — R02.3/F01"]
    Patient["Patient — R02.1; verified individual"]
    Guardian["Guardian / relationship — R02.1; cardinality OPEN"]
    RM["RM — one permanent unique RM per confirmed patient; automatic on confirmation"]
    Initial["Initial record — R02.4/F02; child/adult variant"]
    External["External Clinical Document — R03.1; private review"]
    Audit["Domain audit contract — R01.3; not Phase 3 schema coverage"]
    Intake -->|"review before final identity — F01"| Review
    Review -->|"explicit verified identity link — D-003"| Patient
    Patient ---|"relationship exists; multiplicity/primary rule OPEN — R02.1"| Guardian
    Patient ---|"one RM business invariant; pending physical model OPEN — R02.2"| RM
    Patient ---|"after Admin fixed; multiplicity OPEN — R02.4"| Initial
    Initial -.->|"filed in RM or returned Admin — F02"| RM
    External -.->|"link/review; target FK/optionality OPEN — F01"| Patient
    Review -.->|"actor/time/reason — R02.3/R01.3"| Audit
    RM -.->|"automatic issuance audit in confirmation transaction — reported PO correction"| Audit
```

Flowchart intentionally avoids inventing ER cardinality symbols where canonical sources do not supply cardinality. One Patient/one RM is the recovered business invariant; surrogate PK type, row optionality, unique constraint scope, pending-row representation and reissue/correction remain review decisions. Guardian multiplicity/legal relationship types, intake-to-patient repeat submissions and initial-record version multiplicity are explicitly OPEN. No link to users or staff ownership is inferred.

| Concept / canonical candidate name | Relationship/ownership supported by source | Keys/cardinality/constraint status | Source and dependency |
|---|---|---|---|
| Patient / patients candidate | Verified person, distinct from Intake/Guardian/RM; explicit Admin verification | PK design not approved; identity/matching key OPEN; no automatic name/phone uniqueness | [R02.1](https://app.notion.com/p/8e93179f7dbf82efa005817e7686df5f), R02.2/3, D-003, F01; O-ADM-01/07 |
| Guardian / guardians and patient_guardians candidates | Separate contact and Patient relationship, including child/primary contact use | Relationship exists; type/cardinality/primary enforcement and FK design OPEN | R02.1; glossary and flow addendum; O-ADM-07/O-PSY-04 |
| Medical Record / rm_records candidate | One permanent RM per verified Patient, automatically issued/reused at successful registration confirmation; no RM on intake-only submission | Unique RM number and one-to-one Patient invariant are required; key/FK/table shape, number format, allocator and historical exceptions remain OPEN | Current reported Product Owner correction supersedes the older manual-Admin/pending-RM source snapshot; duplicate identity review remains manual/no-auto-merge |
| Intake Submission / intake_submissions candidate | Received before verification; variant/channel/lifecycle distinct from Patient | PK/FK, retry/idempotency and link multiplicity OPEN; no automatic final objects | R04.1/2/3, D-003/013, F01; O-ADM-07 |
| Review / identity_verification_reviews and duplicate_review_cases candidates | Manual matching review with audited actor/reason; no auto-merge | Case/event physical representation and resolution criteria OPEN | R02.3; R02.2, F01; O-ADM-01 |
| Initial record / intake_documents candidate | Required after Admin marks registration fixed; received then filed or returned; no booking gate | Field/consent/completion/physical FK/version design OPEN | R02.4, F02, O-ADM-02 RESOLVED; O-ADM-07 still IN VALIDATION |
| External Clinical Document / external_documents and document_reviews candidates | Private original/provenance, link and professional review; no automatic diagnosis | Storage/rights/read scope/target link and lifecycle transitions need review; no file feature built | R03.1, D-013, F01/F13; O-MGT-02/O-PSY-04 |
| Audit event / domain audit candidate | Sensitive action/access must have actor/time/object/action/result/reason | Source contract supported; physical schema and retention approval OPEN; current security_audit_events is only technical subset | R01.3, D-006; O-MGT-02 |

All candidate names above are present in the recovered flow addendum. A name in that addendum does not authorize a migration, select all suggested fields, or settle cardinality. No service/scheduling/clinical data tables are added to this Phase 4 diagram or database. See [bounded design](../design/patient-identity-intake.md), [dictionary](data-dictionary-draft.md), [source snapshot](../requirements/sources/flows.md) and [gate review](../requirements/open-decisions.md).

## Phase 4B technical review disposition

[DP-05/06 review](../reviews/phase-4b-decision-package.md) compares surrogate key types, explicit Guardian relationship vs premature single-guardian FK, pending RM row vs separate issuance representation, reviewed link/provenance vs overwriting intake, per-relation restrict/null/cascade choices, race protection and domain audit separation. **No option has been approved or installed.** Cardinality, target FKs, nullability and index choices remain OPEN exactly as marked above. A suggested relationship table is not approval of a many-to-many clinical cardinality or legal guardian rule. The package recommends avoiding blanket destructive cascade and preserving provenance, with final constraints/lifecycle dependent on R02.1/2/3, R04.2, R01.3 and responsible-owner review.

This addendum documents technical review analysis only. It does not change the diagram into a reviewed/accepted physical schema, authorize a clinical migration, grant access or resolve an inherited blocker.
