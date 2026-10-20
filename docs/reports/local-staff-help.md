# SITARA local staff help and demo login

2026-10-20. Baseline 5abd1d8, initially clean. **Implemented for local demo; real SMTP delivery remains unconfigured.** User explicitly requested removal of role buttons, three dummy credentials, recovery/reset and contacting online admin. This supersedes the previous disabled-recovery/role presentation for that local scope. No corporate access, push, production deployment, clinical migration/business logic/permission, or Phase 4C work.

Implemented:

- Removed Admin/Terapis/Psikolog buttons. Login accepts email/password and server-supplied demo metadata determines the development preview. Sidebar adds staff support/logout.
- Three synthetic local accounts with random passwords, private ignored handoff, no permission grants and no overwrite behavior. Current development instance enabled after disposable regression/E2E passed.
- `/forgot-password` and `/reset-password`, existing Laravel broker/Redis, one-time random tokens, 15-minute expiry, CSRF/rate limits, generic unknown-account response, encrypted private simulated email and password-hash session invalidation. URL fragment keeps reset secret out of HTTP URLs/logs; no browser credential storage.
- `/support` with real recent-session presence, exact offline alert, guest-session conversation isolation, admin-only inbox/replies, encrypted ephemeral messages and plain-text rendering. Assumption stated during work: internal chat and local simulated email; no SMTP/WhatsApp connection supplied.

Full technical contract, endpoints, limits and local mail-reading command: [staff-help security/operations](../security/local-staff-help.md). Demo labels are not canonical clinical roles; the dashboard remains synthetic. Default feature flag false, plus environment/database guards. .local is excluded from Git and Docker; passwords/tokens are not included in this report/evidence.

## Actual verification

| Check | Result / evidence |
|---|---|
| Typecheck | PASS, Docker Node 22; [output](../testing/evidence/local-staff-help/typecheck.txt) |
| Frontend unit tests | PASS, 13 tests; [output](../testing/evidence/local-staff-help/unit.txt) |
| Production build | PASS; [output](../testing/evidence/local-staff-help/build.txt) |
| Existing + new auth tests | PASS, 19 tests / 117 assertions (11 existing + 8 new); [output](../testing/evidence/local-staff-help/auth-tests.txt) |
| Backend regression | PASS, 14 tests / 62 assertions; auth/database/integration excluded in this selection; [output](../testing/evidence/local-staff-help/backend-regression.txt) |
| Real isolated browser E2E | PASS, 7 grouped checks; [results](../testing/evidence/local-staff-help/browser-results.json), [output](../testing/evidence/local-staff-help/browser.txt) |
| Existing layout/browser regression | PASS, 29 groups, four screens × six widths; [results](../testing/evidence/local-staff-help/layout-regression/browser-results.json) |
| Provisioned development credentials | PASS, actual Nginx instance: three logins, correct previews, session reload and logout; [output](../testing/evidence/local-staff-help/development-smoke.txt) |
| PHP style / Composer | PASS: `docker compose exec -T backend vendor/bin/pint --test` (49 files), `docker compose exec -T backend composer validate --strict` |
| Final scope / secret checks | PASS; [checks](../testing/evidence/local-staff-help/final-checks.txt) |

Real E2E used actual isolated Vue/Laravel/PostgreSQL/Redis, no response mocks: three logins/preview destinations, technical permission denial, admin heartbeat, chat/reply, escaped script-like text, guest isolation, private simulated reset delivery, token replay denial, old password/session rejection, new password login, unaffected other account and admin logout/offline. New help pages checked at 320/375/768/1440px without page overflow. Synthetic DB/server retained/stopped according to existing test policy; main development only received the three explicitly requested accounts.

Exact commands:

```sh
docker compose build backend frontend
python3 docs/testing/local-staff-help.py backend
SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright python3 docs/testing/local-staff-help.py browser
python3 docs/testing/local-staff-help.py frontend
SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright SITARA_BROWSER_EVIDENCE=/home/sec0/SITARA-BACKUP/docs/testing/evidence/local-staff-help/layout-regression node docs/testing/frontend-browser-smoke.cjs
python3 infrastructure/docker/local-staff-demo.py create-accounts
SITARA_PLAYWRIGHT=/tmp/sitara-visual/node_modules/playwright node docs/testing/local-staff-main-smoke.cjs
```

Existing PHP formatter was run on changed PHP only. Initial test failures caught the default-guard mismatch and test cookie/CSRF/cache behavior; corrected to an explicit web session check, browser-like test cookies and isolated cache stores/prefixes. Only final successful regression is claimed. Laravel's intentional audit-storage failure test still emits its expected error log and passes.

Screenshots: [login without selector](../testing/evidence/local-staff-help/login.png), [forgot confirmation](../testing/evidence/local-staff-help/forgot-sent.png), [reset form](../testing/evidence/local-staff-help/reset-form.png), [offline support](../testing/evidence/local-staff-help/support-offline.png), [live chat](../testing/evidence/local-staff-help/support-chat.png). Original JMC assets/fonts retained. Login geometry intentionally changes following the user's role-removal request; no new Figma approval claimed.

Remaining boundaries: simulated email is read by a local developer into private HTML, not delivered to a real staff mailbox. Configure/review SMTP delivery and real staff onboarding before broadening scope. Presence can lag up to 45 seconds after abrupt close; support is a local polling chat with one-hour inactive retention. Clinical workspace/read/sign/delete matrix still awaiting approval. Phase 4C remains NO-GO.

Focused local commit containing this report is resolved with `git log -1 --format=%H -- docs/reports/local-staff-help.md`; actual hash is provided in the final handoff after verification. No remote/push/history rewrite. Stop after this request.
