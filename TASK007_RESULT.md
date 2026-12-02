# TASK 007 — DEVELOPMENT INTEGRATION RESULT

Status: **PARTIAL**.

Implementasi integrasi tersedia dan lulus build, typecheck, tes frontend, serta smoke browser-ke-API pada salinan uji disposable. Patch router/sidebar/beranda **belum diterapkan pada sumber utama** karena akses tulis ditolak. Migrasi dan deployment development **tidak dijalankan**: akses Docker/backup serta verifikasi target database belum tersedia. Ini belum memenuhi acceptance criteria COMPLETE.

## Ownership/runtime blockers

| Area | Bukti/kondisi | Hasil |
| --- | --- | --- |
| Identitas | uid/gid 1000 `sec0`, grup tambahan `nogroup` | Tidak berubah |
| Sumber utama frontend | `frontend/src` dan tiga file integrasi dimiliki `nobody:nogroup`; direktori 0755/file 0644, tanpa ACL write untuk sec0 | Tetap terblokir; tidak diganti lewat rename/replacement |
| Git | `.git` dimiliki `nobody:nogroup`; `git status --short` menolak dubious ownership | Tidak ada safe.directory exception, reset, checkout, clean, atau commit |
| Dependency/cache frontend | node_modules repository tidak writable dan tidak lengkap | Dependency lockfile berhasil dipasang lewat `npm ci --ignore-scripts` pada `/tmp/sitara-task007/frontend`; cache npm/Vitest/TypeScript writable pada lingkungan uji |
| Runtime Node | Host v20.19.2; kontrak proyek Node >=22.12 <23 | Build/typecheck/tests berhasil pada Node host; unduhan runtime Node 22 ke /tmp gagal ECONNRESET dua kali. Verifikasi Node 22 tetap tertunda |
| Docker | Socket `nobody:nogroup` mode 0660; akses daemon ditolak | Tidak diberi akses root-equivalent, tidak ada restart/build/deploy melalui Docker |
| Backup development | `.backups` mode 0700 dimiliki `nobody:nogroup`, tidak dapat ditelusuri | Backup/recoverability development tidak dapat diverifikasi |
| PostgreSQL | Docker tidak dapat diakses, PHP host tidak memiliki pdo_pgsql | Tidak ada koneksi/migrasi development atau pembacaan data klinis |

Akses jaringan untuk pemasangan dependency serta port loopback untuk smoke test memakai kontrol persetujuan platform. Tidak menggunakan sudo, perubahan permission/ownership, sandbox browser yang dinonaktifkan, atau bypass Docker/Git.

## Backend integration

- Modul TASK 006 tetap menggunakan session auth, CSRF, izin server, dan audit transaksional.
- Memperketat pengelolaan akun administratif: pemegang izin `users.write` yang didelegasikan tidak dapat mengambil alih atau mengaktifkan ulang akun administratif lain. Hanya System Administrator yang dapat mengelola akun administratif lain; pengeditan akun sendiri tetap mengikuti perlindungan role yang ada.
- Tes regresi membuktikan tidak terjadi mutasi/audit pada percobaan takeover yang ditolak.
- Memperbaiki `down()` migrasi admin agar indeks `users.is_active` dilepas sebelum kolomnya. Masalah ini ditemukan pada rollback SQLite disposable. Tidak ada rollback development.
- Tes migrasi aditif membuktikan akun auth lama, hash sandi, dan legacy permission tetap terjaga; pengguna lama tidak memperoleh role atau izin teknis secara otomatis.
- Tidak menambahkan schema atau aturan klinis.

## Frontend integration

- Komponen admin TASK 006 diubah menjadi halaman router aplikasi lama, memakai `AppLayout`, sidebar, auth store, aset, dan font SITARA. Form login terpisah dan sidebar duplikat dihapus.
- Empat route: `/admin/dashboard`, `/admin/users`, `/admin/services`, `/admin/roles`. Guard mengambil izin dari `/api/admin/access` pada navigasi terlindungi.
- Navigasi disembunyikan sesuai izin. URL langsung tetap ditolak bila tidak berizin. Kegagalan pemeriksaan izin menampilkan availability state tersendiri dan menghapus izin cache.
- Permission cache menolak respons terlambat setelah pergantian akun/logout. Listener komponen dilepas saat unmount.
- Beranda/sidebar memperoleh menu teknis. Menu mobile mengikuti tombol menu lama; tidak membuat sistem navigasi/login kedua.
- Preview dashboard dan layanan admin mengarah ke modul kerja bila akun memiliki izin yang sesuai. Preview klinis lain tidak diubah menjadi hak akses klinis.
- Entry lama `/admin.html` hanya mengarahkan ke route aplikasi lama; tidak lagi melakukan mount aplikasi kedua.
- CSS admin dibatasi ke halaman admin agar tidak mengubah tabel/form halaman lain.
- Patch siap ditinjau: `frontend/task007/navigation.patch`. Guard SHA-256 sumber dan pemeriksaan write access: `tools/task007/apply_navigation.py`.
- Tiga perubahan pada sumber terlindungi hanya diterapkan di `/tmp/sitara-task007/frontend`. Sumber repository tetap belum berubah. Script menolak menulis repository hingga hak akses sah tersedia dan akan menolak bila sumber sudah berubah dari baseline.

