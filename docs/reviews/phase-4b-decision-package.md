# Phase 4B — Patient Identity & Intake decision package

> **Supersession addendum (2026-11-06):** This package records the historical source-backed workflow as reviewed at that time. Its manual Admin RM issuer and pending/issued behavior are superseded for the current development baseline by the later user-reported Product Owner correction: no RM on intake; successful registration confirmation automatically issues/reuses a unique permanent RM, atomically/idempotently and with audit. The correction does not approve the physical schema or define the number format, allocator, idempotency anchor, legacy exceptions, or duplicate-matching criteria. Historical evidence below is retained as historical evidence; do not implement the superseded behavior as current.

2026-10-20. Baseline `85b0da6`. Authorization: **APPROVED FOR REVIEW ONLY**. **REVIEW READY; Phase 4C implementation NO-GO/BLOCKED.** All recommendations below are draft review outcomes, not approved policy. No new migration file, clinical implementation, canonical status update or stakeholder message is authorized/performed. Existing previously reviewed technical migrations are exercised only in disposable regression, as detailed below.

## 1. Executive summary and decision accounting

The recovered contract supports separate Patient/Guardian/RM concepts, manual verification and duplicate review, manual RM pending/issued, multi-channel Intake Submission, and initial record after registration is fixed. It does not supply final matching criteria, field/consent policy, patient access grants or approved physical schema. Phase 3 authentication remains unchanged.

**Five inherited implementation blocker groups remain OPEN; zero newly RESOLVED in this review.** O-ADM-02 and O-ADM-08 are two **already RESOLVED canonical validations**, not resolutions achieved or approvals granted here. Six existing source-reconciliation findings remain separately dispositioned in section 8; they are not six additional clinical gates. Figma source access is **one separate visual-audit blocker**, not part of the five Phase 4B groups. No silence, reviewer recommendation or Figma layout is treated as authority approval.

Prepared decisions DP-01–DP-08 require recorded approval for the stated scope. This package completes document review preparation; clinical policy closure, role grants, final schema review sign-off and implementation permission are still absent. All 37 local FR acceptance statuses remain NOT VERIFIED.

## 2. Reviewed requirements, evidence and provenance

Reviewed inputs: [Phase 4 report](../reports/independent-phase-4.md), [local register](../requirements/verification-register.md), [RTM](../requirements/traceability.md), [glossary](../requirements/domain-glossary.md), [bounded design](../design/patient-identity-intake.md), [ERD](../database/logical-erd-draft.md), [dictionary](../database/data-dictionary-draft.md), [18 planned cases](../testing/patient-identity-intake-cases.md). These are local recovery snapshots; no claim of new canonical approval or latest remote changes is made by this review.

| FR IDs | Applicable contract / review concern | Evidence and decision references |
|---|---|---|
| R02.1 | Separate Patient, Guardian and RM; child/contact relationships | D-003; E-10-VN/E-15-CHAT; F01 |
| R02.2 | One RM across services; manual issuance/pending, no automatic creation; matching/unique details open | D-003/D-013; E-10-VN/E-18-CHAT-INTAKE/E-18-VN-ADMIN-OPS; O-ADM-01 |
| R02.3 | Manual duplicate decision and audit; no auto-merge | D-003/D-006; E-10-VN; O-ADM-01 for final matching criteria |
| R02.4 | Initial record after Admin marks registration fixed, child/adult variants, persist if no continued service, not booking gate | D-013; E-15-CHAT/E-FORM-CHILD-PRELIM/E-18-VN-ADMIN-OPS; O-ADM-02 RESOLVED; O-ADM-07 remains open |
| R03.1 | Private original external document/provenance/review; access/download audited; no automatic diagnosis/routing | D-006/D-013; E-10-VN; O-MGT-02/O-PSY-04 |
| R04.1–R04.3 | Web/Admin WA/phone/walk-in parity; no automatic final objects; variant fields/consent unresolved | D-003/D-013; E-10-VN/E-15-CHAT/E-18-CHAT-INTAKE; O-ADM-07 |
| R01.1–R01.3 | Server auth/session; default deny and object checks; sensitive audit actor/time/object/action/result/reason | D-006/D-010; E-ENGINEERING-WF/E-15-VN-D; Phase 3 tests are partial technical evidence, not clinical grants |
| R07.3 | Clinical owner write/sign; administrative metadata does not authorize clinical content changes | D-006/D-013; E-10-VN/E-15-VN-D; O-CLN-03 |
| R15.3 | Synthetic-only execution here, no patient PII/secrets in evidence | D-010; E-ENGINEERING-WF; user constraints stricter than any inferred de-identification allowance |

