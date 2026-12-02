# SITARA staging feature activation report

**Checked:** 7 November 2026  
**Target:** `https://stagging.sitaradev.my.id`  
**Environment:** isolated Docker Compose staging stack; PostgreSQL 17; PHP 8.4.26

## Staging status

| Check | Result | Evidence |
|---|---|---|
| Staging HTTPS page | PASS — HTTP 200 | Request to `/` on the target domain |
| Laravel health / PostgreSQL / Redis | PASS — HTTP 200 | `/up` reports healthy dependencies |
| Sanctum CSRF cookie | PASS — HTTP 204 | `/sanctum/csrf-cookie`; Secure session settings are enabled |
| Docker services | PASS — 6/6 healthy | backend, frontend, Nginx, PostgreSQL, Redis, Cloudflare Tunnel |
| Runtime host name | PASS | Laravel reports `stagging.sitaradev.my.id`, environment `staging`, debug off |
| Cloudflare origin | PASS | Tunnel routes to internal `nginx:8080`; an Nginx restart refreshed a stale backend upstream after the app container was replaced |

The Nginx restart did not touch PostgreSQL/Redis containers or persistent volumes. No DNS records were changed.

## Accounts

Provisioned 11 accounts for the role catalog already present in the staging database. Passwords are unique per account, randomly generated, not printed, and stored only in the ignored mode-0600 file `.local/staging-credentials.json`.

The accounts cover `admin_klinik`, `terapis`, `psikolog`, `system-administrator`, `admin`, `psychologist`, `occupational-therapist`, `speech-therapist`, `behavioral-therapist`, `pedagogy-therapist`, and `head-of-department`. All use the `staging.*@sitara.test` email namespace. No role permissions were added by provisioning; existing RBAC defaults were checked before account creation. Password scan of backend and Nginx container logs found no matches.

## Feature inventory

| Feature | Status | Verified behavior |
|---|---|---|
| Login/logout and sessions | PASS | Browser login and logout tested for all 11 provisioned roles through the staging domain |
| Admin Klinik dashboard | PASS | Login redirects to registration management; pending synthetic registrations are listed |
| FORM-001 intake | PASS | Admin screen renders the source-mapped child intake fields |
| FORM-002 intake | PASS | Admin screen accepts a synthetic adult intake and stores it as pending; permitted administrative edit is verified |
| Registration detail and RM gate | PASS | Pending detail shows no RM; confirm button remains disabled; authenticated confirmation API returns HTTP 503 while the activation gates are closed |
| Terapis dashboard/catalog | PASS | Role can open dashboard and catalog; supported preview metadata is displayed |
| Psikolog dashboard/catalog | PASS | Role can open dashboard and catalog; supported preview metadata is displayed |
| FORM-015 / restricted instruments | PASS — unavailable | FORM-015, FORM-007, and other restricted preview actions stay unavailable |
| Remaining existing roles | PASS — login only | Accounts authenticate and land on the generic home page; no unsupported role dashboard or clinical access was added |
| Registration API authorization | PASS | Admin Klinik receives HTTP 200; other tested roles receive HTTP 403; anonymous request receives HTTP 401 |
| Clinical persistence API | BLOCKED as intended | `/api/clinical-documents` and `/api/clinical-templates` return HTTP 404; no operational clinical API is exposed |
| Official RM issuance | BLOCKED as intended | Registration confirmation stays disabled; no patient or RM rows were created |
| Appointments/payments | NOT IMPLEMENTED in current staging schema | No tables or data for these workflows were created by this activation |

The three operational workspaces are functional at the UI/demo layer. Terapis and Psikolog previews use in-memory synthetic values and do not create clinical documents. Their API permissions remain default-deny.

## Synthetic data

Imported the existing synthetic fixture using the guarded, staging-only command. Re-running the import verified the same fixture without duplicates. The fixture hash was checked against the local source before import.

Current staging database counts:

- 11 users and 11 existing role assignments.
- 1,002 pending registrations: 1,000 imported synthetic registrations plus two synthetic browser-created submissions from initial E2E retries; 333 fixture registrations are rejected. All have unique idempotency keys.
- 0 patients and 0 RM records.
- 0 application clinical audit events and no clinical document table or rows.
- No appointment or payment tables were added.

The two browser-created records are fictional test submissions; no real patient information was used. Confirmed fixture scenarios were converted to pending because RM issuance is still gated. Unsupported clinical assessment scenarios remain file fixtures only.

## Verification results

| Verification | Result |
|---|---:|
| Browser role/login/security E2E against staging domain | PASS — 11/11 account scenarios |
| Admin FORM-001/002 intake, pending edit, and closed RM gate | PASS — 1/1 scenario; confirmation API returned 503 |
| Frontend Vitest | PASS — 46 tests across 7 files |
| TypeScript check | PASS |
| Vue production build | PASS |
| Documented backend regression command on a disposable PostgreSQL 17 database | PASS — 71 tests, 2,931 assertions |
| Laravel Pint | PASS — 106 files |
| `git diff --check` | PASS |
| Anonymous API checks | PASS — auth/admin APIs return 401; unavailable clinical APIs return 404 |

A separate attempt to run every PHPUnit group together on one disposable database produced 82 passes, 13 failures, and 25 skips. The suite contains groups that require different disposable database identities (`sitara_p3_*` versus `sitara_batch2_*`) and local-only support routes whose test changes `APP_ENV` after route boot. The documented regression command excludes those isolated groups and passed. No application security controls were weakened to alter these results.

## Remaining blocks

- **BLOCKED — RM issuance:** official segment definitions for the proposed `JMC-A-001-12506-1126` format and approved mandatory identity fields are still not configured. No RM was fabricated or issued.
- **BLOCKED — clinical workflow:** no clinical document persistence, signing, amendment, or patient-linked assessment workflow is active. Template previews do not constitute clinical use.
- **BLOCKED — UAT:** staging checks are internal verification only; JMC UAT has not occurred.
- **PENDING — staging access policy:** Cloudflare Access / named-user access protection was not verified as configured.
- **LIMITED — other roles:** existing roles without mapped SITARA workspaces can log in but have no role-specific dashboard.

## Evidence and credentials

- E2E scripts: `frontend/e2e/staging-activation.spec.ts`, `frontend/e2e/staging-registration.spec.ts`.
- Private local E2E result summaries: `.local/staging-role-e2e-final.json`, `.local/staging-registration-e2e-final.json` (ignored by Git).
- Staging credentials: `.local/staging-credentials.json` (ignored by Git, mode `0600`; do not copy into reports or commit).
- Synthetic source fixture: `.local/synthetic-demo-1000-v2-20261107.json` (fictional profiles only).
- Staging runtime: `compose.staging.yaml` plus staging build/tunnel overlays.

**Verdict:** Core staging access, role boundaries, and administrative intake are activated and verified. Clinical workflows and RM issuance remain intentionally unavailable pending their technical/clinical gates.
