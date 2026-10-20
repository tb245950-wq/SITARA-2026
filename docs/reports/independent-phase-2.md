# Phase 2 — Database Foundation & Domain Design Preparation

Tanggal 2026-10-20. Otorisasi: APPROVED WITH CONDITIONS untuk foundation database, bukan desain klinis atau Phase 3. **Status akhir Phase 2: PASS — seluruh 8 acceptance criteria foundation terpenuhi.** Seluruh hasil di bawah memiliki evidence eksekusi.

## Perubahan

- Audit koneksi aktual PostgreSQL/Laravel, driver/cache/session/queue serta role dan metadata database.
- [Conventions PostgreSQL](../architecture/database-conventions.md) dan [IND-012](../adr/IND-012-database-foundation.md): naming, generated PK, FK, indexes, UTC/timestamps, framework compatibility dan prosedur operasi.
- Framework migration tunggal pada `backend/database/migrations/framework/2026_10_20_000001_create_failed_jobs_table.php`, berasal stub Laravel 13.37.0 yang dibaca. Manifest SHA256 dan command `foundation:migrate` membatasi target local Compose sitara_dev yang benar-benar kosong. DB_URL override ditolak.
- Repository migrations Laravel dibuat framework. Users/password resets/sessions/cache/jobs/job_batches tidak dibuat; driver aktif Redis. Tidak ada model, migration atau tabel domain klinis.
- [ERD framework dan draft domain](../database/logical-erd-draft.md), [dictionary/template](../database/data-dictionary-draft.md), serta [prosedur rollback dan backup/restore](../database/development-operations.md).
- `infrastructure/database/manage.py`: audit, migrate-dev, rehearsal disposable, archive create-only/checksum, restore ke DB baru tanpa destructive flags. Backup di .backups private/ignored Git dan Docker build.
- DatabaseIntegrityTest dan FoundationMigrationGuardTest; regresi Phase 1 dipertahankan, invariant schema kosong disesuaikan hanya untuk dua tabel framework. Evidence Phase 1 tidak ditimpa.
- Traceability, unresolved decisions, architecture, roadmap, README dan AGENTS diperbarui sesuai otorisasi baru; larangan migration lama tidak dipakai untuk memblokir framework scope yang sekarang disetujui.

## Audit sebelum dan sesudah

[Audit awal](../testing/evidence/phase-2-audit.txt): database sitara_dev, role sitara_dev, PostgreSQL17.11, public tables kosong, UTC, UTF8; koneksi Laravel cocok dengan container postgres. Role bootstrap masih superuser. Guard memeriksa seluruh user relations/functions/types/schema di dalam advisory lock sebelum migrate, bukan hanya tabel public.

Setelah [guarded migration](../testing/evidence/phase-2-migrate-dev.txt), hanya migrations dan failed_jobs tersedia. failed_jobs memiliki nol row di development; migrations memiliki satu entry framework. Tidak ada synthetic fixture yang disisipkan pada development. [Catalog aktual](../testing/evidence/phase-2-schema.json) mengonfirmasi tipe, nullability, defaults, index, constraints dan sequence; collation development en_US.utf8. Timestamp failed_at mengikuti upstream timestamp(0) tanpa timezone dengan sesi UTC.

[Guard nonempty](../testing/evidence/phase-2-nonempty-guard.txt) menolak pemanggilan ulang dengan expected exit1 dan membuktikan snapshot development tidak berubah. Ini PASS guard, bukan kegagalan migration.

## Hasil dan evidence

| Acceptance | Status | Evidence |
|---|---|---|
| 1. PostgreSQL foundation terdokumentasi | PASS | Audit, conventions, procedure dan schema catalog |
| 2. ADR database conventions tersedia | PASS | IND-012, decision register |
| 3. Migration framework berjalan dan diuji | PASS | Guarded migration development, idempotency pada disposable, integrity tests |
| 4. Rollback tervalidasi disposable | PASS | [Rehearsal](../testing/evidence/phase-2-rehearse.txt): rollback failed_jobs, migrations repository kosong tetap ada, remigrate berhasil |
| 5. ERD/dictionary draft tersedia | PASS artefak | Dua tabel teknis bersumber framework; template domain NOT VERIFIED |
| 6. Backup/restore sintetis diuji | PASS | Rehearsal exact rows/catalog/indexes/constraints/sequences match dan insert sequence valid; [backup development ke disposable](../testing/evidence/phase-2-dev-backup-restore.txt) juga match |
| 7. Seluruh regression Phase 1 | PASS | [Verification](../testing/evidence/phase-2-verification.md): unit/feature, PG/Redis integration, frontend tests/build, smoke, Composer/Pint/Nginx/isolation |
| 8. Git lokal bersih/commit | PASS | Commit implementasi 06e0ac1; laporan disimpan pada commit penutup, Git lokal main tanpa remote |

