# SITARA — Independent Project Foundation

Laravel REST API + Vue 3/TypeScript/Vite, PostgreSQL, Redis, Nginx, Docker Compose. Development independen, Git lokal tanpa remote. Seluruh target 37 FR tetap NOT VERIFIED. Tidak ada fitur atau data klinis, model domain, ataupun migration pada foundation ini.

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

Buka `http://127.0.0.1:18080`. Hanya Nginx yang publish port, di 127.0.0.1. Dari komputer lokal gunakan SSH tunnel ke server development, misalnya `ssh -L 18080:127.0.0.1:18080 developer@server`, lalu buka URL loopback lokal. Tidak ada deployment publik/TLS/tunnel publik yang disiapkan.

Backend/frontend disalin ke image agar dependency tidak tertimpa mount. Setelah perubahan source jalankan `docker compose build backend frontend` lalu `docker compose up -d --wait`. Tidak ada startup script yang menjalankan migration. PostgreSQL dan Redis memakai named volumes dengan prefix project `sitara-independent`; tidak berbagi dengan aplikasi lain.

## Endpoint dan konfigurasi

`GET /api/health` melalui Nginx mengembalikan:

```json
{"service":"sitara-api","status":"ok","checks":{"postgres":"ok","redis":"ok"}}
```

HTTP 200 hanya ketika `SELECT 1` PostgreSQL dan PING Redis berhasil. Dependency gagal menghasilkan HTTP 503, status `degraded`, dan check `failed`, tanpa driver error atau password. Endpoint bersifat read-only; tidak membuat tabel atau record. Error API memakai `{"error":{"status":404,"message":"Not Found"}}`, tidak jatuh ke SPA.

Variabel utama: APP_KEY/APP_ENV/APP_DEBUG/APP_URL; DB_CONNECTION/DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD/DB_CONNECT_TIMEOUT; REDIS_CLIENT/REDIS_HOST/REDIS_PORT/REDIS_DB/REDIS_CACHE_DB/REDIS_TIMEOUT/REDIS_READ_TIMEOUT; CACHE_STORE/QUEUE_CONNECTION/SESSION_DRIVER; CORS_ALLOWED_ORIGINS; LOG_CHANNEL/LOG_LEVEL; SITARA_HTTP_PORT. Compose mengunci host dependency ke postgres/redis. Debug default false. Session/cache/queue diarahkan ke Redis tanpa migration tabel. Queue worker dan Sanctum/auth flows ditunda ke fase terkait; konfigurasi queue saja tidak membuktikan job telah diuji.

CORS hanya GET/OPTIONS dan origin development eksplisit, tanpa credentialed auth. Vue menggunakan `/api/health` same-origin. Sanctum, RBAC, cookie auth dan domain modules belum diimplementasikan. Log Laravel berupa JSON ke stderr; health failure hanya mencatat nama dependency. Hindari mencatat payload/secret dalam pengembangan berikutnya.

## Pengujian dan build

```sh
docker compose exec -T backend php artisan test --exclude-group=integration
docker compose exec -T -e FOUNDATION_INTEGRATION=1 backend php artisan test --group=integration
docker compose exec -T frontend npm test
docker compose exec -T frontend npm run build
python3 infrastructure/docker/smoke.py
python3 infrastructure/docker/check-foundation.py
docker compose exec -T backend composer validate --strict
docker compose exec -T backend vendor/bin/pint --test
docker compose exec -T nginx nginx -t
```

Unit/feature tests memalsukan dependency untuk menguji 200/503, sanitasi error dan CORS. Integration test menggunakan dependency Compose sesungguhnya dan memeriksa tidak ada tabel public. Smoke menguji HTTP Nginx ke API dan SPA/module Vite. Build mencakup pemeriksaan TypeScript. Belum ada browser E2E/UAT klinis.

Untuk menjalankan seluruh check di atas dan menyimpan exit code/output ke `docs/testing/evidence/`, gunakan `python3 infrastructure/docker/verify.py`. Jangan commit output yang mengandung secret.

## Operasi lokal dan troubleshooting

```sh
docker compose ps
docker compose logs --tail=100 backend frontend nginx
docker compose stop
```

`stop` mempertahankan data. Jangan memakai `down -v`, prune, reset database, atau menghapus volume. Bila dependency unhealthy, periksa service/log project ini dan konfigurasi lokal tanpa menampilkan password. Jangan mengubah volume aplikasi lain. Bila build dependency gagal, periksa akses registry publik; jangan menghubungkan GitLab internal. Jangan mempublikasikan output `docker compose config` lengkap karena dapat memuat secret; gunakan `--quiet`.

`docker-compose.yml` hanya development. Konfigurasi production/staging dan public deployment belum disiapkan atau diizinkan. Tidak ada perintah migration dalam setup. Jangan memulai Phase 2 tanpa persetujuan.

## Dokumen

- [Laporan Phase 1](docs/reports/independent-phase-1.md)
- [Architecture](docs/architecture/independent-baseline.md)
- [ADR](docs/adr/decision-register.md)
- [Roadmap](docs/reports/development-roadmap.md)
- [Requirement verification](docs/requirements/verification-register.md)
- [Phase 0 dan catatan historis](docs/reports/independent-phase-0.md)
