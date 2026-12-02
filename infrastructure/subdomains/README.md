# SITARA subdomain origins

| Hostname | Cloudflare Service URL |
| --- | --- |
| dev.sitaradev.my.id | http://127.0.0.1:18081 |
| staging.sitaradev.my.id | http://127.0.0.1:18082 |
| api.sitaradev.my.id | http://127.0.0.1:18083 |
| docs.sitaradev.my.id | http://127.0.0.1:18084 |
| status.sitaradev.my.id | http://127.0.0.1:18085 |

All five ports are unique and bound to host loopback. They are for the existing **host systemd** Cloudflare connector, not a Docker connector where 127.0.0.1 would mean the connector container. Original root domain origin http://127.0.0.1:18080 remains available.

## Cloudflare configuration still required

In the existing SITARA tunnel (ID 25008fe3-3ded-436f-852c-d79ee95bc639), add five Published Application Routes, type HTTP, using the hostnames and Service URLs above. Leave Path empty and preserve the existing root-domain route. The dashboard normally creates the associated proxied CNAME; if adding DNS manually, target `25008fe3-3ded-436f-852c-d79ee95bc639.cfargotunnel.com`. Check for conflicting existing records before editing. Do not use localhost:80 or add application paths to Service URL.

This task did not have authenticated Cloudflare DNS/configuration management access. No new Cloudflare record/route is claimed as created. `cloudflare-routes.json` is the exact handoff, not an applied API response. Public hostname readiness must be verified after those routes exist.

## Isolation and actual behavior

Development is an alias for the existing development stack. API is an API-only entry to that same development backend, so it deliberately shares development data. API root returns service metadata; health is `/api/health`; unknown non-API paths return JSON 404. API root is not a production deployment. Frontends continue to use same-origin `/api` calls. Cross-subdomain API authentication is not enabled.

Staging is a separate five-container Compose project, with its own network, PostgreSQL volume, Redis volume, APP_KEY, DB password, Redis prefixes, and host-only `sitara_staging_session` cookie (Secure). It contains only reviewed framework/auth tables and three independent demo accounts, with no patient data copied from development. It intentionally runs the gated local demo application (`APP_ENV=local`) to exercise current role previews; this is technical QA staging, not hardened production. Database name sitara_dev is retained only for the existing local-demo guard; the PostgreSQL instance, role and volume are separate from development. Environment secrets live in ignored `.local/staging.env`.

Docs is a curated static guide with the environment map and current API paths, not a raw export of repository files. Status checks development and staging health live through same-origin endpoints, updates every minute, and displays failures without disclosing server configuration or logs. It does not claim end-to-end public Cloudflare availability.

## Operations

```sh
docker compose --env-file .local/staging.env -f compose.staging.yaml up -d --no-build --wait
docker compose -f compose.subdomains.yaml up -d --wait
docker compose --env-file .local/staging.env -f compose.staging.yaml ps
docker compose -f compose.subdomains.yaml ps
```

Backend/frontend images are shared release artifacts, but environment data and sessions are isolated. A future image rebuild does not automatically update staging; explicitly apply the reviewed image to the chosen Compose project. The gateway resolves container names through Docker DNS periodically, allowing upstream IP changes. After changing gateway.conf, validate with `docker compose -f compose.subdomains.yaml exec -T gateway nginx -t`, then reload Nginx. Never remove volumes to perform an application update.

Host monitoring now checks the five new ports as well as the existing services. No sleep or shutdown action was performed.
