# Full exploratory UAT regression rerun

**Run:** 12 November 2026, 04:06 WIB · **Target:** isolated local UAT only (`127.0.0.1:18088`; synthetic PostgreSQL/Redis)

## Results

- Laravel: `docker compose -f compose.exploratory-uat.yaml --env-file .local/exploratory-uat.env exec -T backend php artisan test` — **144 passed / 3,962 assertions / 50 identity-gated skips**, 21.80 seconds.
- The 50 skipped database-identity tests require six separate named disposable PostgreSQL databases. Their latest separate passing evidence is `gated-postgres-rerun-2026-11-11.md` (**50 passed / 458 assertions**); they are not counted as passing in this aggregate run.
- Frontend: `npm test` — **8 files / 48 tests passed**; `npm run typecheck` — pass; `npm run build` — pass.
- Browser: `PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npm run test:e2e:uat` — **19/19 passed in 2.8 minutes**.
- Live availability: browser loads `/` (public landing page); UI HTTP 200; `GET /api/health` reports PostgreSQL and Redis `ok`. `/login` is the entry point to the synthetic workspaces.

The run exercised the isolated UAT application only. It did not touch shared staging or production. The overall readiness decision remains **PARTIAL** because broader object-level authorization combinations and additional accessibility/viewports remain open; this evidence is not an aggregate full-QA pass.
