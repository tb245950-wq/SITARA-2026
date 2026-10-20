# Phase 1 — Independent Project Foundation & Scaffold

Tanggal: 2026-10-20. Otorisasi: APPROVED WITH CONDITIONS dari pengguna. **Status akhir Phase 1: PASS — seluruh 10 acceptance criteria foundation telah diuji/diperiksa.** Tidak ada otorisasi Phase 2.

## Perubahan file

- `backend/`: Laravel 13, Composer lockfile, PostgreSQL/phpredis configuration, foundation HealthCheck/HealthReport, controller dan route GET /api/health, CORS, JSON error handling/logging, unit/feature/integration tests. Generated model User, factory/seeder dan migration bawaan tidak disertakan.
- `frontend/`: Vue 3 + TypeScript + Vite, same-origin health client/status screen, Vitest tests, npm lockfile dan engine Node 22. Tidak ada workflow klinis/auth.
- `infrastructure/docker/`: non-root PHP-FPM/Node/Nginx Dockerfiles, PHP configuration, setup create-only .env, smoke/isolation checks, verification runner.
- `infrastructure/nginx/default.conf`: FastCGI API, reverse proxy Vite/HMR, error API tidak masuk SPA fallback.
- Root: development Compose lima service, .env.example, .dockerignore/.gitignore dan panduan setup/test di README.
- `docs/`: architecture update, IND-011/decision register, roadmap, laporan dan evidence aktual.

Daftar file implementasi dan dokumentasi pada milestone foundation tersedia di [manifest perubahan](../testing/evidence/phase-1-files.txt).

## Architecture decisions

[IND-011](../adr/IND-011-foundation-scaffold.md) mencatat alasan dan konsekuensi keputusan. Stack sesuai instruksi pengguna; runtime berbasis container untuk menghindari Composer host usang dan ketidakcocokan Node host dengan Vitest. Base images dipin digest; dependency memakai lockfiles. Laravel13/PHP8.4, Node22, PostgreSQL17, Redis7.4 dan Nginx unprivileged1.28.

Hanya Nginx yang publish loopback 18080. Seluruh service memakai user non-root, dedicated Compose project/network/volumes. Source disalin ke image; perubahan memerlukan rebuild. Environment secret dibuat lokal mode0600 dan dikecualikan dari Git/build context. Tidak ada auto migration. CORS hanya origin development GET/OPTIONS tanpa credentials. JSON errors tidak mengekspos detail internal. Health dependency warnings tidak memuat raw driver errors.

Sanctum/auth/RBAC, worker, klinis/domain, schema/migrations dan production deployment ditunda ke fase relevan. Cookie auth belum dianggap disetujui. Tidak ada akses GitLab internal atau data pasien asli.

## Hasil pengujian dan evidence

Semua check pada [verification run](../testing/evidence/phase-1-verification.md) keluar dengan code 0. Unit/feature backend: **11 tests, 53 assertions**; integration: **1 test, 6 assertions**; frontend: **3 tests**. TypeScript/Vite build, Composer validation, Pint dan Nginx config lolos. Log warning/error dalam negative test memakai exception sintetis yang disengaja, bukan error runtime service atau secret.