[Exact requirement rows and detail metadata](../requirements/sources/requirements-register.json), [validation snapshot](../requirements/sources/validations-register.json), [decisions](../requirements/sources/decisions-register.json), [evidence metadata](../requirements/sources/evidence-register.json), [source index/checksums](../requirements/sources/README.md). Evidence IDs identify recovered registry claims; restricted original forms/voice notes were not accessed. Decision authority stated in a snapshot is not an approval of this new package.

## 3. Blocker register and closure options

| Existing blocker | Open decision / status | Options and recommended disposition | Authority needed / closure evidence | Affected FR |
|---|---|---|---|---|
| P4-B01 | O-ADM-01 IN VALIDATION: matching/re-register/RM uniqueness/format; **OPEN** | A: manual source-informed search with explicit review; B: approved deterministic candidate rules that still require review; C: automatic matching/link/merge. Recommend A for a future approved baseline; B only after criteria; C unsupported, no enablement (DP-01/05) | Admin for operational practice plus management/data owner for policy; dated criteria, exceptions, synthetic examples and RM decision | R02.1/2/3, R04.2 |
| P4-B02 | O-ADM-07 IN VALIDATION: minimum field/consent/variant policy; **OPEN** | A: approved minimal per-variant/channel collection; B: collect all source-form fields; C: defer public collection and prepare approved Admin-only scope. Recommend A after field approval; C can be separately proposed; B not justified (DP-02) | Admin operational input and privacy/management owner for consent/minimization; signed-off field matrix, notice/consent/version and exception rules | R04.3, R02.4, R15.3 |
| P4-B03 | O-PSY-04 OPEN, O-CLN-03 IN VALIDATION: patient visibility/field/action scope; **OPEN** | A: scoped purpose/action/object grants; B: broad all-authenticated/role-wide RM access; C: withhold access while unresolved. Recommend A for review and C until approval; reject inferring B from account/role existence (DP-03) | Clinical/privacy authority through consolidated Admin coordination; explicit access matrix with named approver/date/scope | R01.2, R03.1, R07.3 |
| P4-B04 | O-MGT-02 OPEN: retention/export/correction/backup/privacy/real-data policy; **OPEN** | A: policy by data class and purpose; B: reuse 90-day security-log draft universally; C: stay synthetic and defer real data. Recommend A + C; B has no source support (DP-04) | Authorized privacy/management/data owner; retention/holds/export/correction/backup decisions and real-data boundary | R03.1, R15.3; R01.3 audit policy |
| P4-B05 | User Phase 4C gate: design/access review + explicit implementation approval absent; **OPEN** | A: review exact DP-01–08/ERD/dictionary/API/test revision, close scoped gaps, then explicit implementation request; B: treat this review-only authorization as implementation approval. Recommend A; B is not authorized | Product/technical reviewers for exact technical artifact; business/privacy authority for their decisions; user for Phase 4C scope | All eight Identity/Intake FR plus security dependencies |

Resolved facts retained: O-ADM-02 initial-record obligation/non-booking-gate and O-ADM-08 routine manual Admin routing. Do not reopen these as unanswered blanket questions. They do not authorize clinical decision automation, consent text, matching thresholds or patient access.

## 4. DP-01 — patient matching and duplicate-prevention matrix

Status **PROPOSED / NEEDS APPROVAL** for criteria and workflow details. Supported guardrail **CONFIRMED BY FR**: manual duplicate review/no auto-merge (R02.3), verification before final objects (R04.2/D-003), audited RM issuance (R02.2). Scenario labels below are review vocabulary, not executable algorithms or approved match thresholds.

