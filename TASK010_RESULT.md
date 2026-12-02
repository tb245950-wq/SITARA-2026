# TASK 010 — Development Deployment Preparation

**READY_FOR_OPERATOR_REVIEW: YES**

Status: **PREPARED FOR REVIEW; deployment belum disetujui dan tidak dijalankan.**

Tidak ada artisan migrate, build image Docker, compose up/down, restart/reload layanan, perubahan staging/produksi, penggantian akun, atau pemberian role pada database development. Schema setup/teardown dalam pengujian hanya memakai SQLite `:memory:`; pemeriksaan identitas PostgreSQL memakai metadata mock, tanpa koneksi PostgreSQL nyata.

## Changes made

### Image development terpisah

Ditambahkan overlay opt-in `compose.development-images.yaml`, selalu dipasangkan dengan `docker-compose.yml` dan project `sitara-independent`.

- Backend: `sitara-development/backend:${SITARA_DEV_RELEASE}`.
- Frontend: `sitara-development/frontend:${SITARA_DEV_RELEASE}`.
- Release wajib eksplisit; `pull_policy: never` memastikan startup memakai image lokal yang sudah direview/dibangun.
- Overlay tidak mengubah volume, network, PostgreSQL, Redis, Nginx, atau file Compose staging.
- Jangan memakai `docker compose build` base-only: konfigurasi lama masih menghasilkan tag implicit yang juga dirujuk staging. Seluruh perintah operator di bawah menggunakan overlay dan hanya memilih backend/frontend.

Dockerfile development khusus berada di `tools/task010/` dan memakai base image digest serta dependency lockfile yang sama seperti konfigurasi existing. Backend menyalin seluruh source backend, termasuk migration admin/config/guard/audit baru, dan memeriksa keberadaannya saat build. Frontend menyalin seluruh frontend (termasuk task006/task007 yang diimpor router), memeriksa registrasi route dan Node 22, serta menjalankan production build.

Dockerfile-specific `.dockerignore` memakai context allowlist. Session, runtime storage, log, generated config/cache, dependency host, dist host, .env, auth.json/.npmrc, private keys, dump dan SQLite lokal tidak masuk image. Runtime directory backend dibuat kembali dengan user aplikasi yang sudah ada. Original Dockerfile dan root .dockerignore tidak diubah.

`tools/task010/prepare_release.py` membuat manifest hash source working tree, termasuk untracked source, dan tag unik timestamp + digest + random suffix. Tidak mengandalkan HEAD karena working tree dirty. Program tidak menjalankan Docker atau membaca runtime storage/secrets. Manifest untuk review ada di `/tmp/sitara-task010/release-review-final.json`; operator harus membuat ulang setelah source final disetujui.

### Bootstrap role menolak target ambigu

`foundation:grant-system-admin` kini memakai `DevelopmentDatabaseIdentity` dan menolak kecuali seluruh syarat cocok:

- APP_ENV `local`, default connection `pgsql`, host `postgres`, port 5432, configured/actual database `sitara_dev`.
- Marker target `development` dan project `sitara-independent`.
- System identifier cluster development dipatok melalui `SITARA_DEV_PG_SYSTEM_IDENTIFIER`, berasal dari verifikasi operator terhadap container/volume development yang independen.
- Tidak ada DB_URL atau read/write connection override.
- Actual driver PostgreSQL, current_user sesuai user yang dikonfigurasi, server PostgreSQL 17, primary (bukan recovery), dan system identifier sama persis.

Pemeriksaan catalog menggunakan write connection dan fungsi `pg_catalog` yang eksplisit. Identitas diperiksa lagi di dalam transaksi sebelum assignment. Error metadata/driver/assignment ditangani secara generik tanpa mencetak DSN, credential, atau detail account. Target user tetap harus sudah ada dan aktif; role dan audit tetap satu transaksi.

Ditambahkan command **read-only** `foundation:verify-development` untuk preflight operator. Command ini tidak memberi role atau memodifikasi data. Marker/identifier kosong membuat verifikasi gagal tertutup. Staging yang juga memiliki database bernama sitara_dev tidak akan lolos hanya karena nama/host sama.

