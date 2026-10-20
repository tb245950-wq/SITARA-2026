# IND-011 — Independent foundation scaffold

Tanggal: 2026-10-20. Status: IMPLEMENTED dalam scope otorisasi Phase 1; bukan persetujuan requirement klinis. Pengujian acceptance dirujuk di laporan, tidak disimpulkan dari status ADR.

Konteks: tool host PHP 8.4 tersedia namun Composer host 2.0.14 usang dan Node host 20 tidak memenuhi Vitest 5. Docker tersedia; banyak aplikasi lain sudah berjalan. Foundation harus terisolasi dan non-root.

Keputusan:

- Pakai container Composer 2/PHP 8.4 dan Node 22; lock dependency PHP/npm serta digest base images. Tidak mengganti toolchain global atau service aplikasi lain. Node host hanya digunakan untuk bootstrap lockfile awal; runtime dan tests memakai Node container yang sesuai.
- Laravel 13 didukung PHP 8.4, mengikuti dokumentasi resmi [release policy](https://laravel.com/docs/13.x/releases). Vue TS scaffold memakai Vite dan batas engine Node sesuai [Vite guide](https://vite.dev/guide/). Semua versi terpasang dicatat di evidence.
- Hanya dependency foundation/test: framework, Vue/Vite/TS, PHPUnit/Mockery/Collision/Pint, Vitest; hapus dependency skeleton yang tidak dipakai (Tinker/Faker/Pail/Pao). Sanctum menunggu fase auth. Tidak memasang Boost yang disarankan file AGENTS skeleton karena instruksi pengguna melarang dependency tak diperlukan; AGENTS diganti dengan instruksi foundation yang sesuai.
- Hilangkan generated User model/factory/seeder dan migration default sebelum commit. Skeleton diunduh dengan --no-install --no-scripts sehingga hook migration/key generation bawaan tidak dijalankan. Composer scripts disederhanakan menjadi discovery dan test.
- Nginx unprivileged -> PHP-FPM backend dan Vite frontend. Runtime non-root untuk seluruh service. Publish hanya 127.0.0.1:18080; PostgreSQL/Redis tanpa host port. Dedicated project dan named volumes; tidak ada volume yang dihapus.
- Generate APP_KEY dan password DB acak dalam .env 0600 melalui script create-only. Tidak menyertakan .env ke build context atau Git. Contoh environment tidak berisi credentials aktual.
- GET /api/health readiness read-only memeriksa dua dependency; HTTP 503 bila salah satunya gagal. Dependency error tidak ditampilkan/dilog mentah. CORS allowlist development tanpa credentials; JSON errors tersanitasi. Mengikuti extension points [Laravel errors](https://laravel.com/docs/13.x/errors) dan [Redis](https://laravel.com/docs/13.x/redis).

Alternatif: host service/shared DB ditolak untuk isolasi dan reproducibility; full starter kit auth ditunda karena di luar scope; Laravel web server development tunggal tidak dipakai sebagai jalur Compose utama karena acceptance mensyaratkan Nginx.

Konsekuensi: rebuild image diperlukan ketika source berubah; build pertama membutuhkan registry publik. Development image membawa dev/test dependencies, tidak layak dianggap production. Queue worker, authentication, schema, domain, staging/production Compose dan browser UAT belum termasuk. Tidak ada database migrations pada start/build/test.

Connection timeout PostgreSQL menggunakan PDO::ATTR_TIMEOUT (bukan key config Laravel connect_timeout yang tidak dibaca connector). Rujukan: [PHP PDO_PGSQL driver](https://github.com/php/php-src/blob/PHP-8.4/ext/pdo_pgsql/pgsql_driver.c). Redis connect/read timeout dikonfigurasi eksplisit.
