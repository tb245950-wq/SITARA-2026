# TASK 009 — FOUNDATION INTEGRATION & DEVELOPMENT ACTIVATION

Status: **PARTIAL**.

**Integrasi source utama, typecheck, frontend tests, production build Node 22, dan browser smoke lokal sudah berhasil. Aktivasi PostgreSQL dan deployment VPS belum dijalankan karena akses Docker/database/backup tetap terblokir.** Aplikasi pada URL development belum dapat dinyatakan lulus authenticated E2E.

## Perubahan source utama

Instruksi AGENTS.md/backend/AGENTS.md serta laporan TASK 006–008 telah dibaca. Git kini dapat dipakai dan tiga file target writable. Sebelum perubahan, status Git dan hash 534 file tracked/untracked non-ignored disimpan di `/tmp/sitara-task009`.

Patch `frontend/task007/navigation.patch` cocok dengan SHA-256 sumber terkini, dry-run lulus, kemudian diterapkan langsung dengan utility yang sudah ada. Tidak ada konflik atau force overwrite.

| File diubah | Hasil |
| --- | --- |
| frontend/src/router.ts | Empat route admin terdaftar; pemeriksaan izin backend dijalankan setelah guard sesi lama |
| frontend/src/components/AppSidebar.vue | Menu administrasi teknis dan kontrol menu mobile terintegrasi ke sidebar lama |
| frontend/src/views/Home.vue | Navigasi administrasi teknis tersedia pada beranda sesuai izin |

Login, App.vue, main.ts, auth store, desain/layout, sesi/CSRF, dan perubahan sebelumnya dipertahankan. Tidak ada aplikasi admin kedua. Komponen foundation TASK 006–008 kini diimpor/dibundel oleh router aplikasi utama. Route admin: `/admin/dashboard`, `/admin/users`, `/admin/services`, `/admin/roles`.

Hash sesudah pengujian membuktikan hanya tiga file tersebut yang berubah dari baseline; 531 file baseline lainnya tetap identik dan tidak ada file baseline hilang. Tidak menjalankan reset, clean, checkout, commit, atau perubahan Git safety.

## Build environment dan pemulihan independen

- PHP host: **8.4.26**; Laravel installed/locked: **13.37.0**.
- Node pengujian: **22.18.0**, runtime resmi terverifikasi dari TASK 008; Node sistem tidak diganti.
- Dependency sesuai lockfile: Vue 3.5.44, TypeScript 6.0.3, Pinia 4.1.0, Vue Router 5.4.0. Tidak mengubah package.json, package-lock.json, composer.lock, atau versi dependency.
- `frontend/node_modules` dan cache lamanya masih dimiliki nobody:nogroup, tidak writable dan tidak lengkap. Ini terpisah dari source frontend yang sudah writable.

Ditambahkan `tools/task009/validate_frontend.py`. Utility ini menjalankan compiler/test/bundler terhadap **source repository utama**, bukan source copy, dengan tool store lengkap yang writable dan cocok byte-per-byte dengan package.json/package-lock.json utama. Versi direct dependencies diperiksa terhadap lockfile. Module resolution dan lokasi cache dikonfigurasi hanya untuk proses build/test menggunakan opsi resmi tooling. Tidak mengganti, memindahkan, atau mengubah permission protected node_modules.

Perintah yang berhasil:

```bash
python3 tools/task009/validate_frontend.py \
  --node /tmp/sitara-task008/runtime/node-v22.18.0-linux-x64/bin/node \
  --tool-store /tmp/sitara-task007/frontend
```

Tool store berasal dari npm ci TASK 007 dan digunakan hanya untuk dependency/tooling; source dibaca dari `/home/sec0/SITARA-BACKUP/frontend`. Cache/config sementara pengujian sukses: `/tmp/sitara-task009-check-7d1m1vhs`.

**Build berhasil berada di repository utama: `frontend/dist`.** File HTML, asset, font, dan chunk di dalamnya dibundel lokal. Output build tidak di-commit.

Catatan: keberhasilan ini melalui utility validasi dengan tool store eksplisit. Instalasi node_modules host dan default cache npm scripts belum diperbaiki ownership-nya; tidak diklaim bahwa `npm run build` tanpa konfigurasi tersebut sudah pulih. Operator dapat memakai container user node atau dependency store lengkap yang writable untuk build standar.

## Hasil tests/build

| Pemeriksaan | Hasil |
| --- | --- |
| Backend unit/feature/RBAC pada source utama | **28 lulus, 4 skipped, 160 assertions**; 32 tes terdaftar |
| Laravel Pint foundation/migrasi/tes terkait | Lulus |
| Route admin backend | 10 route terdaftar |
| TypeScript aplikasi utama, halaman admin, dan konfigurasi Vite | Lulus dengan Node 22 |
| Frontend tests source utama | **27 lulus, 4 file** |
| Production build source utama | **Lulus**, 68 modul, lazy-loaded admin dalam aplikasi SITARA |
| Git diff --check | Lulus |
| Pemeriksaan asset offline | 6 referensi HTML/CSS dan 4 font lokal lulus |