Bila user database yang ada tidak dapat membaca pg_control_system(), command menolak. Jangan memberikan superuser atau melonggarkan RBAC database sekadar agar pemeriksaan lolos; minta review jalur verifikasi yang sah.

### Audit hanya menyimpan metadata yang diizinkan

Sebelumnya before/after layanan menyalin nama/deskripsi bebas, dan audit pengguna menyalin nama/email. Teks tersebut dapat berisi secret yang ditempel salah tempat.

`AdministrativeAudit` kini membatasi payload berdasarkan entity/action:

- Pengguna: field yang berubah, status, role teknis allowlisted, dan boolean password_changed; tidak ada nama/email/sandi/hash.
- Layanan: field yang berubah dan status; tidak ada nama, deskripsi atau kode bebas yang disalin ke audit.
- Role: kode role allowlisted dan izin teknis allowlisted.
- Bootstrap: role/source literal yang ditetapkan server.
- Entity/action yang tidak didukung ditolak; tidak ada serialization request/header/cookie.

Ini berlaku untuk event baru, bukan penghapusan atau sanitasi retroaktif record lama. Audit tetap transactional dan dashboard tetap menampilkan action/actor/entity/timestamp. Nilai master data di record layanan/pengguna tidak diubah oleh sanitizer audit.

## Security findings and mitigations

| Temuan | Mitigasi/status |
| --- | --- |
| Development/staging merujuk tag image backend/frontend yang sama | Repository image development baru + release unik; tidak retag shared image names; overlay wajib |
| Nama database/host sama tidak membuktikan identitas cluster | Pin system_identifier actual PostgreSQL, marker project/target, primary/version/user checks; gagal tertutup |
| Error CLI dapat memuat detail koneksi | Exception ditangani dengan pesan generik; error asli tidak di-chain ke output |
| Audit menyalin teks bebas | Metadata allowlist, tanpa raw free-text atau secret fields |
| Perlu bukti inactive session via Sanctum | Tes login nyata dan cookie/session guard, tanpa Sanctum::actingAs, membuktikan sesi dicabut setelah deactivation |
| Endpoint bisa memakai izin yang salah | Matrix melepas hanya izin yang diwajibkan sambil memberi izin lain; setiap endpoint tetap menolak |
| Mapping roles.manage yang tidak sah | Tetap memerlukan role System Administrator; tes mapping rogue membuktikan 403 |
| Bearer header menjadi jalur alternatif | Tetap session-only; tes bearer tanpa sesi membuktikan 401 |
| Rollback code lama dapat mengabaikan is_active | Recovery wajib compatibility gate; jangan otomatis menghidupkan image lama yang tidak menegakkan inactive account |
| down() migrasi menghapus role/service/audit | Tidak digunakan untuk rollback development biasa; forward fix / compatible code recovery lebih aman |

Tidak ada clinical permission atau aturan klinis baru. Kode login/CSRF/Sanctum/session/password, model User, dan middleware inactive existing tidak diubah.

## Test results

### Backend

```bash
php backend/vendor/bin/phpunit -c backend/phpunit.xml --exclude-group auth --do-not-cache-result
```

**48 tes terdaftar: 44 lulus, 4 skipped, 221 assertions.**

Tambahan 16 tes mencakup identitas cluster salah meski database sama, marker/URL/host/port/replica overrides, actual user/database/version salah, catalog-error sanitization, refusal bootstrap sebelum koneksi, preflight CLI read-only, Sanctum session deactivation, endpoint permission matrix, secret-free audit termasuk teks bebas, bearer rejection, dan rogue roles.manage.

Tes positive identity hanya memverifikasi metadata mock; tidak menjalankan grant terhadap database nyata. Fixture role dalam suite adalah data sintetis process-local. Tidak mengganti akun development atau menggunakan credential staff/pasien nyata.

Empat skipped memerlukan lingkungan integrasi khusus. Group auth lama tidak dijalankan karena membutuhkan PostgreSQL disposable Phase 3. Tes PostgreSQL 17 nyata/Redis session nyata serta actual image builds tidak dilakukan pada task preparation ini. Context operator bahwa backup SHA-256 dan restore rehearsal PostgreSQL 17 sudah berhasil diterima; archive/log tersebut tidak diakses ulang atau diubah dalam TASK 010.

