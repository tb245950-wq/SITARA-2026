# Resolved foundation issues

- Build awal memakai postgresql-dev yang menarik toolchain PostgreSQL terlalu luas; dibatalkan (exit 130) dan diganti libpq-dev. Tidak ada data/volume dihapus.
- Build berikutnya mencapai Composer namun gagal exit 1: `/app/vendor does not exist and could not be created`. Penyebab: WORKDIR /app dibuat root sebelum USER sitara. Diperbaiki dengan chown direktori kerja sebelum install dependency non-root; build ulang menggunakan cached extension layer.
- Test CORS awal mengasumsikan header selalu absen untuk origin yang tidak diizinkan. Library memakai allowlisted origin tetap untuk konfigurasi satu origin; test diperbaiki untuk memastikan header tidak mengizinkan origin peminta atau wildcard. Test backend selanjutnya PASS 11 tests.
- Warnings test .env tidak ada diperbaiki dengan file kosong tanpa secret pada image; konfigurasi runtime tetap diinjeksi Compose.
- Key config Laravel connect_timeout yang tidak dibaca connector diganti opsi PDO::ATTR_TIMEOUT berdasarkan source driver PHP. Hasil integrasi final dicatat terpisah.

Issue dianggap tertutup hanya berdasarkan build/test final yang dirujuk laporan. Raw intermediate build log lokal diabaikan Git; error relevan dipertahankan di sini.
