# Frontend F2 — real-backend authentication E2E

2026-10-20, baseline `b41d63d`. **PASS for supported local authentication scenarios; clinical unauthorized-workspace scenario BLOCKED.** This run uses a real browser, actual Vue client, real Laravel/PHP, PostgreSQL and Redis. Unlike the foundation visual fixture, no responses are mocked.

## Environment and isolation

`docs/testing/frontend-f2-run.py real-auth` creates a fresh `sitara_p3_73eb2c741596` disposable database, applies only existing framework/auth migrations, runs existing auth regression tests, and provisions one synthetic `http-dummy@example.invalid` account with a random secret through the existing CLI fixture. Secret passed only through process stdin; no password, cookie, CSRF token or storage-state artifact is saved. No clinical roles or data are provisioned. Development database is neither migrated nor populated.

An isolated PHP HTTP container uses `SESSION_COOKIE=sitara_f2_session`, test-specific Redis/cache prefixes and **SESSION_LIFETIME=1**. This is an isolated test override; normal development's 120-minute setting is unchanged. Container binds a random loopback port. An ephemeral loopback Node proxy sends `/api/*` and `/sanctum/csrf-cookie` to that server; Vue/assets go to existing local frontend via 127.0.0.1:18080. This exercises the real client/store/guard/session contract through a test proxy; it is not an assertion about production or the normal Nginx FastCGI path. The one CSRF-negative request has its outgoing header removed by the test proxy; its 419 response comes from Laravel, not a mock.

The isolated HTTP server was stopped in finally. Disposable DB/stopped container retained under existing repository policy; no destructive cleanup, production access or real patient data. [Disposable metadata](frontend-f2/disposable.json).

## Scenarios and exact outcomes

| Scenario | Result | Evidence / practical limit |
|---|---|---|
| Successful login | PASS | UI submit → CSRF bootstrap → POST login 200; identity session established |
| Invalid credentials | PASS | Real 422; generic visible alert; password cleared; [screenshot](frontend-f2/real-login-invalid.png) |
| Logout | PASS | Real POST logout 204; current-user 401; replay of old authenticated cookie 401 |
| Session persistence | PASS | Full browser reload restores via real current-user 200; [screenshot](frontend-f2/real-session-restored.png) |
| Expired session | PASS | 65 seconds idle on isolated one-minute lifetime; browser cookie deliberately extended, yet server returns 401; reload redirects to login; [screenshot](frontend-f2/real-session-expired.png) |
| Unauthenticated route | PASS | Anonymous /preview/admin redirects to login with return path; real current-user 401; expired protected root also fails closed on reload |
| Unauthorized technical API | PASS | Authenticated synthetic account receives audit 403; this is existing security.audit.read default-deny only |
| Unauthorized clinical workspace | BLOCKED | No clinical role mapping, workspace endpoint or approved per-workspace policy. Authenticated development previews deliberately share synthetic reference access. Do not reinterpret audit 403 as clinical workspace coverage |
| UI role escalation | PASS within existing contract | Three role buttons disabled; DOM-enabling/clicking Admin grants no session; actual UI login sends email/password only; still audit 403 |
| Forged role/permission payload | PASS | Real POST login with extra Admin/permission fields returns only id/email; audit remains 403; no grant is persisted |
| CSRF/authentication error handling | PASS | One real login request stripped of CSRF header → 419; generic UI error, cleared password and current-user 401; actual 422 and expired 401 tested too |
| Clinical object/field isolation | BLOCKED | No approved clinical model/API/assignment policy; no invented endpoints or permissions tested |

Expiry proves server-side rejection after idle and route behavior on reload; it does not establish continuous live revocation of already-rendered cached UI. No sensitive clinical data is rendered in these previews. Cross-browser, production/TLS and clinical UAT remain unverified.

## Commands and saved outputs

From repository root (Playwright already installed temporarily; no new project dependency):

```sh
SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright python3 docs/testing/frontend-f2-run.py baseline
SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright python3 docs/testing/frontend-f2-run.py real-auth
SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright python3 docs/testing/frontend-f2-run.py after
```

Runner logs include exact nested commands and exit codes. [Baseline typecheck](frontend-f2/baseline-typecheck.txt), [baseline 11 unit tests](frontend-f2/baseline-unit.txt), [baseline build](frontend-f2/baseline-build.txt), [baseline backend 14 tests/62 assertions](frontend-f2/baseline-backend.txt), [baseline fixture browser](frontend-f2/baseline-browser.txt). Backend baseline explicitly excludes auth/database/integration groups; it does not claim those groups passed or were skipped in that run.

[Existing framework migration](frontend-f2/migrate-framework.txt), [existing auth migration](frontend-f2/migrate-auth.txt), [11 backend auth tests/61 assertions](frontend-f2/backend-auth.txt), [fixture creation](frontend-f2/synthetic-fixture.txt), [real browser E2E output](frontend-f2/real-browser-auth.txt), [sanitized response status sequence](frontend-f2/real-auth-results.json). Auth regression includes default deny/explicit technical permission, CSRF, throttling, audit and logout. Its intentional audit-storage failure log is part of a passing fail-closed test, not a runtime migration failure.

[After typecheck](frontend-f2/after-typecheck.txt), [11 frontend unit tests](frontend-f2/after-unit.txt), [production build](frontend-f2/after-build.txt), [after fixture browser](frontend-f2/after-browser.txt). The fixture checks four screens × six viewport widths, keyboard/form/loading/error behavior, exact login card geometry and corrected clinical right-column width. Fixture tests remain clearly separate from this real authentication E2E.

No stakeholder role/permission approval or canonical FR acceptance is implied by these results. Phase 4C remains NO-GO.