Laravel Pint untuk file PHP terkait dan `git diff --check`: lulus.

### Frontend source utama, Node 22.18.0

```bash
python3 tools/task009/validate_frontend.py \
  --node /tmp/sitara-task008/runtime/node-v22.18.0-linux-x64/bin/node \
  --tool-store /tmp/sitara-task007/frontend
```

- Typecheck aplikasi/konfigurasi: **lulus**.
- Frontend tests: **27 lulus pada 4 file**.
- Production build: **lulus**, 68 modul, output `frontend/dist`.
- Tool store/manifest sesuai package lock; source yang dibangun adalah repository utama. Cache berada di /tmp, tanpa perubahan permission protected node_modules.
- Pemeriksaan 6 referensi HTML/CSS dan 4 font lokal: lulus, tanpa asset eksternal wajib yang ditemukan.

### Compose/image preparation

`docker compose config --format json` divalidasi tanpa menghubungi daemon atau mencetak secrets. Identifier dummy hanya dipakai untuk interpolasi static test, tidak untuk koneksi PostgreSQL.

- Project development, image namespaces/tag, source build context, Dockerfile khusus, marker environment, volume development, dan pull_policy diverifikasi.
- Release atau cluster identifier kosong menolak render Compose.
- Belum ada image dibangun atau pemeriksaan isi image nyata. Dockerfile memuat assertions agar source yang hilang menggagalkan build operator nanti.

## Migration readiness

Migration existing tidak diubah:

`backend/database/migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php`

SHA-256: `3d58a5fb44d08f7dd3472d28e06493820013b4dc16151409b78dc28719978e32`.

Dependency: schema users/auth sudah ada (id, email, password, permissions, timestamps), tabel migrations Laravel tersedia untuk pencatatan. Up menambah name/is_active, role/assignment, service master, audit; tidak menulis password/legacy permissions, tidak membuat akun atau memberi role otomatis. Lima layanan awal hanya master data teknis.

Existing user mendapat name kosong dan is_active=true untuk mempertahankan perilaku autentikasi lama. Review ini tidak menyatakan semua akun telah ditinjau oleh pemilik sistem. Penambahan kolom/index/FK memerlukan lock PostgreSQL; jadwalkan window development dan pastikan tidak ada task admin/migration lain.

Down menghapus semua tabel role/assignment/service/audit serta kolom baru. Sesudah modul dipakai, down kehilangan data administratif dan audit. Jangan memakai rollback/fresh/reset sebagai recovery normal. Tes schema compatibility/down-up SQLite existing tetap lulus; rehearsal pada PostgreSQL disposable yang memuat snapshot development diperlukan sebelum persetujuan eksekusi.

## Deployment commands — HANYA SETELAH PERSETUJUAN OPERATOR

**Semua perintah pada bagian berikut adalah usulan untuk review. Tidak dijalankan pada TASK 010. Jangan deploy sebelum operator menyetujui source, manifest, backup, identitas target, migration rehearsal, dan recovery gate.**

### A. Pin release, target dan bukti recovery

```bash
cd /home/sec0/SITARA-BACKUP
python3 tools/task010/prepare_release.py > /tmp/sitara-task010-approved-release.json
export SITARA_DEV_RELEASE="$(python3 -c 'import json; print(json.load(open("/tmp/sitara-task010-approved-release.json"))["release"])')"
dcdev() { docker compose -p sitara-independent -f docker-compose.yml -f compose.development-images.yaml "$@"; }
```

Operator memeriksa container/volume PostgreSQL development aktual terhadap bukti isolasi yang sudah ada. Ambil system identifier dari service PostgreSQL yang sudah diverifikasi tersebut, bukan menyalin dari target backend yang belum dipercaya:

```bash
docker compose -p sitara-independent -f docker-compose.yml exec -T postgres sh -eu -c 'exec psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -XAt -v ON_ERROR_STOP=1 -c "SELECT system_identifier::text FROM pg_catalog.pg_control_system()"'
export SITARA_DEV_PG_SYSTEM_IDENTIFIER='<identifier-numerik-development-yang-diverifikasi>'
dcdev config --quiet
dcdev config --images
dcdev ps
```

