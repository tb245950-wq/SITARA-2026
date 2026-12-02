# SITARA Clinical RBAC Test Matrix — Proposal Only

Tanggal: 2026-11-05  
Status: **PROPOSED; no clinical authorization tests/policies implemented**  
Semua aktor, pasien, sesi dan dokumen dalam skenario mendatang wajib sintetis. Matriks ini tidak memberikan permission dan tidak menyetujui isi JMC-RBAC proposal 2026-10-22; paket lokal tersebut sendiri menyatakan semua akses PROPOSED/BLOCKED.

## Policy status legend

- **PENDING**: keputusan otoritas JMC / S04 ERD / privacy owner belum ada; jangan implement sebagai allow.
- **DEFAULT DENY**: sistem saat ini tidak mempunyai route/policy klinis. Request nyata harus tidak tersedia atau ditolak.
- **PROPOSED TEST**: acceptance case yang perlu ditambahkan setelah policy disahkan; bukan test PASS.

## Synthetic fixture contract (future tests)

Fixture builder should create isolated, transaction-wrapped records only after the relevant schema is approved:

| Fixture alias | Synthetic shape | Use |
|---|---|---|
| `adminActor` | Authenticated staff with candidate Admin Klinik role; no technical system-administrator grant | Test approved administrative metadata allowlist; deny clinical content |
| `therapistA`, `therapistB` | Distinct authenticated staff; candidate Terapis role; separate approved assignment links | Owner, assigned/unassigned and cross-practitioner checks |
| `psychologistA`, `psychologistB` | Distinct authenticated staff; candidate Psikolog role; separate approved assignment links | Psychology assignment and cross-role checks |
| `patientAssigned`, `patientOther` | Synthetic patient references; not real names/contact/health data | Patient-scope/IDOR checks |
| `therapyDraft`, `therapySigned`, `psychDraft`, `psychSigned` | Synthetic documents bound to approved template/version fixture and assignment; only when such templates are approved | Lifecycle, ownership and role checks |
| `unassignedAppointment`, `eligibleAppointment` | Synthetic appointment/attendance states | Eligibility gates, if approved template requires appointment context |

No database factory, migration, policy, role record or persistent fixture is created by this document. Role codes, assignment relation, eligible-session states and template IDs remain **PENDING canonical mapping**.

## Authorization scenario matrix