## Database migration status

**Belum diterapkan ke development.** Identitas database aktual, tidak adanya data produksi/klinis, dan backup development yang recoverable belum dapat dipastikan dari lingkungan ini. Tidak ada alasan aman untuk menjalankan migrate dengan prasyarat tersebut belum terpenuhi.

Schema auth/admin dipasang hanya pada SQLite memory untuk tes dan SQLite file sintetis `/tmp/sitara-task007-smoke-*` untuk browser smoke. Guard smoke menolak environment selain `task007-smoke` dan path/database selain fixture disposable tersebut. Health pada fixture diberi label `disposable_sqlite_fixture` dan `redis_not_in_fixture`; bukan klaim kesehatan PostgreSQL/Redis development.

Mode PostgreSQL disposable pada `TechnicalAdminTest` tetap tersedia dengan guard nama database, host Compose, database aktual, dan database kosong; belum dapat dijalankan.

## Tests and build results

| Pemeriksaan | Hasil |
| --- | --- |
| Backend unit/feature/RBAC (`--exclude-group auth --do-not-cache-result`) | **28 lulus, 4 skipped; 160 assertions, 32 tes terdaftar** |
| Tambahan TASK 007 | Regresi takeover/reaktivasi akun administratif dan kompatibilitas migrasi auth lama |
| Auth regression lama | Group auth tidak dijalankan; memerlukan PostgreSQL disposable Phase 3. Login/logout, CSRF, akun nonaktif, serta invalidasi sesi diuji pada suite foundation dan smoke lokal |
| Laravel Pint file PHP terkait | Lulus |
| Route admin | 10 route terdaftar |
| Frontend dependency | npm ci berdasarkan lockfile berhasil di salinan uji; package/lockfile repository tidak diubah |
| Typecheck | `npm run typecheck` dan `vue-tsc -p task007/tsconfig.json --noEmit` lulus pada salinan uji terintegrasi |
| Production build | `npm run build` lulus; 68 modul, termasuk halaman admin yang di-lazy-load pada aplikasi lama |
| Frontend unit tests | **27 lulus pada 4 file**, termasuk 9 tes baru guard/permission/navigation |
| Browser smoke | Firefox headless nyata lulus dengan backend Laravel dan SQLite sintetis, bukan mock API |
| Offline asset check | 6 referensi HTML/CSS dan 4 font lokal lulus; tidak ada dependency asset eksternal yang ditemukan |

Build yang berhasil: `/tmp/sitara-task007/frontend/dist`. Ini build salinan terintegrasi yang memakai patch; bukan build/deployment repository utama yang sudah aktif. Runtime Node host tetap di luar kontrak versi proyek.

## Browser verification

Eksekusi terakhir:

```bash
python3 -u tools/task007/browser_smoke.py --dist /tmp/sitara-task007/frontend/dist
```

Hasil lulus:

1. Route admin mengarah ke login lama saat belum login; login sesi/CSRF berhasil dan kembali ke dashboard.
2. Dashboard menampilkan hasil API/backend fixture dan sidebar lama terintegrasi.
3. Pembuatan staf internal lewat form Vue tersimpan dan muncul dalam daftar.
4. Pembuatan layanan lewat form Vue tersimpan dan muncul dalam daftar.
5. Perubahan izin teknis lewat editor role tersimpan dan diverifikasi kembali melalui API backend.
6. Tampilan desktop/mobile, tombol menu teknis mobile, serta tidak adanya overflow horizontal halaman diverifikasi.
7. Logout, login sebagai staf biasa, menu admin tersembunyi, akses URL langsung ditolak, dan API mengembalikan 403.

