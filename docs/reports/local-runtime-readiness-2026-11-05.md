# SITARA — runtime lokal dan migrasi

Tanggal: 2026-11-05  
Status: **RUNNING — local only, tanpa Docker**

## Cara akses

- Frontend: `http://127.0.0.1:5173/`
- Backend: `http://127.0.0.1:8100/`
- Health API: `http://127.0.0.1:8100/api/health` — HTTP 200, PostgreSQL dan Redis `ok`.
- Frontend proxy ke backend: `/sanctum/csrf-cookie` menghasilkan HTTP 204.

Layanan terikat ke loopback (`127.0.0.1`); akses dari komputer lain tidak dibuka.

## Runtime lokal

| Komponen | Hasil |
|---|---|
| PHP | PHP 8.5.12 system CLI dengan ekstensi SQLite, PostgreSQL, dan Redis dari paket lokal terverifikasi; konfigurasi berada di `/home/partrick/.local/etc/php/sitara`. |
| Node | Node v22.23.4 lokal, sesuai batas `package.json` (`>=22.12.0 <23`). |
| PostgreSQL | PostgreSQL 17.11 lokal, cluster `/home/partrick/.local/state/sitara/postgres`, bind `127.0.0.1:5432`. |
| Redis | Redis 7.4.12 lokal, bind `127.0.0.1:6379`. |
| Backend | Laravel `artisan serve`, port 8100, proses tetap berjalan selama sesi ini. |
| Frontend | Vite, port 5173, proses tetap berjalan selama sesi ini. Proxy lokal menggunakan `SITARA_LOCAL_BACKEND_URL`. |
| Docker | Tidak digunakan untuk menjalankan atau menguji aplikasi. |

Konfigurasi Laravel lokal berada pada `backend/.env.local` (file ignored, permission privat); jangan menyalin rahasianya ke laporan atau Git.

## Migrasi dan batas data

`sitara_dev` dibuat sebagai database baru pada cluster lokal terpisah. Sebelum migrasi, database diverifikasi memiliki 0 tabel publik. Migrasi framework berhasil, prasyarat auth diverifikasi (`failed_jobs,migrations`, satu riwayat, nol failed job), allowlist SHA256 migrasi auth cocok, dan migrasi auth telah direhearsal di DB disposable sebelum diterapkan.

Schema sekarang pada `sitara_dev`: `failed_jobs`, `migrations`, `security_audit_events`, `users`. Tidak ada akun atau data pasien yang ditambahkan. Migrasi `database/migrations/admin` tidak dijalankan; tidak ada perubahan schema klinis atau operasi reset/rollback terhadap `sitara_dev`.

DB disposable yang dipertahankan sesuai batas runbook:

- `sitara_p3_67b153ce4dc2` — rehearsal sukses: auth migration, rollback/remigrasi pada disposable, 11 auth tests, dan pemeriksaan HTTP/Redis dengan identitas sintetis.
- `sitara_p3_4f9c4dd8b446` — database percobaan awal tanpa schema aplikasi; owner awal bukan role aplikasi. Tidak dipakai untuk pengujian berikutnya.

Runbook tidak menghapus database disposable secara otomatis. Tidak ada password atau kredensial fixture yang dicatat.

## Verifikasi

- Backend regression terisolasi di SQLite memory, tanpa grup auth/database/integration: **44 tests, 221 assertions PASS**.
- Auth pada disposable: **11 tests, 61 assertions PASS**.
- HTTP/Redis pada disposable: CSRF cookie, CSRF enforcement, rotasi session login, invalidasi replay/logout, status 401/403, throttle, dan audit event terverifikasi lewat layanan lokal.
- Frontend: **4 test files, 27 tests PASS**.
- Frontend production build: `vue-tsc -b && vite build` berhasil.
- Smoke: API health 200; backend CSRF 204; frontend 200; proxy frontend→backend CSRF 204.
- Semua 37 FR tetap **NOT VERIFIED**. Pengujian teknis ini bukan validasi klinis atau persetujuan Phase 4C.

## Menghentikan layanan

Proses backend dan Vite berjalan pada sesi agent saat ini. Hentikan dengan Ctrl+C pada masing-masing proses/sesi. PostgreSQL dan Redis merupakan daemon user-local; hentikan dengan:

```sh
/home/partrick/.local/opt/postgresql-17.11/bin/pg_ctl -D /home/partrick/.local/state/sitara/postgres -m fast -w stop
/home/partrick/.local/opt/sitara-redis-7.4.12/bin/redis-cli -h 127.0.0.1 -p 6379 shutdown
```
