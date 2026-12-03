# Backlog verifikasi SITARA dari development ke staging

Development menjadi tempat menguji migration dan alur pengguna dengan akun serta data sintetis. Staging menerima kandidat rilis setelah hasil dev diverifikasi. Pemeriksaan awal menemukan lima container dev sehat, halaman login merespons HTTP 200, dan schema `public` di `sitara_dev` kosong. DEV-01 sudah lulus. Manifest dan bukti pemeriksaan tersedia di [laporan DEV-01](../reports/DEV-01-MIGRATION-BASELINE.md). DEV-02 juga lulus. Hasil rehearsal dan penerapan tercatat di [laporan DEV-02](../reports/DEV-02-MIGRATION-RESULT.md). DEV-03 lulus, dengan bukti di [laporan autentikasi dev](../reports/DEV-03-AUTH-VERIFICATION.md). DEV-04 lulus untuk lingkup dev dan lab sintetis. Lihat [laporan pendaftaran](../reports/DEV-04-REGISTRATION-VERIFICATION.md). DEV-05 lulus untuk lab sintetis. Lihat [laporan UAT klinis](../reports/DEV-05-CLINICAL-UAT-VERIFICATION.md). DEV-06 lulus. Kandidat rilis dan bukti regresi tersedia di [laporan DEV-06](../reports/DEV-06-RELEASE-CANDIDATE.md).

## Pekerjaan development

| Task | Pekerjaan | Kriteria selesai |
|---|---|---|
| DEV-01 — Verifikasi target dan manifest migration | Cocokkan Compose project `sitara-independent`, database `sitara_dev`, dan identitas cluster. Susun urutan migration framework, auth, admin, pasien, serta registry klinis sesuai dependensi fitur yang akan diuji. Cocokkan dengan prosedur di repo. | Target dan urutan migration tercatat. Migration provisional hanya masuk rencana stack UAT terisolasi. |
| DEV-02 — Rehearsal dan migration dasar | Jalankan rehearsal pada database disposable. Setelah berhasil, jalankan migration yang masuk manifest pada database dev yang telah diverifikasi. Catat versi image dan hasil migration. | Rehearsal berhasil di PostgreSQL. Status migration dev cocok dengan manifest, tabel tersedia, dan health check tetap sehat. |
| DEV-03 — Akun uji dan akses workspace | Siapkan akun sintetis sesuai prosedur dev. Uji login, logout, pemulihan sesi, dan akses Admin Klinik, Terapis, serta Psikolog. Uji penolakan akses lintas peran dan akses tanpa sesi melalui UI dan API. | Setiap akun masuk ke workspace sesuai izin server. Akses yang diizinkan berhasil, akses di luar izin ditolak, dan bukti bebas kredensial. |
| DEV-04 — Pendaftaran dan administrasi pasien | Uji formulir anak dan dewasa, validasi input, pengiriman ulang, serta pemeriksaan registrasi oleh Admin Klinik. Uji batas akses ke direktori pasien dan perilaku fitur konfirmasi sesuai izin dan status gate yang berlaku. | Dua alur sintetis dapat ditelusuri dari submit sampai antrean admin. Input tidak valid, pengiriman ulang, dan penolakan akses sesuai kontrak. |
| DEV-05 — UAT klinis terisolasi | Jika modul klinis masuk lingkup rilis, jalankan stack `compose.exploratory-uat.yaml` dengan data sintetis. Uji penugasan, jadwal, kehadiran, dan dokumen yang termasuk lingkup. | Bukti mencatat alur yang diuji, hasil, dan simulasi. Fitur yang perlu keputusan JMC tetap mengikuti gate masing-masing. |
| DEV-06 — Regresi dan kandidat rilis | Jalankan tes Laravel yang sesuai dengan target database, Vitest, typecheck, build frontend, dan Playwright untuk alur dalam lingkup. Catat commit atau hash source, digest image backend, frontend dan Nginx, migration, hasil tes serta alasan setiap skip. | Flow dalam lingkup lulus. Temuan yang memengaruhi rilis terselesaikan atau tercatat di keputusan verifikasi. Kandidat staging merujuk pada source dan image yang dapat diidentifikasi. |

Panduan migration dan UAT ada di [operasi database dev](../database/development-operations.md), [autentikasi](../security/authentication.md), dan [laporan kesiapan UAT](../reports/SITARA-FULL-EXPLORATORY-UAT-READINESS.md).

## Verifikasi sebelum staging

Catat keputusan **LULUS** atau **TUNDA**, beserta tanggal, pemeriksa, kandidat rilis, lingkup yang diuji, tautan hasil tes, dan temuan terbuka. DEV-01 sampai DEV-04 serta DEV-06 harus lulus sebelum promosi. DEV-05 berlaku jika fitur klinis masuk lingkup. Hasil uji sintetis berlaku untuk konfigurasi yang diuji dan dicatat terpisah dari penerimaan formal kebutuhan klinis.

## Pekerjaan staging setelah dev lulus

1. **STG-01 — Siapkan staging.** Verifikasi database dan volume staging yang terpisah, cek baseline migration, dan siapkan backup serta cara pemulihan.
2. **STG-02 — Promosikan kandidat.** Gunakan source yang telah diverifikasi. Jika konfigurasi build staging berbeda dari dev, gunakan digest dari build staging yang sudah diuji di DEV-06. Terapkan hanya migration dalam manifest.
3. **STG-03 — Verifikasi staging.** Uji HTTPS, cookie dan CSRF, health check, login, hak akses, dan alur pendaftaran sintetis. Catat hasil terhadap digest image yang berjalan.

STG-01 lulus untuk baseline dan pemulihan. Temuan sebelum promosi tercatat di [laporan STG-01](../reports/STG-01-STAGING-BASELINE-AND-RECOVERY.md). STG-02 lulus, dengan bukti di [laporan promosi staging](../reports/STG-02-STAGING-PROMOTION.md). STG-03 parsial. Verifikasi aplikasi lulus dan pemeriksaan Cloudflare Access masih terbuka. Lihat [laporan STG-03](../reports/STG-03-STAGING-VERIFICATION.md).

Urutan ini berakhir pada verifikasi staging. Production berada di luar lingkup backlog ini. [Runbook staging](../infrastructure/master-task-staging-runbook.md)
