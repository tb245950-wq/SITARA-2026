# Authentication and security operations — Phase 3

Scope: local independent development, synthetic identities only. All 37 FR remain NOT VERIFIED. See [security ADR](../adr/IND-013-spa-security.md).

## HTTP contract

| Endpoint | Access | Behavior |
|---|---|---|
| GET /sanctum/csrf-cookie | Public web | 204; initializes CSRF/session cookies |
| POST /api/auth/login | Public web + CSRF | Validated email/password, Laravel Hash verification, session regeneration, safe user response |
| GET /api/auth/user | auth:sanctum | Current id/email, no-store; 401 without session |
| POST /api/auth/logout | auth:sanctum + CSRF | 204; logout, invalidate Redis session, regenerate CSRF |
| GET /api/security/audit | auth:sanctum + Gate security.audit.read | Last 100 technical events, no-store; default 403 |

Errors retain the existing `{error:{status,message}}` envelope and generic HTTP status text. Invalid credentials and unknown identities both return 422; invalid input also 422. Login allows at most five attempts per IP per 60 seconds, including successful attempts, using a hashed IP cache key and Redis. Attempt six returns 429 with Retry-After. No reset on successful login, preventing bypass by alternating successful/failed attempts. SSH-tunnel users may share an IP bucket; this is a deliberate local development tradeoff, to review before staging. No password/identifier/IP is written to audit.

Laravel web middleware protects auth endpoints even without Origin/Referer. Sanctum uses web sessions; bearer-token extraction is disabled, User has no HasApiTokens trait, and no personal_access_tokens table exists. New protected resources must use auth:sanctum and an explicitly defined Gate or Policy. Undefined abilities deny; authenticating alone never grants audit access. Permission assignment is server-side only, with default `[]`; no API accepts role/permission assignment and no canonical clinical role exists.

Vue Pinia retains only user metadata and UI state in memory. Router awaits restoration before protected navigation, handles anonymous 401 and restoration outages, and redirects login to internal paths. Login initializes CSRF then sends decoded XSRF-TOKEN as X-XSRF-TOKEN. The HttpOnly session cookie stays browser-managed; no tokens or credentials enter localStorage. Password input is cleared after submission. Logout failures remain retryable; the UI does not falsely claim logout succeeded.

## Migration procedure and boundaries

Reviewed schema and consequences are in IND-013; SHA256 allowlist is `backend/database/auth-migrations.json`. The additive migration creates users and security_audit_events only. Framework migrations remain separate. Actor IDs intentionally have no cascading FK, preserving technical audit evidence independently of account lifecycle. Dates use PostgreSQL timestamptz with UTC application/session settings. Retention timestamp is indexed.

```sh
python3 infrastructure/database/phase3.py rehearse
# Only after successful rehearsal of the current reviewed migration:
python3 infrastructure/database/phase3.py migrate-dev
docker compose up -d --wait --wait-timeout 180
python3 infrastructure/docker/verify.py --phase phase-3
python3 infrastructure/database/manage.py rehearse
```

The development upgrade requires exactly the Phase 2 framework schema/history and no failed jobs, creates a private backup, and applies only auth migrations. Repeating migrate-dev after upgrade is refused. It never rewrites an existing auth table or rolls development back. For a new workspace first follow the Phase 2 empty-database framework setup. Rehearsal creates new `sitara_p3_<12 hex>` databases, exercises migration idempotency, tests, rollback/remigration, then a strong random dummy account and actual Redis/HTTP cookie replay checks. The HTTP server binds a random loopback port and is stopped in finally; stopped test containers/databases are retained, with no automated cleanup. No dummy account is installed in sitara_dev and no shared/default password is supplied. The CLI fixture refuses non-disposable targets, accepts its random password via stdin, and prints no credential.

## Cookie, origin and proxy settings

HTTP development: Secure=false; SameSite=Lax; host-only SESSION_DOMAIN=null; HttpOnly session; 120-minute inactivity lifetime. Explicit SANCTUM_STATEFUL_DOMAINS localhost:18080,127.0.0.1:18080; CORS permits exact matching origins and credentials, GET/POST/OPTIONS, X-XSRF-TOKEN. Both auth and CSRF requests go through Nginx to PHP-FPM. No HTTP trusted proxies are configured. Forwarded headers supplied by clients cannot change trusted scheme/client IP. On port changes update APP_URL, CORS_ALLOWED_ORIGINS and SANCTUM_STATEFUL_DOMAINS together. HTTPS/staging requires a new topology review and Secure=true; current configuration is not a production deployment.

## Audit and draft retention

Events: login_success, login_failed (including throttled/invalid input), logout, access_denied (API 401/403). Stored columns: generated id, allowlisted event name from server code, nullable technical actor_id, timestamp. No attempted email, request body, passwords, token, cookies, query strings, IP or user-agent. Only explicitly permitted users can list up to 100 events; denial is itself audited. Database service remains network-internal; production least-privilege runtime/migrator separation remains OPEN from Phase 2.

Audit database failure aborts login and removes any partially established session. Logout audit is written before invalidation, so an audit failure reports an error and remains retryable. A denied request cannot become authorized when audit storage fails.

Draft retention is 90 days, pending policy approval. `docker compose exec -T backend php artisan security:prune-audit` explicitly deletes only older events; no scheduler or automatic pruning is enabled. Do not run against unapproved environments. Backup retention and deletion remain separate operational decisions.

## Verification limits

Later local staff-help implementation: [contract and private demo-account instructions](local-staff-help.md). Recovery/online support is gated to the local synthetic demo; it does not approve clinical roles or production email delivery. The original Phase 3 verification limits below are historical; newer browser evidence is linked in the corresponding local staff-help report.

Automated store/route tests, TypeScript build, backend feature tests with CSRF enforced, actual HTTP/Redis checks, and Nginx smoke provide technical foundation evidence. Interactive browser E2E, assistive-technology audit, production/TLS, canonical identities/roles, account onboarding/recovery, and clinical UAT remain NOT VERIFIED or out of scope. No FR is promoted by these technical checks. Phase 4 requires separate approval.
