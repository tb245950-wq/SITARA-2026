# STG-02 — Promosi kandidat rilis ke staging

**2 Desember 2026 · LULUS.** Kandidat `dev06-20261202T142416Z` berjalan di staging. Backend, frontend, dan Nginx memakai digest lokal yang sama dengan kandidat yang diuji. [Manifest kandidat DEV-06](../testing/evidence/dev06-release-manifest.json)

## Perubahan dan bukti

- Sebelum promosi, checksum backup STG-01 dicocokkan. Identitas database `sitara_staging`, cluster `7714694488926433301`, volume `sitara-staging_postgres_data`, dan baseline schema kosong juga diverifikasi. [Laporan backup dan pemulihan](STG-01-STAGING-BASELINE-AND-RECOVERY.md)
- Proses satu kali dari image backend kandidat memverifikasi seluruh checksum file migration sebelum menjalankan 15 path eksplisit. Hasilnya 15 entri riwayat sesuai urutan manifest dan 15 tabel public. Migration provisional tidak diterapkan. Tabel pengguna berisi nol akun.
- [Overlay rilis](../../compose.staging-release.yaml) memakai referensi image berdasarkan digest, tanpa pull atau rebuild. Parameter tersimpan di `.local/staging-release.env`. Backend mengaktifkan penguncian sesi Redis dan mempercayai alamat konektor Cloudflare yang terverifikasi, `172.21.0.7`. Jika alamat konektor berubah, periksa ulang parameter proxy sebelum menggunakan overlay.
- Backend, frontend, dan Nginx staging dibuat ulang dan berstatus sehat. ID container PostgreSQL, Redis, serta Cloudflare sama sebelum dan sesudah promosi. Image rilis sebelumnya dengan tag `local` dipertahankan untuk rollback aplikasi. Development dan production tidak menerima perubahan.
- Halaman login staging merespons HTTP 200 dan menyajikan bundle kandidat `/assets/index-C7jC9Pdi.js`. API health publik mengonfirmasi PostgreSQL dan Redis sehat. Nginx lulus uji konfigurasi.

## Operasi staging

Untuk memeriksa konfigurasi rilis dari root repo tanpa mencetak secret, jalankan:

```bash
docker compose --env-file .local/staging.env --env-file .local/staging-release.env \
  -f compose.staging.yaml -f compose.staging-build.yaml -f compose.staging-release.yaml \
  config --quiet
```

Untuk rollback aplikasi, image `local` dari sebelum promosi masih tersedia. Operasi rollback database mengikuti backup STG-01 dengan pemulihan ke target baru dan verifikasi sebelum pengalihan aplikasi.

STG-03 masih perlu membuktikan HTTPS, Cloudflare Access, login dan sesi, CSRF, izin per role, serta pendaftaran sintetis di staging. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)
