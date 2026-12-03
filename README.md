# SITARA — Independent Project Foundation

Laravel REST API + Vue 3/TypeScript/Vite, PostgreSQL, Redis, Nginx, Docker Compose. Development independen, Git lokal tanpa remote. Seluruh target 37 FR tetap NOT VERIFIED. Tidak ada fitur/data klinis atau model domain. Phase 2 menyediakan framework failed_jobs; Phase 3 menambahkan users/authentication dan security audit tanpa tabel domain klinis.

## Prasyarat

Docker Engine dengan Compose v2+, Python 3 (stdlib), Git, koneksi ke registry image dan package publik. PHP/Composer/Node host tidak diperlukan. Jalankan perintah dari root workspace. Docker daemon memerlukan izin akun; proses aplikasi dalam container berjalan non-root. Port loopback 18080 harus kosong. Alokasi disk dan RAM harus cukup untuk build PHP/Node.

## Setup dari kondisi bersih

```sh
python3 infrastructure/docker/setup.py
docker compose config --quiet
docker compose build
docker compose up -d --wait --wait-timeout 180
docker compose ps
python3 infrastructure/docker/smoke.py
```

Setup membuat `.env` mode 0600 dengan APP_KEY dan password DB acak. File yang sudah ada tidak ditimpa. Jangan commit `.env` atau menyalin kredensial ke laporan. `.env.example` hanya template tanpa secret. Untuk port berbeda, ubah SITARA_HTTP_PORT, APP_URL, CORS_ALLOWED_ORIGINS di `.env` secara konsisten dan berikan SITARA_HTTP_PORT ke smoke script. Password DB harus tetap sama selama volume dipakai; perubahan `.env` tidak merotasi password volume PostgreSQL yang sudah ada.

Untuk membuat akun login lokal admin klinik, terapis, dan psikolog dengan password pilihan masing-masing developer, ikuti [panduan provisioning akun development](docs/security/development-test-account-provisioning.md). Password akun tidak dibagikan lewat Git.

Buka `http://127.0.0.1:18080`. Hanya Nginx yang publish port, di 127.0.0.1. Dari komputer lokal gunakan SSH tunnel ke server development, misalnya `ssh -L 18080:127.0.0.1:18080 developer@server`, lalu buka URL loopback lokal. Tidak ada deployment publik/TLS/tunnel publik yang disiapkan.

Backend/frontend disalin ke image agar dependency tidak tertimpa mount. Setelah perubahan source jalankan `docker compose build backend frontend` lalu `docker compose up -d --wait`. Tidak ada startup script yang menjalankan migration. PostgreSQL dan Redis memakai named volumes dengan prefix project `sitara-independent`; tidak berbagi dengan aplikasi lain.

## Endpoint dan konfigurasi

`GET /api/health` melalui Nginx mengembalikan:

```json
{"service":"sitara-api","status":"ok","checks":{"postgres":"ok","redis":"ok"}}
```

HTTP 200 hanya ketika `SELECT 1` PostgreSQL dan PING Redis berhasil. Dependency gagal menghasilkan HTTP 503, status `degraded`, dan check `failed`, tanpa driver error atau password. Endpoint bersifat read-only; tidak membuat tabel atau record. Error API memakai `{"error":{"status":404,"message":"Not Found"}}`, tidak jatuh ke SPA.

Variabel utama: APP_KEY/APP_ENV/APP_DEBUG/APP_URL; DB_CONNECTION/DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD/DB_CONNECT_TIMEOUT; REDIS_CLIENT/REDIS_HOST/REDIS_PORT/REDIS_DB/REDIS_CACHE_DB/REDIS_TIMEOUT/REDIS_READ_TIMEOUT; CACHE_STORE/QUEUE_CONNECTION/SESSION_DRIVER; CORS_ALLOWED_ORIGINS; LOG_CHANNEL/LOG_LEVEL; SITARA_HTTP_PORT. Compose mengunci host dependency ke postgres/redis. Debug default false. Session/cache/queue diarahkan ke Redis tanpa migration tabel. Queue worker tetap ditunda; Sanctum SPA authentication tersedia pada Phase 3. Konfigurasi queue saja tidak membuktikan job telah diuji.

