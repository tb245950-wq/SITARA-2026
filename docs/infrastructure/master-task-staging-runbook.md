# SITARA staging Compose and synthetic demo runbook

This runbook keeps the Compose staging database separate from the local development stack. The Cloudflare connector is opt-in and must not be started until the public hostname is protected by a verified Cloudflare Access allow policy.

## Staging build

Use a unique staging project and the staging-only build overlay. The build overlay uses separate image tags and does not retag or recreate the local development images.

```sh
docker compose --env-file .local/staging.env -f compose.staging.yaml -f compose.staging-build.yaml config --quiet
docker compose --env-file .local/staging.env -f compose.staging.yaml -f compose.staging-build.yaml build
docker compose --env-file .local/staging.env -f compose.staging.yaml -f compose.staging-build.yaml up -d --wait
```

The staging frontend is a static production build. PostgreSQL and Redis have no host-published ports. The staging Postgres volume is persistent; never remove it to update the application.

## Synthetic fixture

The generator writes a private JSON fixture under `backend/storage/app/synthetic-demo`; it never inserts patient, RM, appointment, payment, or clinical-document rows. It requires the explicit CLI opt-in, `SITARA_SYNTHETIC_DATA_ENABLED=true`, an exact database-name allowlist, and empty operational tables. It is disabled by default in staging.

```sh
docker compose --env-file .local/staging.env -f compose.staging.yaml -f compose.staging-build.yaml exec -T \
  -e SITARA_SYNTHETIC_DATA_ENABLED=true \
  -e SITARA_SYNTHETIC_DATA_EXPECTED_DATABASE=<verified-staging-db-name> \
  backend php artisan sitara:generate-synthetic --count=1000 --seed=20261107 --confirm-synthetic-only
```

Do not fill in the database allowlist until the active PostgreSQL target and its emptiness have been verified. The artifact is fictional preview data and must not be imported into operational tables.

## Cloudflare gate

The public connector is in `compose.cloudflared.yaml` under the `public-tunnel` profile. Before enabling it:

1. Configure and verify a Cloudflare Access self-hosted application for `sitaradev.my.id` with an allow policy containing only confirmed team identities.
2. Verify the remotely managed `sitara-dev` tunnel hostname route targets `http://nginx:8080` on the staging network.
3. Store the connector token only in ignored `.local/cloudflare.env`, copied from `infrastructure/cloudflare.env.example`.
4. Confirm the route does not cut over unrelated aaPanel services and recheck HTTPS, CSRF, Secure cookies, and SPA deep links after Access is active.

No Access email identities are supplied in source control. Do not invent them or enable the tunnel while Access remains unverified.
