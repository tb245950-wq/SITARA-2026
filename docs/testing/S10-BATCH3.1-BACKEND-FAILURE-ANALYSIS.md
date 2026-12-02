# S10 Batch 3.1 — Backend Failure Analysis

**Status:** Root cause found and corrected in PHPUnit environment configuration. The Laravel test command is rerun on PHP 8.4 after the correction.

## Runtime findings

- Host CLI is PHP 8.5.12 and has PDO but not `pdo_pgsql`, `pdo_sqlite`, or `sqlite3`.
- Project container is PHP 8.4.26 and has `pdo_pgsql`, `pdo_sqlite`, and `sqlite3`; this is the intended backend test runtime.
- Docker Compose sets `APP_ENV=local` for the application container. The PHPUnit XML previously set APP_ENV only as an `<env>` value. Laravel's environment repository saw the server-provided value first, so the PHPUnit process still booted the test application as `local`.
- PHPUnit's `<server name="APP_ENV" force="true" value="testing"/>` now pins the application environment. No production middleware, route, authorization rule, or migration guard was weakened.

## All 16 initial failures

The original command was the repository regression selection:
`php artisan test --exclude-group=integration --exclude-group=database --exclude-group=auth`.

| # | Test | Exception / stack location | Expected | Actual | Root cause and correction |
|---:|---|---|---|---|---|
| 1 | `FoundationMigrationGuardTest::migration refuses testing environment` | `AssertionFailedError`, `tests/Feature/FoundationMigrationGuardTest.php:11`; expected command output containing `Refused:` | Non-zero refusal in testing before any connection | Failure output did not contain `Refused:`; with app environment `local`, command passed the environment check and proceeded toward DB verification, then returned its generic safe failure | `APP_ENV` server value remained `local`. Force the PHPUnit server variable to `testing`; guard now refuses at its environment check. No migration was applied. |
| 2 | `TechnicalAdminTest::guests and staff are denied` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:90` | 403 for authenticated non-privileged user | 419 | CSRF middleware ran before authorization because app env was `local`; pin test app to `testing`. |
| 3 | `TechnicalAdminTest::user create edit filter pagination and secret free audit` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:106` | 201 | 419 | Same environment/middleware ordering. |
| 4 | `TechnicalAdminTest::admin cannot escalate or take over system administrator` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:125` | 403 | 419 | Same environment/middleware ordering. |
| 5 | `TechnicalAdminTest::last system admin and clinical permission boundaries` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:137` | 422 | 419 | Same environment/middleware ordering. |
| 6 | `TechnicalAdminTest::service crud validation and dashboard counts` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:152` | 201 | 419 | Same environment/middleware ordering. |
| 7 | `TechnicalAdminTest::deactivated account cannot login or keep session` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:164` | 422 | 419 | Same environment/middleware ordering. |
| 8 | `TechnicalAdminTest::existing login logout works` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:174` | 200 | 419 | Same environment/middleware ordering. |
| 9 | `TechnicalAdminTest::audit failure rolls back user creation` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:194` | 500 from the synthetic audit failure path | 419 before controller execution | Same environment/middleware ordering. |
| 10 | `TechnicalAdminTest::password reset invalidates existing login session` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:202` | 200 | 419 | Same environment/middleware ordering. |
| 11 | `TechnicalAdminTest::admin cannot assign custom role with administrative permissions` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:212` | 403 | 419 | Same environment/middleware ordering. |
| 12 | `TechnicalAdminTest::system admin may deactivate other system admin and zero ids never create accounts` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:220` | 200 | 419 | Same environment/middleware ordering. |
| 13 | `TechnicalAdminTest::delegated user writer cannot take over or reactivate privileged account` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:231` | 403 | 419 | Same environment/middleware ordering. |
| 14 | `TechnicalAdminTest::each admin endpoint enforces its specific permission` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:287` | 403 | 419 | Same environment/middleware ordering. |
| 15 | `TechnicalAdminTest::administrative audit never copies untrusted text or secret fields` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:297` | 201 | 419 | Same environment/middleware ordering. |
| 16 | `TechnicalAdminTest::rogue roles manage mapping does not make a system administrator` | `AssertionFailedError`, `tests/Feature/TechnicalAdminTest.php:320` | 403 | 419 | Same environment/middleware ordering. |

For failures 2–16, the exception's assertion stack points to the test call shown above. The request failed in `RequireCsrfToken` / Laravel `PreventRequestForgery` before the expected authorization or controller response. The routes remain protected by the `web` middleware group. Test session driver was `array`; session setup was not the cause.

## Security behavior checked

- With normal test environment `testing`, Laravel's standard test-only CSRF bypass allows business/auth tests to reach their intended code paths.
- `TechnicalAdminTest::admin writes require real csrf` temporarily switches to `csrf-testing`, verifies a request without a token returns 419, then supplies a synthetic session token and matching header and verifies the write succeeds. It passes after the environment fix.
- The guard remains unchanged: non-local environment refuses; local requests must still match pinned PostgreSQL host/database/URL constraints, migration manifest hashes, actual database identity, advisory lock, and empty-schema requirement.
- Full regression runs used `docker compose run --rm --no-deps`; PostgreSQL and Redis services were not started. No migration command was executed against any database.

## Proposed / applied correction

Applied only in `backend/phpunit.xml`: add a forced PHPUnit `<server>` value for `APP_ENV=testing`, retaining the existing `<env>` setting. This sets the value Laravel reads from `$_SERVER` in addition to the process environment used by PHPUnit. The Docker app's local environment and runtime CSRF protection remain unchanged.
