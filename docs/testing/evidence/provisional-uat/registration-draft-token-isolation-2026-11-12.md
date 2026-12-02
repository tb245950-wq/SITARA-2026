# Registration draft token isolation

**Date:** 12 November 2026  
**Environment:** isolated local PostgreSQL `sitara_full_uat_provisional`  
**Result:** PASS (1 test / 12 assertions)

Added a PostgreSQL regression proving the opaque public draft token scopes read, update, and delete operations to one saved draft. Two separate drafts are created. A different token cannot read either draft, overwrite the first, or delete it; deletion with the second token removes only the second draft. Both draft payloads are checked in storage after the unauthorized requests.

Command:

```sh
docker compose --env-file .local/exploratory-uat.env -f compose.exploratory-uat.yaml exec -T backend \
  php artisan test --compact --filter=test_public_registration_draft_tokens_cannot_read_update_or_delete_another_draft
```

The first run found the running backend image did not yet contain this new regression. The isolated backend image was rebuilt and replaced with `--no-deps`; PostgreSQL and Redis were retained. The rerun passed. Shared staging and production were not changed.