| Scenario | Evidence available / interpretation limit | Proposed handling for approval | Forbidden/unapproved shortcut | Decision/test dependency |
|---|---|---|---|---|
| Exact operational RM match reported | O-ADM-01 mentions RM/name/guardian confirmation; exact text alone may still be erroneous or outside actor scope | Authorized reviewer checks record/provenance and resolves explicit link; no new RM while unresolved | Auto-link merely because supplied RM string equals a record; return private demographics to anonymous submitter | Approve key scope/corrections/confirmation; PI-05/06/10/11 |
| Exact internal ID supplied | Technical surrogate identifies a stored row, not proof of the person's identity or access rights | Validate actor scope first, then independently review proposed relationship | Treat guessed URL/ID as authentication or identity proof | DP-03/05; PI-10/11 |
| Exact name/contact/date values | Same values can be candidates; source does not approve their uniqueness or normalization algorithm | Display minimal authorized candidate evidence and require manual decision | Unique phone/name/DOB key; automatic merge or automatic match confidence | O-ADM-01/O-ADM-07; PI-04/05 |
| Potential duplicate / multiple candidates | Source confirms Duplicate Review, not scoring, threshold or ranking | Keep submission/candidates separate; recorded review reason; request clarification if necessary | Choose highest score, silently create a second RM, or reveal all candidate PII | O-ADM-01 + access; PI-04/05/12 |
| No match found | Search absence is not proof a new patient exists; historical records may be missing | Reviewer decides new verification vs re-register under approved criteria; RM may remain pending | Auto-create Patient/RM/payment or treat empty search as conclusive uniqueness | O-ADM-01; R04.2; PI-02/05/06 |
| Missing identifiers/information | Required fields are not finalized | Keep preliminary record/Needs Information only according to approved transition/field policy; do not fabricate values | Force unapproved national ID/DOB/phone fields or manufacture a match | O-ADM-07, DP-06; PI-03/07 |
| Conflicting demographics | O-ADM-01 has no final precedence rule | Explicit manual review, retain source provenance and reason; correction authority separately approved | Overwrite old identity, trust newest entry automatically, or dedupe solely by demographics | O-ADM-01/O-MGT-02; PI-05/12 |
| Repeated/concurrent request | No approved idempotency or race policy yet | Proposed technical request deduplication/concurrency protection for the same action, independent of patient matching | Equate request idempotency with person identity or permit duplicate final records on retry | DP-05/06; PI-16 |
| Manual review completed | R02.3 supports explicit decision; exact outcome enum/appeal/undo not specified | Record reviewer, time, target/object, evidence references, outcome and reason after authorized decision | Background automatic merge or bypass of RM issuance/field/access review | DP-03/06; PI-04/05/12 |
| Merge / unmerge | **Not established as supported operations by recovered FR.** No-auto-merge does not prove manual destructive merge or unmerge is required/allowed | Exclude implementation from current proposed scope; request separate requirement/authority and preservation/undo design if needed | Implement merge/unmerge buttons, cascading rewrite, history deletion or inferred rollback semantics | New approved requirement/decision required; PI-04 negative merge remains applicable |

Recommendation: preserve manual review, explicit linking and RM pending as the source-supported boundary; select search/candidate signals only after O-ADM-01 approval. Exact/fuzzy algorithms, thresholds, case-folding/transliteration, ranking and demographic precedence remain **BLOCKED for finalization**. No synthetic example here establishes a clinical rule or authorizes storing real identities.

## 5. DP-02 / DP-04 — fields, validation, consent and privacy review

Classification meanings: **CONFIRMED BY FR** = source supports concept/guardrail, not blanket mandatory collection; **PROPOSED** = technical option only; **NEEDS APPROVAL** = responsible authority must choose exact policy; **BLOCKED** = cannot finalize/implement until dependency closes. Columns deliberately separate source presence from requiredness.

