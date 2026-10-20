# Local staff demo, recovery and support

2026-10-20. User explicitly requested removal of login role buttons, three usable dummy accounts, password recovery/reset links and online-admin support. This authorizes the local technical extension described here; it does not approve clinical RBAC or Phase 4C.

## Scope and feature gate

`SITARA_LOCAL_DEMO=true` is required in the ignored root .env. Default .env.example is false. Backend additionally requires APP_ENV=local, PostgreSQL on Compose host postgres, no DB URL override, and database sitara_dev or an explicitly named sitara_p3 disposable database. A true flag alone cannot enable this in production. No new migration/table or clinical permission added.

Three CLI-provisioned identities: admin.demo@example.invalid → admin preview; terapis.demo@example.invalid → TKA preview; psikolog.demo@example.invalid → Psikolog preview. Passwords are generated randomly, hashed by Laravel and handed off only in ignored `.local/demo-credentials.md` (0600, directory 0700). The CLI refuses to overwrite existing accounts or credentials. All permissions remain empty. Optional user response field demo_workspace is assigned server-side only for these identities with the local gate on; it is a visual routing hint, never a clinical authorization grant. Existing users retain the original id/email response.

The demo admin may service the local support inbox based on the server-side allowlist. This is a narrowly scoped technical demo function, not a canonical Admin role, security.audit.read grant or clinical access rule. Client fields cannot change it.

## Use locally

The current development instance has the flag enabled and three accounts provisioned. Open the private credentials file and type the email/password at `/login`. No role selector remains. In development, login lands in the respective synthetic preview. Production build still excludes preview routes.

To provision in a separate new local environment after enabling the flag and building the reviewed image:

```sh
python3 infrastructure/docker/local-staff-demo.py create-accounts
```

No credentials are printed or committed. To test chat, log in as admin in one browser/profile, then open `/support` as a visitor/staff in another browser or incognito session. The sidebar has “Dukungan staf” and “Keluar”. Distinct profiles are needed for simultaneous identities because ordinary tabs share a session cookie.

## Password recovery contract

| Endpoint | Access / behavior |
|---|---|
| POST /api/auth/forgot-password | CSRF + local feature gate; valid email; 202 generic registered/unknown response; IP limit 5/minute, token creation throttle 60s |
| POST /api/auth/reset-password | CSRF + local gate; email/token/new password + confirmation; 12–128 chars; IP limit 5/minute; invalid/used/expired 422 |

Uses installed Laravel password broker with hashed random 256-bit tokens in a database-scoped Redis cache store. Lifetime 15 minutes; reset/create serialized by per-address lock; successful reset consumes token, deletes simulated mail and audits the change. Password hash/session fingerprint changes cause old sessions to be rejected on subsequent backend requests; login is required after reset. Existing logout rotation, throttling and Sanctum/CSRF behavior retained. The web session guard is explicit to avoid treating Sanctum RequestGuard as a remember-me guard. Ordinary legacy sessions acquire a fingerprint on their next authenticated backend request; newly provisioned demo logins always seed one at login.

Link format: `/reset-password#token=<random>&email=<staff-email>`. The secret fragment is not sent in HTTP URLs/access logs; the page moves it to memory and clears the address fragment. Referrer policy is no-referrer. No token/password is stored in browser storage or audit payloads; no automatic login follows reset. Reloading the reset page after its fragment was cleared requires reopening the original link.

**Delivery is a local email simulation, not SMTP.** The reset message is encrypted in the database-scoped Redis store, with 15-minute TTL. There is no public HTTP inbox and the link is never returned by the forgot-password API or sent through Laravel's log mailer. After submitting the email form, read the developer-owned simulated inbox into a private HTML handoff:

```sh
python3 infrastructure/docker/local-staff-demo.py read-mail --workspace admin
# Or: --workspace tka / --workspace psychologist
```

The command prints only the private file path, not the URL/token. Open that file and click “Atur ulang kata sandi”. The lower-level demo:read-mail CLI emits private mail to stdout solely for this helper; do not tee its output into logs/evidence. SMTP provider/sender/credentials/delivery and real staff onboarding remain a separate configuration/review step. The present implementation recovers only the three synthetic allowlisted identities.

## Online support contract

| Endpoint | Access / behavior |
|---|---|
| GET /api/support/status | Public within local feature; boolean only, no admin identity/contact data |
| GET /api/support/conversation | Current visitor session's messages and boolean online status |
| POST /api/support/messages | CSRF; max 1000 chars; only while an admin has recent presence; offline 409 |
| POST /api/support/presence | Sanctum + server-identified demo admin + CSRF |
| GET /api/support/inbox | Sanctum + server-identified demo admin only |
| POST /api/support/inbox/{id}/reply | Same admin check + CSRF + length validation; nonexistent thread 404 |

Visible admin tabs heartbeat every 20 seconds and on becoming visible. Presence lasts 45 seconds, is tied to session/password fingerprint and removed on logout. Abrupt close/network loss can leave last-seen presence for up to 45 seconds; “online” is recent authenticated presence, not guaranteed immediate response. Backend unavailability is shown as a status-check failure, not falsely as an offline admin.

Support page shows exactly **“tidak ada admin yang sedang online”** when the server reports no recent admin. Guest thread identity is bound to the server-side session; another visitor cannot select/read that conversation by an arbitrary ID. Admin inbox is server-authorized. Messages are plain text rendered with Vue interpolation, encrypted at rest in Redis, limited to 100 messages/thread and 100 queued threads, with one-hour inactivity TTL. Index/updates are serialized; support text is not written to audit/logs. UI warns against patient data, passwords and reset links. Polling is 5 seconds; rate limits apply to reads/writes. No attachment, public admin list, external messaging service or clinical data integration.

New audit events: reset_requested, password_reset, support_message, support_reply, demo_account_created and demo_mail_read; only existing event/actor/time fields. Existing access_denied handles 401/403. This is not the full canonical clinical audit schema or a signed-off retention policy.

Database-scoped local_staff cache namespace isolates reset/mail/chat from ordinary cache and other disposable test databases. Earlier test attempts revealed a Sanctum guard mismatch and feature-test cookie/CSRF/cache isolation issues; fixed before activation. No development database was reset/rolled back or populated by the disposable test fixtures. Only the explicitly requested three final dummy accounts were added to development.
