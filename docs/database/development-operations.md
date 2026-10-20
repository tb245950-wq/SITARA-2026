# Development database migration, rollback, backup dan restore

Hanya untuk project Compose sitara-independent; target development sitara_dev. Aplikasi harus dibangun/up mengikuti README. Tidak ada operasi terhadap volume PostgreSQL, database perusahaan, atau deployment publik.

## Audit dan migration satu kali

```sh
python3 infrastructure/database/manage.py audit
python3 infrastructure/database/manage.py rehearse
python3 infrastructure/database/manage.py migrate-dev
```

Audit membaca koneksi Laravel/PG, target, timezone, encoding, user dan tabel tanpa password. Rehearse membuat DB disposable baru bernama sitara_p2_<random>_migration dan _restore; rollback dan data sintetis hanya pada DB tersebut. migrate-dev menolak database nonempty sebelum menulis apa pun; wrapper Laravel memeriksa ulang objek pengguna dan manifest di dalam advisory lock. Hanya failed_jobs dan repository migrations dapat dibuat. Tidak ada migration otomatis saat startup.

Pemanggilan migrate-dev kedua akan ditolak secara sengaja, bukan reset/idempotent repair. Untuk database yang sudah memiliki data atau migration berikutnya, buat rencana perubahan/review/backup tersendiri; jangan memakai migrate:fresh/reset atau bypass guard.

## Rollback tervalidasi pada disposable

Rehearse menjalankan perintah berikut di container backend dengan DB_DATABASE diarahkan ke DB disposable yang baru dibuat oleh script, bukan sitara_dev:

```text
php artisan migrate --path=database/migrations/framework --force --no-interaction
php artisan migrate --path=database/migrations/framework --force --no-interaction
php artisan test --group=database
php artisan migrate:rollback --path=database/migrations/framework --step=1 --force --no-interaction
php artisan migrate --path=database/migrations/framework --force --no-interaction
```

Check: migrate kedua tidak mengubah snapshot; integrity tests memakai transaksi/TEMP fixtures; rollback menghapus failed_jobs dan row migration terakhir, menyisakan migrations kosong; remigrate berhasil. Down migration menjatuhkan failed_jobs, sehingga hanya diuji pada disposable sebelum data sintetis backup disisipkan. Tidak ada perintah rollback development yang disediakan otomatis.

## Backup dan restore development

```sh
python3 infrastructure/database/manage.py backup-dev
python3 infrastructure/database/manage.py restore-disposable --archive .backups/NAMA_DARI_OUTPUT.dump
```

backup-dev read-only menggunakan pg_dump custom format, no-owner/no-privileges, archive unik mode0600 dalam .backups mode0700, dengan SHA256 sidecar. File tidak ditimpa, tidak masuk Git atau Docker build context. pg_restore --list memeriksa archive. Gunakan hanya archive terpercaya yang dibuat tool ini.

restore-disposable memeriksa path/checksum, membuat database baru yang terbukti kosong, lalu pg_restore --single-transaction --exit-on-error --no-owner --no-privileges. Tidak memakai --clean/--create/disable-triggers dan tidak menimpa sitara_dev. Jika gagal, archive/DB disposable tetap disimpan untuk pemeriksaan; tidak ada cleanup/destructive retry otomatis.

Rehearsal sintetis membandingkan rows, columns/defaults, indexes, constraints serta sequence state source/restore; insert berikutnya memeriksa sequence tidak bertabrakan. Backup bukan pengganti uji restore. PostgreSQL client berasal service PG17 yang sama dengan server, bukan Composer PHP libpq.

Artefak dan database disposable yang dibuat tercatat pada evidence Phase 2. Jangan menyalin file backup atau secret ke Git/laporan. Archive saat ini hanya berisi metadata framework dan synthetic fixture. Retensi/off-host/enkripsi archive/RPO/RTO production belum ditetapkan. Role development masih bootstrap superuser; izin runtime/migrator terpisah memerlukan keputusan sebelum staging.
