# Next Development Phases — SITARA TASK 001

Tanggal: 2026-10-22. Rencana berbasis codebase aktif `/home/sec0/SITARA-BACKUP`, bukan asumsi bahwa 27 halaman kosong adalah fitur selesai. **Dokumen perencanaan saja; tidak mengotorisasi implementasi, migrasi, build, deployment, atau TASK 002.**

## Baseline

Fondasi autentikasi/sesi/CSRF/audit keamanan dan UI demo tersedia. Domain Patient/Preliminary/Enrollment/Appointment/Assessment/Referral/Approval/Notification belum memiliki migrasi/model/API. Role yang ada hanya metadata visual tiga akun demo; Kepala Poli/Petugas Poli Tujuan belum diimplementasikan. Framework mendukung pengembangan modular monolith, tetapi clinical readiness NO-GO.

Dokumen lama tetap dipertahankan: `docs/reports/development-roadmap.md`, desain identity/intake, draft ERD/dictionary, permission matrix dan open decisions. Fase berikut adalah usulan urutan kerja, bukan penggantian nomor fase historis atau klaim gate lama sudah selesai.

## Aturan lintas fase

1. Satu shared data model dan API yang diotorisasi untuk semua dashboard; tidak membuat pasien/database operasional terpisah per role.
2. Jangan auto-routing, auto-approval atau menetapkan clinical scoring/eligibility dari label UI.
3. Setiap vertical slice harus punya policy server-side, error/loading/empty states, audit, positive/negative/concurrency cases yang relevan.
4. Query dan tests yang menulis memakai disposable synthetic environment yang disetujui; tidak menjalankan migrasi/reset/seed pada database aktif tanpa izin spesifik.
5. Setiap build Docker dan deployment membutuhkan persetujuan user yang eksplisit. Jangan menganggap persetujuan dokumen sebagai izin build.
6. Setiap fase berhenti pada review/gate; tidak lanjut otomatis. Jangan push atau mengubah working tree yang sudah ada tanpa otorisasi.

## Fase A — Keputusan workflow dan akses (rekomendasi TASK 002)

- **Objective:** menutup pertanyaan yang mengubah desain/policy sebelum coding.
- **Dependencies:** audit TASK 001, workflow draft, stakeholder berwenang dan source requirement lama.
- **Scope:** authority Kepala Poli asal/tujuan/delegasi; Preliminary/field/consent; review Admin; katalog; multi-service activation; RACI scheduling; conflict rules; notification/retention.
- **Deliverables:** decision log dengan reviewer/tanggal/revision, RACI, state-transition table, role/object/action/field/poli/assignment matrix dan synthetic acceptance examples.
- **Acceptance criteria:** JMC-01–09 di workflow draft masing-masing punya keputusan atau batas scope yang eksplisit; O-ADM-02/O-ADM-08 yang sudah resolved tidak dibuka ulang tanpa alasan; perubahan F02 direkonsiliasi; tidak ada pasien berakun.
- **Risks:** keputusan informal, menganggap PM/UI sebagai clinical sign-off, memperluas disclosure Admin tanpa dasar.
- **Approval gate:** review formal JMC terhadap revision tertentu dan izin user untuk tugas berikutnya. Fase ini documentation-only.

## Fase B — Sinkronisasi baseline, desain domain dan kontrak keamanan

- **Objective:** menghasilkan satu baseline yang dapat direproduksi dan desain lintas modul yang tidak menduplikasi schema.
- **Dependencies:** keputusan Fase A yang relevan; persetujuan review perubahan lokal.
- **Scope:** inventaris dirty/untracked changes; source/release mapping; reconcile ERD/dictionary existing; konseptual Patient/Guardian/RM/Preliminary/Service Enrollment/Staff/Poli/Referral/Approval/Appointment; auth metadata dan policy design; state/outbox/audit contract.
- **Deliverables:** diff review yang terkontrol, proposal ERD/dictionary/API, traceability requirements, policy matrix dan test plan. Nama tabel/cardinality/constraints diputuskan melalui review, bukan generated migrations.
- **Acceptance criteria:** tiap konsep punya owner dan reuse decision; Patient/User terpisah; banyak enrollment per patient; approval authority dan field access eksplisit; tidak ada duplicate user/patient tables; rollback/release plan ditinjau.
- **Risks:** menghapus perubahan lokal, snapshot requirement ditimpa, model satu current_service_id, clinical policy tertanam di frontend.
- **Approval gate:** desain DB/API/security direview dan izin implementasi spesifik diberikan. Commit/build/deploy bukan bagian otomatis fase desain.