| Acceptance criterion | Status | Evidence pendukung |
|---|---|---|
| 1. Backend Laravel berjalan | PASS | [Runtime](../testing/evidence/phase-1-runtime.txt), backend healthy dan HTTP melalui Nginx |
| 2. Vue berjalan | PASS | [Frontend start](../testing/evidence/phase-1-frontend-start.txt), [smoke SPA/module](../testing/evidence/phase-1-smoke.txt) |
| 3. Lima Compose service dan health checks | PASS | [Compose up](../testing/evidence/phase-1-compose-up.txt), [isolation](../testing/evidence/phase-1-isolation.txt) |
| 4. Laravel terhubung PostgreSQL/Redis | PASS | [Integration](../testing/evidence/phase-1-integration.txt): SELECT 1, Redis PING, public schema kosong |
| 5. /api/health HTTP 200 JSON | PASS | [HTTP response](../testing/evidence/phase-1-health-http.txt), exact JSON pada smoke |
| 6. Nginx meneruskan API dan frontend | PASS | [Smoke](../testing/evidence/phase-1-smoke.txt): API, SPA HTML, Vue module, API 404, preflight |
| 7. Automated tests dan frontend build | PASS | [Verification](../testing/evidence/phase-1-verification.md): backend, integration, Vitest, TypeScript/Vite |
| 8. Secret tidak masuk Git | PASS | [Isolation scan](../testing/evidence/phase-1-isolation.txt): .env ignored, secret acak yang dihasilkan tidak ada dalam tracked/candidate files maupun Git history; review pola key/private key juga lolos |
| 9. README untuk setup bersih | PASS | Setup create-only .env mode0600 diuji, dependencies diinstal dalam image dari lockfile (vendor/node_modules host dikecualikan), service memakai volume SITARA baru pada sesi ini; urutan build/up/smoke berhasil. Prasyarat Docker/Compose/Python sudah tersedia; bukan pengujian instalasi OS bare-metal |
| 10. Perubahan dalam commit lokal | PASS | Milestone di bawah; laporan/roadmap disimpan dalam commit dokumentasi penutup |

Runtime aktual: Laravel 13.37.0; PHP 8.4.26; Node 22.23.3; PostgreSQL 17.11; Redis 7.4.11; Nginx 1.28.2. Dependency frontend mengikuti npm lockfile (Vue 3.5.44, Vite 8.3.4, Vitest 5.0.5). [Source match](../testing/evidence/phase-1-source-match.txt) membandingkan file runtime penting di container dengan workspace yang diuji.

Semua runtime non-root: backend/frontend UID1000, Nginx UID101, PostgreSQL UID70, Redis UID999. Hanya Nginx publish `127.0.0.1:18080`; dependency tidak publish host port. Volume lama/aplikasi lain tidak dihapus atau diubah.

Build sempat gagal karena ownership /app; sudah diperbaiki dan final build berhasil. Detail masalah dan koreksi ada di [resolved issues](../testing/evidence/phase-1-resolved-issues.md); [final build output](../testing/evidence/phase-1-build-final.txt). Tidak ada acceptance criterion yang masih FAIL/BLOCKED pada akhir Phase 1.

## Commit lokal

- `ec674bb`: preservasi dokumen Phase 0 asli.
- `edfaec3`: independent Phase 0 baseline.
- `daf0f40`: Vue foundation; 3 tests dan build berhasil.
- `4cf0a1d`: backend foundation dengan unit/feature tests PASS di PHP8.4.
- `8fa156c`: Compose foundation, konfigurasi final dan evidence pengujian integrasi PASS.
- Commit penutup menyimpan laporan ini dan pembaruan roadmap; lihat `git log -1 --oneline` untuk hash commit yang memuat laporan (hash diri sendiri tidak ditanamkan dalam file). Identitas commit memakai default lingkungan root <root@secdev>; ini bukan user runtime service atau persetujuan FR.

## Remaining blockers dan batas verifikasi

- Tidak ada blocker foundation tersisa. Build awal lambat dan issue permission sudah diselesaikan; layanan development saat handover tetap berjalan di loopback.
- Template Compose production/staging tidak dibuat pada Phase 1; dev images menyertakan test dependencies dan bukan paket deployment production.
- Seluruh target 37 FR, PRD, glossary, ADR/ERD/dictionary canonical dan tiga ringkasan historis tetap NOT VERIFIED. Tidak menjadi blocker foundation, tetapi menahan desain domain terkait.
- Belum ada browser E2E, UAT klinis, staging/public deployment, uji autentikasi atau queue use case; di luar foundation.

## Rekomendasi Phase 2

Berhenti setelah Phase 1. Sebelum Phase 2, peroleh ekspor/akses canonical yang terbaca, identifikasi ID/AC seluruh FR yang relevan, lengkapi traceability, review logical ERD/dictionary serta putuskan identifier/constraints/lifecycle. Tidak membuat model atau migration domain dari draft kosong. Phase 2 memerlukan persetujuan pengguna berikutnya dan scope yang didukung requirement terverifikasi.
