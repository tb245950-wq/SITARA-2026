# Backend audit atomicity rerun

**Date:** 12 November 2026, 04:24 WIB  
**Environment:** isolated exploratory UAT Docker/PostgreSQL only

- Practitioner profile and qualification audit-failure rollback regression: **1 passed / 4 assertions**.
- Full Laravel suite: **146 passed / 3,970 assertions / 50 identity-gated skips**.
- Focused Provisional API suite: **56 passed / 853 assertions**.
- Laravel Pint: all **186 PHP files** pass.
- API health reports PostgreSQL and Redis `ok`.

The 50 aggregate skips require six explicitly named disposable PostgreSQL databases and have separate passing evidence (**50 passed / 458 assertions**). This run did not use or modify shared staging or production. Overall readiness remains **PARTIAL** while exhaustive object-level authorization and additional viewport/focus-order coverage remain open.
