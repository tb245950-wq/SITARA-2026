# SITARA production image build

**Date:** 7 November 2026  
**Status:** Local production-target images built; not deployed or pushed to a registry.

## Production activation probe

- `https://sitaradev.my.id` returned HTTP 530 from Cloudflare during the activation check.
- `app.sitaradev.my.id` did not resolve in DNS.
- `https://stagging.sitaradev.my.id` returned HTTP 200 and remains the separate staging service.
- The repository has only `compose.production-build.yaml`, which builds images and intentionally defines no runtime services, database, secrets, persistent storage, or public ingress.

Production activation is therefore **BLOCKED**. Do not repoint the staging tunnel or reuse its database and secrets. Production needs an approved hostname/tunnel route, isolated runtime environment and secrets, database/storage and backup policy, and reviewed deployment/rollback configuration.

## Artifacts

| Component | Local image tag | Image digest |
|---|---|---|
| Laravel backend | `sitaradev-production/backend:20261107-1` | `sha256:53c28902f32b4085101f0506d9205646b0076891fa57969e859cee91f9f57b3e` |
| Vue static UI | `sitaradev-production/frontend:20261107-1` | `sha256:60f7ed53455782b4f41662a66a2b4e6b4e7230bed00bf2f0cd931646a30384e2` |
| Nginx gateway | `sitaradev-production/nginx:20261107-1` | `sha256:3e59cc114d8e77ce10872d44cc5fa03027c3986394433b534c6aaaa360f8bd4b` |

## Build and checks

- Production-target Vue bundle compiled successfully with TypeScript checking.
- Static UI smoke checks returned HTTP 200 for `/`, `/admin/registrations`, and `/terapis/forms`.
- Backend starts Laravel CLI and reports Laravel 13.37.0 on PHP 8.4.26; required PostgreSQL, SQLite, Redis, mbstring, and zip extensions are present.
- Backend image uses the non-root `sitara` user and Composer `--no-dev`; tests, factories, seeders, PHPUnit, Pint, synthetic-data tools, staging-account tools, demo-account tools, and development console commands are excluded.
- Compose build configuration and `git diff --check` passed.
- Images are locally tagged only. No service was switched to these images, no database migration was run, and no staging/production infrastructure was changed.

## Scope and release gates

These images package the repository's current implementation as described in `master-implementation-2026-11-07.md` and `staging-activation-2026-11-07.md`. UI screens for Admin Klinik intake and Terapis/Psikolog catalog/previews are included. The backend does not expose clinical document persistence; RM issuance remains fail-closed. This build does not make those blocked features operational.

This is not production deployment readiness. Before a live release, configure and review a production runtime Compose/topology, production-only secrets and APP_KEY, database/Redis isolation and least-privilege credentials, backups and restore procedures, domain/TLS/access policies, release and rollback procedures, and required business/UAT approvals. The local images should be rebuilt from a reviewed commit before promotion so artifact provenance is tied to a clean, traceable source revision.
