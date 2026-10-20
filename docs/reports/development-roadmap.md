# Development roadmap — independent rebuild

Phase 1 telah disetujui dan selesai dengan status PASS untuk foundation; [laporan dan evidence](independent-phase-1.md). Phase 2–11 belum dimulai, status NOT VERIFIED, dan Phase 2 memerlukan persetujuan berikutnya. Fase domain yang FR-nya belum terbaca menjadi BLOCKED saat akan dikerjakan; bukan alasan menunggu GitLab/VPS perusahaan. Urutan berikut adalah rencana, bukan komitmen scope klinis.

| Phase | Scope dan deliverables | Acceptance criteria | Implementasi / automated tests yang direncanakan | Dokumentasi dan evidence wajib | Status saat ini |
|---|---|---|---|---|---|
| 0 | Audit, Git lokal, architecture, draft DB, gap dan roadmap | Dokumen lama terpelihara; remote kosong; sumber tak terbaca ditandai | Pemeriksaan integritas dokumen dan Git; tanpa kode aplikasi | Laporan ini, discovery, hasil check | PASS paket baseline; domain NOT VERIFIED |
| 1 | Scaffold backend/frontend, Docker/Compose, .env.example, Nginx dan template production | Build reproducible; service health; DB/Redis tidak exposed; tanpa workflow klinis | API health test, frontend smoke/typecheck, build dan Compose config | Panduan lokal, versi/lockfiles, output check dan commit | PASS — [evidence](../testing/evidence/phase-1-verification.md) |
| 2 | Migrations/models hanya berdasarkan logical design yang ditinjau | Schema sesuai ERD/dictionary terverifikasi; constraints teruji pada DB sintetis | Integration tests constraints, relasi dan migration pada disposable DB | ERD/dictionary versioned, test report | NOT VERIFIED — gate FR/desain |
| 3 | Authentication, authorization, RBAC sesuai FR | Session/CSRF benar; akses tanpa izin ditolak; role matrix terverifikasi | Login/logout/session/CSRF, unauthenticated dan forbidden tests | ADR auth, role matrix, evidence test | NOT VERIFIED — gate FR/role matrix |
| 4 | Patient identity/intake sesuai FR | Seluruh AC yang disetujui terpetakan; data hanya sintetis | Validation, authorization dan integration tests sesuai AC | Domain docs, RTM, evidence | NOT VERIFIED — gate FR |
| 5 | Scheduling/appointments sesuai FR | Aturan waktu/konflik sesuai AC terverifikasi | Tests boundary dan concurrency sesuai aturan disetujui | RTM, kontrak API, evidence | NOT VERIFIED — gate FR |
| 6 | TKA/psychology workflow sesuai FR tervalidasi | Transisi dan aturan klinis mempunyai sumber dan persetujuan | Tests state transition, validation, policy dan AC | Workflow, sumber persetujuan, RTM/evidence | NOT VERIFIED — gate klinis |
| 7 | Reminders/notifications sesuai FR | Kanal, trigger dan izin terverifikasi; job idempotent/retry diuji | Fake provider, retry, deduplication dan failure tests | ADR provider, runbook queue, evidence | NOT VERIFIED — gate FR/provider |
| 8 | Reporting, rencana migrasi data dan integrasi sesuai scope | Kontrak/rekonsiliasi disetujui; rehearsal hanya data sintetis | Contract, mapping, reconciliation, failure tests | Mapping dan integrasi, hasil rehearsal | NOT VERIFIED — izin eksekusi migrasi terpisah |
| 9 | Integrasi SPA/dashboard sesuai AC | Alur per role sesuai FR; API/error/loading states benar | Component dan E2E tests berbasis AC; akses ditolak diuji | UI flow, RTM, evidence E2E | NOT VERIFIED — gate fitur terkait |
| 10 | Testing, security hardening, UAT | Semua FR dalam scope punya evidence; gap/risiko diterima eksplisit; sign-off UAT | Regression, policy, dependency scan, security checks, UAT script | Test plan/report, defect log, sign-off | NOT VERIFIED — gate scope canonical |
| 11 | Staging/handover setelah izin | Akses, secrets/TLS, backup restore dan rollback diuji; handover diterima | Staging smoke, restore drill dan runbook rehearsal | Deployment approval, runbooks, evidence, handover | NOT VERIFIED — persetujuan lingkungan wajib |

Pada setiap fase, catat implementasi yang sebenarnya, commit, perintah check, exit code, hasil, artifact dan reviewer. PASS hanya bila seluruh AC fase terbukti; BLOCKED bila dependency spesifik menahan eksekusi; NOT VERIFIED bila belum diuji/dibaca. Tidak ada carry-over PASS dari dokumen ke implementasi.

Foundation Phase 1 sudah dijalankan sesuai persetujuan meski FR belum tersedia, tetapi fitur domain, migrations, role bisnis, dan aturan klinis menunggu evidence requirement terkait. Deployment publik selalu memerlukan persetujuan tersendiri.