| Information / purpose | Source status / references | Mandatory / optional / conditional disposition | Validation, sensitivity and retention review |
|---|---|---|---|
| Intake channel and lifecycle | CONFIRMED BY FR R04.1/D-013 | Explicit channel/state needed by source; exact server representation and transition contract PROPOSED (DP-06) | Server-owned channel/state rather than unrestricted client assignment; no state changes creating final objects automatically |
| Child/adult variant | CONFIRMED BY FR R04.3/R02.4 | Variant distinction confirmed; age cutoff/selection authority/conditional switching NEEDS APPROVAL | Do not derive a cutoff or copy all fields between variants; O-ADM-07 |
| Child identity information | CONFIRMED BY FR R04.3/E-18-CHAT-INTAKE | Exact fields and mandatory/optional per channel NEEDS APPROVAL | Names/identity are PII; no guessed length/uniqueness/surname decomposition |
| Child school/class | CONFIRMED BY FR as source concept | Mandatory vs optional and collection purpose NEEDS APPROVAL; not universal | Child-related information; minimize, restrict and retain only under approved purpose |
| Guardian relationship/contact | CONFIRMED BY FR R02.1/R04.3 | Child conditionality/required guardian count/legal authority/primary rule NEEDS APPROVAL | Shared contacts allowed as an unresolved possibility, not a unique phone rule; no implied consent delegation |
| Child telephone/contact and domicile | CONFIRMED BY FR R04.3 | Mandatory/optional, format and precision NEEDS APPROVAL | Contact/location PII; normalization country/format and disclosure policy must be approved |
| Child complaint and therapy history | CONFIRMED BY FR as source concepts | Minimum content, optionality and purpose NEEDS APPROVAL | Sensitive health data; never a search-result preview or broad audit payload; not Admin diagnosis |
| Adult name | CONFIRMED BY FR R04.3 | Exact mandatory/optional/name structure NEEDS APPROVAL | No name uniqueness or automatic person match |
| Adult age and place/date of birth | CONFIRMED BY FR R04.3 | Whether to collect both age and DOB, precision and missing/estimated values NEEDS APPROVAL | Source expects age/DOB-consistency tests; formula/date-as-of/validation response PROPOSED and unresolved, not a new cutoff |
| Adult address | CONFIRMED BY FR R04.3 | Granularity/requiredness/conditionality NEEDS APPROVAL | Minimize location exposure; no unapproved address hierarchy/schema |
| Operational RM identifier/status | CONFIRMED BY FR R02.2 | pending/issued confirmed; format, uniqueness scope, correction/reissue/null model NEEDS APPROVAL | One RM per patient business invariant; no format generator or required RM at submission |
| Technical patient ID | Distinct from operational RM per O-ADM-01; representation PROPOSED | Surrogate PK design needs technical review, not a demanded patient-supplied field | Bigint using existing conventions vs UUID considered DP-05; neither approves a natural matching key |
| Initial-record obligation/handoff | CONFIRMED BY FR R02.4/O-ADM-02 RESOLVED | Mandatory **record obligation after fixed**, not universal mandatory form fields; child/adult contents NEEDS APPROVAL | Do not gate booking/service; preserve received/filed/returned provenance even without continued service |
| Privacy notice and digital consent evidence | Source acknowledges unresolved requirements, O-ADM-07 | Exact notice, purpose, valid consenting party, version/proof/withdrawal consequences NEEDS APPROVAL; final capture BLOCKED | A signed source form is not proof a digital checkbox is sufficient; no legal determination invented |
| Consent for child / school contact / special use | E-FORM-CHILD-PRELIM and O-ADM-07 identify concerns | Conditional collection/use/authority NEEDS APPROVAL; presence in artifact does not mandate or authorize collection | Distinct purposes must be reviewed; do not infer guardian legal status or universal school-contact permission |
| National ID/NIK, sex/gender enum, biometrics or new patient email field | Not established in relevant recovered FR | BLOCKED for addition to this scope unless separately justified/approved | Do not add fields merely for deduplication convenience or a design form |
| External document/provenance/review | CONFIRMED BY FR R03.1/D-013 | Exact file/metadata scope, rights/access/retention NEEDS APPROVAL | Private original; no automatic diagnosis, routing, scoring or public URL; special instruments remain separately gated |
| Audit actor/time/object/action/result/reason | CONFIRMED BY FR R01.3 | Technical event contract PROPOSED DP-06; reason requirements/data minimization NEEDS APPROVAL | Avoid patient-content copies, credentials/tokens and broad before/after dumps; restrict audit readers |
| Retention, correction/deletion and backup copies | O-MGT-02 OPEN; O-ADM-07 IN VALIDATION | Policy by data class/purpose/holds/owner NEEDS APPROVAL; final lifecycle BLOCKED | No period invented; 90-day security-log draft is not patient/consent/RM retention |

**No final mandatory/optional clinical field list is approved.** The confirmed obligation to track channel/state and fixed-registration initial record must not be misrepresented as approval of all demographic fields. Recommended option A: an authority-reviewed minimal matrix by variant, channel and purpose; alternative full-form capture exposes more sensitive information without supporting approval. Admin-only or delayed public collection may be proposed as narrower scope, but this review grants neither permission to build nor authority to redefine mandatory fields.

