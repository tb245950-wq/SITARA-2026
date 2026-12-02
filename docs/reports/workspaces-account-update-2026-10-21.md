# SITARA workspace and account update

2026-10-21. User requested desktop/mobile layouts, replacement of three demo credentials with jmc.id identities, removal of synthetic dashboard analytics, and a page for each feature. User explicitly prohibited builds and later approved applying only account replacement without a build.

## Applied to the running backend

Three legacy demo account emails were replaced with admin@jmc.id, terapis@jmc.id, and psikolog@jmc.id. User-selected passwords are stored as Laravel hashes, with a private ignored handoff under .local. No password is included in this report. Account IDs remain stable; old emails are removed and prior password fingerprints cease to authorize sessions on the next backend request. Existing reset tokens, simulated reset mail, and presence for these accounts were invalidated. Other accounts, clinical data, database schema, and audit history were not deleted.

The reviewed local_demo configuration and ReplaceDemoAccounts command were copied into the active backend container to permit this explicitly approved change. Configuration cache was cleared. No image was built and no container restarted. A future approved image build must include the same source so replacement containers retain the mapping. Recovery remains simulated local delivery.

## Source prepared, not deployed

- Contact page for Juansyah (Project Manager SITARA) and Muhammad Mughni (Fullstack Developer SITARA). WhatsApp numbers remain pending; buttons are unavailable until real numbers are supplied.
- Three empty dashboards without synthetic patient records, charts, percentages, or counts. Metrics display an unavailable marker rather than claiming an unimplemented query returned zero.
- 27 feature-page URLs across three workspaces, plus three dashboards. Shared page component uses route-specific headings/descriptions and explicit empty states. Account settings show the actual signed-in email. Clinical CRUD/data integration is not implemented.
- Shared sidebar links and mobile expand/collapse navigation, responsive feature grids/contact cards, account text wrapping.
- Session revalidation on authenticated navigation and browser return; 401 handling and stale-response protection. No continuous polling was added for session validation.

Source verification: 18 frontend unit tests pass; TypeScript noEmit check and PHP syntax check pass. Initial new-route test failed because its browser cookie stub was missing; corrected fixture and rerun passed. No production/Vite/Docker build was run. No new responsive browser acceptance is claimed. Existing deployed frontend remains unchanged.

## Integration objective

All role dashboards must ultimately read shared persisted domain records through server-authorized APIs. Do not create separate per-role copies, static analytics, or browser-local patient datasets. Registration, patient identity, appointments, assigned sessions, assessments, and reports should refer to shared identifiers and approved transitions. Each dashboard summary must be derived from the same authorized data queries as its feature pages; empty, unavailable, loading and error states must remain distinct.

Next integration work requires closing the recorded field/matching and role/object/assignment access decisions in docs/requirements/open-decisions.md and docs/frontend/workspace-permission-matrix.md. The request establishes the integration direction but does not invent missing clinical rules or grant clinical permissions. No patient schema/API/migration or Phase 4C implementation is claimed here.

## Subsequent approved build and deployment

User explicitly requested the build on 2026-10-21. Docker images for backend/frontend built successfully. A disposable frontend container completed `npm run build` (vue-tsc and Vite). `docker compose up -d --no-build --wait --wait-timeout 120 backend frontend nginx` applied the new images; backend, frontend, Nginx, PostgreSQL and Redis all reported healthy. Existing Compose development runtime is retained, including development workspace routes; a production bundle excludes these routes by design. No database migration or data reset was run. Dashboard/feature pages remain empty shells pending authorized domain APIs; WhatsApp numbers remain pending.