Ganti placeholder dengan hasil aktual yang diverifikasi. Jangan menggunakan identifier dummy dari static tests. Simpan backup path, checksum, restore log, nama volume/cluster, source manifest, image IDs dan timestamp ke catatan operator. Pastikan backup masih mencakup state sebelum aktivasi; jika ada perubahan sejak snapshot, buat backup development baru sesuai prosedur yang disetujui. Tidak ada perubahan staging.

Simpan image IDs running sebelum build/update, tanpa dump environment:

```bash
SITARA_OLD_BACKEND_ID="$(docker inspect --format '{{.Image}}' "$(dcdev ps -q backend)")"
SITARA_OLD_FRONTEND_ID="$(docker inspect --format '{{.Image}}' "$(dcdev ps -q frontend)")"
export SITARA_ROLLBACK_RELEASE="rollback-$SITARA_DEV_RELEASE"
docker image tag "$SITARA_OLD_BACKEND_ID" "sitara-development/backend:$SITARA_ROLLBACK_RELEASE"
docker image tag "$SITARA_OLD_FRONTEND_ID" "sitara-development/frontend:$SITARA_ROLLBACK_RELEASE"
```

Tag recovery baru tidak memindahkan/mengubah shared tags staging. Catatan penting: menyimpan image lama bukan bukti image tersebut aman dipakai dengan inactive accounts/schema baru. Luluskan compatibility gate sebelum memilih code rollback; jika tidak, gunakan maintenance + forward fix.

### B. Build image baru tanpa menyentuh container berjalan

Pastikan kedua release tag baru belum ada; bila sudah ada, buat release baru, jangan overwrite tag:

```bash
if docker image inspect "sitara-development/backend:$SITARA_DEV_RELEASE" >/dev/null 2>&1; then echo 'STOP: backend tag exists'; exit 1; fi
if docker image inspect "sitara-development/frontend:$SITARA_DEV_RELEASE" >/dev/null 2>&1; then echo 'STOP: frontend tag exists'; exit 1; fi
dcdev build backend frontend
docker image inspect --format '{{.Id}}' "sitara-development/backend:$SITARA_DEV_RELEASE"
docker image inspect --format '{{.Id}}' "sitara-development/frontend:$SITARA_DEV_RELEASE"
```

Perintah tersebut memakai Dockerfile baru dan tidak me-retag sitara-independent-backend/frontend:latest. Jangan build service nginx/postgres/redis atau project staging.

Verifikasi isi dan read-only target preflight pada image baru:

```bash
dcdev run --rm --no-deps -T backend php -l app/Foundation/Admin/DevelopmentDatabaseIdentity.php
dcdev run --rm --no-deps -T backend php -l app/Foundation/Admin/AdministrativeAudit.php
dcdev run --rm --no-deps -T backend php -l database/migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php
dcdev run --rm --no-deps -T backend php artisan route:list --path=api/admin --except-vendor
dcdev run --rm --no-deps -T backend php artisan foundation:verify-development
dcdev run --rm --no-deps -T backend php artisan test --filter=DevelopmentDatabaseIdentityTest
dcdev run --rm --no-deps -T frontend npm run typecheck
dcdev run --rm --no-deps -T frontend npm test
```

Jika identity preflight gagal, hentikan; jangan melewati guard atau memberikan privilege DB baru secara ad hoc. Jika image test gagal, jangan update layanan. Source dan hashes harus tetap sesuai manifest; bila ada perubahan, ulangi review/tag/build.

### C. Rehearsal PostgreSQL disposable dan review migration SQL

Setelah persetujuan operator untuk rehearsal, gunakan database disposable kosong baru, bukan development/staging:

```bash
SITARA_TEST_DB="sitara_p6_$(openssl rand -hex 6)"
docker compose -p sitara-independent -f docker-compose.yml exec -T postgres sh -eu -c 'exec createdb -U "$POSTGRES_USER" --template=template0 "$1"' task010 "$SITARA_TEST_DB"
dcdev run --rm --no-deps -T -e DB_DATABASE="$SITARA_TEST_DB" -e DB_URL= -e SITARA_ADMIN_DISPOSABLE_DATABASE="$SITARA_TEST_DB" backend php artisan test --filter=TechnicalAdminTest
```