DP-04 recommendation: maintain synthetic-only scope; obtain a purpose/data-class retention and access policy, correction/deletion/holds, export/download, backup expiry, responsible owner and real-data activation authorization. Application-layer protection/encryption/key custody must be assessed against that policy and actual topology during a future approved technical review, not selected as legal compliance claims here.

## 6. DP-03 — draft action/resource access matrix

**All patient/intake grants below NEED APPROVAL; unresolved access = default deny.** Action labels A01–A10 are review labels, not seeded permission strings or canonical clinical roles. Source actors describe responsibilities, not current account membership or runtime grants. R01.2/D-006/F13 require server-side resource checks; R07.3 prohibits using administrative handling to edit/sign clinical content.

| Label / action | Resource and proposed minimum result | Candidate authorization conditions for review (no role assumed approved) | Denial/audit/test consequence |
|---|---|---|---|
| A01 View patient | Selected record and approved field subset | Authenticated explicit action grant + approved object/case scope + purpose/field allowlist; no whole-RM inference | Guest protected request 401; authenticated without grant/scope 403; audit access without unnecessary content; PI-10/11/12 |
| A02 Create patient | Verified identity through explicit reviewed action | Explicit creation authority, approved verification/duplicate disposition; submitter cannot self-verify or issue RM | No automatic creation from intake; reject unapproved state/permission escalation; PI-01/02/05 |
| A03 Update patient | Approved demographic/operational fields only | Explicit update grant, object scope, approved correction rules/version/concurrency; clinical content excluded | Deny cross-record changes and unapproved field edits; reason/audit; PI-11/12/16 |
| A04 Search patient | Minimal approved candidate hints; result limits/fields reviewed | Explicit search grant and permitted search scope/purpose; one-record view permission does not imply global enumeration | Default deny; no guest existence probe or health/contact preview leakage; PI-04/10/11 |
| A05 View intake | Scoped submission and approved fields | Explicit intake read + assignment/scope and purpose; patient read does not automatically expose all raw submissions | Deny unrelated submission access; sensitive history hidden unless approved; PI-10/11 |
| A06 Create intake | Only preliminary record, channel/variant accepted by approved contract | Choice needed: authorized operator input; restricted submitter flow; or separately approved public web flow. Source web channel does not define credentials/abuse controls | Protected operator flow default deny; public flow if later approved only narrow submission capability, never patient read/verify; PI-02/07/10 |
| A07 Update intake | Allowed fields/state of a specific submission | Explicit grant and scope; review ownership, expiry and update after verification; no self-assign Verified/Patient/RM | Reject scope/state/field escalation and concurrent stale updates under chosen contract; PI-03/10/11/16 |
| A08 Access patient audit history | Minimal authorized domain history | Separate audit read grant + patient/object scope + redaction/purpose; Phase 3 security.audit.read is not patient-audit permission | Deny broad browsing; audit access; actor IDs/metadata do not justify exposing patient payloads; PI-10/11/12 |
| A09 Verify / resolve duplicate / issue RM | Separate reviewed decisions, not implicit side effects | Explicit decision/issuance authority, evidence and reason, appropriate object access; source routine Admin actor requires approved account mapping | No auto-merge/re-register/RM issuance from view/search/create intake; PI-04/05/06/12 |
| A10 Export/download/correct/delete | Outside current unapproved patient operation contract | Separate authority/purpose/scope and retention/rights decision; do not combine with A01/A03/A08 | Remains blocked pending O-MGT-02 and detailed policy; PI-13/15 |

Alternatives: scoped action/object/field grants (recommended for review), blanket broad role access (not supported), or no access until approval (current behavior for unimplemented resources). Technical storage could later use Gates/Policies with distinct capabilities; this is not authorization to alter Phase 3 auth or grant any clinical role. Public web-intake design requires its own approved abuse/privacy/editing contract and does not imply public account registration.

## 7. DP-05 / DP-06 — domain design and database review

All entries are **PROPOSED technical alternatives**, not adopted schema. Sources: R02.1/2/3/4, R03.1, R04.1/2/3, R01.2/3; existing [database conventions](../architecture/database-conventions.md), [IND-012](../adr/IND-012-database-foundation.md) and [IND-013](../adr/IND-013-spa-security.md) constrain the existing foundation only. The ERD/dictionary remain concept-level and mark these choices open; review annotations link here without adding physical fields or fake cardinalities.

