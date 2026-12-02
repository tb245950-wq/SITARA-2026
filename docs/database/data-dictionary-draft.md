# Data dictionary draft — actual technical schema and sourced domain concepts

2026-10-20, Phase 4. **DRAFT FOR REVIEW; no clinical schema approved.** Technical entries are actual Phase 2/3 schema, checked against [read-only column metadata](../testing/evidence/phase-4-schema-readonly.json) and migrations. Domain entries below are only source-supported logical information; no physical datatype, mandatory field or clinical constraint is invented. Source read 37/37; local acceptance 37/37 NOT VERIFIED.

**Later Product Owner clarification, reported by user:** successful registration confirmation automatically issues/reuses a unique permanent RM; Intake alone does not. This supersedes source-snapshot statements about Admin manual issuance and pending RM. The required one-per-confirmed-patient and unique-number constraints are business requirements; physical datatype/length, key/FK/index, numbering algorithm and reset/gap/legacy policy remain unapproved. See [S04 physical contract approval package](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md).

| Tabel.atribut | Tipe PostgreSQL | Null | Default / key | Definisi teknis dan sumber |
|---|---|---|---|---|
| migrations.id | integer | Tidak | serial sequence, PK | ID repository migration; DatabaseMigrationRepository::createRepository |
| migrations.migration | varchar(255) | Tidak | Tidak ada | Nama migration yang dieksekusi |
| migrations.batch | integer | Tidak | Tidak ada | Kelompok eksekusi rollback Laravel; bukan FK |
| failed_jobs.id | bigint | Tidak | bigserial sequence, PK | Identifier record failed queue |
| failed_jobs.uuid | varchar(255) | Tidak | UNIQUE | UUID kegagalan queue dari failed provider; tipe framework string, bukan native UUID atau identifier pasien |
| failed_jobs.connection | varchar(255) | Tidak | Tidak ada | Nama koneksi queue |
| failed_jobs.queue | varchar(255) | Tidak | Tidak ada | Nama queue |
| failed_jobs.payload | text | Tidak | Tidak ada | Payload framework; rehearsal hanya JSON sintetis, tidak menetapkan struktur payload bisnis |
| failed_jobs.exception | text | Tidak | Tidak ada | Pesan exception queue; rehearsal hanya string sintetis |
| failed_jobs.failed_at | timestamp(0) without time zone | Tidak | CURRENT_TIMESTAMP | Timestamp framework pada sesi UTC; bukan created_at/updated_at |

Index: migrations_pkey; failed_jobs_pkey; failed_jobs_uuid_unique; failed_jobs_connection_queue_failed_at_index. Tidak ada FK pada tabel framework ini. Tidak ada soft delete atau aturan retensi yang disetujui. Payload/exception perlu review sanitasi/retensi sebelum job nyata ditambahkan; tidak ada worker atau data pasien pada fase ini.

## Actual Phase 3 authentication/security audit

All rows in this section derive from the reviewed Phase 3 migration and IND-013, not a claim of complete R01.x acceptance. Ownership is server-side technical authentication/audit administration; no clinical role is granted.

| Column | Actual PostgreSQL type | Null / default | Key/constraint from migration | Meaning / sensitivity / retention |
|---|---|---|---|---|
| users.id | bigint | NOT NULL, sequence | PK | Technical account ID; not Patient/RM ID; lifecycle policy not set |
| users.email | varchar(254) | NOT NULL, no default | UNIQUE | Login identity, personal account metadata; not patient identifier |
| users.password | varchar(255) | NOT NULL, no default | No FK | Password hash, hidden; secret/security-sensitive, never copied to docs/log values |
| users.permissions | jsonb | NOT NULL, [] | Server-side explicit strings | Default-deny technical permissions; no canonical clinical role list |
| users.created_at | timestamptz(0) | NULL, no DB default | None | Eloquent account creation metadata |
| users.updated_at | timestamptz(0) | NULL, no DB default | None | Eloquent account update metadata |
| security_audit_events.id | bigint | NOT NULL, sequence | PK | Technical audit ID |
| security_audit_events.event | varchar(32) | NOT NULL, no default | No DB enum/check | Server-coded login_success/login_failed/logout/access_denied; enum not enforced in PostgreSQL |
| security_audit_events.actor_id | bigint | NULL, no default | No FK/cascade | Technical actor reference; not patient linkage; absence allowed for anonymous event |
| security_audit_events.created_at | timestamptz(0) | NOT NULL, CURRENT_TIMESTAMP | Indexed | Event time, UTC session; draft 90-day manual prune applies only to security audit |