Backend dijalankan melalui:

```bash
php backend/vendor/bin/phpunit -c backend/phpunit.xml --exclude-group auth --do-not-cache-result
```

Container PHP tidak dapat digunakan karena Docker ditolak, sehingga hasil di atas adalah PHP host. Group auth lama yang membutuhkan PostgreSQL disposable Phase 3 tidak dijalankan. Empat skipped memerlukan kondisi integrasi khusus. Otorisasi, login/logout, akun nonaktif, CSRF, invalidasi sesi, audit rollback, layanan/dashboard, dan kompatibilitas migrasi diuji oleh suite foundation yang berjalan. Tidak mengklaim regression PostgreSQL lengkap telah lulus.

## Browser smoke dan integrasi API

Dijalankan dengan hasil build utama:

```bash
python3 -u tools/task007/browser_smoke.py --dist /home/sec0/SITARA-BACKUP/frontend/dist
```

Firefox headless nyata, backend Laravel source utama, database/session/akun **sintetis SQLite disposable**. Tidak memakai database development/staging/produksi atau mock API.

Semua langkah lulus:

- Login melalui form lama, protected redirect, dashboard API dan sidebar terintegrasi.
- Create/edit/nonaktif/aktif kembali staf melalui form; staf tersebut dapat login setelah diaktifkan kembali.
- Create/edit/nonaktif layanan melalui form; penghapusan operasional tetap berupa deaktivasi sesuai scope foundation.
- Perubahan izin teknis role dipersist dan dibaca kembali melalui API.
- Audit user.created/user.updated/service.created/service.updated/role.updated ditemukan.
- Tampilan desktop/mobile, tombol menu mobile, dan tidak ada overflow horizontal halaman.
- Logout; navigasi admin disembunyikan untuk staf biasa; URL langsung ditolak dan API `/api/admin/users` mengembalikan **HTTP 403**.
- Sesi server fixture kedaluwarsa mengarahkan pengguna kembali ke login.

Artifact: `/tmp/sitara-task007-smoke-334f474dc829` (prefix harness lama tetap dipakai), termasuk screenshot desktop/mobile dan trace metode/path/status tanpa cookie, sandi, atau body. Seluruh proses browser/backend/proxy fixture dihentikan setelah tes.

Ini verifikasi lokal terhadap build/source utama, **bukan** authenticated E2E di VPS development.

## Docker, isolasi PostgreSQL, dan backup

Docker Compose CLI v5.6.0 tersedia. `docker compose ps` tetap gagal:

```text
permission denied while trying to connect to the docker API at unix:///var/run/docker.sock
```

Tidak mencoba socket lain, sudo, privilege escalation untuk Docker, atau melemahkan akses daemon. PHP host tidak memiliki pdo_pgsql. `.backups` tetap nobody:nogroup mode 0700 dan tidak dapat dibaca/ditelusuri oleh akun ini.

Konfigurasi Compose diperiksa tanpa mencetak secrets:

| Lingkungan | Project | Database name yang dikonfigurasi | Volume PostgreSQL | Network |
| --- | --- | --- | --- | --- |
| Development | sitara-independent | sitara_dev | sitara-independent_postgres_data | sitara-independent_internal |
| Staging | sitara-staging | sitara_dev | sitara-staging_postgres_data | sitara-staging_internal |

Definisi resource terpisah secara statis. Nama database yang sama dapat berada pada dua cluster terpisah; kesamaan nama bukan bukti database fisik bersama. Sebaliknya, konfigurasi volume terpisah juga belum membuktikan runtime aktual terisolasi. Tidak ada container staging yang diubah.

Belum dapat dibuktikan:

1. Identitas/volume server PostgreSQL development aktual dan pemisahannya dari staging.
2. Database aktual hanya development/nonklinis, tanpa data produksi atau klinis.
3. Backup development terbaru yang recoverable dan hasil restore disposable.
4. Kesiapan rollback image/code deployment serta rehearsal migrasi PostgreSQL.

## Migrasi dan deployment

**Migrasi development: BLOCKED, tidak dijalankan.**
**Deployment development: BLOCKED, tidak dijalankan.**

Source sudah terintegrasi dan build lokal lulus, tetapi prasyarat database/backup/runtime belum terpenuhi. Tidak menjalankan migrate/fresh/reset/rollback development, build/update image Docker, restart container, perubahan DNS/firewall/network, atau perubahan staging/produksi. Tidak memberikan role atau membuat akun pada database development yang belum diverifikasi.