| Review area | Options / recommendation / consequences | Dependency and impacts |
|---|---|---|
| Technical primary keys | A: generated bigint consistent with foundation; B: UUID with reviewed generation/exposure policy. Recommend evaluate A for internal consistency; access still object-scoped regardless of identifier shape | DP-05 NEEDS APPROVAL; DB FK types/API serialization/frontend routing/tests change; never patient-supplied matching evidence |
| Patient–Guardian relationship | A: explicit join relationship concept with approved relationship metadata; B: direct single-guardian FK. Prefer evaluate A to avoid prematurely enforcing one guardian; **do not approve cardinality/legal type/primary constraint here** | R02.1/O-ADM-07; impacts relationship UI/API and cardinality tests PI-01/14 |
| Patient–RM and pending | A: pending RM row with number absent; B: issuance state/task before RM record exists. Both can express pending/issued; choose only after operational and technical review. Neither implies a generator or automatic issue | R02.2/O-ADM-01; unique per-patient invariant, NULL/check handling, retry/reissue and API states differ; PI-06 |
| Intake–identity link | A: explicit reviewed link/event with retained submission provenance; B: overwrite submission into Patient; prefer A to preserve source separation | R04.1/2/D-003; exact link multiplicity/FKs/versions remain open; PI-02/04/12 |
| Foreign keys / referential integrity | A: reviewed explicit FK to known technical target with restricted deletion; B: cascading delete; C: intentionally nullable technical reference with retention rationale. Prefer deliberate per-relation FK/restrict where appropriate; no blanket cascade or FK choice without lifecycle approval | DP-04/05, R01.3/R02.1; target tables absent; historical/current references and correction policy reviewed before migration |
| Uniqueness | Enforce source one-patient/one-RM invariant after physical pending/reissue/scope review. Never use phone/name/DOB as approved unique patient key. Request idempotency keys, if selected, prevent duplicate requests rather than establish identity | R02.2/3 and O-ADM-01; require collision/concurrency tests PI-04/06/16; RM format/scope not inferred |
| Nullable and mandatory | Decide field nullability only from approved channel/variant/purpose matrix; avoid empty-string/placeholder identifiers to satisfy guessed NOT NULL | DP-02; exact pending number semantics and missing/estimated demographics need defined API/UI error behavior |
| Index strategy | Candidate PK/FK/reference/state/time indexes should follow approved lookup/sort and disclosure scope. Do not index all sensitive text or build fuzzy/health-history search by default | DP-01/03/05; real query shape/selectivity and matching policy not fixed; compare plans with fictional workload after implementation approval |
| Sensitive fields/files | Minimize approved collection; private controlled document reference; separate admin metadata from clinical content; review encryption/key/storage/download contract | R03.1/R07.3/R15.3, DP-02/03/04; no new storage route, asset upload or legal claim |
| Domain audit | A: separate richer domain-audit contract; B: extend security_audit_events. Prefer review A to avoid changing stable auth logging and mixing access/retention scope; neither implemented | R01.3; actor/time/object/action/result/reason and privacy minimization; existing Phase 3 technical events remain unchanged; PI-12 |
| Lifecycle/state transitions | Review complete transitions/re-entry/fixed/withdrawn/correction boundaries; source vocabulary alone is not a transition matrix | R04.1/R02.4/D-013; exact guards/API errors/frontend actions/tests need approval; F02 never becomes booking gate |
| Transactions/idempotency/concurrency | A: explicit atomic verification/link/issuance operations and replay protection; B: independent unchecked writes. Recommend review A; key scope, timeout, version/conflict behavior remain technical decisions | R02.2/3/R04.2; do not add new inferred business transitions; PI-06/12/16 |
| Migration / rollback risk | Future additive schema only after approved revision; rehearsal first on new disposable DB; compare schema and constraints; protect nonempty development; backup/restore and forward correction plan | No new migration now. Dropping patient/history tables with populated data is not a reviewed rollback plan. Existing technical-only disposable regression is not permission for clinical migration |

