# DEV-02 — Rehearsal dan penerapan migration development

**2 Desember 2026 · LULUS.** Kelima belas migration dalam manifest DEV-01 berhasil diterapkan ke database disposable dan ke `sitara_dev` pada PostgreSQL 17.11.

## Target dan pelaksanaan

- Compose project `sitara-independent` memakai backend `sitara-development/backend:php8513-20261202` dengan image ID `sha256:d53611fefaec8c29ced4c82fe7b7ba1d470345ff2a6b87865058c776a75f965d`. SHA-256 untuk 15 file di image cocok dengan source.
- Sebelum penerapan, aplikasi mengonfirmasi `APP_ENV=local`, driver PostgreSQL, host `postgres`, database `sitara_dev`, dan system identifier `7714694487883083798`. Schema `public` masih kosong dan tabel `migrations` belum ada.
- Rehearsal yang lulus menggunakan `sitara_dev02_20261202140122_077163`. Percobaan awal pada `sitara_dev02_20261202140113_84710e` berhasil menjalankan SQL tetapi berhenti pada pemeriksaan hasil karena nama tabel yang diharapkan keliru. Nama itu dikoreksi menjadi `template_versions`, sesuai source, dan rehearsal diulang dari database baru. Kedua database disposable dipertahankan.
- Laravel menerima 15 path file eksplisit dalam urutan manifest. Migration provisional tetap di luar target dev. [Manifest DEV-01](DEV-01-MIGRATION-BASELINE.md)

## Bukti hasil

| Pemeriksaan | Disposable | Development |
|---|---|---|
| Riwayat migration sama dengan manifest | 15 migration | 15 migration |
| Schema public | 15 tabel | 15 tabel |
| Foreign key dan check constraint | 16 foreign key, 13 check | 16 foreign key, 13 check |
| Trigger perlindungan audit | Dua trigger aktif pada schema | Dua trigger aktif pada schema |
| Pemeriksaan role | Admin Klinik, Terapis, dan Psikolog tersedia. Admin Klinik punya `patients.read` dan `services.read`. | Sama |
| Percobaan migrate kedua | Laravel melaporkan `Nothing to migrate` | Laravel melaporkan `Nothing to migrate` |

Hasil dump schema public dari rehearsal dan dev identik setelah metadata acak pg_dump diabaikan. Percobaan kedua mempertahankan hasil dump schema pada kedua target. Tabel `users` dan `patient_registrations` sama-sama 0 record. API health lokal dan publik melaporkan PostgreSQL dan Redis sehat. Halaman login publik dev merespons HTTP 200.

DEV-03 siap dimulai dengan provisioning akun sintetis dan pengujian login serta otorisasi. Staging dan production belum menerima migration ini. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)
