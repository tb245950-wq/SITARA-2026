# Backend current-source rerun

**Date:** 12 November 2026 02:22 WIB  
**Environment:** isolated local exploratory UAT PostgreSQL container (`sitara_full_uat_provisional`)

- Full Laravel suite: **142 passed / 3,921 assertions / 50 database-identity-gated skips**.
- All 50 gated tests separately pass across six dedicated PostgreSQL databases; see `gated-postgres-rerun-2026-11-11.md`.
- Focused provisional API + clinical suites: **69 passed / 955 assertions** (API 52/806; clinical 17/149).
- Patient contact correction API regression: 1 passed / 10 assertions. It verifies admin-only behavior, `DEMO-UAT-*` restriction with no out-of-scope audit event, guardian update, and synchronized `patients.phone` plus UAT profile contact phone.
- Laravel Pint: all 186 PHP files pass.
- Test command: `php artisan test --compact`; targeted formatting check: `vendor/bin/pint --test`.

UAT routes remain gated to the isolated local PostgreSQL `*_provisional` database. No shared staging or production resources were modified.