Technical reviewer must explicitly record choice, tradeoffs, unresolved authority dependency and exact artifact revision. The current logical ERD is intentionally not a physical FK diagram for unapproved domain tables; marking candidate relationship existence is consistent with the dictionary's TBD datatypes/nullability/keys. This package is the technical review analysis; it is **not** a stakeholder approval or final design sign-off.

## 8. Source conflicts and cross-workstream boundaries

| Finding from Phase 4 | Options / recommended handling | Status / authority |
|---|---|---|
| P4-C01 PRD capability numbering drift | Preserve atomic IDs now; alternative renumbering requires explicit product-owned reconciliation and mapping. Recommend preserve | NEEDS APPROVAL for canonical repair; product owner |
| P4-C02 R08.3 shared evaluation vs D-013/catalogue/O-CLN-01 | Keep structured Wicara/Perilaku binding disabled pending applicability decision; do not resolve via Figma labels | OPEN; clinical authority via Admin coordination; outside Identity build scope |
| P4-C03 six text/relation mismatches | Preserve both text and relations; owner may approve a synchronized repair after source verification; do not silently rewrite snapshot | NEEDS APPROVAL; product/register owner; [exact findings](../requirements/sources/link-reconciliation.json) |
| P4-C04 PRD v1.1 vs D-012 v1.0 | Confirm effective baseline/version/supersession; preserve retrieved evidence meanwhile | NEEDS APPROVAL; product owner |
| P4-C05 GitLab record vs independent local scope | Follow user's no-GitLab/local evidence instructions; do not claim corporate Wiki/MR/CI completion or change D-007 | Execution scope handled by explicit user constraint; no canonical approval claimed; not a missing GitLab-access task |
| P4-C06 Supported/Active with bounded validations | Evaluate actual blocker scope, not status alone; no automatic build permission | Review rule applied; canonical status and dependency unchanged |

Figma audit is [BLOCKED on source access](../frontend/figma-screen-inventory.md). The [screen mapping](../frontend/screen-route-mapping.md) inventories actual Phase 3 routes/APIs with unknown Figma nodes. Clinical visual screens, if later recovered, cannot close matching/field/consent/access approval gaps. Visual implementation also requires the user's separate approval after a completed design audit; no generic design is substituted.

## 9. Decision record and authority handoff

| Decision | Recommended option / status | Authorized approver needed (not assumed assigned) | Impact DB / API / frontend / tests |
|---|---|---|---|
| DP-01 Matching/duplicate/merge scope | Manual review, no auto-merge; criteria PROPOSED / NEEDS APPROVAL; merge/unmerge excluded pending separate requirement | Operational Admin input + management/data owner for formal criteria; product owner for scope | Candidate model/keys / search-link-verification contract / scoped review UI / PI-04/05/06/16 |
| DP-02 Field/variant/consent matrix | Minimal purpose-based collection; required/optional/conditional and consent NEEDS APPROVAL | Admin for source practice; authorized privacy/management owner for data/consent | Nullability/sensitivity / payload-validation / variant/error/consent copy / PI-03/07/08/14/15 |
| DP-03 Patient action/object policy | Scoped explicit grants; default deny until approved; NEEDS APPROVAL | Clinical/privacy/data authority; technical reviewer for enforceability | Scope references / Gates/Policies / permitted fields/actions / PI-10/11/12 |
| DP-04 Retention/privacy/real-data boundary | Data-class policy and synthetic-only continuation; NEEDS APPROVAL | Authorized privacy/management/data owner | Lifecycle/backup/holds / export-correction-delete / notices/access / PI-13/15 |
| DP-05 Physical model/keys/FKs/indexes | Alternatives reviewed in section 7, no final schema selected; PROPOSED / NEEDS APPROVAL | Technical reviewer plus relevant data owner; user approval of reviewed implementation revision | All future clinical schema / identifiers/errors / typed contracts / PI-01/06/14/16/17 |
| DP-06 State/idempotency/audit contract | Explicit operations, separated audit and complete transition review; PROPOSED / NEEDS APPROVAL | Product + technical review; operational/privacy authority for sensitive rules | Transaction/audit model / command-replay/conflict handling / state feedback / PI-02/08/09/12/16 |
| DP-07 Canonical source reconciliation | Preserve originals; controlled authorized correction only; NEEDS APPROVAL where source repair requested | Product/register owner; clinical authority for R08.3 applicability | Update design/API/test references only after approved source delta; no automatic change |
| DP-08 Phase 4C review/sign-off and scope | Remain NO-GO until all in-scope gates close; BLOCKED | User explicitly approves exact implementation scope after responsible authority decisions/review | No migration/API/frontend/testing implementation starts before this gate |