Tes memakai guard database kosong, DDL transaksional dan rollback hanya pada disposable tersebut. Jangan menjalankannya dengan SITARA_ADMIN_DISPOSABLE_DATABASE=sitara_dev. Regression auth lama memerlukan disposable Phase 3 melalui prosedur repository, bukan group auth pada development.

Konfirmasi backup/restore snapshot development yang tepat. Bila perlu ulangi restore hanya ke disposable baru:

```bash
python3 infrastructure/database/manage.py restore-disposable --archive .backups/<backup-development-yang-sudah-diverifikasi>.dump
```

Jangan restore ke database aktif. Catat hasil rehearsal, review dependencies/locks serta SQL:

```bash
dcdev run --rm --no-deps -T backend php artisan foundation:verify-development
dcdev run --rm --no-deps -T backend php artisan migrate:status --path=database/migrations/admin
dcdev run --rm --no-deps -T backend php artisan migrate --path=database/migrations/admin --pretend --force --no-interaction
```

### D. Aktivasi development yang disetujui

Hanya setelah semua gate di atas lulus dan window development disetujui. Perintah berikut tidak dijalankan pada task ini:

```bash
dcdev run --rm --no-deps -T backend sh -eu -c 'php artisan foundation:verify-development && php artisan migrate --path=database/migrations/admin --force --no-interaction'
dcdev run --rm --no-deps -T backend php artisan migrate:status --path=database/migrations/admin
dcdev up -d --no-deps --no-build backend frontend
dcdev exec -T nginx nginx -t
dcdev exec -T nginx nginx -s reload
dcdev ps
```

Reload Nginx development terkait diperlukan untuk memperbarui resolusi upstream setelah container backend/frontend berganti IP; bukan restart service lain. Jika operator menggunakan skema routing yang berbeda, review langkah resolusi yang sesuai sebelum eksekusi. Tidak ada down, -v, volume deletion, image prune, restart database, atau staging update.

### E. Verifikasi setelah deployment

```bash
curl --fail --silent --show-error https://dev.sitaradev.my.id/api/health
curl --silent --show-error --output /dev/null --write-out '%{http_code}\n' -H 'Accept: application/json' https://dev.sitaradev.my.id/api/auth/user
curl --silent --show-error --output /dev/null --write-out '%{http_code}\n' -H 'Accept: application/json' https://dev.sitaradev.my.id/api/admin/users
```

Tanpa sesi, auth/admin API diharapkan 401 dari aplikasi; 403 dari edge yang belum dijelaskan tidak membuktikan RBAC aplikasi. Kemudian gunakan hanya akun sintetis existing yang telah disetujui untuk verifikasi login, dashboard counts aktual, staf create/edit/nonaktif/aktif, role permission, layanan create/edit/nonaktif, audit, mobile, logout/session expiry; staf tanpa izin harus mendapat 403 dari API.

Tidak ada provisioning/penggantian akun atau grant role dalam runbook ini. Bila belum ada akun sintetis dengan akses yang diperlukan, persetujuan assignment/provisioning adalah pekerjaan terpisah. Jangan memakai credential JMC nyata atau menyisipkan sandi/token ke laporan/log/command history. `foundation:grant-system-admin` sudah diperkeras tetapi **tidak dieksekusi** pada TASK 010.

## Rollback and recovery procedure

1. **Build/preflight gagal:** hentikan; container berjalan tidak perlu diubah. Simpan bukti, perbaiki source, buat tag baru. Jangan menimpa shared tags atau menghapus image lama.
2. **Migration gagal:** hentikan update container. Periksa state/migrations log dengan operator. PostgreSQL biasanya mendukung transactional DDL untuk migration ini, tetapi jangan menganggap partial state mustahil tanpa memeriksa hasil aktual. Jangan migrate:fresh/reset/down otomatis.
3. **Post-deploy gagal tanpa kebutuhan undo schema:** gunakan image recovery hanya jika terbukti kompatibel dengan schema aditif serta tetap memblokir inactive accounts dan menjaga izin. Migration tetap dipertahankan, termasuk audit.
4. **Image lama tidak kompatibel atau tidak jelas:** pertahankan image hardened saat ini dalam maintenance, lakukan forward fix dengan tag baru. Jangan menghidupkan auth lama yang dapat mengabaikan is_active.

