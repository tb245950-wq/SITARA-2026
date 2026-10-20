# IND-013 — SPA security foundation

Status: accepted for local Phase 3; clinical permissions remain unverified.

First-party Vue uses Sanctum with Laravel web sessions in Redis, never bearer tokens or localStorage credentials. Authentication routes use the web middleware stack so session and CSRF enforcement also apply when Origin/Referer is absent. Sanctum protects authenticated endpoints. Strict token validation extends Laravel 13 request forgery middleware to require a CSRF token even for same-origin Fetch Metadata requests. No public registration, password reset, remember-me, token issuance, or clinical roles.

Local follow-up (2026-10-20): the user's subsequent staff-help request supersedes the original no-password-reset scope only for an explicitly enabled local synthetic demo. [Local staff-help contract](../security/local-staff-help.md) documents Redis-backed single-use reset tokens, private simulated mail, session revocation, three demo identities and session-bound support chat. No production reset delivery, auth bearer-token issuance, clinical role or registration is enabled.

Development topology: browser → HTTP loopback:18080 → Nginx → PHP-FPM. Host-only cookies, HttpOnly session, SameSite=Lax, Secure=false only for this HTTP development topology. HTTPS environments require Secure=true and a separately reviewed topology. No trusted HTTP proxy is configured: Nginx invokes FastCGI directly, supplies REMOTE_ADDR, and incoming forwarded headers are not trusted. Exact CORS origins only, credentials enabled. Never expose the Vite/backend ports publicly.

Users have explicit permission strings, empty by default. Laravel Gates define each supported permission; unknown abilities deny. Only security.audit.read is introduced, a technical permission, not a clinical role. No HTTP permission management is exposed. Audit responses expose event, actor technical ID, timestamp only. No passwords, attempted identifiers, IPs, cookie/token, user agent, arbitrary request data or URL query are stored.

Audit writes fail closed: database failure prevents successful security operations. Events include login success/failure, logout, and 401/403 denials. Draft retention: 90 days, reviewed before staging; explicit local maintenance command prunes only expired audit rows. No automatic deletion until an operator schedules it. Runtime/migrator DB least privilege remains a pre-staging decision inherited from Phase 2.

Migration review: add users (unique normalized email, password hash, JSON permissions default []), security_audit_events (event, nullable technical actor ID without PII, UTC timestamp/index). No existing table alteration, data rewrite, cascade, domain tables or token tables. Down operations only in disposable rehearsal. Test new migrations and rollback against a newly created PostgreSQL database before additive development migration. Never migrate:fresh or rollback development.

Sources: https://github.com/laravel/docs/blob/13.x/sanctum.md and installed Laravel/Sanctum middleware source. Tests force CSRF enforcement rather than relying on Laravel's test bypass.