Final regression: 14 unit/feature tests / 61 assertions, 1 PG/Redis integration test / 8 assertions, 3 frontend tests dan TypeScript/Vite build PASS. Seluruh 11 check pada verification runner keluar code0; tidak ada test skip pada seleksi final.

Database integrity rehearsal: 3 tests / 16 assertions, mencakup generated PK, unique/not-null/default timestamp, FK restrict, savepoint rollback dan UTC conversion. FK fixtures memakai TEMP tables generik pada database disposable; tidak menjadi schema aplikasi. Backup/restore membandingkan nilai, kolom/defaults, indexes, constraint serta sequence state, kemudian membuktikan insert baru tidak bertabrakan. Source development tidak ditimpa restore.

Masalah yang diperbaiki: snapshot awal sequence memakai whole-row sequence yang tidak didukung PostgreSQL; diganti explicit last_value/is_called subquery. [Percobaan gagal](../testing/evidence/phase-2-rehearse-attempt-1.txt) tetap disimpan dan database percobaan tidak dihapus. PHPUnit12 memakai opsi --exclude-group terpisah, bukan comma-list; hasil final memisahkan test disposable/integration dari unit test tanpa skip.

## Artefak development yang dipertahankan

- sitara_p2_61862764c5a8_migration: percobaan snapshot awal, hanya framework.
- sitara_p2_804fd1c10f7d_migration: rehearsal source dengan satu synthetic failed-job.
- sitara_p2_6596dd9d67f0_restore: restore rehearsal, termasuk satu insert sintetis untuk sequence check.
- sitara_p2_794e8b88f9f7_restore: hasil restore actual development backup; failed_jobs kosong.
- Dua archive custom-format dan SHA256 sidecars di .backups, nama/hash pada output rehearsal dan dev-backup-restore. File tidak disimpan di Git. Tidak ada drop database, reset schema development, penghapusan atau perubahan volume/aplikasi lain.

[Source/image match](../testing/evidence/phase-2-source-match.txt) membuktikan 8 file penting termasuk migration/manifest/config/tests sama dengan image final. [Audit akhir](../testing/evidence/phase-2-audit-final.txt) memperlihatkan hanya dua tabel framework development.

## Commit lokal

- Baseline Phase 1: `8fa156c` dan `1b8fde6`.
- Implementasi Phase 2: `06e0ac1` — framework migration, safety guards, DB integrity/backup/restore, conventions, draft database, regression/evidence.
- Commit dokumentasi penutup memuat laporan ini dan manifest; lihat `git log -1 --oneline` untuk hash commit yang memuat file laporan. Hash diri sendiri tidak ditanamkan dalam file.

[Manifest perubahan](../testing/evidence/phase-2-files.txt) mencatat file pada commit implementasi. Git lokal main tanpa remote, push atau merge. Identitas commit default lingkungan root <root@secdev>; seluruh runtime service tetap non-root.

Tidak ada blocker foundation yang tersisa. Kegagalan snapshot awal telah diperbaiki; hasil rehearsal dan regression final PASS.

## Remaining decisions / batas verifikasi

Tidak ada klaim FR canonical terverifikasi: 0/target37 teridentifikasi dari canonical tetap NOT VERIFIED. Metadata framework dan conventions teknis tidak menentukan identifier pasien, roles, tenancy, retensi, cascade/soft-delete atau aturan klinis.

OPEN sebelum staging: pemisahan role owner/migrator/runtime least privilege (dev saat ini bootstrap superuser), archive encryption/off-host retention, production backup schedule/RPO/RTO dan restore authorization. Keempat database disposable dipertahankan tanpa cleanup otomatis; keputusan cleanup tidak termasuk operasi fase ini.

Tidak ada Phase 3/auth/RBAC/Sanctum flow, worker/job nyata, public deployment atau akses GitLab internal. Phase 3 memerlukan persetujuan pengguna berikutnya dan scope yang tidak mengasumsikan role/aturan yang belum diverifikasi.
