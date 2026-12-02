# TASK 006 — FOUNDATION BUILD RESULT

Status: **PARTIAL**. Implementasi tersedia dalam repository, tetapi belum diaktifkan pada layanan development. Build frontend dan integrasi PostgreSQL/Docker belum memenuhi acceptance criteria.

## Hasil implementasi

- API session-authenticated `/api/admin`: akses/izin sesi, daftar pengguna internal dengan pagination/pencarian/filter, pembuatan/edit/nonaktif akun, penetapan role, katalog layanan, dashboard, dan pemetaan izin teknis per role.
- Delapan role provisional. System Administrator memperoleh seluruh izin teknis; Admin memperoleh dashboard/pengguna/layanan; enam role staf lainnya tidak memperoleh izin administratif secara default. Tidak ada izin klinis.
- Otorisasi diperiksa pada server untuk setiap endpoint; UI membaca izin dari backend. Perubahan mapping izin hanya dapat dilakukan System Administrator. Role System Administrator dan izin `roles.manage` dilindungi.
- Admin tidak dapat membuat/menetapkan role yang memiliki izin administratif, mengambil alih System Administrator, atau mengubah akun dengan legacy permission eksplisit. System Administrator terakhir tidak dapat dinonaktifkan/dihapus rolenya; pengguna tidak dapat menonaktifkan dirinya sendiri.
- Mutasi akun/role menggunakan transaksi dan kunci baris role System Administrator untuk serialisasi. Audit ditulis dalam transaksi yang sama; kegagalan audit menggagalkan perubahan. Sandi/hash tidak dimasukkan dalam audit.
- Akun nonaktif tidak dapat login; sesi akun nonaktif ditolak pada permintaan berikutnya. Middleware invalidasi sesi saat sandi berubah tetap digunakan. Login/session/logout lama tidak diganti.
- Deaktivasi melalui form edit merupakan penghapusan operasional; tidak ada hard-delete akun, layanan, atau audit.
- Dashboard membaca jumlah pengguna aktif, staf aktif per role, layanan aktif, aktivitas audit, dan probe PostgreSQL/Redis dari backend. Tidak ada metrik pasien. Staf dengan beberapa role dihitung pada masing-masing role.
- Entry Vue baru `/admin.html`: login memakai auth store lama, navigasi berdasar izin, dashboard, daftar/form pengguna, daftar/form layanan, editor izin role, loading/empty/error state, serta layout responsif dengan aset/font SITARA.
- UI utama/placeholder di `frontend/src` belum diganti karena direktori/file tersebut tidak writable. Entry admin terpisah dapat diakses melalui Vite setelah dependency lengkap dan image development diperbarui. Belum ada tautan di sidebar utama.

## Migrasi

`backend/database/migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php`:

- Kolom `users.name`, `users.is_active` (pengguna lama tetap aktif; tidak diberi role otomatis).
- `technical_roles`, termasuk daftar izin teknis JSON.
- `technical_user_roles`, dengan foreign key dan composite primary key.
- `service_catalog`, kode unik, nama, deskripsi, status, timestamp.
- `administrative_audit_events`, pelaku, tindakan, objek, perubahan, timestamp.
- Lima master layanan awal: Psychology, Occupational Therapy, Speech Therapy, Behavioral Therapy, Pedagogy Therapy. Ini master data teknis, bukan fixture pasien atau aturan klinis.

Migrasi belum dijalankan pada development. Tidak ada perubahan pada database produksi/staging maupun database klinis.

## Validasi yang dijalankan

