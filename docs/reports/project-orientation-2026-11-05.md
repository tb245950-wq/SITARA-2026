# SITARA — laporan orientasi project

Tanggal laporan: 2026-11-05  
Basis pemeriksaan: arsip lokal `SITARA-BACKUP-20261026-061256.tar.zip`, dipulihkan ke `/home/partrick/SITARA`.

## Ringkasan

SITARA adalah aplikasi web satu repo dengan API Laravel, frontend Vue, dan layanan PostgreSQL/Redis di Docker Compose. Repository sudah mencakup foundation teknis, autentikasi sesi, beberapa tampilan dashboard/workspace, admin teknis, fitur demo/staf, dokumentasi requirements, serta persiapan image dan runbook deployment development.

Project belum sampai ke implementasi dan penerimaan fitur klinis/domain. Dokumentasi menyatakan seluruh 37 functional requirements (FR) masih **NOT VERIFIED** untuk acceptance implementasi lokal. Desain Patient Identity/Intake masih draft; beberapa keputusan kebijakan dan akses belum disetujui. Laporan TASK 010 menyatakan deployment belum disetujui dan tidak dijalankan.

## Teknologi dan bentuk aplikasi

- **Backend:** PHP 8.4, Laravel 13, REST API, Sanctum untuk autentikasi SPA berbasis sesi dan CSRF.
- **Frontend:** Vue 3, TypeScript, Vite, Vue Router, dan Pinia.
- **Layanan lokal:** Nginx, PostgreSQL 17, dan Redis 7.4 melalui Docker Compose. Port web development diikat ke loopback.
- **Kode utama:** `backend/app/` berisi health check, session/auth, security, technical admin dan support; `frontend/src/` berisi login, dashboard, navigasi workspace, support dan state autentikasi.
- **Dokumentasi:** `docs/` mencakup architecture, ADR, database, requirements/traceability, desain, testing/evidence, security, dan laporan fase.

Detail setup, endpoint health, dan batas foundation ada di [README](../../README.md) dan [architecture baseline](../architecture/independent-baseline.md).

## Progres per area

| Area | Status berdasarkan dokumentasi yang tersedia |
|---|---|
| Phase 0 — audit dan baseline independen | PASS untuk paket baseline; domain canonical belum terverifikasi. |
| Phase 1 — scaffold aplikasi dan infrastruktur lokal | PASS untuk acceptance foundation, dengan evidence di `docs/testing/evidence/phase-1-*`. |
| Phase 2 — database foundation | PASS untuk migration framework, backup/restore disposable, dan regression foundation. Ini tidak mengesahkan schema domain. |
| Phase 3 — autentikasi dan security foundation | PASS untuk scope foundation; role dan permission klinis tetap belum terverifikasi. |
| Phase 4 — recovery requirements dan draft Patient Identity/Intake | PARTIAL/BLOCKED. Dokumentasi mencatat 37/37 sumber FR telah dipulihkan; Phase 4C tidak dijalankan karena keputusan aturan data, akses pasien, dan review masih menjadi gate. |
| TASK 006–009 — integrasi dan aktivasi foundation development | PARTIAL; beberapa laporan mencatat build/integrasi/aktivasi development terhambat. Deployment dan migrasi yang belum disetujui dilewati. Lihat laporan tiap task untuk batas serta evidence spesifik. |
| TASK 010 — persiapan deployment development | READY FOR OPERATOR REVIEW. Image development terpisah, preflight identitas DB, sanitasi audit, dan runbook disiapkan. Build image aktual, migration rehearsal PostgreSQL, dan aktivasi deployment belum dijalankan menurut laporan. |
| Phase 5–11 — fitur domain, pengujian/UAT, staging dan handover | Belum dimulai atau belum diverifikasi; lihat [roadmap](development-roadmap.md). |

Laporan sumber: [Phase 0](independent-phase-0.md), [Phase 1](independent-phase-1.md), [Phase 2](independent-phase-2.md), [Phase 3](independent-phase-3.md), [Phase 4](independent-phase-4.md), serta `TASK006_RESULT.md` sampai `TASK010_RESULT.md` di root repo.

## Kondisi Git saat pemulihan

- Git lokal ditemukan dalam arsip; branch aktif `main` dan HEAD saat diperiksa adalah `9203733` (`feat(auth): add local demo accounts, secure recovery and staff support chat`).
- Working tree sudah memiliki banyak file tracked yang berubah dan file baru sebelum laporan ini dibuat. Ini merupakan keadaan arsip saat dipulihkan; saya tidak mereset, meng-commit, atau menghapus perubahan tersebut.
- Ada file konfigurasi lokal/kredensial dalam arsip. Isinya tidak dibaca atau disertakan di laporan. Jangan menyalin nilai rahasia ke dokumentasi atau commit.
- Perlu membedakan laporan status lama yang bertanggal 2026-10-20 dari persiapan TASK 006–010 yang lebih baru. Untuk status operasional terkini dalam arsip, TASK 010 adalah sumber paling baru yang ditemukan.

## Hal yang perlu diingat saat melanjutkan

1. Baca kebijakan lokal [AGENTS.md](../../AGENTS.md) dan arahan backend [backend/AGENTS.md](../../backend/AGENTS.md) sebelum mengubah kode. Dokumen tersebut mengatur batas akses, database, fase, dan penggunaan data klinis.
2. Jangan menganggap foundation lulus sebagai bukti acceptance fitur bisnis. Hubungkan setiap perubahan domain ke FR dan acceptance criteria yang bersumber serta disetujui.
3. Deployment, migration terhadap database development, penggantian akun, pemberian role, dan operasi layanan mempunyai gate tersendiri. TASK 010 menyediakan prosedur review, bukan izin eksekusi.
4. Pertahankan perubahan lokal yang sudah ada. Sebelum perubahan berikutnya, tinjau `git status` dan ruang lingkup file agar modifikasi terdahulu tidak tertimpa.

## Rekomendasi titik mulai

Mulai dari review TASK 010 dan status working tree bersama operator/pemilik project. Untuk pekerjaan produk, selesaikan review blocker Phase 4 dan tetapkan requirement serta aturan akses yang disetujui sebelum implementasi klinis. Untuk pekerjaan infrastruktur, review runbook TASK 010 dan bukti target development lebih dulu; jangan menyimpulkan deployment siap hanya dari label `READY_FOR_OPERATOR_REVIEW`.
