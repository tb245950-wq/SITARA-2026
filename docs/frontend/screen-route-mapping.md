# Figma screen → Vue route → component → API → FR

2026-10-20. **PARTIAL mapping: existing runtime confirmed, Figma mapping BLOCKED.** [Source-access evidence](figma-screen-inventory.md), [design-system audit](design-system.md). No Figma node is falsely bound to an assumed screen. FR IDs come from the recovered atomic register, not the inconsistent PRD group numbering.

## Existing routes and operations

| Figma screen / node | Actual Vue route | Existing component / behavior | Actual API endpoint(s) | Relevant FR / scope | Mapping status |
|---|---|---|---|---|---|
| UNKNOWN, no login frame read | /login (name login) | views/Login.vue; useAuth.login; safeRedirect | GET /sanctum/csrf-cookie then POST /api/auth/login; GET /api/auth/user for restoration | R01.1; R01.2 route guard foundation; R15.3 synthetic evidence | Runtime VERIFIED by source/regression; visual mapping NOT VERIFIED |
| UNKNOWN, no authenticated frame read | / (name home, requiresAuth) | views/Home.vue; technical session summary, not clinical dashboard | GET /api/auth/user; logout GET /sanctum/csrf-cookie then POST /api/auth/logout | R01.1/R01.2 foundation | Runtime exists; no dashboard FR completion or Figma match claimed |
| UNKNOWN | Catch-all route redirects to / | Router config; no separate 404 screen | None dedicated | Routing foundation, not a new FR | No Figma 404 frame assumed |
| UNKNOWN | No frontend audit route exists | Backend endpoint only; technical Gate security.audit.read | GET /api/security/audit | R01.2/R01.3 partial technical coverage | Do not invent an audit screen or general patient-audit permission |
| UNKNOWN | No health screen route exists | health helper/test remains; API available independently | GET /api/health | Foundation health, not an atomic clinical FR | Not a presumed dashboard widget or Figma screen |

Source: `frontend/src/router.ts`, `auth.ts`, `views/Login.vue`, `views/Home.vue`, `health.ts`, `backend/routes/web.php`, `backend/routes/api.php`, Sanctum CSRF route. No endpoint naming or authentication mutation is proposed. Canonical acceptance for all 37 FR remains NOT VERIFIED; an existing technical endpoint does not satisfy the full business FR.

## Requirement-driven future candidates — no discovered Figma screens or implementation

| Figma screen/node | Route/component/API | Source capability to map if design is recovered | Gate |
|---|---|---|---|
| UNKNOWN | TBD; no patient endpoint/route implemented | Identity/Guardian/RM R02.1/2/3; initial record R02.4 | Phase 4B matching/field/access/ERD review and explicit Phase 4C approval |
| UNKNOWN | TBD; no intake endpoint/route implemented | Intake R04.1/2/3 | Approved field/channel/consent/access and backend contract; Figma alone insufficient |
| UNKNOWN | TBD; no private-document UI/API implemented | R03.1 private external document workflow | Rights/privacy/read policy and implementation gate |

These rows are a coverage backlog, not an inventory of existing design pages. No clinical Vue routes, placeholder menus, fake records, API mocks or roles are added. Scheduling/TKA/Psychology/reminder/report screens cannot be inferred from the file title and remain future scope.

## Mapping completion rule

After source access: one row per actual screen/state with page/node/name, exact revision/export/hash and dimensions; bind to actual/proposed route and component with separately labeled backend status, atomic FR and validation dependencies. Map prototype transitions explicitly; mark decorative or unsupported controls as requiring product review instead of building guessed business behavior. A screen can be visually ready but implementation-blocked. A backend can exist while visual mapping remains unknown.
