# Independent architecture decision register

Keputusan ini adalah baseline baru; ADR perusahaan belum dibaca. Tidak mengubah ADR canonical.

| ID lokal | Keputusan | Status | Dasar / konsekuensi |
|---|---|---|---|
| IND-001 | Fresh rebuild di workspace utama, Git lokal tanpa remote; tidak mengakses GitLab/clone lama | Ditetapkan pengguna | Tidak bergantung VPS/repository perusahaan; histori awal dipertahankan |
| IND-002 | Modular monolith; Laravel REST, Vue 3 TS, PostgreSQL, Redis, Sanctum, Nginx, Compose | Ditetapkan pengguna | Batas modul bisnis menunggu FR; satu backend dengan worker image yang sama diusulkan |
| IND-003 | Data sintetis; tidak deployment publik tanpa persetujuan | Ditetapkan pengguna | Fixture dan evidence tidak memuat data pasien asli |
| IND-004 | Same-origin SPA, Sanctum session-cookie + CSRF | IMPLEMENTED — Phase 3 authorization | Detail keamanan pada IND-013; bukan role klinis |
| IND-005 | Ingress development loopback + SSH tunnel; PG/Redis internal | IMPLEMENTED — scope foundation Phase 1 | Server pribadi tidak otomatis menjadi endpoint publik |
| IND-006 | Pin versi kompatibel, lockfiles, image tags/digests | IMPLEMENTED — scope foundation Phase 1 | Lockfiles dan digest image dicatat; verifikasi versi dan runtime terdapat pada laporan |
| IND-007 | Prefix API /api/v1 dan kontrak JSON konsisten | PROPOSED — perlu persetujuan | Detail error/pagination dibahas sebelum fitur |
| IND-008 | Identifiers, tenancy, timezone, retensi, soft deletion, audit data | OPEN — perlu requirement dan persetujuan | Tidak boleh diturunkan dari asumsi klinis atau kebiasaan framework |
| IND-009 | Backup/restore, RPO/RTO, secrets, TLS dan akses staging | OPEN — sebelum staging | Target operasional belum ditentukan |
| IND-010 | Role/permission dan batas modul domain | OPEN — perlu FR | Sanctum tidak menetapkan authorization bisnis |

Setiap perubahan dicatat dengan tanggal, konteks, opsi, keputusan, konsekuensi, sumber, dan persetujuan. Persetujuan Phase 1 tidak otomatis menyetujui seluruh opsi OPEN/PROPOSED atau aturan klinis.

## Phase 1 technical decisions

Lihat [IND-011](IND-011-foundation-scaffold.md) untuk keputusan implementasi yang berada dalam otorisasi foundation. IND-005 dan IND-006 diterapkan untuk development: ingress loopback dan pin versi/digest. IND-004 (cookie/Sanctum) serta IND-007 (API domain /api/v1) belum diimplementasikan atau dianggap disetujui. Keputusan OPEN berbasis domain tetap OPEN.

## Phase 2 database decisions

- [IND-012](IND-012-database-foundation.md): IMPLEMENTED sesuai otorisasi Phase 2; naming/PK/FK/index/timestamps untuk foundation, framework migration allowlist, rollback disposable dan backup/restore development.
- IND-008: konvensi teknis PK/UTC foundation ditetapkan melalui IND-012. Identifiers, tenancy, lifecycle, retensi dan soft delete domain tetap OPEN/NOT VERIFIED; tidak ada entitas klinis ditetapkan.
- IND-009: prosedur backup/restore development telah diuji. Pemisahan role owner/migrator/runtime (bootstrap saat ini superuser), retention/encryption/off-host backup, RPO/RTO, TLS/akses staging tetap OPEN sebelum staging.
- IND-004/IND-010 dan implementasi Sanctum/auth/RBAC tetap menunggu Phase 3 serta sumber requirement/keputusan yang relevan. Tidak dianggap disetujui oleh Phase 2.

## Phase 3 security decisions

- [IND-013](IND-013-spa-security.md): Sanctum SPA session/CSRF, technical permission default deny, audit minimization and draft retention, reviewed auth migrations. Authorized by Phase 3 APPROVED WITH CONDITIONS on 2026-10-20.
- IND-004 is implemented for local development. IND-010 clinical roles/permissions remain OPEN/NOT VERIFIED. No clinical RBAC matrix has been established.
- Earlier phase paragraphs describe their historical scope; Phase 3 authorization supersedes the auth gate only. Phase 4 remains gated by separate approval.

## Phase 4 recovered product decisions

Phase 4 telah diotorisasi untuk recovery/desain bersumber dengan implementation gate. Canonical Decision Register Notion berhasil dibaca (19 rows); [snapshot](../requirements/sources/decisions-register.json) dan [source index](../requirements/sources/README.md). ID D-001 dst adalah keputusan produk canonical; IND-001 dst tetap keputusan lokal independent rebuild, tidak digabung atau ditulis kembali ke Notion.

Desain bounded mengikuti D-003/D-006/D-010/D-013, dengan unknown/konflik pada [open decisions](../requirements/open-decisions.md). Tidak ada ADR/schema klinis baru yang dianggap approved. Phase 4C gate belum terpenuhi; Phase 5 tetap membutuhkan persetujuan terpisah. Paragraf fase sebelumnya adalah konteks historis, bukan status otorisasi aktif.