Sources: `backend/database/migrations/auth/2026_10_20_000002_create_auth_foundation.php`, auth-migrations.json, [IND-013](../adr/IND-013-spa-security.md), Phase 3 tests/evidence. Audit is not yet a domain record containing full object/action/result/reason. No patient/guardian fields or clinical history are stored in these tables.

## Domain information concepts — source-supported, not approved columns

Table/attribute labels here are semantic concepts for review. **All physical names/types/PK/FK, NULL/default choices, max lengths and index/check implementations remain TBD.** Each row supplies source/decision and an explicit unknown; none of the examples establishes mandatory sensitive data collection. Logical sensitivity labels are conservative review classifications, not a finalized legal policy. Full source field approval is O-ADM-07; patient access approval O-PSY-04 and retention O-MGT-02 remain open.

| Entity / logical attribute or invariant | Definition / purpose from source | Logical value set / ownership supported | Sensitivity and retention | Source / unresolved decision |
|---|---|---|---|---|
| Patient concept / verified identity | Person receiving services after verification, separate from submission, Guardian and RM | Explicit Admin verification; final identity data/key/technical ID to review | Identifying/patient data; no retention duration approved | R02.1/2, D-003, glossary/F01; O-ADM-01/07 |
| Guardian concept / relationship / main contact | Separate responsible contact linked to patient, can represent a child and primary contact | Relationship existence supported; types/cardinality/legal authority and primary uniqueness UNKNOWN | Contact/relationship PII; retention/consent OPEN | R02.1 and glossary; O-ADM-07/O-PSY-04 |
| RM concept / identifier | One permanent operational medical-record identity per confirmed Patient, automatically issued/reused at successful registration confirmation; no creation on intake-only submission | No. RM is distinct from technical ID; exact type/length/format/generator and historical exception rules remain unapproved | Patient identifier; retention OPEN | Reported Product Owner correction supersedes older R02.2/F01 manual-issuer snapshot; O-ADM-01 matching/legacy exceptions still open |
| RM issuance state | Successful registration confirmation automatically issues/reuses the permanent RM; intake alone creates no RM | No pending RM row in the current reported development rule; physical representation and legacy exceptions OPEN | Identity operational metadata; audit/retention OPEN | Reported PO correction supersedes historical R02.2/F01 pending/issued source wording; O-ADM-01 still governs matching |
| Intake source channel | Records where contact came from | Web; Admin input for WA, phone, walk-in; not a finalized DB enum | Operational identifying context; retention OPEN | R04.1, D-013/F01 |
| Intake variant | Separates child/adult source data and forms | Child / adult vocabulary, **no age threshold defined** | Patient information; notice/consent OPEN | R04.3, R02.4, F01/F02; O-ADM-07 |
| Intake lifecycle state | Explicit preliminary process before final operational objects | Received, Needs Information, Duplicate Review, Verified, Routed, Withdrawn; allowed-transition matrix/re-entry UNKNOWN | Operational metadata tied to personal data; retention OPEN | R04.1/2, D-003/013; F01 |
| Child intake identity | Child identity information on operational template | Logical identity group; exact component field names/requiredness UNKNOWN | Patient identifying data; minimization OPEN | R04.3, E-18-CHAT-INTAKE; O-ADM-07 |
| Child school/class | School/class described in child source variant | Source concept only, no universal requirement or FK to a school entity | Child education/personal context; collection/retention OPEN | R04.3; O-ADM-07 |
| Child guardian/contact | Guardian identity and telephone/contact information | Source concepts only; do not infer phone uniqueness or authenticated guardian user | Contact/relationship PII; consent OPEN | R04.3/R02.1; O-ADM-07 |
| Child residence | Domicile on source template | Format/granularity not approved; no new address model | Location PII; minimization/retention OPEN | R04.3; O-ADM-07 |
| Child complaint/therapy history | Initial complaint/history, not Admin diagnosis | Source concepts only; not automatically structured clinical record | Sensitive health information; collection/access/retention OPEN | R04.3, D-003; O-ADM-07/O-PSY-04 |
| Adult name | Identity text on adult source template | Format/mandatory/uniqueness UNKNOWN | Identifying data; retention OPEN | R04.3; O-ADM-07 |
| Adult age, place/date of birth | Distinct source concepts; whether both age and DOB should be collected is not decided | No age cutoff, DOB consistency/precision or derived-age storage rule invented | Identifying information; minimization OPEN | R04.3, E-18-CHAT-INTAKE; O-ADM-07 |
| Adult address | Address on adult source template | Format/granularity/requiredness UNKNOWN | Location PII; retention OPEN | R04.3; O-ADM-07 |
| Duplicate review decision / actor / reason | Manual review of candidates, no automatic merge; action must be auditable | Record candidate/outcome source supported; candidate key, outcome enum and approval matrix UNKNOWN | Sensitive identity-link decision; no payload logging by default | R02.3/R01.3, D-006, O-ADM-01 |
| Registration fixed / initial record obligation | Admin marks fixed, then appropriate initial record required | Trigger supported; exact eligibility/undo/physical representation UNKNOWN | Operational metadata; notice/retention OPEN | R02.4/F02, O-ADM-02 RESOLVED; O-ADM-07 |
| Initial-record variant/completion/handoff | Child/adult variant, received, filed in RM or returned to Admin; not a booking gate | required → received → filed/returned vocabulary; completeness fields/versioning UNKNOWN | May include health/consent data; do not import source questionnaire | R02.4/F02, O-ADM-02; O-ADM-07 |
| External document original / provenance / review | Private original + source/date/service context; link and review, no automatic diagnosis | Received, Linked, Awaiting Review, Reviewed/Not Used; file type/storage/FK/rights/read rules UNKNOWN | Sensitive clinical document; storage/retention authority OPEN | R03.1, D-013/F01/F13; O-MGT-02/O-PSY-04 |
| Domain audit context | Sensitive actor/time/object/action/result/reason, not a free-form patient-data dump | Contract supported; actual event names/IDs/diff rules/retention not yet reviewed | Security/access metadata; minimize patient content | R01.3, D-006; O-MGT-02 |

