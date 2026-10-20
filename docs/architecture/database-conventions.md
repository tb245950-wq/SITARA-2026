# PostgreSQL foundation conventions — Phase 2

Status: keputusan teknis lokal dalam otorisasi Phase 2; bukan verifikasi FR/domain. ADR: [IND-012](../adr/IND-012-database-foundation.md).

| Aspek | Keputusan |
|---|---|
| Engine/schema | PostgreSQL 17, UTF8, schema public untuk foundation; koneksi Laravel timezone UTC |
| Names | lower_snake_case, tabel plural sesuai Laravel; kolom singular; tanpa quoted mixed-case/reserved words. Nama constraint/index eksplisit bila panjang, maksimal 63 byte; pemendekan dicatat di dictionary |
| PK | bigint yang dihasilkan PostgreSQL untuk tabel foundation baru; Laravel `$table->id()` menghasilkan bigserial. Tidak membuat identifier pasien. UUID/external identifier domain menunggu requirement |
| Framework exceptions | migrations.id integer/serial sesuai repository Laravel; failed_jobs.uuid varchar(255) unique, merupakan UUID kegagalan queue, bukan PK entitas bisnis |
| FK | `<referenced_singular>_id`, tipe identik PK; integritas di database, NOT NULL kecuali optionality terverifikasi; default delete/update RESTRICT/NO ACTION. Cascade hanya dengan keputusan eksplisit; tidak ada FK pada dua tabel framework saat ini |
| Index | PK dan unique constraint terlebih dahulu; index FK sisi referencing ditambahkan secara eksplisit bila ada FK baru; composite index berdasarkan query yang terbukti, tanpa duplikasi index PK/unique. Suffix Laravel `_index`, `_unique`, `_foreign`; PK PostgreSQL `_pkey` |
| Timestamps | Untuk tabel foundation baru di luar framework: created_at/updated_at `timestamptz(6)` UTC bila dibutuhkan; nullable/default dinyatakan eksplisit. Upstream failed_jobs.failed_at memakai timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP; dipertahankan demi kompatibilitas dan ditulis via sesi UTC. migrations tidak memiliki timestamps |
| Deletion/retention | Tidak mengasumsikan soft delete, retensi klinis, auditing bisnis atau penghapusan cascade; keputusan domain masih OPEN |
| Values | Hindari float untuk nilai presisi; gunakan constraints berdasarkan sumber. Tidak menetapkan enum/status klinis, tenancy atau kebijakan validasi bisnis |
| Migration | Framework dipisah di database/migrations/framework dengan hash manifest; nama timestamp_action_table; perubahan baru berupa migration baru setelah review. Tidak mengedit migration yang telah diaplikasikan |

## Audit konfigurasi

Baseline Phase 1 dibaca: PostgreSQL/Redis tanpa host port; root .env private; cache/session/queue Redis, queue.failed.driver database-uuids. Karena itu users/password_reset_tokens/sessions/cache/cache_locks/jobs/job_batches tidak dibuat. Hanya failed_jobs diperlukan untuk penyimpanan kegagalan queue yang sudah dikonfigurasi, tanpa menambah worker atau workflow.

Sebelum migration, audit langsung sitara_dev menunjukkan public tables kosong, UTC, UTF8, role sitara_dev superuser. Guard tambahan memeriksa seluruh relasi/routine/type dan schema pengguna, bukan hanya tabel public. Role superuser berasal bootstrap image PostgreSQL development; pemisahan role owner/migrator/runtime dengan least privilege tetap OPEN sebelum staging, tanpa perubahan privilege yang memengaruhi service lain pada fase ini.

Default driver Laravel sekarang pgsql; timezone koneksi UTC; timeout PDO tetap DB_CONNECT_TIMEOUT. Framework sessions/cache/jobs masih tersedia sebagai opsi konfigurasi framework, tetapi driver aktif memakai Redis. Tidak ada migrasi otomatis pada startup.

## Evidence dan batas kesimpulan

Lihat [laporan Phase 2](../reports/independent-phase-2.md). Pengujian FK/transaction menggunakan TEMP tables generik pada database disposable, bukan desain domain atau migration baru untuk aplikasi. Tidak ada FR yang diubah statusnya.