Screenshot/artifact terakhir: `/tmp/sitara-task007-smoke-d8e999fa2e35/{desktop.png,mobile.png,http.trace}`. Semua proses server/backend/browser yang dibuat oleh harness dihentikan setelah tes; fixture dipertahankan untuk inspeksi. `http.trace` hanya berisi metode/path/status, tanpa body, cookie, atau sandi.

## Development URL

`https://dev.sitaradev.my.id`

- Pemeriksaan curl anonim `/login` memperoleh HTTP 200 dengan title SITARA dan entry `/src/main.ts`.
- Pemeriksaan anonim berikutnya melalui urllib memperoleh HTTP 403 pada `/login`, `/api/health`, `/api/auth/user`, `/api/admin/users`, dan `/.env`. Penyebab penolakan belum teridentifikasi; tidak diasumsikan berasal dari aplikasi atau lapisan tertentu.
- Respons yang diperiksa tidak menampilkan pola konfigurasi APP_KEY/DB_PASSWORD/DB_USERNAME/APP_ENV. Isi respons, cookies, dan konfigurasi tidak dicetak. Ini pemeriksaan terbatas, bukan bukti seluruh permukaan konfigurasi aman.
- Tidak menggunakan kredensial akun development, sehingga login nyata dan alur CRUD di URL development belum terverifikasi. Tidak ada deployment dilakukan.

## Offline portability

- Font, logo, ikon dan chunk frontend berada lokal dalam hasil build.
- Client auth/API tetap menggunakan path `/api/...`, `/sanctum/csrf-cookie`, dan cookie same-origin; tidak memasukkan hostname VPS ke modul inti.
- PostgreSQL/Redis, APP_URL, CORS origins dan Sanctum stateful domains tetap dapat dikonfigurasi melalui environment untuk deployment LAN yang akan datang.
- Tautan WhatsApp pada dukungan merupakan fitur opsional yang membutuhkan internet; administrasi inti tidak bergantung pada tautan itu.
- Tidak memindahkan VPS ke LAN JMC, mengubah DNS/firewall, atau menyentuh staging/produksi.

## Files changed

Diubah langsung pada repository:

- `backend/app/Foundation/Admin/AdminController.php`
- `backend/database/migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php`
- `backend/tests/Feature/TechnicalAdminTest.php`
- `frontend/task006/Admin.vue`
- `frontend/task006/admin.css`
- `frontend/task006/main.ts`

Ditambahkan:

- `frontend/task007/access.ts`
- `frontend/task007/routes.ts`
- `frontend/task007/TechnicalNavigation.vue`
- `frontend/task007/Boundary.vue`
- `frontend/task007/admin.test.ts`
- `frontend/task007/tsconfig.json`
- `frontend/task007/navigation.patch`
- `frontend/task007/navigation-base.json`
- `tools/task007/.gitignore`
- `tools/task007/apply_navigation.py`
- `tools/task007/browser_smoke.py`
- `tools/task007/smoke_bootstrap.php`
- `tools/task007/smoke_fixture.php`
- `tools/task007/smoke_router.php`
- `tools/task007/check_portability.py`
- `tools/task007/check_development.py`
- `TASK007_RESULT.md`

Belum diubah pada repository: `frontend/src/router.ts`, `frontend/src/components/AppSidebar.vue`, `frontend/src/views/Home.vue`. Perubahannya tersedia di patch dan salinan uji. Tidak ada package/lockfile, Compose, `.env`, atau konfigurasi layanan yang diubah. Git diff/status tidak dapat diverifikasi karena ownership mismatch; tidak ada reset/pembersihan perubahan sebelumnya.

## Administrator action yang masih diperlukan

Perintah berikut **belum dijalankan**, untuk administrator yang berwenang pada filesystem asli. Periksa UID/GID dan ownership asli terlebih dahulu; jangan mengubah namespace/mapping ownership secara membabi buta. Tidak membutuhkan chmod 777 atau chown rekursif.

### 1. Akses tulis tiga file integrasi saja

```bash
cd /home/sec0/SITARA-BACKUP
setfacl -m u:sec0:rwx frontend/src frontend/src/components frontend/src/views
setfacl -m u:sec0:rw frontend/src/router.ts frontend/src/components/AppSidebar.vue frontend/src/views/Home.vue
```

ACL direktori diperlukan karena tool patch membuat file sementara di direktori terkait. File lain tidak diberi write ACL. Setelah akses tersedia, jalankan sebagai akun pengembang:

