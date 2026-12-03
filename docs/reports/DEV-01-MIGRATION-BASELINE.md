# DEV-01 — Verifikasi target development dan manifest migration

**2 Desember 2026 · LULUS untuk verifikasi target dan penyusunan manifest.** DEV-02 masih memerlukan rehearsal PostgreSQL sebelum manifest diterapkan.

## Target yang diverifikasi

- Compose project backend dan PostgreSQL sama-sama `sitara-independent`. Backend aktif memakai `sitara-development/backend:php8513-20261202` dengan image ID `sha256:d53611fefaec8c29ced4c82fe7b7ba1d470345ff2a6b87865058c776a75f965d`.
- Backend melaporkan `APP_ENV=local`, `SITARA_DEPLOYMENT_TARGET=development`, `DB_HOST=postgres`, dan `DB_DATABASE=sitara_dev`.
- Kueri PostgreSQL 17.11 dalam transaksi read-only mengonfirmasi database dan role `sitara_dev`. System identifier `7714694487883083798` cocok dengan nilai yang dipatok di backend.
- Schema `public` berisi 0 tabel dan `public.migrations` belum ada. Pemeriksaan tidak mengubah database, akun, container, atau konfigurasi staging maupun production.
- Seluruh 29 file migration di image backend identik dengan checkout berdasarkan SHA-256. HEAD saat diperiksa adalah `e0c39cd`, dengan perubahan lain yang sudah ada di working tree.

## Manifest kandidat DEV-02

Urutan global berikut mempertahankan dependensi lintas direktori. Foundation auth menyediakan tabel `users` sebelum admin, registry template dan pendaftaran menggunakannya. Migration role dan permission tetap mengikuti urutan timestamp karena beberapa migration memperbarui role yang sama.

1. `framework/2026_10_20_000001_create_failed_jobs_table.php`
2. `auth/2026_10_20_000002_create_auth_foundation.php`
3. `admin/2026_10_22_000003_create_technical_admin_foundation.php`
4. `clinical/2026_11_05_000001_create_clinical_template_registry.php`
5. `patient/2026_11_06_000001_create_patients_table.php`
6. `patient/2026_11_06_000002_create_rm_records_table.php`
7. `patient/2026_11_06_000003_create_patient_registration_foundation.php`
8. `admin/2026_11_06_000004_add_admin_klinik_registration_permission.php`
9. `admin/2026_11_06_000005_add_therapist_and_psychologist_roles.php`
10. `admin/2026_11_06_000006_expand_admin_klinik_registration_permissions.php`
11. `patient/2026_11_06_000007_extend_patient_intake_registration.php`
12. `admin/2026_11_08_000008_add_patient_directory_permission.php`
13. `auth/2026_11_08_000009_add_audit_entity_reference.php`
14. `admin/2026_11_08_000010_grant_service_catalog_read.php`
15. `patient/2026_11_10_000012_reconcile_admin_klinik_patient_service_read.php`

Empat belas migration di `database/migrations/provisional/` mengikuti stack UAT sintetis terisolasi. Registry klinis pada manifest ini menyediakan metadata template. Aktivasi template, pembuatan akun dan penggunaan data pasien tidak termasuk DEV-01.

## Implikasi untuk DEV-02

- Jalankan rehearsal terhadap 15 file dalam urutan di atas pada PostgreSQL disposable. Cek tabel, constraint, permission hasil akhir, dan bahwa percobaan apply kedua tidak menjalankan migration ulang.
- Skrip historis `phase3.py migrate-dev` mensyaratkan baseline framework dan memeriksa hasil dengan satu migration auth awal. Direktori auth sekarang juga memuat migration audit 8 November. Memakai seluruh direktori dengan guard lama dapat menulis schema sebelum assertion akhir gagal. Untuk DEV-02, jalankan baseline dengan path file yang eksplisit dan jangan gunakan skrip historis itu untuk manifest lengkap tanpa penyesuaian.
- Setelah rehearsal lulus, periksa ulang identitas target dan baseline `sitara_dev` sebelum menjalankan migration yang sudah direview. Jika baseline berubah, cocokkan riwayat yang ada dengan manifest sebelum melanjutkan.

[Backlog dev ke staging](../tasks/DEV-TO-STAGING.md) · [Operasi database dev](../database/development-operations.md) · [Prosedur autentikasi](../security/authentication.md)
