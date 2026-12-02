# SITARA master implementation report

**Updated:** 7 November 2026  
**Status:** Staging site is reachable at `https://stagging.sitaradev.my.id`; 11 test accounts and 1,000 imported synthetic registrations are present. RM issuance remains fail-closed. See the [staging activation report](staging-activation-2026-11-07.md) for current verification.

## Implemented and running

- Started an isolated Compose staging stack using separate images, network, and persistent PostgreSQL/Redis volumes. Backend (PHP 8.4.26), static Vue frontend, Nginx, PostgreSQL 17, and Redis report healthy. The existing local development stack remains available at `http://localhost:18080`.
- Built the frontend as static production assets served through Nginx; the staging frontend does not use Vite dev server. Backend debug is off and staging session cookies are Secure, HttpOnly (session cookie), and host-only.
- Applied the existing additive migrations to the private `sitara_dev` staging database. After staging activation, it contains 11 isolated test accounts and 1,002 pending/rejected registrations (1,000 fixture rows plus two browser-created synthetic intake submissions); `patients` and `rm_records` remain empty. No clinical-document persistence was added.
- Added a guarded synthetic fixture generator and an explicit staging-only importer. The importer verifies its fixture checksum and idempotently stores only 1,000 synthetic intake registrations. It does not create patients, RM records, appointments, payments, or clinical documents.
- Added a configurable five-segment RM formatter contract. It validates format structure but does not define the JMC segment meanings or activate issuance.
- Added the static frontend image, staging-specific Compose overlays, tunnel overlay (opt-in only), Nginx proxy/security settings, trusted-proxy configuration, and staging runbook.

## Verification evidence

| Check | Result |
|---|---:|
| Documented backend regression command on PHP 8.4.26 and disposable PostgreSQL 17 | 71 passed, 2,931 assertions |
| Patient/RM PostgreSQL suite | 7 passed, 91 assertions |
| Registration/auth PostgreSQL suite | 14 passed, 192 assertions |
| Clinical template registry suite | 5 passed, 32 assertions |
| Database integrity suite | 3 passed, 16 assertions |
| Authentication PostgreSQL suite | 19 passed, 117 assertions |
| PostgreSQL/Redis infrastructure check | 1 passed, 8 assertions |
| Migration up, rollback, and reapply on disposable PostgreSQL databases | Passed; disposable databases removed |
| Frontend Vitest | 46 passed across 7 files |
| Staging Playwright | 11 role/login/access/logout scenarios plus 1 Admin intake/RM-gate scenario passed; see current report |
| TypeScript check and Vue production build | Passed |
| Laravel Pint | Passed, 102 files |
| `git diff --check` | Passed |
| Compose validation and container health | Passed; all five staging services healthy |

The staging database remains isolated. Its registration rows contain fictional intake data only; patient and RM tables have no rows. Test account passwords are unique, stored in the ignored mode-0600 `.local/staging-credentials.json`, and are not included in reports.

## Blockers and safety gates

- Cloudflare Access / named-user access has not been verified.
- RM issuance remains disabled until JMC approves the segment meanings for `JMC-A-001-12506-1126` and the mandatory identity fields. No RM numbers were fabricated.
- Clinical forms remain previews only. No document lifecycle/persistence is operational; FORM-015 and restricted instruments remain unavailable.
- Roles without mapped SITARA workspaces can log in but have no role-specific dashboard.

## Next steps

1. Configure and verify Cloudflare Access if named-user restriction is required for staging.
2. Obtain the approved RM segment meanings and required identity-field values; keep issuance closed until configured and end-to-end tested.
3. Continue clinical policy approval, then implement document persistence and workflows only within the approved scope.

This is internal implementation/QA evidence. It is not JMC UAT acceptance.
