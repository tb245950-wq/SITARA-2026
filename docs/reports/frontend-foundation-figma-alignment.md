# SITARA frontend foundation — Figma alignment

2026-10-20. **Recommendation: PARTIAL.** Login and shared workspace foundation implemented; clinical workspace integration and final visual acceptance remain blocked. Phase 4C remains **NO-GO**. Work is local only; no corporate GitLab/VPS, production infrastructure, remote/push, clinical migration or medical-record rule was accessed/changed.

## Baseline and audit

Initial Git clean; HEAD `d8c107af242aa4a69a7e0a488671de99fa9f0032`. Inspected frontend directory, dependency/lock files, entrypoint, Vue Router, Pinia auth/API client, login/home/health views/helpers/tests, public assets, architecture baseline, Phase 3/4 reports, Phase 4B approval constraints, security documentation and backend test instructions. Plain CSS and existing Vue/TypeScript/Vite/Pinia/Router/Vitest retained. No UI library/Tailwind/framework/dependency/lockfile change.

Host Node 20.19.2 and incomplete host node_modules failed typecheck (missing Pinia/Router). Supported Docker Node 22 baseline passed typecheck, 10 frontend tests and production build. Backend baseline: 14 tests/62 assertions passed, 4 conditional integration/disposable-database tests skipped. These skips are not passes. Sandbox workspace execution initially failed; approved escalated local commands were used.

Reusable behavior retained unchanged: auth.ts request helper/store, same-origin cookies, CSRF bootstrap/header, email/password contract, session restoration, auth guard, safe redirect, logout/retry and generic throttling/error handling. Backend code/config/contracts remain unchanged.

## Design evidence and implementation

Figma reader/MCP available in this session. Actual design context and screenshot read for **1:124, 4:9, 14:1975, 14:987**. Login layer hierarchy additionally read. Screenshot dimensions and scope limits are in the [screen inventory](../frontend/figma-screen-inventory.md). Repeated structures inspected include sidebar links, headers/actions, statistics, table rows, report/schedule cards. Published component variants, complete library, prototype states and mobile frames remain unverified.

Implemented components: AuthLayout, FormField, AppButton, StateMessage, AppLayout, AppSidebar, AppHeader, DashboardCard, DashboardStatistics. Login.vue uses the existing login behavior with JMC watermark, original field/toggle assets, local Instrument Sans, accessible labels/toggle/errors/loading, disabled recovery/role visuals and informational support copy. App.vue removes the old global card wrapper; Home.vue retains the technical session/logout view with a development preview link.

WorkspacePreview.vue composes Admin/Psikolog/TKA shells from separate workspaces.ts visual configuration. Sidebar/statistic/panel geometry and palette follow inspected references. Admin includes synthetic charts/tables; Psikolog includes synthetic assessment/report/schedule panels; TKA includes synthetic schedule/priorities/client cards. Names are explicitly Contoh A–D, synthetic profile labels and placeholder instruments without scoring. No real clinical API or patient data is used.

The TKA reference visibly says **WORKSPACE TERAPIS**; this is recorded as a design-label discrepancy, never converted into a canonical role. Preview menus/actions/search/notifications are disabled. Recovery has no backend reset flow. Login role visual is disabled and never sent to the API. Support text does not invent a contact URL.

## Routes and authorization

Existing /login, protected / and catch-all preserved. /preview/admin, /preview/psychologist and /preview/tka exist only when import.meta.env.DEV and use the existing requiresAuth guard. Production bundle excludes the preview route/lazy view; ordinary development authentication permits viewing synthetic references only. There is **no production role workspace dispatch**. Current user contract returns id/email without approved clinical permissions; no role is inferred from email, route, label or browser storage. [Detailed mapping](../frontend/screen-route-mapping.md).

## Assets and visual evidence

49 original Figma source files downloaded under frontend/public/assets/jmc: login 4, admin 12, psychologist 16, TKA 17. Source SVG bytes retained; local font files 400/500/600/700 and OFL license under public/assets/fonts. [Inventory/checksums](../testing/evidence/frontend-figma/assets.json). No temporary Figma URLs appear in application source and no frame screenshot is used as application UI.

Saved reference screenshots: [login](../testing/evidence/frontend-figma/login.png), [admin](../testing/evidence/frontend-figma/admin.png), [psychologist](../testing/evidence/frontend-figma/psychologist.png), [TKA](../testing/evidence/frontend-figma/tka.png). These are scaled reference exports with original dimensions documented in inventory.

Chromium browser checks actually executed using a synthetic intercepted API fixture; [results and rendered asset geometry](../testing/evidence/frontend-figma/browser-results.json). Screenshots captured for every screen at 375px and desktop: [login desktop](../testing/evidence/frontend-figma/login-1440.png), [Admin desktop](../testing/evidence/frontend-figma/admin-1588.png), [Psikolog desktop](../testing/evidence/frontend-figma/psychologist-1588.png), [TKA desktop](../testing/evidence/frontend-figma/tka-1588.png), [login mobile](../testing/evidence/frontend-figma/login-375.png), [Admin mobile](../testing/evidence/frontend-figma/admin-375.png), [Psikolog mobile](../testing/evidence/frontend-figma/psychologist-375.png), [TKA mobile](../testing/evidence/frontend-figma/tka-375.png). [Loading](../testing/evidence/frontend-figma/login-loading.png) and [error](../testing/evidence/frontend-figma/login-error.png) states captured too.

