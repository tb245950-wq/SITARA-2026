# Workspace permission review — F2

2026-10-20. **DRAFT FOR STAKEHOLDER REVIEW — NOT APPROVED. No clinical grants activated.** Baseline `b41d63d`. Workspace names below are visual labels, not backend roles. TKA is a service label; its Figma frame says Terapis. That does not establish a role equivalence.

Classification is per row:

- **VERIFIED EXISTING POLICY** means a baseline technical control inspected in code and tests. It does not certify full canonical FR acceptance.
- **PROPOSED — NEEDS APPROVAL** means a review candidate only, never an effective grant or new permission string.
- **BLOCKED — INSUFFICIENT REQUIREMENTS** means the actor/object/field/scope/state/authority decision is incomplete; no allow decision can be implemented.

Evidence: [security operations](../security/authentication.md), [R01.1–R01.3](../requirements/verification-register.md#r011--security), [R07.1–R07.3](../requirements/verification-register.md#r071--tka), [R09.1–R11.1](../requirements/verification-register.md#r091--psychology), [R13.3](../requirements/verification-register.md#r133--migrationreporting), [open decisions](../requirements/open-decisions.md), [Phase 4B review](../reviews/phase-4b-decision-package.md). These are recovered local snapshots, not a new live Notion verification or stakeholder signature. All 37 local FR acceptance statuses remain NOT VERIFIED. Canonical Supported/Active does not mean implemented or sufficient to authorize a screen.

## Existing technical controls

| ID | Subject / action / scope | Effective baseline behavior | Classification | Evidence |
|---|---|---|---|---|
| E01 | Anonymous → protected root and previews | Session restoration required; redirect to login on 401; fail closed on restoration outage | VERIFIED EXISTING POLICY | auth.ts, router.ts; frontend auth tests; real browser E2E |
| E02 | Authenticated developer → synthetic preview | All three visual references accessible in development; no clinical API/data; absent from production route table | VERIFIED EXISTING POLICY | router.ts DEV condition, workspaces.ts; production bundle check |
| E03 | Any user → account identity | Server returns id/email only; no clinical-role metadata; client cannot assign permission | VERIFIED EXISTING POLICY | SessionController, real forged-role request + 403 |
| E04 | Any user → clinical navigation/actions | Preview labels shown as reference; menus/actions disabled except dashboard anchor/reference links | VERIFIED EXISTING POLICY | AppSidebar/AppHeader/WorkspacePreview; browser checks |
| E05 | Authenticated user → technical audit listing | Existing security.audit.read required; permission defaults empty; unknown ability denied | VERIFIED EXISTING POLICY | existing Gate/model; backend authorization regression; real 403 |
| E06 | Login/session/logout | Sanctum session + CSRF; no bearer issuance, no secrets in localStorage; logout invalidates server session | VERIFIED EXISTING POLICY | auth.ts; backend tests and real browser session/replay/expiry |
| E07 | Auth/access technical audit | login_success/login_failed/logout/access_denied; actor nullable, time/event; no payload/password/token/cookie/IP | VERIFIED EXISTING POLICY | security operations; AuthenticationTest; Audit implementation |

## Workspace, navigation and clinical access decisions

Every row is inactive clinical scope. “Candidate” is a question to approve, not an authorization assertion.

| ID | Capability / visual workspace | Candidate or missing scope | Classification | Source / decision needed |
|---|---|---|---|---|
| W01 | Workspace access — Admin | Define eligible internal accounts, multiple-workspace rules and server-provided access metadata | BLOCKED — INSUFFICIENT REQUIREMENTS | R01.2; O-PSY-04; no clinical role contract |
| W02 | Workspace access — Psikolog | Define eligible accounts, service scope and cross-workspace behavior | BLOCKED — INSUFFICIENT REQUIREMENTS | R01.2/R09.1; O-PSY-04 |
| W03 | Workspace access — TKA/Terapis | Resolve service vs profession label and which assigned practitioner types may enter | BLOCKED — INSUFFICIENT REQUIREMENTS | R06/R07; O-CLN-03; Figma label is not role policy |
| N01 | Navigation — Admin | Candidate menu: Dashboard, Pendaftaran, Pasien & RM, Layanan, Janji & Antrean, Kehadiran, Pembayaran, Paket TKA; extra Figma Reminder/Dokumen/Rekap/Settings require individual decisions | PROPOSED — NEEDS APPROVAL | Visual inventory only; approve visibility separately from each endpoint/object permission |
| N02 | Navigation — Psikolog | Candidate menu: Dashboard, Jadwal Saya, Pasien Ditugaskan, Sesi TKA, Assessment, Laporan Harian, Evaluasi, Dokumen Saya, Settings; confirm whether TKA entries belong here | PROPOSED — NEEDS APPROVAL | R09.1 excludes universal TKA lifecycle; R01.2 |
| N03 | Navigation — TKA/Terapis | Candidate menu uses same current visual labels as Psikolog; do not assume identical data grants | PROPOSED — NEEDS APPROVAL | R06–R08; R01.2; O-CLN-03 |
| P01 | Assigned patient visibility — Admin | Determine operational lookup/list fields, service boundaries and whether assignment is required | BLOCKED — INSUFFICIENT REQUIREMENTS | R02.1–R02.4; O-ADM-07/O-PSY-04 |
| P02 | Assigned patient visibility — Psikolog | Candidate: only explicitly assigned patients in approved service; define reassignment, coverage and revoked assignment | PROPOSED — NEEDS APPROVAL | R07.3/R09.1 owner scope is not a complete patient-read matrix |
| P03 | Assigned patient visibility — TKA | Candidate: only explicitly assigned patients/service; define referral and multi-service isolation | PROPOSED — NEEDS APPROVAL | R06.1/R07.3; assignment predicate still unapproved |
| M01 | Medical record read/download — Admin | Operational metadata does not imply access to clinical content/attachments/history | BLOCKED — INSUFFICIENT REQUIREMENTS | R02/R01.2; O-ADM-07/O-PSY-04 |
| M02 | Medical record read/download — Psikolog | Specify own/other-profession notes, signed/draft versions, attachment and sensitive-field scope | BLOCKED — INSUFFICIENT REQUIREMENTS | R09.1/R11.1; O-PSY-04/O-PSY-03 |
| M03 | Medical record read/download — TKA | Specify own vs other enrollment/service/profession content; assignment alone grants nothing yet | BLOCKED — INSUFFICIENT REQUIREMENTS | R07.3; O-PSY-04/O-CLN-03 |
| A01 | Assessment read/create/update — Admin | R07.3 separates operational metadata from clinical content; exact metadata fields unapproved; no clinical sign grant | BLOCKED — INSUFFICIENT REQUIREMENTS | R07.3; O-ADM-07/O-CLN-03 |
| A02 | Assessment read/create/update — Psikolog | Candidate: owner-scoped drafts and explicit sign; resolve external instrument rights, service and consent | PROPOSED — NEEDS APPROVAL | R09.1–R11.1; O-PSY-01/03/04; no automatic score/interpretation |
| A03 | Assessment read/create/update — TKA | Candidate: assigned responsible practitioner, confirmed+present session; template/clinical authority unresolved | PROPOSED — NEEDS APPROVAL | R07.1/R07.3; O-CLN-03; no package side effect |
| T01 | TKA session read/manage — Admin | Scheduling/attendance metadata distinct from clinical document editing/signing; field/object matrix missing | BLOCKED — INSUFFICIENT REQUIREMENTS | R06.3/R07.3; O-ADM-03/O-CLN-03 |
| T02 | TKA session access — Psikolog | Do not grant based on Figma Sesi TKA label; confirm service/assignment applicability | BLOCKED — INSUFFICIENT REQUIREMENTS | R09.1 specifically rejects universal TKA lifecycle |
| T03 | TKA session access — Terapis | Candidate: assigned appointment/enrollment only, explicit confirmed+present document prerequisites | PROPOSED — NEEDS APPROVAL | R06.3/R07.1/R07.3; exact account-role-service mapping missing |
| R01 | Report access — Admin | Define operational report audience/fields/filter/export/PII separately from clinical report read | BLOCKED — INSUFFICIENT REQUIREMENTS | R13.3/O-ADM-05 and R07.3 |
| R02 | Report access — Psikolog | Candidate own drafts/signed documents; shared/cross-owner read/export and amendment visibility unresolved | PROPOSED — NEEDS APPROVAL | R09.1/R11.1; O-PSY-04 |
| R03 | Report access — TKA | Candidate own daily reports; owner-write/sign/amended revision requirement is not broad report-read approval | PROPOSED — NEEDS APPROVAL | R07.2/R07.3; O-CLN-03/O-PSY-04 |

## Create/update/delete, signing and audit

| ID | Action / actor scope | Boundary to review | Classification | Source / required evidence |
|---|---|---|---|---|
| C01 | Create/update operational identity/RM metadata — Admin | Reported PO rule: successful registration confirmation automatically issues/reuses RM; matching/re-register, consent and override authority incomplete; physical schema pending | BLOCKED — PHYSICAL CONTRACT / POLICY PENDING | R02.2/R02.4; O-ADM-01/07; no patient implementation |
| C02 | Create/update own clinical draft — assigned responsible professional | Candidate require approved role + assignment + ownership + service + document state; Admin must not edit clinical content | PROPOSED — NEEDS APPROVAL | R07.3; exact implementation predicate and exceptions await approval |
| C03 | Sign/amend — clinical owner | Candidate explicit account/role/time/version/audit, no cross-owner sign; signed content revised through amendment, not silent overwrite | PROPOSED — NEEDS APPROVAL | R07.2/R07.3; O-CLN-03 and psychology lifecycle authority |
| C04 | Cross-owner update/sign — all workspaces | Existing requirements prohibit cross-owner edit/sign; delegation, supervisor, absence or emergency override not specified; no exception invented | BLOCKED — INSUFFICIENT REQUIREMENTS | R07.3; O-CLN-03; require explicit exception policy before any override |
| C05 | Delete identity/RM/assessment/session/report — Admin | No approved destructive/delete/restore/retention matrix; do not infer delete from operational administration | BLOCKED — INSUFFICIENT REQUIREMENTS | O-MGT-02/O-ADM-07; retention/legal ownership |
| C06 | Delete clinical content — Psikolog | No approved draft vs signed deletion/redaction/withdrawal procedure or retention period | BLOCKED — INSUFFICIENT REQUIREMENTS | R09.1/R11.1; O-MGT-02/O-CLN-03 |
| C07 | Delete clinical content — TKA/Terapis | No approved draft/signed deletion, amendment/voiding or retention authority | BLOCKED — INSUFFICIENT REQUIREMENTS | R07.2/R07.3; O-MGT-02/O-CLN-03 |
| L01 | Clinical access/create/update/delete/sign/export/denial audit — all workspaces | Candidate actor/time/object/action/result/reason with minimum necessary identifiers; decide read/download coverage, retention and who may inspect logs | PROPOSED — NEEDS APPROVAL | R01.3 requires full sensitive-event traceability; Phase 3 audit is technical only |
| L02 | Retention/erasure/incident audit access — all workspaces | Draft technical 90-day retention is not an approved clinical retention policy; define approvers and minimization | BLOCKED — INSUFFICIENT REQUIREMENTS | O-MGT-02; security operations; R15.3 |

No permission identifiers are proposed or added. R06.3 describes Admin/assigned-practitioner attendance and R07.3 describes owner write/sign boundaries, but neither establishes all workspace/read/delete permissions. A patient-list allow must not imply RM read, attachment export, clinical write, sign, or deletion.

## Stakeholder decision sheet

Requested reviewers below are candidates to consult, not appointed signers. Actual authority must be confirmed under O-MGT-03/R15.1. Record decision, approver authority, date, exact source revision, affected rows, exceptions and negative-test expectations. No response or an unchecked box is approval.

| Decision | Required answer | Requested consultation | Approval evidence |
|---|---|---|---|
| F2-D01 | W01–W03: account → workspace/service mapping, multiple roles, TKA/Terapis terminology, server metadata | Product/operational owner + security | NOT RECEIVED |
| F2-D02 | N01–N03/P01–P03: per-menu visibility and assignment/revocation/cover rules | Admin + clinical representatives | NOT RECEIVED |
| F2-D03 | M01–M03/A01–A03: per-field/object/state cross-profession read, attachments and assessment rights | Clinical/privacy authority | NOT RECEIVED |
| F2-D04 | T01–T03/R01–R03/C01–C04: create/update/sign/amend authority and operational vs clinical boundary | Clinical/operational authority | NOT RECEIVED |
| F2-D05 | C05–C07/L01–L02: delete/redact/restore/retention, audit read/export and incident exceptions | Privacy/security/retention owner | NOT RECEIVED |

Review output must resolve O-PSY-04/O-CLN-03 and relevant service/privacy decisions, not merely approve a screenshot. Phase 4C remains NO-GO; no canonical records were edited or messages sent to stakeholders.
