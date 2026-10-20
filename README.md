# SITARA — Independent Fresh Rebuild

Workspace development sementara: `/home/sec0/SITARA-BACKUP`.

Phase 0 menghasilkan dokumentasi; aplikasi belum di-scaffold atau dijalankan. Git lokal memakai branch main tanpa remote. Tidak menggunakan repository perusahaan atau data pasien asli. Deployment publik dan Phase 1 menunggu persetujuan pengguna.

Stack yang ditetapkan pengguna: Laravel REST API, Vue 3 + TypeScript SPA, PostgreSQL, Redis cache/queue, Sanctum, Nginx, Docker Compose; modular monolith.

Mulai dari [laporan Phase 0](docs/reports/independent-phase-0.md), [architecture](docs/architecture/independent-baseline.md), [requirement register](docs/requirements/verification-register.md), [ADR](docs/adr/decision-register.md), dan [roadmap](docs/reports/development-roadmap.md).

Backend, frontend, infrastructure, .env.example dan Compose akan dibuat pada Phase 1 setelah persetujuan. Versi dependency dan lockfiles belum ditentukan. Tidak ada perintah migration atau deployment dalam Phase 0.