CORS GET/POST/OPTIONS memakai origin development eksplisit dan credentials. Vue memakai Sanctum SPA same-origin dengan sesi Redis dan CSRF, Pinia serta route guards. Gate permission technical default deny tersedia; role klinis dan domain modules belum ditetapkan. Log Laravel berupa JSON ke stderr; health failure hanya mencatat nama dependency. Hindari mencatat payload/secret dalam pengembangan berikutnya.

## Pengujian dan build

```sh
docker compose exec -T backend php artisan test --exclude-group=integration --exclude-group=database --exclude-group=auth
docker compose exec -T -e FOUNDATION_INTEGRATION=1 backend php artisan test --group=integration
docker compose exec -T frontend npm test
docker compose exec -T frontend npm run build
python3 infrastructure/docker/smoke.py
python3 infrastructure/docker/check-foundation.py
docker compose exec -T backend composer validate --strict
docker compose exec -T backend vendor/bin/pint --test
docker compose exec -T nginx nginx -t
```

Unit/feature tests memalsukan dependency untuk menguji 200/503, sanitasi error dan CORS. Integration test menggunakan dependency Compose sesungguhnya dan memeriksa public schema hanya berisi tabel framework/auth yang disetujui (atau baseline kosong/Phase 2). Smoke menguji HTTP Nginx ke API dan SPA/module Vite. Build mencakup pemeriksaan TypeScript. Belum ada browser E2E/UAT klinis.

Untuk menjalankan seluruh check di atas dan menyimpan exit code/output ke `docs/testing/evidence/`, gunakan `python3 infrastructure/docker/verify.py`. Jangan commit output yang mengandung secret.

## Phase 2 — database foundation

Baca [conventions](docs/architecture/database-conventions.md), [ADR database](docs/adr/IND-012-database-foundation.md), dan [prosedur lengkap](docs/database/development-operations.md).

```sh
python3 infrastructure/database/manage.py audit
python3 infrastructure/database/manage.py rehearse
# Hanya satu kali pada sitara_dev yang benar-benar kosong:
python3 infrastructure/database/manage.py migrate-dev
python3 infrastructure/database/manage.py backup-dev
# Gunakan path archive yang dicetak perintah backup:
python3 infrastructure/database/manage.py restore-disposable --archive .backups/NAMA_DARI_OUTPUT.dump
python3 infrastructure/docker/verify.py --phase phase-2
```

Database development workspace ini sudah menjalani migration framework Phase 2. Jangan menjalankan migrate-dev lagi pada database tersebut: guard akan menolak database nonempty. Dari kondisi baru, API health tetap bekerja sebelum migration; jalankan rehearsal dan guarded migration hanya bila setup foundation database diperlukan.

Rehearse membuat database disposable baru (tidak menghapus/menggunakan ulang database yang sudah ada), menjalankan tiga integrity tests, rollback/remigrate, dan backup/restore data sintetis. Archive mode0600 di .backups diabaikan Git/Docker context. Restore selalu ke database baru, bukan menimpa development. Disposable database/archives dipertahankan untuk evidence, tanpa cleanup otomatis. Tidak ada volume yang dihapus.

`foundation:migrate` memerlukan APP_ENV=local, driver pgsql, host postgres dan nama sitara_dev. Default PostgreSQL koneksi UTC; role bootstrap development masih superuser, belum konfigurasi production least privilege. Queue failed_jobs adalah metadata framework, bukan fitur notifikasi atau workflow klinis; worker belum ditambahkan.

## Operasi lokal dan troubleshooting

```sh
docker compose ps
docker compose logs --tail=100 backend frontend nginx
docker compose stop
```

`stop` mempertahankan data. Jangan memakai `down -v`, prune, reset database, atau menghapus volume. Bila dependency unhealthy, periksa service/log project ini dan konfigurasi lokal tanpa menampilkan password. Jangan mengubah volume aplikasi lain. Bila build dependency gagal, periksa akses registry publik; jangan menghubungkan GitLab internal. Jangan mempublikasikan output `docker compose config` lengkap karena dapat memuat secret; gunakan `--quiet`.