- `php backend/vendor/bin/phpunit -c backend/phpunit.xml --exclude-group auth --do-not-cache-result`: **26 lulus, 4 skipped, 150 assertions**, 30 tes terdaftar.
- Termasuk **12 tes baru** pada SQLite `:memory:`: 401/403, create/edit/filter/pagination akun, hashing/validasi sandi, email unik, audit tanpa sandi/hash, larangan eskalasi role, perlindungan admin terakhir, pembatasan izin klinis, CRUD layanan, kode unik, dashboard, akun nonaktif, login/logout, perubahan sandi, CSRF nyata, dan rollback saat audit gagal.
- Empat skipped adalah pemeriksaan database/integrasi lama yang memerlukan lingkungan khusus. Group auth lama tidak dijalankan karena memerlukan PostgreSQL disposable Phase 3. Tes login/logout dan invalidasi sesi baru tetap dijalankan pada SQLite.
- Health pada tes baru memakai test double yang diberi label pada kode; endpoint runtime tetap memakai probe dependency asli.
- Laravel Pint untuk file PHP yang disentuh: lulus setelah formatting.
- `php backend/artisan route:list --path=api/admin --except-vendor`: 10 route terdaftar.
- Kompilasi script/template `Admin.vue` dengan Vue compiler: lulus. Ini bukan pengganti typecheck, browser test, atau build lengkap.
- `npm run typecheck`, `npm run build`: gagal karena `pinia`/`vue-router` tidak tersedia di `node_modules` lokal dan cache TypeScript tidak writable.
- Typecheck entry baru dengan konfigurasi cache `/tmp`: tetap terhalang dependency yang hilang.
- `npm test`: gagal saat startup karena lokasi token/cache Vitest tidak writable; tes frontend belum dieksekusi.
- Build Vite multi-entry dengan `task006/vite.config.ts`: gagal resolve `pinia`; output parsial di `/tmp/sitara-task006-build` **tidak boleh digunakan sebagai build berhasil**.
- Percobaan `npm ci --offline --ignore-scripts` di direktori sementara gagal `ENOTCACHED`. Tidak ada dependency/lockfile repository diubah.

## Blocker dan batas verifikasi

1. Git menolak `git status --short` karena dubious ownership. Tidak ada `safe.directory`, perubahan ownership, atau bypass Git. Status perubahan lama tidak dapat diverifikasi melalui Git. File lama yang diubah dibaca terlebih dahulu dan ditambahkan secara terbatas; tidak ada reset/checkout/clean.
2. File/direktori `frontend/src` dan beberapa file auth backend dimiliki `nobody:nogroup`, tidak writable. Tidak ada penggantian file untuk mengakali ownership atau perubahan permission. Backend terintegrasi lewat bootstrap/routes yang writable; frontend melalui entry baru.
3. Docker socket menolak akses akun saat ini. Tidak ada build image, restart, migrasi development, ataupun deployment. PHP host juga tidak memiliki driver `pdo_pgsql`.
4. Node host v20.19.2 berada di luar kontrak proyek (Node >=22.12 <23). Container proyek menetapkan Node 22. Dependency/cache frontend lokal tidak lengkap/writable.
5. Integrasi browser-ke-API, rendering/responsivitas aktual, probe Redis/PostgreSQL, locking/concurrency PostgreSQL, dan seluruh auth regression pada PostgreSQL belum terverifikasi.

## File implementasi yang ditambahkan/diubah

Ditambahkan:

- `backend/app/Foundation/Admin/TechnicalAccess.php`
- `backend/app/Foundation/Admin/AdminController.php`
- `backend/app/Foundation/Admin/ActiveInternalAccount.php`
- `backend/database/migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php`
- `backend/tests/Feature/TechnicalAdminTest.php`
- `frontend/admin.html`
- `frontend/task006/Admin.vue`
- `frontend/task006/main.ts`
- `frontend/task006/admin.css`
- `frontend/task006/vite.config.ts`
- `frontend/task006/tsconfig.json`
- `TASK006_RESULT.md`

Diubah: `backend/bootstrap/app.php`, `backend/routes/web.php`, `backend/routes/console.php`.
PHPUnit juga memperbarui cache lokal `backend/.phpunit.result.cache` pada eksekusi awal. Tidak ada commit dibuat.

## Langkah aktivasi development yang belum dijalankan

Langkah berikut untuk operator yang memang mempunyai akses Docker development. Bukan instruksi staging/produksi. Tidak perlu mengubah permission, konfigurasi Git global, firewall, jaringan, atau layanan yang tidak terkait.

