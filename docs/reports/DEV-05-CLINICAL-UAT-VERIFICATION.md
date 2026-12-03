# DEV-05 — Verifikasi UAT klinis sintetis

**2 Desember 2026 · LULUS untuk lingkup UAT sintetis.** Browser menjalankan tujuh skenario pada `http://127.0.0.1:18088`. Regresi API menjalankan 78 tes dan 1.083 assertion tanpa skip pada database PostgreSQL disposable `sitara_dev05_20261202142124_provisional`, terpisah dari data UAT browser.

## Alur yang diverifikasi

| Area | Hasil |
|---|---|
| Penugasan dan kualifikasi | Admin Klinik memeriksa registrasi sintetis, membentuk pasien DEMO, menguji penugasan layanan dan praktisi, serta mengelola siklus kualifikasi praktisi. |
| Jadwal dan kehadiran | Admin berhasil menjadwalkan, menjadwalkan ulang, dan membatalkan janji sintetis. Alur pencatatan kehadiran berhasil. |
| Terapis | Terapis membuat draf sesi sintetis dan menyimpan versi hasil edit. |
| Psikolog | Psikolog membuat observasi sintetis untuk pasien dalam lingkup penugasannya. |
| Batas akses | Pengujian browser mengonfirmasi penolakan akses dokumen lintas role dan lintas praktisi. |
| Kesehatan layanan | Health check lab mengembalikan HTTP 200 dengan status PostgreSQL dan Redis sehat. |

## Koreksi pada pengujian

Playwright memerlukan revisi Chromium yang sesuai lockfile. Setelah browser itu dipasang, ketujuh skenario lulus dalam 51,4 detik. Percobaan API awal menghasilkan 72 lulus dan 6 gagal. Lookup fixture versi template semula hanya mencari `uat-1`, sementara fixture dapat menyimpan `synthetic-1`. Dua tes lain menetapkan tanggal yang mendahului masa berlaku penugasan fixture. Lookup sekarang mengenali kedua versi, dan waktu uji dibekukan pada tengah hari tanggal fixture. Pint lulus pada kedua file tes dan suite API lulus seluruhnya ketika diulang dari database baru.

Hasil ini berlaku untuk data sintetis. Keputusan JMC untuk penggunaan data pasien nyata, tanda tangan klinis, dan aktivasi workflow resmi tetap berlaku. Staging dan production tidak menerima perubahan. DEV-06 melanjutkan regresi dan penyiapan kandidat rilis. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)