| ID | Actor / setup | Request | Expected result after policy approval | Current status / unresolved assumption |
|---|---|---|---|---|
| RBAC-01 | Guest | List template or document | `401` | PROPOSED TEST; authentication endpoint pattern exists, no clinical endpoint exists |
| RBAC-02 | `adminActor`; authorized patient; document with metadata and clinical content | Read administrative document metadata | `200`, allowlisted metadata only; assert response omits content, notes and attachments | PENDING Admin metadata fields, assignment scope and filing status approval; DEFAULT DENY now |
| RBAC-03 | `adminActor`; same document | Read clinical content/version body | `403`; no confidential content in response | Proposed confidentiality boundary aligns with requested brief; exact exceptions/break-glass PENDING |
| RBAC-04 | `therapistA`; valid approved therapy assignment to `patientAssigned`; compatible approved therapy template | List/read assigned patient and therapy document | `200` with authorized projection | PENDING assignment object, profession/service mapping, temporal validity and content scope; DEFAULT DENY now |
| RBAC-05 | `therapistA`; no assignment to `patientOther` | Read patient, document or version by guessed ID | `403` (or policy-approved concealment `404`); no metadata/body leakage | PENDING disclosure choice; signed task request specifies unauthorized access 403 |
| RBAC-06 | `therapistA`; assigned to patient but document belongs to `therapistB` | Update/sign/amend another practitioner’s draft/document | `403` unless approved team/supervisor authority explicitly allows it | PENDING owner-vs-assigned clinician rights and delegation |
| RBAC-07 | `therapistA`; valid therapy assignment; psychology template/document | List/read/create/update therapy route with psychology form | `403` | PENDING canonical service/template/role mapping; DEFAULT DENY now |
| RBAC-08 | `psychologistA`; valid approved psychology assignment to `patientAssigned`; compatible approved template | List/read assigned patient and psychology document | `200` with authorized projection | PENDING assignment object, role code, service boundary and content scope; DEFAULT DENY now |
| RBAC-09 | `psychologistA`; no assignment to `patientOther` | Read patient/document/version via guessed ID | `403` (or approved concealment `404`) | PENDING disclosure choice; no IDOR-tolerant code exists |
| RBAC-10 | `psychologistA`; psychology assignment; therapy-only document | Read/update/sign therapy document | `403` | PENDING cross-profession exception/supervision rules |
| RBAC-11 | `therapistA` or `psychologistA`; assigned owner; authorized eligible session; own draft | Update draft content | `200`; verify stored schema validation and no actor-controlled ownership/status fields | PENDING own-draft edit policy, eligible-session state and draft concurrency rules |
| RBAC-12 | Authorized assigned practitioner; signed document | Update via draft endpoint | `409` lifecycle conflict; signed snapshot unchanged | D-013 supports immutable signed lifecycle concept; exact state/version schema PENDING |
| RBAC-13 | Authorized assigned practitioner with signer authority; complete valid draft | Sign exact current version | `200`; authenticated actor/time/version recorded | PENDING role/title authority, staff profile, re-auth, consent and signature evidence |
| RBAC-14 | Assigned but not approved signer; complete draft | Sign | `403`; no signature/audit-as-signed state | PENDING signer authority/delegation; DEFAULT DENY now |
| RBAC-15 | User without amendment authority; signed document | `POST amend` | `403`; no version created | PENDING amendment role/ownership/reason policy; DEFAULT DENY now |
| RBAC-16 | Authorized amendment actor; signed document; valid approved reason | Amend | `201`; prior signed version remains byte-for-byte immutable and visible only under policy | PENDING amendment actor/reason/state transition and whether amended version requires new signature |
| RBAC-17 | Role has no approved assignment or permission; otherwise valid IDs | List/filter document collection | `403` or empty result only if approved policy intentionally conceals; no cross-patient result | PENDING list-level leakage and count/pagination policy; DEFAULT DENY now |
| RBAC-18 | Staff principal inactive/revoked assignment | Access previously assigned patient/document | `401` for inactive auth principal or `403` for revoked scope; no stale session authorization | PENDING assignment revocation timing and session invalidation contract |
| RBAC-19 | Any role; request mutates owner, signer, template approval or status in payload | Create/update/sign/amend | `422` validation failure or `403` policy denial; server ignores no security field silently | Proposed invariant; exact error mapping PENDING |
| RBAC-20 | Authorized reader; template withdrawn after a document was signed | Read signed historical document | Preserve authorized historical access under approved policy; do not reactivate template | PENDING withdrawal, retention and historic disclosure behavior |

## Required suites when policy/schema is approved

1. **Feature tests** per endpoint: 401, approved allow, 403 deny, validation, response projection, and correct HTTP status.
2. **IDOR tests**: mutate path IDs across patient, appointment, document, version and practitioner assignment; ensure no cross-scope reads or writes.
3. **Lifecycle tests**: draft owner editing, unassigned denial, exact-version signing, immutability, amendment version chain and unauthorized amendment denial.
4. **Database tests**: FKs, uniqueness, checks, restrictive deletion, transaction rollback and concurrent draft updates on disposable PostgreSQL.
5. **Audit tests**: approved allow/deny/write events record actor/object/action/result while excluding document content and secrets.
6. **Frontend tests**: hidden action is only a UX behavior; API denial remains tested independently.

## Pending policy decisions

Canonical role names and technical permission slugs; staff profile and credential verification; Admin patient/initial-record/appointment authority; allowed metadata fields; patient-level vs service-level assignment; owner vs team access; assignment effective/expiry/revocation; cross-service and cross-role consultation; appointment/attendance eligibility; required appointment exception; signer title/delegation/re-authentication; amendment actor/reason/review and re-signing; document/version history visibility; break-glass; denied-resource 403 vs 404; audit readers/content and retention; template withdrawal and historical reads; privacy/export/deletion and data retention. Sources: open JMC-DEC register, O-CLN-03, O-PSY-01/03/04, O-MGT-02, and accepted S04 ERD are still required.

## Current result

No clinical RBAC test scenario in this matrix is implemented or tested against an API. This is deliberate: no clinical API/policy exists and no approved clinical role/assignment policy has been supplied. Synthetic frontend renderer tests are not authorization tests.

