# Data dictionary draft — framework foundation

Status domain: NOT VERIFIED. Definisi di bawah adalah metadata framework Laravel 13.37.0, bukan requirement bisnis. Tipe/index aktual divalidasi melalui PostgreSQL dan rehearsal Phase 2; lihat laporan/evidence.

| Tabel.atribut | Tipe PostgreSQL | Null | Default / key | Definisi teknis dan sumber |
|---|---|---|---|---|
| migrations.id | integer | Tidak | serial sequence, PK | ID repository migration; DatabaseMigrationRepository::createRepository |
| migrations.migration | varchar(255) | Tidak | Tidak ada | Nama migration yang dieksekusi |
| migrations.batch | integer | Tidak | Tidak ada | Kelompok eksekusi rollback Laravel; bukan FK |
| failed_jobs.id | bigint | Tidak | bigserial sequence, PK | Identifier record failed queue |
| failed_jobs.uuid | varchar(255) | Tidak | UNIQUE | UUID kegagalan queue dari failed provider; tipe framework string, bukan native UUID atau identifier pasien |
| failed_jobs.connection | varchar(255) | Tidak | Tidak ada | Nama koneksi queue |
| failed_jobs.queue | varchar(255) | Tidak | Tidak ada | Nama queue |
| failed_jobs.payload | text | Tidak | Tidak ada | Payload framework; rehearsal hanya JSON sintetis, tidak menetapkan struktur payload bisnis |
| failed_jobs.exception | text | Tidak | Tidak ada | Pesan exception queue; rehearsal hanya string sintetis |
| failed_jobs.failed_at | timestamp(0) without time zone | Tidak | CURRENT_TIMESTAMP | Timestamp framework pada sesi UTC; bukan created_at/updated_at |

Index: migrations_pkey; failed_jobs_pkey; failed_jobs_uuid_unique; failed_jobs_connection_queue_failed_at_index. Tidak ada FK pada tabel framework ini. Tidak ada soft delete atau aturan retensi yang disetujui. Payload/exception perlu review sanitasi/retensi sebelum job nyata ditambahkan; tidak ada worker atau data pasien pada fase ini.

## Template domain kosong

| Entitas | Atribut | Definisi | Tipe logis/fisik | Null/default | PK/FK/unique/index | Domain/constraint | Klasifikasi/retensi | FR + revisi + locator | Status |
|---|---|---|---|---|---|---|---|---|---|
| Belum terverifikasi | Belum diketahui | Belum dibaca | Belum dipilih | Belum dipilih | Belum dipilih | Belum dibaca | Belum disetujui | Tidak tersedia | NOT VERIFIED |

Template bukan entitas. Identitas klinis, enum/status, tenancy, timestamps bisnis dan retensi menunggu sumber canonical. Conventions foundation tidak menggantikan FR.