1. Gunakan checkout dengan ownership Git yang valid dan akses tulis frontend yang sah. Lengkapi dependency menggunakan Node 22 sesuai lockfile dalam lingkungan development. Integrasikan tautan `/admin.html` ke navigasi utama setelah sumber frontend dapat diedit secara sah.
2. Build image terkait saja: `docker compose build backend frontend`. Sebelum mengganti container yang berjalan, selesaikan rehearsal disposable berikut.
3. Buat database kosong baru dan jalankan pengujian PostgreSQL yang sudah diberi guard. Jangan memakai nama database lain atau database yang berisi tabel:

```bash
SITARA_P6_DB="sitara_p6_$(openssl rand -hex 6)"
docker compose exec -T postgres sh -eu -c 'exec createdb -U "$POSTGRES_USER" --template=template0 "$1"' p6 "$SITARA_P6_DB"
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE="$SITARA_P6_DB" -e SITARA_ADMIN_DISPOSABLE_DATABASE="$SITARA_P6_DB" backend php artisan test --filter=TechnicalAdminTest
```

Mode ini menolak database yang namanya tidak sesuai, host selain `postgres`, DB URL override, nama aktual yang berbeda, atau database tidak kosong. Setiap tes membuat schema dalam transaksi dan melakukan rollback hanya pada database disposable tersebut. Database disposable dipertahankan; tidak ada perintah drop database.

4. Jalankan regression auth lama pada database disposable Phase 3 sesuai `infrastructure/database/phase3.py`; jangan menjalankan group auth pada development.
5. Jalankan frontend typecheck, Vitest, dan build di lingkungan dependency lengkap. Untuk entry admin dan cache typecheck yang writable:

```bash
docker compose run --rm --no-deps -T frontend npm test
docker compose run --rm --no-deps -T frontend npx vue-tsc -p task006/tsconfig.json --noEmit
docker compose run --rm --no-deps -T frontend npx vite build --config task006/vite.config.ts
```

Build multi-entry tetap mencakup homepage lama dan `admin.html`. Konfigurasi baru menulis output ke `/tmp`, bukan mengganti konfigurasi deployment utama.

6. Setelah rehearsal/validasi lulus, periksa koneksi menunjuk hanya ke Compose `sitara_dev`, lakukan backup development (`python3 infrastructure/database/manage.py backup-dev`), lalu terapkan migrasi aditif:

```bash
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan migrate --path=database/migrations/admin --force --no-interaction
```

Schema auth sebelumnya harus sudah tersedia. Jangan gunakan `migrate:fresh`, rollback/reset development, atau menjalankan migrasi pada staging/produksi.

7. Tetapkan satu akun internal development yang sudah ada dan aktif melalui CLI; ganti alamat contoh dengan akun internal yang benar:

```bash
docker compose run --rm --no-deps -T -e DB_URL= -e DB_DATABASE=sitara_dev backend php artisan foundation:grant-system-admin staff@example.invalid
```

Command menolak selain environment `local`, driver PostgreSQL, host `postgres`, DB URL kosong, serta database konfigurasi/aktual `sitara_dev`. Tidak membuat akun, tidak memberi izin klinis, dan mencatat audit bootstrap. Tidak ada akun/admin/sandi bawaan yang dibuat oleh build ini.

8. Perbarui hanya layanan development terkait: `docker compose up -d --no-deps backend frontend`. Buka `http://localhost:18080/admin.html`, lakukan login dan uji create/edit/nonaktif akun/layanan, role escalation 403, dashboard, audit, session expiry, serta layout mobile. Nginx yang ada sudah meneruskan `/api/*` ke backend dan path lain ke frontend; konfigurasi Nginx tidak diubah.

## Recommended TASK 007

Selesaikan integrasi navigasi utama dan validasi end-to-end pada development setelah blocker ownership/runtime diselesaikan melalui pengelolaan akses yang sah. Lakukan review izin teknis bersama pemilik sistem sebelum memperluas modul. Jangan memulai akses klinis atau kebijakan bisnis klinis sebelum spesifikasinya disetujui.

Pekerjaan berhenti pada TASK 006; tidak ada deployment staging/produksi.
