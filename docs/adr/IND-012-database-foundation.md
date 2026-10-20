# IND-012 — Database foundation dan batas migration

Tanggal: 2026-10-20. Status: IMPLEMENTED dalam otorisasi Phase 2, hasil eksekusi pada laporan. Ini ADR independen; ADR/37 FR canonical tetap NOT VERIFIED.

Konteks: Phase 1 tidak memiliki tabel/model/migration. Pengguna mengizinkan framework migration hanya pada development database yang terbukti kosong, serta rollback/restore pada disposable. Stack memakai Redis untuk session/cache/queue, tetapi failed queue provider memakai database-uuids.

Keputusan: terapkan [conventions](../architecture/database-conventions.md), pilih generated bigint untuk PK foundation dan ikuti tipe internal upstream untuk tabel framework. UTC untuk sesi DB, FK restrict/no action sebagai default teknis, index sesuai constraint dan bukti query, timestamps eksplisit. Pilihan identifier dan lifecycle domain tetap menunggu FR; ini tidak membuat entitas klinis.

Sumber framework yang benar-benar dibaca pada vendor Laravel 13.37.0:

- `src/Illuminate/Queue/Console/stubs/failed_jobs.stub`: id, uuid unique, connection, queue, payload, exception, failed_at default timestamp, compound index connection/queue/failed_at; digunakan utuh dengan penggantian table placeholder.
- `src/Illuminate/Cache/Console/stubs/cache.stub` dan `Queue/Console/stubs/jobs.stub`: diperiksa, tidak dijalankan karena Redis.
- `Database/Migrations/DatabaseMigrationRepository.php::createRepository`: migrations.id increments (integer), migration varchar, batch integer; dibuat Laravel, bukan migration domain.
- Migration users/session dari skeleton Phase 1 sudah dihilangkan; tidak dikembalikan dan tidak dijalankan. Tidak ada users, password_reset_tokens atau personal_access_tokens pada fase ini.

Pisahkan migration framework dalam path khusus dan SHA256 manifest. Perintah foundation:migrate menolak environment/host/database yang salah atau DB_URL override, perubahan manifest, target nonempty, serta memakai advisory lock pada eksekusi. Target development sengaja dikunci ke sitara_dev; nama lain tidak otomatis diizinkan. Raw Artisan migrate tetap fungsi framework; operator memakai wrapper yang terdokumentasi.

Backup memakai pg_dump custom format dari container PostgreSQL versi yang sama dengan server, archive/checksum create-only private. Restore selalu ke database disposable baru, dengan pg_restore single-transaction/exit-on-error/no-owner/no-privileges, tanpa --clean. Tidak ada drop database/volume otomatis. Rehearsal menyimpan synthetic failed-job di disposable saja; development hanya menerima schema framework.

Alternatif ditolak: menjalankan seluruh skeleton (menciptakan users/session/cache/jobs yang belum dibutuhkan), menurunkan schema klinis dari judul FR, migrate:fresh/reset, restore ke database development yang berisi data, atau menunggu repository lama.

Konsekuensi: database development tidak kosong setelah migration, sehingga invariant Phase 1 berubah menjadi hanya dua tabel framework yang disetujui. Semua coverage API/Redis/frontend lama tetap dijalankan; pemeriksaan tidak dilemahkan untuk membolehkan tabel domain. Service restart/rebuild tidak menjalankan migration. Disposable DB/archive disimpan untuk evidence, cleanup hanya melalui keputusan terpisah.

Sumber resmi: [Laravel migrations](https://laravel.com/docs/13.x/migrations), [PostgreSQL pg_dump](https://www.postgresql.org/docs/17/app-pgdump.html), [pg_restore](https://www.postgresql.org/docs/17/app-pgrestore.html). RPO/RTO, role segregation, production retention/encryption/off-host backup dan clinical identifiers belum diputuskan oleh ADR ini.
