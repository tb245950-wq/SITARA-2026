# Architecture baseline — independent modular monolith

Status: foundation Phase 1–3 telah diuji sesuai laporan masing-masing. Phase 4 memulihkan 37 FR dan kontrak dokumentasi S04-FS-05 dari Notion; tidak mengakses accepted engineering artifacts di GitLab. Target domain dan acceptance seluruh 37 FR tetap NOT VERIFIED; [bounded design](../design/patient-identity-intake.md) belum melewati implementation gate.

```mermaid
flowchart LR
    Browser[Browser loopback / SSH tunnel] --> Nginx[Nginx non-root :18080]
    Nginx -->|SPA + HMR| Frontend[Vue 3 TS / Vite :5173]
    Nginx -->|/api/* FastCGI| API[Laravel PHP-FPM :9000]
    API --> PG[(PostgreSQL internal)]
    API --> Redis[(Redis internal)]
```

Diagram menunjukkan foundation Phase 1. Sanctum, worker dan modul domain adalah target fase berikutnya, belum diimplementasikan.


Laravel adalah satu deployable aplikasi dengan batas modul internal. Infrastructure adapters menangani database, queue dan layanan eksternal. Controller memvalidasi request; layanan aplikasi mengorkestrasi use case; akses lintas modul melalui kontrak internal yang eksplisit. Pembagian modul bisnis baru ditetapkan setelah FR dan glossary dibaca. Tidak diasumsikan microservices, entitas klinis, atau kebijakan RBAC tertentu.

Vue mengonsumsi REST API dengan JSON; prefix `/api/v1` diusulkan. Nginx menyajikan SPA dan meneruskan API ke Laravel melalui PHP-FPM. Fallback SPA harus tidak menelan error route API. Kontrak error, pagination dan versioning perlu disepakati sebelum fitur pertama.

Docker Compose development direncanakan memuat nginx, backend PHP-FPM, frontend Vite, postgres, redis, dan worker; scheduler ditambahkan bila ada kebutuhan terverifikasi. Worker memakai image backend yang sama. Dev frontend Vite melalui proxy terpisah untuk HMR; build SPA statis untuk staging. Compose production adalah template masa depan dan tidak memberikan izin deployment publik.

PostgreSQL dan Redis hanya berada di jaringan internal Compose; tidak dipublikasikan ke internet. Development ingress diusulkan bind loopback, diakses via SSH tunnel pada server pribadi. Named volumes untuk persistensi development; hanya data sintetis. Kredensial tidak disimpan di Git. Health checks, retry/backoff dan logging terstruktur disiapkan pada scaffold; log tidak boleh memuat isi pasien atau secret.

Sanctum untuk SPA same-origin dengan session cookie dan CSRF diusulkan; detail origin, cookie, expiry dan session store perlu keputusan ADR. Autentikasi tidak menggantikan authorization: policy Laravel akan diperlukan, tetapi role dan izin bisnis menunggu FR. PostgreSQL adalah sumber data utama; Redis untuk cache dan queue. Invalidasi cache dan idempotensi job didefinisikan sesuai use case terverifikasi, bukan asumsi klinis.

Versi PHP/Laravel/Node/Vue/PostgreSQL/Redis/Nginx, image digest, dukungan kompatibilitas, extension PHP, serta dependency lockfiles harus diverifikasi saat Phase 1. Tidak ada dependency diinstal pada Phase 0.

Struktur target mengikuti instruksi pengguna: backend/, frontend/, infrastructure/nginx/, infrastructure/docker/, docs/{requirements,architecture,database,adr,testing,reports}, .env.example, .gitignore, docker-compose.yml, docker-compose.production.yml dan README.md. Direktori kode dan Compose ditunda ke Phase 1.

## Phase 1 implemented foundation (2026-10-20)

Otorisasi Phase 1 diberikan pengguna dengan syarat acceptance harus diuji. Implementasi baru memakai Laravel 13 (composer.lock), PHP 8.4 FPM dengan pdo_pgsql/phpredis, Vue 3 + TS + Vite, Node 22, PostgreSQL 17, Redis 7.4 dan Nginx unprivileged 1.28. Base images dipin ke digest yang di-resolve pada build; npm/composer lockfiles diikutkan. Package repository publik digunakan hanya untuk dependency stack; tidak ada akses GitLab internal.

Lima service foundation: backend, frontend, postgres, redis, nginx. Nginx loopback 18080 mengirim `/api/*` melalui FastCGI ke front controller Laravel dan `/` ke Vite termasuk WebSocket HMR. Ini development image dengan test dependencies, bukan image production. Source disalin ke image; rebuild diperlukan untuk perubahan kode. Tidak ada bind mount code/dependency host. Worker/scheduler belum berjalan karena belum ada job yang dibutuhkan foundation.

Health API yang disetujui adalah `/api/health`, pengecualian foundation terhadap prefix `/api/v1` yang masih usulan domain. Pemeriksaan read-only SELECT 1 dan Redis PING memberi 200/503. CLI health backend menggunakan service check yang sama; health Nginx melewati HTTP API. Tidak ada schema/domain model atau auto migration. Redis dipakai konfigurasi cache/session/queue; auth, RBAC dan pengujian queue use case ditunda.

CORS hanya origin development eksplisit GET/OPTIONS; credentials false. Error API generik JSON menyimpan status dan header seperti Allow, tanpa stack trace. Log Laravel JSON stderr. APP_DEBUG=false. Credentials development dibuat secara lokal, diabaikan Git dan Docker build context. Semua service memakai user non-root; hanya Nginx publish loopback. Detail evidence aktual dan keterbatasan ada di laporan Phase 1.

Sanctum SPA/session authentication telah diimplementasikan pada Phase 3; lihat IND-013 dan laporan Phase 3. Source recovery Phase 4 memetakan foundation sebagai evidence relevan saja, bukan canonical acceptance R01.x atau persetujuan patient role/object matrix. Tidak ada klinis yang diimplementasikan.

## Phase 2 database foundation

Phase 2 diotorisasi untuk framework foundation saja. Default DB driver pgsql dan sesi UTC. Hanya migrations (repository Laravel) serta failed_jobs yang dibuat; tidak ada schema/model domain atau tabel users/session/cache/jobs. Driver cache/session/queue tetap Redis; worker/auth belum dibuat.

[IND-012](../adr/IND-012-database-foundation.md) dan [database conventions](database-conventions.md) menetapkan batas teknis. Migration framework dipisah dan diverifikasi hash; command khusus menolak DB development nonempty. Backup/restore/rollback diuji di database disposable menggunakan data sintetis, tanpa operasi terhadap volume.

Regression menjaga seluruh perilaku Phase 1; invariant empty schema disesuaikan menjadi empty-before-init atau tepat dua tabel framework. Phase 1 evidence historis tetap dipertahankan; Phase 2 evidence memakai prefix tersendiri. Sumber canonical tetap NOT VERIFIED.