## Fase C — Staff authorization dan runtime aplikasi yang layak

- **Objective:** membangun server-side access control sebelum menghubungkan data pasien ke dashboard.
- **Dependencies:** approved role/assignment/poli/action/field matrix dan rancangan schema relevan.
- **Scope:** staff identity lifecycle, roles/policies sesuai keputusan; metadata user server-side; UI navigation/route access; domain audit minimum; rencana transisi dari DEV-only previews ke aplikasi release.
- **Deliverables:** authorization layer dan negative tests; secure user provisioning; route/permission map; konfigurasi runtime yang direview.
- **Acceptance criteria:** user tidak bisa membuka/mengakses data role/poli yang tidak berhak melalui URL atau API; Kepala Poli hanya memiliki authority yang disahkan; tidak ada patient login; tidak ada grant berdasarkan email demo semata.
- **Risks:** memperlakukan `demo_workspace` sebagai izin; data bocor sebelum policy lengkap; production build menghilangkan dashboard.
- **Approval gate:** security review, test evidence synthetic/disposable, serta persetujuan terpisah untuk migrasi/build/deploy.

## Fase D — Vertical slice pendaftaran dan Preliminary

- **Objective:** satu alur pendaftaran internal yang benar-benar persisten dan aman.
- **Dependencies:** approved identity matching/RM/guardian/field/consent/trigger; akses Fase C siap.
- **Scope:** admin input, verification/duplicate review, Patient/Guardian/RM, Preliminary variant/version/completeness dan audit. Implementasi routing awal hanya manual dengan reason sesuai policy yang disahkan.
- **Deliverables:** schema/migration yang direview, API/form, completeness/status, authorized read/write, synthetic integration/UI tests dan backup/rollback rehearsal terpisah.
- **Acceptance criteria:** tidak ada auto-merge atau identitas pasien ganda lintas layanan; field/consent sesuai keputusan; old/new F02 tidak bertentangan; unauthorized read/write ditolak; retry tidak menggandakan record.
- **Risks:** menyalin form sensitif tanpa minimisasi, menjadikan initial record booking gate tanpa approval, membuat patient saat submission belum terverifikasi.
- **Approval gate:** acceptance Admin + privacy/clinical review sesuai tanggung jawab, izin migrasi data synthetic, build/deploy terpisah.

## Fase E — Service catalog, enrollment, assignment dan scheduling dasar

- **Objective:** layanan paralel pada satu identitas dan jadwal yang tidak saling menimpa.
- **Dependencies:** katalog, lifecycle, assignment dan conflict policy yang disahkan; Fase D.
- **Scope:** katalog/poli/staff linkage, multi-service enrollment, practitioner assignment, availability/appointment, explicit reschedule/cancel, timeline operasional awal.
- **Deliverables:** authorized APIs/UI, concurrency-safe booking dan audit change history, shared summary queries, negative/concurrency tests.
- **Acceptance criteria:** dua layanan untuk pasien yang sama memiliki jadwal/record mandiri; add/close satu enrollment tidak mengubah lainnya; conflict ditandai/ditolak sesuai policy; existing appointments tidak silent overwrite/cancel.
- **Risks:** resource locking tidak lengkap, timezone/durasi diasumsikan, UI dashboard menghitung data sendiri berbeda dari API.
- **Approval gate:** RACI scheduling dan QA concurrency disetujui; build/deploy memerlukan izin.

## Fase F — Assessment dan evidence recommendation