Perintah maintenance/recovery hanya untuk operator setelah persetujuan, pada development:

```bash
# Stop application access while investigating; do not run at preparation time.
dcdev exec -T backend php artisan down --retry=60

# ONLY if the saved image pair passed schema/auth/inactive-account compatibility review:
export SITARA_DEV_RELEASE="$SITARA_ROLLBACK_RELEASE"
dcdev up -d --no-deps --no-build backend frontend
dcdev exec -T nginx nginx -t
dcdev exec -T nginx nginx -s reload
```

Maintenance file berada di writable layer container; jangan mengasumsikan status down akan bertahan setelah recreate. Operator harus mengendalikan window akses dan memverifikasi state sebelum membukanya kembali. Bila memperbaiki image saat ini tanpa recreate, buka akses hanya setelah validasi melalui `dcdev exec -T backend php artisan up`.

5. **Pemulihan data:** jangan menjalankan down() admin karena menghapus audit/role/service, dan jangan restore backup ke database aktif secara otomatis. Restore terlebih dahulu ke disposable, verifikasi checksum/schema/counts, identifikasi write sesudah backup, lalu buat keputusan recovery terpisah dengan pemilik sistem dalam maintenance window. Tidak disediakan perintah drop/overwrite live database.
6. Setelah recovery, ulangi preflight identity, health, login, inactive-session denial, endpoint 401/403, dan audit checks; pastikan image IDs staging/shared tags tidak berubah.

## Files changed

Updated (perubahan terarah pada pekerjaan sebelumnya):

- `backend/routes/console.php`
- `backend/app/Foundation/Admin/TechnicalAccess.php`
- `backend/tests/Feature/TechnicalAdminTest.php`

Added:

- `compose.development-images.yaml`
- `backend/config/admin_deployment.php`
- `backend/app/Foundation/Admin/DevelopmentDatabaseIdentity.php`
- `backend/app/Foundation/Admin/AdministrativeAudit.php`
- `backend/tests/Feature/DevelopmentDatabaseIdentityTest.php`
- `tools/task010/backend.Dockerfile`
- `tools/task010/backend.Dockerfile.dockerignore`
- `tools/task010/frontend.Dockerfile`
- `tools/task010/frontend.Dockerfile.dockerignore`
- `tools/task010/prepare_release.py`
- `TASK010_RESULT.md`

536 file baseline diperiksa: hanya tiga file existing di atas berubah, 533 lainnya identik, tidak ada file existing hilang. Original Compose/staging config, migration admin, frontend source, lockfiles, dan seluruh unrelated modified/untracked work dipertahankan. Generated frontend/dist adalah hasil build lokal, bukan image/service deployment.

## Remaining blockers / approval gates

- Actual image build/content checks dan container tests belum dijalankan: sengaja menunggu persetujuan operator.
- PostgreSQL 17 identity query dengan role database aktual dan rehearsal migrasi snapshot belum diuji pada TASK 010; tidak mengasumsikan akses pg_control_system tersedia.
- Evidence backup/restore yang sudah berhasil perlu dilampirkan operator dan dicocokkan dengan snapshot/volume/cluster saat eksekusi.
- Protected node_modules host tetap tidak writable; validasi memakai tool store lockfile yang sama. Container build memakai user node dan npm ci yang writable sesuai Dockerfile.
- Shared-tag default Compose masih ada untuk kompatibilitas existing. Overlay development wajib; jangan memakai base-only build/update.
- Live authenticated E2E tidak dijalankan; akun sintetis/akses yang diperlukan harus sudah disetujui tanpa memberi role dalam task preparation.
- Image recovery lama belum dibuktikan aman untuk is_active; compatibility gate atau maintenance/forward fix wajib.

**READY_FOR_OPERATOR_REVIEW: YES** berarti code/config/runbook siap direview, **bukan** izin deploy atau klaim seluruh runtime deployment gate sudah lulus. Berhenti setelah TASK 010; menunggu persetujuan operator sebelum tindakan deployment.
