# Development/test account provisioning

The `DevelopmentTestAccountsSeeder` provisions only the three dedicated SITARA development identities. It never runs unless the application environment is `local` or `testing`, `SITARA_ALLOW_TEST_ACCOUNT_PROVISIONING=1`, and a password is supplied through `SITARA_TEST_ACCOUNT_PASSWORD`.

Local provisioning also requires `DevelopmentDatabaseIdentity` to verify the pinned `sitara_dev` PostgreSQL 17 development cluster. In `testing`, only in-memory SQLite or an explicitly named disposable SITARA PostgreSQL database is accepted. Staging/production targets are refused.

## Role contract

| Email | Role | Effective role permissions |
|---|---|---|
| `admin@sitara.test` | `admin_klinik` | `patients.registration.confirm` |
| `terapis@sitara.test` | `terapis` | None; default-deny |
| `psikolog@sitara.test` | `psikolog` | None; default-deny |

The seeder does not create clinical-document access. It preserves an existing matching account and its password. It refuses to modify an existing account with conflicting role assignments. An intentional password reset for these exact accounts requires `SITARA_RESET_TEST_ACCOUNT_PASSWORDS=1` in addition to the standard local/testing and opt-in guards.

## Safe local command

Run from `backend/` after the verified development database and RBAC migrations are present. Verify the target first:

```sh
php artisan foundation:verify-development
read -r -s -p 'Development test password: ' SITARA_TEST_ACCOUNT_PASSWORD
printf '\n'
export SITARA_TEST_ACCOUNT_PASSWORD
export SITARA_ALLOW_TEST_ACCOUNT_PROVISIONING=1
php artisan db:seed --class='Database\Seeders\DevelopmentTestAccountsSeeder'
unset SITARA_TEST_ACCOUNT_PASSWORD SITARA_ALLOW_TEST_ACCOUNT_PROVISIONING
```

The prompt input is not echoed, and the seeder never prints the password. Do not enable this opt-in or use these shared test credentials in staging or production. To explicitly reset passwords for existing matching test accounts, set `SITARA_RESET_TEST_ACCOUNT_PASSWORDS=1` for that invocation only.