Visual inspection compared all four desktop screens with saved Figma renders. Login retains original watermark crop, card placement, field heights and role layout. An added exact geometry assertion initially detected a ~1px card-height difference; explicit heading/link/support line heights and role-container padding corrected it. Final browser assertion confirms card **(486,219), 468×513 at 1440×900**, matching node 1:150. Workspace sidebar/header/statistic/panel structure and original branding are present; preview banner shifts content, and synthetic tables/report/schedule structures differ from detailed source content. Pixel-perfect acceptance is not claimed. Intentional deviations: synthetic text/disabled actions, preview notice, simplified clinical panels, accessible contrast, growing error/card layout and engineering-selected responsive rules. [Design-system details](../frontend/design-system.md).

## Verification

| Check | Actual outcome |
|---|---|
| TypeScript | PASS, Docker Node 22 |
| Frontend unit tests | PASS, 11 tests (8 auth/guard + 3 health) |
| Production build | PASS, vue-tsc + Vite |
| Production preview exclusion | PASS, Node assertions inspect built JS; initial rg-based shell attempt invalid because rg absent, replaced with actual Node check |
| Backend baseline regression | PASS, 14 tests/62 assertions; 4 conditional tests skipped |
| Backend auth/authorization | PASS, 11 tests/61 assertions in new disposable sitara_p3_477471121a16 |
| Real HTTP auth smoke | PASS, existing rehearsal: CSRF 419, login/user/logout, Redis session rotation/replay invalidation, anonymous 401, default-deny 403, throttling/audit |
| Browser UI/reflow | PASS, Chromium: four screens × six widths (320/375/768/1024/1440/1588), no document overflow or missing image, local font loaded, no JS errors |
| Browser login/guard/logout | PASS with synthetic API fixture: role/recovery disabled, keyboard email focus, password visibility/clearing, loading, throttle error, email/password-only payload, empty localStorage, protected routes and logout |
| Login reference card geometry | PASS, exact bounding rectangle at source viewport; not a full-image pixel-diff or design sign-off |

[Verification summary](../testing/evidence/frontend-figma/verification.json), [frontend output](../testing/evidence/frontend-figma/frontend-tests-build.txt). Backend auth ran before UI-only changes and backend source remains unchanged. Disposable auth rehearsal performed its existing migration/rollback checks only against the new disposable database; development DB was not migrated or populated. Intentional audit-storage failure is logged by the existing fail-closed auth test and the test passes.

[Final static checks](../testing/evidence/frontend-figma/final-static-checks.txt) verify local documentation links, all downloaded asset/font checksums, production preview exclusion, frontend source equality with the running container, unchanged backend/infrastructure/dependencies and whitespace. The frontend development image was also rebuilt with final source; no external deployment occurred.

Browser runner: docs/testing/frontend-browser-smoke.cjs, using a temporary Playwright install under /tmp and downloaded Chromium; no repository dependency added. The initial browser attempt failed because the test's glob did not match slash-containing redirect query values; replaced with URL pathname/searchParams predicates. That failed attempt is not reported as a pass. Final 29 browser assertions/check groups passed. Browser fixture and real backend HTTP smoke are separate checks; combined live browser-to-Laravel E2E was **not executed**. Full assistive-technology/UAT and cross-browser validation remain unverified.

## Remaining blockers and follow-up

- Approve canonical workspace role/object/action/field permissions and server-authorized metadata contract before connecting role dashboards. O-PSY-04/O-CLN-03 and Phase 4C approval groups remain open.
- Review synthetic preview geometry, accessibility contrast changes and responsive choices; obtain any actual mobile/component/state variants. Simplified panels are foundation previews, not accepted clinical workflows or full pixel reproduction.
- No live browser-to-Laravel end-to-end authentication acceptance is implied by a synthetic browser fixture or the separate real HTTP smoke.
- Host toolchain needs declared Node 22/dependencies to run outside Docker. Docker remains the verified execution environment.

## Files and commit

Runtime: frontend/src/App.vue, style.css, router.ts, views/Login.vue, views/Home.vue, views/WorkspacePreview.vue, workspaces.ts and components/*.vue. Tests: frontend/tests/auth.test.ts and docs/testing/frontend-browser-smoke.cjs. Assets: frontend/public/assets/jmc/* and assets/fonts/*. Documentation: four docs/frontend/*.md, this report and evidence/frontend-figma/*.

Focused local implementation commit: identify the commit containing this report with `git log -1 --format=%H -- docs/reports/frontend-foundation-figma-alignment.md` (a commit cannot embed its own hash). Final response supplies the actual hash after successful verification and commit. No remote added, push or history rewrite.

Stop at frontend foundation. Recommended next action is design review plus authoritative permission mapping; do not proceed automatically to Phase 4C or another phase.
