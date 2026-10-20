# SITARA frontend foundation F2 — validation and permission review

2026-10-20. **Final status: PARTIAL — ready for review, not stakeholder-approved. Phase 4C remains NO-GO.** Supported real-backend authentication E2E and all selected regression/browser checks passed. Clinical workspace authorization cannot be accepted until its role/object/field/assignment policy exists. Fresh Figma verification is quota-blocked for three frames.

## Baseline

Initial HEAD `b41d63db42f5a4110372a8cbf5d3a684a2f6d537`, clean Git status. History and the F1 alignment report/evidence were inspected. Existing Vue/Pinia/API/router/login/session components retained. Docker Node 22 used; no dependency, framework, API/auth store/router, backend/infrastructure, clinical migration, RBAC string, clinical logic, or production change. Original F1 evidence remains unchanged.

Baseline rerun: TypeScript PASS; 11 frontend tests PASS; production build PASS; 14 backend regression tests/62 assertions PASS; fixture browser 29 check groups PASS. Backend baseline excludes auth/database/integration explicitly. Separate new-disposable auth regression passed 11 tests/61 assertions. No excluded test group is claimed as passed.

## Implemented visual corrections

Fresh Figma context/screenshot read succeeded for 14:987; 1:124, 4:9, 14:1975 returned MCP Starter-plan quota errors. Compared those three using original Figma exports/specifications retained in baseline, with freshness limitation recorded. No pixel-perfect or design approval claim. [Detailed QA and pending UI/UX checklist](../frontend/visual-qa-report.md).

Only verified presentation mismatches changed:

1. Clinical right panel now 334px at desktop, matching original Psikolog 14:2738 and fresh TKA 14:1882; existing responsive single-column behavior remains.
2. Restored original report/task icon containers: Psikolog white 32px, TKA tinted 34px; SVG assets and intrinsic dimensions unchanged.

Login/Admin runtime presentation was not rebuilt or redesigned. Synthetic clinical panels, disabled actions, contrast changes, preview banner and mobile engineering choices remain explicit review differences. Before/after evidence captured for all four screens in [baseline](../testing/evidence/frontend-f2/baseline/browser-results.json) and [after](../testing/evidence/frontend-f2/after/browser-results.json). After browser checks pass across six widths; exact login card geometry and 334px clinical panel assertions pass. Screenshot links are listed in the QA report, including loading/error/mobile evidence.

## Permission review deliverable

[Workspace permission matrix](../frontend/workspace-permission-matrix.md) covers workspace entry, every current navigation group, assigned patient visibility, RM/assessment/TKA/report access, create/update/delete/sign/amend and audit requirements. Every row has exactly one requested classification: VERIFIED EXISTING POLICY, PROPOSED — NEEDS APPROVAL, or BLOCKED — INSUFFICIENT REQUIREMENTS.

Verified rows describe existing technical controls; proposed/blocked clinical rows never become grants. Local recovered R01/R02/R06/R07/R09–R11/R13/R15 requirements, security operations and open decisions supply traceability. No live canonical update or new clinical-policy verification is claimed. Assignment/owner write constraints do not imply blanket patient/RM/read/delete permission. TKA visual label does not establish a backend Terapis role. No stakeholder approval evidence received.

## Real authentication E2E

[Scenario report and exact commands](../testing/evidence/frontend-f2-e2e.md); [sanitized real response sequence](../testing/evidence/frontend-f2/real-auth-results.json). Browser executes the actual Vue client against isolated real Laravel/PostgreSQL/Redis through an ephemeral loopback proxy; no mocked responses. Existing local frontend assets are reused. The test server uses a new disposable database, synthetic account and one-minute test lifetime; normal development configuration remains unchanged. Secret passed through stdin only; no credential/cookie/token/HAR/storage state saved.

Eight supported check groups PASS: anonymous route/401, invalid login/422, real missing-CSRF/419 with UI error, disabled/tampered role + successful login + audit 403, session reload/200, forged role/permission rejection, logout/old-cookie replay denial, and server idle expiry after 65s despite an extended browser cookie. Clinical unauthorized-workspace coverage BLOCKED: no approved role mappings/endpoints; technical audit 403 is not substituted for clinical coverage. Expiry redirect is checked after full reload, not continuous revocation of an already-rendered cached view. Test server stopped; synthetic disposable DB retained.

## Verification commands and outcomes

All commands ran from `/home/sec0/SITARA-BACKUP`:

| Command | Outcome |
|---|---|
| `SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright python3 docs/testing/frontend-f2-run.py baseline` | PASS; typecheck, 11 frontend tests, build, 14 backend tests/62 assertions, 29 fixture browser groups |
| `SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright python3 docs/testing/frontend-f2-run.py real-auth` | PASS supported scope; existing migrations only on new disposable DB; 11 auth tests/61 assertions; 8 real browser groups; clinical scenario BLOCKED |
| `SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright python3 docs/testing/frontend-f2-run.py after` | PASS; typecheck, 11 frontend tests, build, 29 fixture groups plus clinical geometry assertions |
| `docker compose build frontend` / `docker compose up -d --no-deps frontend` | Final local development runtime synchronized; no production deployment |
| `python3 docs/testing/frontend-f2-run.py final` | PASS; rebuilt runtime build, production preview exclusion, local links, original asset hashes, source/runtime equality and unchanged protected scope |

Nested commands and real exit codes are saved by the runner under docs/testing/evidence/frontend-f2. Browser fixtures use a separate evidence directory so F1 files are not overwritten. No previously passing selected test regressed. Full clinical UAT, cross-browser/assistive-technology acceptance, production topology and stakeholder approvals remain unverified.

[Final static checks](../testing/evidence/frontend-f2/final-checks.txt), [final runtime build](../testing/evidence/frontend-f2/final-runtime-build.txt), [production preview exclusion](../testing/evidence/frontend-f2/production-preview-exclusion.txt). Original assets/fonts, F1 evidence, backend, infrastructure, auth/router and dependencies remain unchanged.

## Remaining blockers / required decisions

- UI/UX: confirm current Figma revisions for the three quota-blocked nodes; review typography/colors/geometry/assets, accepted contrast deviations, simplified panels and responsive/interactive states using the unchecked approval checklist.
- Product/operational/clinical/security/privacy authorities: resolve F2-D01–D05 in the permission matrix, particularly workspace naming/account mapping, assignment/revocation, cross-profession read/field scope, sign/amend/delete authority, report exports and audit/retention.
- O-PSY-04/O-CLN-03 and relevant O-ADM/O-MGT approvals remain open; R15.1/O-MGT-03 signer authority must be confirmed. No actor is made an approver solely because named in a Figma screen or consultation list.
- Real clinical workspace negative tests stay BLOCKED until approved mappings and actual endpoints exist. No fabricated clinical contract or permission activates them.

## Files and Git reference

Runtime changes: frontend/src/style.css and views/WorkspacePreview.vue only. Test changes: configurable evidence/geometry checks in docs/testing/frontend-browser-smoke.cjs; new frontend-f2-run.py and frontend-f2-real-auth.cjs. Deliverables: visual-qa-report.md, workspace-permission-matrix.md, frontend-f2-e2e.md and this report; isolated before/after/E2E evidence under frontend-f2.

Baseline commit hash above is fixed. The focused F2 commit containing this report is resolvable with `git log -1 --format=%H -- docs/reports/frontend-foundation-f2-validation.md`; actual hash is supplied in the final review handoff after commit (the report cannot embed its own hash). Local Git only; no remote added, push, history rewrite or corporate access.

Stop here and wait for stakeholder/user review. No automatic Phase 4C or other phase work.
