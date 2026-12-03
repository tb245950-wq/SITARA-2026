# STG-03 — Verifikasi staging melalui HTTPS

**2 Desember 2026 · PARSIAL.** Verifikasi aplikasi lulus. Cloudflare Access untuk hostname stagging.sitaradev.my.id masih perlu diverifikasi sebelum STG-03 ditutup.

| Pemeriksaan | Hasil |
|---|---|
| HTTPS dan kandidat | Sertifikat diterima tanpa pengecualian. Halaman login HTTP 200. API health melaporkan PostgreSQL dan Redis sehat. Ketiga digest container cocok dengan kandidat dev06-20261202T142416Z. |
| Akun sintetis | Tiga akun dibuat di sitara_staging, masing-masing untuk Admin Klinik, Terapis, dan Psikolog. Kredensial acak tersimpan di .local/stg-03-accounts.json dengan mode 0600. |
| Login dan sesi | Ketiga role masuk ke workspace yang sesuai, tetap login setelah reload, dan berhasil logout dengan HTTP 204. Sesi lama mendapat HTTP 401. Cookie sesi Secure dan HttpOnly. |
| CSRF dan izin | Login tanpa token mendapat HTTP 419. Pengunjung tanpa sesi diarahkan ke login pada rute yang dilindungi dan mendapat HTTP 401 pada API pasien. Admin Klinik dapat membaca pasien dan registrasi. Terapis dan Psikolog mendapat HTTP 403 pada kedua API admin serta penolakan di UI admin. |
| Pendaftaran | Admin Klinik membuat dan membuka FORM-001 dan FORM-002 sintetis di antrean. Keduanya berstatus PENDING_VERIFICATION. Input tidak valid ditolak dengan HTTP 422. Pengiriman ulang identik mempertahankan ID. Payload berbeda dengan key yang sama ditolak dengan HTTP 409. |
| Batas aktivasi | Tombol kirim formulir publik nonaktif. Konfirmasi pasien tetap terkunci dengan HTTP 503. PostgreSQL menunjukkan 0 pasien dan 0 nomor RM. |

Provisioning memeriksa mode staging, cluster, database sitara_staging, dan 15 migration sebelum menulis. Command historis mematok database sitara_dev. Uji pendaftaran sempat mendapat HTTP 429 setelah rangkaian request. Pengujian dilanjutkan sesuai Retry-After dan memverifikasi gate HTTP 503. Development dan production tidak menerima perubahan. [Manifest kandidat](../testing/evidence/dev06-release-manifest.json)

## Cloudflare Access

Permintaan baru tanpa cookie mendapat HTTP 200 langsung dari halaman login SITARA, tanpa redirect atau tantangan Access. API health juga merespons publik. Hasil ini membuktikan rute HTTPS terjangkau. Pembatasan pengguna di edge masih perlu diverifikasi.

Untuk menutup STG-03, admin Cloudflare perlu memeriksa kebijakan Access untuk hostname staging. Setelah itu, verifikasi dari browser baru bahwa pengguna anonim ditantang dan pengguna yang diizinkan bisa mencapai login SITARA, lalu ulangi smoke login dan CSRF melalui Access. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)

## Pembaruan pilihan akun uji

Frontend staging diperbarui ke image workspace-login-20261202 dengan digest sha256:2394d7e5cadbe1b88ae8b9ea0ce9552379ddba54ab23bbce1048cb608356ed43. Tombol area kerja mengisi email akun uji staging. Browser memverifikasi login dan logout untuk ketiga role setelah pembaruan frontend. Backend dan Nginx tetap memakai digest kandidat DEV-06. Status verifikasi Cloudflare Access tetap terbuka.
