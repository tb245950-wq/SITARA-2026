# Architecture baseline — independent modular monolith

Status: PASS untuk dokumentasi stack yang diinstruksikan pengguna. Detail desain di bawah adalah usulan teknis; validasi domain dan persetujuan keputusan terbuka lihat ADR. Tidak mengklaim sesuai S04-FS-05 canonical yang belum dibaca.

```mermaid
flowchart LR
    Browser[Vue 3 + TypeScript SPA] --> Nginx[Nginx reverse proxy]
    Nginx --> Static[SPA static assets]
    Nginx --> API[Laravel REST API + Sanctum]
    API --> PG[(PostgreSQL)]
    API --> Redis[(Redis cache dan queue)]
    Worker[Laravel queue worker] --> Redis
    Worker --> PG
```

Laravel adalah satu deployable aplikasi dengan batas modul internal. Infrastructure adapters menangani database, queue dan layanan eksternal. Controller memvalidasi request; layanan aplikasi mengorkestrasi use case; akses lintas modul melalui kontrak internal yang eksplisit. Pembagian modul bisnis baru ditetapkan setelah FR dan glossary dibaca. Tidak diasumsikan microservices, entitas klinis, atau kebijakan RBAC tertentu.

Vue mengonsumsi REST API dengan JSON; prefix `/api/v1` diusulkan. Nginx menyajikan SPA dan meneruskan API ke Laravel melalui PHP-FPM. Fallback SPA harus tidak menelan error route API. Kontrak error, pagination dan versioning perlu disepakati sebelum fitur pertama.

Docker Compose development direncanakan memuat nginx, backend PHP-FPM, frontend Vite, postgres, redis, dan worker; scheduler ditambahkan bila ada kebutuhan terverifikasi. Worker memakai image backend yang sama. Dev frontend Vite melalui proxy terpisah untuk HMR; build SPA statis untuk staging. Compose production adalah template masa depan dan tidak memberikan izin deployment publik.

PostgreSQL dan Redis hanya berada di jaringan internal Compose; tidak dipublikasikan ke internet. Development ingress diusulkan bind loopback, diakses via SSH tunnel pada server pribadi. Named volumes untuk persistensi development; hanya data sintetis. Kredensial tidak disimpan di Git. Health checks, retry/backoff dan logging terstruktur disiapkan pada scaffold; log tidak boleh memuat isi pasien atau secret.

Sanctum untuk SPA same-origin dengan session cookie dan CSRF diusulkan; detail origin, cookie, expiry dan session store perlu keputusan ADR. Autentikasi tidak menggantikan authorization: policy Laravel akan diperlukan, tetapi role dan izin bisnis menunggu FR. PostgreSQL adalah sumber data utama; Redis untuk cache dan queue. Invalidasi cache dan idempotensi job didefinisikan sesuai use case terverifikasi, bukan asumsi klinis.

Versi PHP/Laravel/Node/Vue/PostgreSQL/Redis/Nginx, image digest, dukungan kompatibilitas, extension PHP, serta dependency lockfiles harus diverifikasi saat Phase 1. Tidak ada dependency diinstal pada Phase 0.

Struktur target mengikuti instruksi pengguna: backend/, frontend/, infrastructure/nginx/, infrastructure/docker/, docs/{requirements,architecture,database,adr,testing,reports}, .env.example, .gitignore, docker-compose.yml, docker-compose.production.yml dan README.md. Direktori kode dan Compose ditunda ke Phase 1.
