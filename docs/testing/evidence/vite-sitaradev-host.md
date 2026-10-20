# Vite domain allowlist fix — 2026-10-20

Added only sitaradev.my.id to server.allowedHosts in frontend/vite.config.ts; localhost and 127.0.0.1 remain allowed. Frontend image rebuilt and frontend service recreated. No backend authentication, clinical feature, DNS, port publishing or Cloudflare configuration changed.

Validation:

- Frontend existing tests: 10 PASS.
- TypeScript/Vite build: PASS.
- Local Nginx /login and /src/main.ts with Host=sitaradev.my.id: HTTP 200.
- Local Nginx /login with Host=untrusted.invalid: HTTP 403.
- Local localhost /login and /api/health: HTTP 200.
- Running container configuration matches the edited Vite config.
- PASS public HTTPS /login: HTTP 200; expected SITARA content present
- PASS public HTTPS /src/main.ts: HTTP 200; expected SITARA content present
- PASS public HTTPS /src/views/Login.vue: HTTP 200; expected SITARA content present

An initial public request with Python's default user agent returned HTTP 403. Follow-up requests using a browser user agent returned the expected SITARA content through Cloudflare. No cookie, response body, credentials or token values are saved here. These are HTTP/module checks, not interactive browser or end-to-end login validation.

Reference: [Vite server.allowedHosts](https://vite.dev/config/server-options#server-allowedhosts). Explicit hostname allowlist retained; no wildcard or allowedHosts=true.