## URL development aktual

`https://dev.sitaradev.my.id` diperiksa anonim melalui `tools/task007/check_development.py`:

| Path | HTTP |
| --- | --- |
| /login | 403 |
| /api/health | 403 |
| /api/auth/user | 403 |
| /api/admin/users | 403 |
| /.env | 403 |

Penyebab penolakan belum ditentukan; tidak diasumsikan berasal dari RBAC aplikasi. Respons terbatas yang diperiksa tidak menunjukkan pola key-value APP_KEY/DB_PASSWORD/DB_USERNAME/APP_ENV; isi respons/cookie tidak dicetak. Ini bukan audit keamanan menyeluruh.

Login terautentikasi dan alur CRUD/RBAC/audit/logout pada URL VPS **belum terverifikasi**. Tidak menebak kredensial atau melemahkan akses untuk melewati 403. Akun/record sintetis hanya dibuat pada fixture lokal yang terisolasi.

## Files changed khusus TASK 009

Diubah:

- `frontend/src/router.ts`
- `frontend/src/components/AppSidebar.vue`
- `frontend/src/views/Home.vue`

Ditambahkan:

- `tools/task009/validate_frontend.py`
- `TASK009_RESULT.md`

Generated/ignored: `frontend/dist` (hasil build). Temporary cache/evidence berada di /tmp. Seluruh perubahan modified/untracked sebelum TASK 009 dipertahankan; pemeriksaan hash baseline dan Git diff tidak menemukan penghapusan atau penimpaan unrelated source.

## Tindakan administrator/operator yang spesifik

Akses source dan Git **sudah selesai**; tidak perlu mengulangi koreksi ACL/Git TASK sebelumnya.

1. **Operator yang memang berwenang mengakses Docker development** menjalankan `docker compose ps` dari `/home/sec0/SITARA-BACKUP`, memeriksa project/volume/network dan identitas container PostgreSQL aktual. Verifikasi pemisahan staging secara read-only. Jangan memberikan akses socket root-equivalent hanya untuk melewati penolakan akun ini.
2. Verifikasi runtime Laravel target `local`, konfigurasi dan identitas database aktual development, serta inventaris schema/data yang hanya teknis/sintetis. `python3 infrastructure/database/manage.py audit` dapat digunakan sesuai guard repository. Jika target/nonklinis tidak terbukti, tetap jangan migrate.
3. Operator backup yang sah membuat archive development dan membuktikan restore ke database disposable baru:

```bash
python3 infrastructure/database/manage.py backup-dev
python3 infrastructure/database/manage.py restore-disposable --archive .backups/<archive-development-yang-baru>.dump
```

Catat checksum dan hasil restore; jangan membagikan dump atau kredensial. Jika guard utilitas menolak schema, hentikan dan review, jangan bypass.

4. Jalankan tes admin pada PostgreSQL disposable kosong bernama `sitara_p6_<12 hex>` dan auth regression pada disposable Phase 3 sesuai panduan TASK006_RESULT.md. Jalankan migrasi aditif, schema check dan rollback hanya pada disposable sebelum aktivasi development.
5. Siapkan image/source sebelumnya sebagai rollback yang tercatat. Build hanya backend/frontend development dari source sekarang; image frontend sudah memakai Node 22 dan user node. Jalankan tests/build container agar jalur runtime deployment juga tervalidasi. Jangan memakai tag/image staging sebagai target pembaruan.
6. **Hanya setelah target, backup, rehearsal dan rollback terbukti**, operator dapat meninjau SQL/status lalu menerapkan migrasi admin ke database development terverifikasi:

```bash
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan migrate:status --path=database/migrations/admin
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan migrate --path=database/migrations/admin --pretend --force --no-interaction
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan migrate --path=database/migrations/admin --force --no-interaction
```

Perintah di atas belum dijalankan pada TASK 009. Nama sitara_dev saja tidak menggantikan pemeriksaan isolasi runtime.

7. Setelah validasi schema/test sukses, update hanya layanan terkait development:

```bash
docker compose up -d --no-deps backend frontend
```

Tetapkan role pengujian lewat CLI terjaga hanya untuk akun internal development sintetis yang terverifikasi. Kemudian jalankan authenticated E2E pada URL development. Identifikasi penyebab HTTP 403 melalui jalur akses operasional yang sah; jangan melemahkan kontrol akses, DNS/firewall, atau mengubah staging/production.

Instalasi dependency host/default npm cache masih perlu owner/access yang sah jika operator ingin memakai npm scripts tanpa tool store. Utility TASK 009 sudah menyediakan cara menguji/membangun source utama dengan dependency lockfile yang sama tanpa mengubah protected node_modules.

Pekerjaan berhenti pada **TASK 009**. Tidak ada clinical workflow logic baru atau migrasi ke JMC LAN.
