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

Each developer chooses a private local password. The password is not committed, and the three accounts created by this seeder all use that same password. It must be 12–128 characters. Do not add it to `.env.example`, source files, or chat messages.

For the repository's Docker Compose setup, start the local stack and run from the workspace root. Verify the target first, then enter the password at the hidden prompt:

```sh
docker compose exec -T backend php artisan foundation:verify-development
read -r -s -p 'Choose a local password (12+ characters): ' SITARA_TEST_ACCOUNT_PASSWORD
printf '\n'
export SITARA_TEST_ACCOUNT_PASSWORD
docker compose exec -T \
  -e SITARA_TEST_ACCOUNT_PASSWORD \
  -e SITARA_ALLOW_TEST_ACCOUNT_PROVISIONING=1 \
  backend php artisan db:seed --class='Database\Seeders\DevelopmentTestAccountsSeeder'
unset SITARA_TEST_ACCOUNT_PASSWORD
```

The prompt input is not echoed, and the seeder never prints the password. Repeat this on each developer's machine; each may choose a different password. The seeder preserves an existing matching account and password by default. If you intentionally need to change all three local passwords, add `-e SITARA_RESET_TEST_ACCOUNT_PASSWORDS=1` to that one `docker compose exec` invocation. Do not use this opt-in or these test accounts in staging or production.