```bash
python3 tools/task007/apply_navigation.py
python3 tools/task007/apply_navigation.py --apply
```

Script memeriksa SHA-256 seluruh sumber sebelum mutasi. Bila baseline berubah, hentikan dan review patch; jangan memaksa patch atau menimpa perubahan orang lain.

### 2. Git ownership

Jika `.git` memang seharusnya dimiliki akun sec0 pada filesystem asli, koreksi **direktori metadata itu saja**:

```bash
chown sec0:sec0 /home/sec0/SITARA-BACKUP/.git
```

Tidak rekursif; tujuannya memungkinkan inspeksi Git dengan ownership valid. Jika repository dikelola identitas lain, gunakan checkout milik identitas yang benar. Jangan menambah safe.directory global. Verifikasi status/diff setelah akses sah tersedia.

### 3. Build melalui operator development yang memiliki Docker

Jangan memberi akun ini akses Docker socket hanya untuk melewati kontrol keamanan. Operator yang sudah berwenang dapat menjalankan perintah project berikut setelah patch terintegrasi:

```bash
docker compose build backend frontend
docker compose run --rm --no-deps -T frontend npm run typecheck
docker compose run --rm --no-deps -T frontend npx vue-tsc -p task007/tsconfig.json --noEmit
docker compose run --rm --no-deps -T frontend npm test
docker compose run --rm --no-deps -T frontend npm run build
```

Image Node 22 dan user node yang sudah ditetapkan proyek menyediakan dependency/cache writable dalam container. Ini tidak mengharuskan perubahan permission node_modules host. Verifikasi image/runtime tetap memenuhi engines proyek.

### 4. PostgreSQL rehearsal, backup, dan aktivasi development

- Konfirmasi environment `local`, host `postgres`, database konfigurasi dan aktual **sitara_dev**, serta tidak adanya schema/data produksi atau klinis. Jika tidak dapat dibuktikan, jangan migrate.
- Jalankan tes admin pada PostgreSQL kosong disposable bernama `sitara_p6_<12 hex>` sebagaimana guard/command pada TASK006_RESULT.md. Jalankan auth regression pada disposable Phase 3; jangan group auth pada development.
- Operator backup yang sah membuat backup sitara_dev melalui utilitas repository. Jangan memperluas akses backup yang mungkin sensitif ke akun eksekusi ini:

```bash
python3 infrastructure/database/manage.py backup-dev
python3 infrastructure/database/manage.py restore-disposable --archive .backups/<backup-development-yang-baru>.dump
```

Perintah backup menyimpan checksum dan memvalidasi archive; restore-disposable memulihkan hanya ke database disposable baru. Pastikan utilitas audit menerima schema saat ini; jika menolak, hentikan dan review, jangan bypass guard. Catat archive/checksum serta hasil restore sebagai bukti recoverability.

- Setelah seluruh prasyarat terbukti, inspeksi status/SQL terlebih dahulu:

```bash
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan migrate:status --path=database/migrations/admin
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan migrate --path=database/migrations/admin --pretend --force --no-interaction
```

- Hanya pada development yang sudah diverifikasi:

```bash
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan migrate --path=database/migrations/admin --force --no-interaction
```

Tidak menjalankan fresh/reset/rollback development. Bila diperlukan, tetapkan akun internal aktif yang sudah diverifikasi dengan `foundation:grant-system-admin` sesuai guard TASK 006; tidak ada akun admin/sandi default.

### 5. Pembaruan development terbatas

Setelah build, rehearsal, migrasi, dan backup berhasil:

```bash
docker compose up -d --no-deps backend frontend
```

Verifikasi `/login`, `/admin/dashboard`, `/admin/users`, `/admin/services`, `/admin/roles`, CSRF/session/logout, serta penolakan staf tanpa izin pada development. Jangan restart layanan lain, mengubah routing Cloudflare, DNS, firewall, atau staging/produksi. Jika URL tetap 403, operator harus mengidentifikasi sumber penolakan melalui jalur akses development yang sah; jangan melemahkan kontrol akses.

## Recommended TASK 008

Aktivasi dan acceptance development dengan operator berwenang: terapkan patch setelah ACL/Git sah, jalankan regression pada Node 22/PostgreSQL 17, buktikan backup/restore development, lakukan migrasi aditif dan pembaruan dua layanan terkait, lalu ulangi alur end-to-end pada URL development. Jangan memperluas scope ke data/aturan klinis.

Pekerjaan berhenti pada TASK 007.