- **Objective:** dokumentasi klinis yang bisa menjadi dasar referral.
- **Dependencies:** approved instruments/form mapping, findings/sign/amend/ownership dan read scopes; Fase C–E.
- **Scope:** assessment per layanan/enrollment, versi dan reference, recommendation draft dengan concrete findings dan reasons; tidak auto-referral dari diagnosis/complaint.
- **Deliverables:** clinical record/evidence APIs dan UI sesuai scope; audit/version controls; tests author/assignment/cross-role denial.
- **Acceptance criteria:** clinician tidak bisa sign/edit milik orang lain tanpa delegasi approved; recommendation mengacu evidence yang stabil; versi lama tetap dapat ditelusuri; tidak membuat clinical scoring sendiri.
- **Risks:** menyamakan instrumen/form lintas profesi, snapshot evidence berubah setelah sign, membuka clinical notes ke Admin terlalu luas.
- **Approval gate:** clinical owner menyetujui kontrak dan UAT slice; tidak mengklaim legal compliance otomatis.

## Fase G — Referral, approval, notification dan scheduling tujuan

- **Objective:** menyelesaikan alur lintas poli secara end-to-end.
- **Dependencies:** authority Kepala Poli, rejection/revision/activation policy, destination scheduling RACI, notification contract; Fase C–F.
- **Scope:** submit recommendation, review/approve/reject, approval history, after-commit durable notification/work item, destination eligibility dan booking/conflict review.
- **Deliverables:** policy/state machine, UI clinician/Kepala Poli/Admin/poli tujuan, worker dan idempotency/delivery tracking yang direview, audit/timeline, E2E/concurrency/failure tests synthetic.
- **Acceptance criteria:** rejection tidak membuat active destination service; approval oleh actor salah ditolak; rollback tidak mengirim notification; retries menghasilkan satu logical notification/activation; tujuan dijadwalkan pihak yang tepat; layanan/jadwal asal tetap utuh; concurrent decisions/booking aman.
- **Risks:** enqueue sebelum commit, notifikasi hilang/duplikat, approval diasumsikan dari nama jabatan, booking lama tertimpa.
- **Approval gate:** sign-off clinical + operasional + QA terhadap scenarios, rollback dan release; user menyetujui build/deploy.

## Fase H — Integrasi dashboard, QA/UAT dan kesiapan rilis

- **Objective:** membuktikan semua role memakai data terpusat yang sama dan siap dipakai dalam scope disetujui.
- **Dependencies:** modul Fase D–G yang telah diterima; approved report/read/retention dan production topology.
- **Scope:** role-specific shared summary endpoints, patient care timeline, loading/error/empty/forbidden states, notification UX, lintas browser/HP/desktop/accessibility; hardening staff onboarding/recovery/mail, cookie/TLS/proxy, DB least privilege, queue/scheduler, backup/restore, monitoring dan release provenance.
- **Deliverables:** UAT report, defect log, requirements traceability per AC, security/privacy review, operational runbooks, release/rollback package dan izin data/go-live.
- **Acceptance criteria:** angka dashboard berasal dari query otorisasi yang sama dengan detail; tidak ada data fiktif atau duplicate domain stores; UAT lintas role lulus dengan evidence aktual; backup/restore dan failure cases terbukti pada lingkungan yang diizinkan; gate real-data/go-live ditandatangani.
- **Risks:** UI terlihat selesai disangka workflow selesai; test historis diklaim current; exposed demo tooling atau shared demo identities dipakai sebagai akun staf production.
- **Approval gate:** persetujuan JMC untuk UAT/data nyata/go-live dan izin user eksplisit untuk setiap build Docker/deploy. No automatic deployment.

## Status akhir dan next task

**Recommended Next Task: TASK 002 — Workshop validasi workflow, otoritas referral, dan matriks akses JMC (documentation-only).** Alasannya: approver referral, Preliminary trigger/data access, activation dan scheduling authority mengubah policy serta schema; implementasi sebelum keputusan tersebut berisiko perlu diulang dan tidak aman bagi data pasien.

Implementation Readiness: **NO-GO** untuk domain klinis baru. Tugas teknis non-klinis tetap harus memiliki scope/otorisasi tersendiri; audit ini tidak memulainya. Semua fase di atas bersifat proposed, belum dijalankan. TASK 001 berhenti pada tiga dokumen ini dan laporan final.
