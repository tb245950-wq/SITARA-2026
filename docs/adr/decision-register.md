# Independent architecture decision register

Keputusan ini adalah baseline baru; ADR perusahaan belum dibaca. Tidak mengubah ADR canonical.

| ID lokal | Keputusan | Status | Dasar / konsekuensi |
|---|---|---|---|
| IND-001 | Fresh rebuild di workspace utama, Git lokal tanpa remote; tidak mengakses GitLab/clone lama | Ditetapkan pengguna | Tidak bergantung VPS/repository perusahaan; histori awal dipertahankan |
| IND-002 | Modular monolith; Laravel REST, Vue 3 TS, PostgreSQL, Redis, Sanctum, Nginx, Compose | Ditetapkan pengguna | Batas modul bisnis menunggu FR; satu backend dengan worker image yang sama diusulkan |
| IND-003 | Data sintetis; tidak deployment publik tanpa persetujuan | Ditetapkan pengguna | Fixture dan evidence tidak memuat data pasien asli |
| IND-004 | Same-origin SPA, Sanctum session-cookie + CSRF | PROPOSED — perlu persetujuan | Mengurangi konfigurasi cross-origin; perlu menetapkan cookie/origin/session expiry |
| IND-005 | Ingress development loopback + SSH tunnel; PG/Redis internal | IMPLEMENTED — scope foundation Phase 1 | Server pribadi tidak otomatis menjadi endpoint publik |
| IND-006 | Pin versi kompatibel, lockfiles, image tags/digests | IMPLEMENTED — scope foundation Phase 1 | Lockfiles dan digest image dicatat; verifikasi versi dan runtime terdapat pada laporan |
| IND-007 | Prefix API /api/v1 dan kontrak JSON konsisten | PROPOSED — perlu persetujuan | Detail error/pagination dibahas sebelum fitur |
| IND-008 | Identifiers, tenancy, timezone, retensi, soft deletion, audit data | OPEN — perlu requirement dan persetujuan | Tidak boleh diturunkan dari asumsi klinis atau kebiasaan framework |
| IND-009 | Backup/restore, RPO/RTO, secrets, TLS dan akses staging | OPEN — sebelum staging | Target operasional belum ditentukan |
| IND-010 | Role/permission dan batas modul domain | OPEN — perlu FR | Sanctum tidak menetapkan authorization bisnis |

Setiap perubahan dicatat dengan tanggal, konteks, opsi, keputusan, konsekuensi, sumber, dan persetujuan. Persetujuan Phase 1 tidak otomatis menyetujui seluruh opsi OPEN/PROPOSED atau aturan klinis.

## Phase 1 technical decisions

Lihat [IND-011](IND-011-foundation-scaffold.md) untuk keputusan implementasi yang berada dalam otorisasi foundation. IND-005 dan IND-006 diterapkan untuk development: ingress loopback dan pin versi/digest. IND-004 (cookie/Sanctum) serta IND-007 (API domain /api/v1) belum diimplementasikan atau dianggap disetujui. Keputusan OPEN berbasis domain tetap OPEN.