No NIK/national ID, sex/gender enum, household key, patient email requirement, unique telephone, child/adult cutoff, automatic duplicate score, RM-number pattern or retention period is added. No field in an original form is automatically consented, mandatory, globally unique or licensed for full reproduction. Each actual column/constraint will require a reviewed dictionary revision plus the Phase 4C gate; existing technical database conventions alone do not decide clinical semantics. See [design](../design/patient-identity-intake.md) and [open decisions](../requirements/open-decisions.md).

## Phase 4B field and constraint review

The [decision package](../reviews/phase-4b-decision-package.md) classifies every reviewed information group by **CONFIRMED BY FR / PROPOSED / NEEDS APPROVAL / BLOCKED**, separating source-described presence from mandatory/optional/conditional collection. No new final clinical NOT NULL/UNIQUE/FK/default/index/retention value is introduced here.

| Dictionary concern | Review decision / status | Consistency requirement before future physical revision |
|---|---|---|
| Matching keys / operational RM | RM issuance behavior corrected by reported Product Owner clarification; physical design/format still NEEDS APPROVAL; duplicate matching O-ADM-01 remains open | Keep technical ID distinct; no phone/name/DOB uniqueness or auto-merge; enforce one RM per confirmed Patient and unique No. RM; choose table shape, format, counter scope and retry contract explicitly |
| Variant/channel field requiredness | DP-02 NEEDS APPROVAL; R04.3/R02.4, O-ADM-07 | Source information groups do not become universal mandatory columns; define nullability/format only after approved field policy |
| Guardian relationship | DP-02/05 NEEDS APPROVAL; R02.1 | No guardian count, type enum, primary uniqueness or legal consent authority inferred from candidate names |
| Foreign keys / deletes / indexes | DP-04/05 PROPOSED; R02.1/2/3, R01.3 | Review target types, orphan/retention semantics and allowed query scope; no blanket cascade or sensitive full-text indexing |
| Access and disclosure | DP-03 NEEDS APPROVAL; R01.2/R03.1/R07.3 | No schema field implies a clinical permission; actor/action/object/field matrix required |
| Audit and retention | DP-04/06 NEEDS APPROVAL; R01.3/R15.3 | Domain audit needs reviewed richer context; existing technical audit remains unchanged; no transfer of its draft duration to patient data |

Merge/unmerge fields, survivor IDs and destructive relinking are not added: recovered requirements establish no-auto-merge/manual review, not an approved merge/unmerge feature. Any such expansion requires its own requirement/authority and preservation/undo contract before dictionary changes.