No decision above is marked APPROVED. Technical recommendations cannot substitute for clinical/privacy authority. Per recovered D-014, any eventual external questions go as one consolidated packet through Admin JMC, with actual internal consulted/approving role recorded; this execution sends nothing. Blank approval log below is intentional.

| Decision(s) / exact artifact revision | Actual decision and selected option | Authorized person/role and consulted authority | Date / evidence locator | Approved scope/exceptions |
|---|---|---|---|---|
| NOT RECORDED | No approval received | Not assigned by this document | None | None |

## 10. Phase 4C Go/No-Go checklist

| Gate | Current result | Closure needed |
|---|---|---|
| Relevant source recovered | PASS for reading 8 Identity/Intake FR; all acceptance still NOT VERIFIED | Preserve snapshot/revision and reconcile applicable deltas; reading is not readiness approval |
| Matching/identity/RM policy | NO-GO | DP-01 and relevant DP-05 criteria, exceptions and identifier/unique scope approved |
| Field/variant/consent policy | NO-GO | DP-02 approved per-channel/variant matrix and lawful-consent decision by responsible owner |
| Patient access matrix | NO-GO | DP-03 action/object/field scope approved; no broad clinical role inferred |
| ERD/dictionary/API/state/audit/test design | NO-GO for final sign-off; review analysis ready | DP-05/06 chosen and recorded for exact revision; FK/NULL/index/race/error cases testable |
| Privacy boundary | Synthetic-only constraint active; final policy open | DP-04 decisions for selected scope; no real-data/production permission inferred |
| Blocking source conflicts | NO-GO where applicable | DP-07 disposition approved for selected implementation scope; future-domain conflicts not silently fixed |
| Planned tests / fresh foundation regression | Test designs available; execution results separate below | In-scope test expectations finalized only after decisions; foundation passing does not prove patient behavior |
| Explicit Phase 4C authorization | NO-GO | New user instruction approving reviewed implementation scope; this turn is REVIEW ONLY |
| Phase 5 | NOT AUTHORIZED | Separate user approval |

**Overall recommendation: NO-GO for Phase 4C; REVIEW READY for the decision meeting.** Five inherited gate groups open, zero newly resolved. This is a concrete review packet, not a request to approve vague future work.

## 11. Verification evidence and final handoff

Fresh evidence: [regression summary](../testing/evidence/phase-4b-review-verification.md), [document/source review checks](../testing/evidence/phase-4b-review-documentation-checks.txt), [isolation/secret check](../testing/evidence/phase-4b-review-isolation.txt), [scope/source manifest](../testing/evidence/phase-4b-review-scope.json). Existing backend/frontend/auth tests are rerun without source changes. Existing framework/auth migrations may be exercised only by their previously reviewed disposable rehearsal; no new migration file or clinical table is made. Phase 4's 18 patient cases remain **planned/not executed**, as patient implementation is absent. Screenshot/visual regression is **NOT EXECUTED/BLOCKED**, not counted as foundation PASS.

Fresh regression result: **39 automated tests PASS** (14 backend regression, 1 PostgreSQL/Redis integration, 10 frontend, 11 disposable auth and 3 disposable database integrity), plus actual HTTP/Redis cookie/CSRF/replay assertions and all **13 runner checks PASS**. No source change or test weakening was needed. An initial document-link check found the scope output had not yet been created; output ordering was corrected and document checks rerun separately. This packaging issue did not fail any foundation test and is not an approved/closed clinical blocker.

Files delivered: this decision package; four frontend audit/mapping documents; review annotations in bounded design/ERD/dictionary/open decisions/test plans; new verification evidence and repeatable review verifier. Canonical source snapshots/register/RTM values remain unchanged. Git changes are documentation only, local commit with no remote/push. Commit hash is available in git log and reported in the final response; no self-referential hash is inserted.

Stop after this package. Supply design exports/access for the visual audit and obtain actual policy/review decisions for DP-01–08 before requesting Phase 4C. Do not interpret REVIEW READY, a passed regression, or a design screenshot as approval to implement frontend/clinical features or start Phase 5.
