# DEV-03 — Verifikasi autentikasi dan akses workspace development

**2 Desember 2026 · LULUS.** Tiga akun sintetis berhasil diuji melalui Chromium di `https://dev.sitaradev.my.id` pada image development `dev03-session-20261202`.

## Persiapan development

Tiga akun `@sitara.test` dibuat dengan password acak dan masing-masing mendapat satu role yang sudah tersedia. Identitas Compose project, database `sitara_dev` dan cluster diperiksa sebelum transaksi. Password sintetis disimpan di `.local/dev-03-accounts.json` dengan mode `0600`. Kredensial dan cookie tidak dicatat dalam hasil uji.

Konfigurasi dev menambahkan hostname HTTPS ke daftar origin dan domain stateful, menggunakan cookie sesi Secure, serta mengaktifkan pemetaan workspace demo lokal. Backend dan frontend dev dibangun ulang. Staging dan production tidak dideploy.

## Hasil uji browser dan API

| Role | Workspace setelah login dan reload | Batas akses |
|---|---|---|
| Admin Klinik | `/admin/clinic-dashboard` | Direktori pasien API 200. Membuka workspace Terapis mengarahkan kembali ke dashboard Admin Klinik. |
| Terapis | `/terapis` | Direktori pasien API 403. Rute admin mengarahkan ke halaman akses ditolak. |
| Psikolog | `/psikolog` | Direktori pasien API 403. Rute admin mengarahkan ke halaman akses ditolak. |

Ketiga sesi memakai cookie Secure dan HttpOnly. API readiness mengembalikan HTTP 200 untuk ketiga role, sedangkan API security audit mengembalikan HTTP 403. Logout mengembalikan HTTP 204. Pemeriksaan sesi aktif dan sesi sebelum logout kemudian sama-sama mengembalikan HTTP 401. Pengunjung diarahkan ke login dari rute yang dilindungi, mendapat HTTP 401 pada API pasien, dan mendapat HTTP 419 saat mengirim login tanpa token CSRF.

## Temuan yang diperbaiki

Satu percobaan awal mengembalikan respons sesi aktif sesaat setelah logout ketika request browser lain berjalan bersamaan. Konfigurasi Laravel sekarang menyediakan opsi `SESSION_BLOCK`, yang diaktifkan di dev agar request yang memakai sesi sama diserialisasi dengan lock Redis. Pengujian ulang lulus untuk semua role. Chromium memerlukan library yang diekstrak ke direktori sementara, tanpa instalasi paket sistem.

DEV-04 dapat memakai akun sintetis dev untuk memverifikasi pendaftaran anak dan dewasa. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)