`docker-compose.yml` hanya development. Konfigurasi production/staging dan public deployment belum disiapkan atau diizinkan. Setup aplikasi tidak menjalankan migration otomatis. Migration framework memakai prosedur Phase 2; auth memakai prosedur Phase 3 di bawah. Phase 4 diotorisasi untuk requirements recovery dan desain dengan implementation gate; Phase 5 belum diotorisasi.

## Phase 3 — SPA authentication dan security

Lihat [prosedur keamanan](docs/security/authentication.md) dan [IND-013](docs/adr/IND-013-spa-security.md). Login `/login`, logout, restorasi sesi dan route guard tersedia. Endpoint: GET `/sanctum/csrf-cookie`, POST `/api/auth/login`, GET `/api/auth/user`, POST `/api/auth/logout`; audit GET `/api/security/audit` default deny. Tidak ada registrasi publik atau kredensial default. Akun dummy dibuat hanya dalam disposable test dengan sandi acak.

```sh
python3 infrastructure/database/phase3.py rehearse
# Hanya upgrade additive baseline Phase 2 yang sudah direview; backup otomatis:
python3 infrastructure/database/phase3.py migrate-dev
python3 infrastructure/docker/verify.py --phase phase-3
```

Workspace ini sudah menjalani upgrade; jangan menjalankan migrate-dev lagi (guard menolak). Rehearsal menguji migration/rollback hanya disposable, auth tests dan HTTP/Redis session replay; credentials tidak dicetak. Semua regression unit/feature mengecualikan group auth karena group tersebut memerlukan database disposable. Evidence Phase 1/2 tetap dipertahankan.

HTTP loopback memakai cookie host-only, SameSite=Lax, Secure=false, session HttpOnly. Secure=true wajib untuk HTTPS setelah review topologi. Ubah SANCTUM_STATEFUL_DOMAINS bersama APP_URL/CORS ketika mengganti port. Tidak ada trusted HTTP proxies. Audit hanya metadata teknis; Gate security.audit.read harus diberikan eksplisit server-side. Draft retention 90 hari melalui command manual `security:prune-audit`, belum dijadwalkan. Semua 37 FR tetap NOT VERIFIED untuk acceptance implementasi.

## Phase 4 — requirements recovery dan bounded design

Status **PARTIAL/BLOCKED**: Notion berhasil dibaca, tepat 37 FR unik dan detailnya dipulihkan ke [local register](docs/requirements/verification-register.md), [CSV](docs/requirements/requirements-inventory.csv), [RTM](docs/requirements/traceability.md) dan [snapshot sumber](docs/requirements/sources/README.md). Status canonical tetap asli: 18 Supported/Active, 14 Requires Refinement, 5 Blocked by Validation; ini bukan test PASS. Acceptance lokal seluruh 37 FR tetap NOT VERIFIED.

[Desain Patient Identity/Intake](docs/design/patient-identity-intake.md), [ERD](docs/database/logical-erd-draft.md), [dictionary](docs/database/data-dictionary-draft.md) dan [18 planned cases](docs/testing/patient-identity-intake-cases.md) tersedia sebagai draft untuk review. [Open decisions](docs/requirements/open-decisions.md) mencatat matching/re-register, field/consent, akses pasien, privacy/retention dan approval desain. Tidak ada migration/model/API/frontend klinis karena Phase 4C gate belum terpenuhi. Tidak ada Notion write, GitLab internal, data nyata atau Phase 5. Lihat [laporan Phase 4](docs/reports/independent-phase-4.md).

## Dokumen

- [Phase 4B decision package — REVIEW READY, implementation NO-GO](docs/reviews/phase-4b-decision-package.md)
- [Figma reference audit — BLOCKED pending source access/exports](docs/frontend/figma-screen-inventory.md)
- [Laporan Phase 4](docs/reports/independent-phase-4.md)
- [Laporan Phase 3](docs/reports/independent-phase-3.md)
- [Laporan Phase 2](docs/reports/independent-phase-2.md)
- [Laporan Phase 1](docs/reports/independent-phase-1.md)
- [Architecture](docs/architecture/independent-baseline.md)
- [ADR](docs/adr/decision-register.md)
- [Roadmap](docs/reports/development-roadmap.md)
- [Requirement verification](docs/requirements/verification-register.md)
- [Phase 0 dan catatan historis](docs/reports/independent-phase-0.md)
