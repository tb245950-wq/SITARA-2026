# Requirement traceability matrix — draft

Status: NOT VERIFIED. Sumber: [verification register](verification-register.md).

| Cakupan | ID FR asli | Teks/AC | Sumber, revisi, locator | Architecture/ADR | ERD/dictionary | Implementasi | Test/evidence | Gap | Status lokal |
|---|---|---|---|---|---|---|---|---|---|
| Target 37 FR; agregat, bukan satu FR | Belum diketahui | Belum dibaca | Register Notion tidak terbaca | Belum dipetakan | Belum dipetakan | Belum dimulai | Belum tersedia | Seluruh isi canonical belum terbaca | NOT VERIFIED |

Matriks individual baru dapat dibuat setelah canonical tersedia; kolom sumber wajib mendukung teks dan relasi yang dicatat. Draft arsitektur baru bukan evidence acceptance FR. Tidak ada klaim coverage implementasi. Ketidaktersediaan FR membatasi fitur domain terkait; foundation dapat diajukan terpisah.

## Traceability execution foundation — Phase 2

Ini pemetaan instruksi/acceptance pengguna, bukan tambahan FR canonical.

| Sumber otorisasi | Artefak / implementasi | Evidence | Status lokal |
|---|---|---|---|
| Phase 2 AC1–2, PostgreSQL conventions | database-conventions.md, IND-012 | Audit koneksi dan metadata PostgreSQL; ADR baru | PASS teknis |
| Phase 2 AC3–4, framework migration/rollback | failed_jobs stub yang dibaca, guard, framework manifest | phase-2-migrate-dev / phase-2-rehearse / nonempty guard | PASS teknis |
| Phase 2 AC5, ERD/dictionary draft | Diagram dua tabel framework dan template domain kosong | phase-2-schema.json; domain belum bersumber canonical | PASS artefak; domain NOT VERIFIED |
| Phase 2 AC6–7, backup/restore dan regression | manage.py, integrity tests, verification runner | phase-2-rehearse, dev-backup-restore, verification | PASS teknis |

37 FR tetap 0/target37 teridentifikasi atau terpetakan dari canonical. UUID failed_jobs adalah metadata framework, bukan keputusan identifier pasien. Phase 2 tidak memvalidasi workflow klinis atau auth/RBAC. Lihat laporan Phase 2 untuk semua evidence dan remaining decisions.
