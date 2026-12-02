# S10 Batch 3 Readiness Contract

Tanggal: 2026-11-05  
Status: **BLOCKED untuk persistence dan workflow klinis**  
Scope: pemeriksaan runtime, rekonsiliasi sumber yang tersedia, migration dependency plan, dan batas otorisasi. Dokumen ini bukan approval klinis atau izin migrasi staging.

## Verdict

**BLOCKED.** Fondasi registry Batch 2 dapat dipertahankan, tetapi Batch 3 yang menyimpan patient-linked clinical documents dan memberi akses berdasarkan assignment belum aman dimulai. Bukti sumber form asli, ERD/data dictionary S04 yang diterima, task mapping S10 kanonis, serta keputusan identitas, assignment, akses isi, tanda tangan, amendment, audit, dan retensi belum tersedia/ditutup. Jangan membuat clinical record migration, membuka endpoint, mengaktifkan template, atau menambahkan privilege sampai input terkait disahkan.

## A. Test runtime dan hasil

### Runtime yang ditemukan

| Runtime | Temuan | Kesimpulan |
|---|---|---|
| Bare host `/usr/bin/php` | PHP 8.5.12; `/etc/php/php.ini`; `PHP_INI_SCAN_DIR` tidak menunjuk ke konfigurasi SITARA; `php -m` hanya menampilkan `PDO`, tanpa `pdo_pgsql` atau `pdo_sqlite` | Inilah penyebab kegagalan test awal. Driver tidak hilang dari seluruh host; perintah sebelumnya melewati wrapper SITARA. |
| SITARA wrapper | `/home/partrick/.local/bin/sitara-php` mengatur `LD_LIBRARY_PATH` dan `PHP_INI_SCAN_DIR=/home/partrick/.local/etc/php/sitara`; ekstensi terdeteksi `pdo_pgsql`, `pdo_sqlite`, dan `redis` | Runtime host yang dapat menjalankan test tanpa mengubah konfigurasi PHP global. PHP binary tetap 8.5.12. |
| Runtime Docker proyek | `infrastructure/docker/backend.Dockerfile` menggunakan pinned `php:8.4-fpm-alpine`; `docker-php-ext-install` memasang `pdo_pgsql`, `mbstring`, `zip`, `pcntl`, serta Redis PECL | Cocok dengan PHP 8.4 target dan PostgreSQL, tetapi tidak memasang `pdo_sqlite` yang dibutuhkan oleh `TechnicalAdminTest` pada regression suite README. Compose SITARA tidak sedang berjalan. |

Repo mengunci Composer platform ke PHP 8.4 dan README menetapkan Docker Compose sebagai jalur test standar. Untuk verifikasi ini, wrapper lokal yang sudah tersedia adalah pilihan aman dan tidak mengubah runtime global. Build image untuk mengecek jalur Docker dicoba; build macet pada unduhan paket Alpine dan dihentikan. Dockerfile dikembalikan tanpa perubahan. Kontainer proyek lain tidak digunakan.

### Hasil tes aktual

| Suite | Hasil | Runtime/DB | Catatan |
|---|---:|---|---|
| Backend regression sesuai README (`artisan test --exclude-group=integration --exclude-group=database --exclude-group=auth`) | **52 passed / 583 assertions** | SITARA PHP wrapper; test teknis memakai SQLite in-memory | PASS |
| `ClinicalTemplateRegistryDatabaseTest` | **5 passed / 30 assertions** | SITARA PHP wrapper, PostgreSQL `sitara_batch2_ceea921ae0ac` | PASS; nama DB dijaga oleh test; synthetic records dibungkus transaksi dan rollback |
| TemplateVersion schema/section validation | **Tercakup, PASS** | Same disposable DB suite | Uji schema invalid dan section consistency |
| Immutability versi approved | **Tercakup, PASS** | Same disposable DB suite | Perubahan definisi setelah approval ditolak |
| Frontend | **29 passed** | npm/Vitest | PASS pada Batch 2 rerun; tidak ada perubahan frontend pada Batch 2.5 |
| Vue/TypeScript build | `vue-tsc -b && vite build` lulus | npm/Vite | PASS pada Batch 2 rerun; tidak ada perubahan frontend pada Batch 2.5 |
| Pint | scoped `pint --test` lulus | SITARA PHP wrapper | PASS sebelumnya; PHP code tidak berubah pada Batch 2.5 |

Pada Batch 2.5 tidak ada migration yang dijalankan, tidak ada table/data yang diubah, dan tidak ada koneksi ke staging. Database disposable telah diprepare di run Batch 2 sebelumnya. Pemeriksaan 5 test terbaru hanya melakukan transaksi synthetic yang di-rollback.

## B. Rekonsiliasi sumber

Direktori yang diminta, `docs/references/jmc/`, **tidak ditemukan** pada workspace. Pencarian file lokal juga tidak menemukan file form PDF/DOC/DOCX/XLS/XLSX yang cocok. Sumber lokal yang tersedia di bawah adalah draft/proposal dan tidak boleh dianggap spesifikasi klinis yang disetujui.

| Sumber | Status / versi | Form IDs relevan | Konflik atau batas terhadap kode |
|---|---|---|---|
| JMC Mapping Report, 28 Oktober 2026 | **Missing**; tidak ada filename, versi, reviewer, atau approval yang dapat diverifikasi | Semua form dan relasi ERD | Kode FORM-001…FORM-017B masih proposal; tidak ada code-to-source-to-service mapping yang dapat direkonsiliasi. |
| Original JMC forms | **Missing**; tidak ada filename, revisi, pemilik, atau approval yang dapat diverifikasi | FORM-001…FORM-017B | Field/section static proposal tidak terverifikasi terhadap form resmi. FORM-015 tetap blocked. Jangan mengisi/menyalin pertanyaan atau menandai template active. |
| S04 logical ERD: [`docs/database/logical-erd-draft.md`](../database/logical-erd-draft.md) | Ditemukan; 2026-10-20, Phase 4; **DRAFT FOR REVIEW / NOT VERIFIED**, bukan accepted S04-FS-05 | Konsep Patient/Guardian/RM/intake; tidak mengesahkan form ID | Secara eksplisit menyatakan konsep domain belum menjadi schema/migration disetujui. Tidak memiliki accepted clinical document/assignment design. |
| S04 data dictionary: [`docs/database/data-dictionary-draft.md`](../database/data-dictionary-draft.md) | Ditemukan; 2026-10-20; **DRAFT FOR REVIEW; no clinical schema approved** | Konsep identity/intake; tidak menetapkan form code | Nullability, field, FK, access, retention dan physical constraints masih TBD; tidak boleh dijadikan dasar final migration. |
| S04-FS-05 baseline: [`docs/phase-0-s04-fs-05-baseline.md`](../phase-0-s04-fs-05-baseline.md) | Ditemukan; baseline lokal/historis; canonical acceptance **NOT VERIFIED** | Tidak ada IDs form yang disahkan | Menegaskan ERD dan dictionary accepted belum diverifikasi. |
| S10 canonical task mapping | **Missing** dari workspace; exact S10 form-task IDs/status belum direkonsiliasi | S10-FORM-A…E lokal | ID di TODO adalah local planning IDs, bukan canonical task IDs. Tidak ada task eksternal yang dibuat. |
| Local S10 TODO: [`S10-CLINICAL-FORMS-TODO.md`](S10-CLINICAL-FORMS-TODO.md) | Ditemukan; lokal, diperbarui Batch 2.5; **planning document** | Semua IDs usulan | Mencatat gap/source status tetapi bukan approval atau task canonical. |
| JMC decision register dan RBAC proposal: [`jmc-decision-register.md`](../business-process/jmc-decision-register.md), [`jmc-rbac-proposal.md`](../business-process/validation/jmc-rbac-proposal.md) | Ditemukan; 2026-10-22; **TASK 002/003 draft, seluruh 17 keputusan OPEN** | Identity, assessment, referral, assignment dan access lintas form | RBAC cells secara eksplisit PROPOSED/BLOCKED; tidak menetapkan live permission. |
| Notion Service & Form Catalogue / Product & User Flows (connected workspace) | Ditemukan pada pencarian Batch 2; last edit 2026-09-25; `verification.state=unverified` | Daily report (kandidat FORM-013); mismatch evaluasi OT vs Wicara/Perilaku (kandidat FORM-015); D-013 lifecycle | Katalog merangkum sumber tetapi bukan original form atau mapping report. Lifecycle Draft → Signed → Amended tidak menyetujui field, role, applicability, atau signature authority. |
| Notion S10 — Biro Psikologi Dewasa & UAT Readiness | Ditemukan pada pencarian Batch 2; **Planned / unverified** | Psychologist scope, tanpa form mapping kanonis yang dibuktikan | Bukan bukti implementasi/approval. |

Pencarian Notion lintas aplikasi tidak tersedia pada koneksi paket saat ini; Notion pages dan pencarian langsung Drive yang dapat diakses sebelumnya tidak menghasilkan report 28 Oktober, original forms, atau canonical mapping. Draf lokal dan ringkasan Notion dicatat sebagai konteks, bukan approval.

## C. Database gap dan migration dependency plan

### Kondisi yang telah diperiksa

- Local `sitara_dev` sebelumnya diperiksa read-only: `failed_jobs`, `migrations`, `security_audit_events`, `users`. **Bukan staging.** Tidak ditemukan patient, appointment, attendance, staff-profile, atau clinical-document tables.
- Batch 2 migration menambahkan hanya `clinical_document_templates` dan `template_versions`, diterapkan hanya pada disposable DB. Ia tidak membuat patient references, practitioner assignments, clinical document records, signatures, document versions, atau clinical audit events.
- `service_catalog` berada dalam migration teknis-admin yang belum dieksekusi di `sitara_dev`; hindari tabel layanan duplikat. Tidak ada model layanan klinis yang telah direkonsiliasi.
- `security_audit_events` adalah audit teknis autentikasi dan `administrative_audit_events` (dalam migration admin yang belum dijalankan) bukan audit event klinis.

### Rencana, tidak dieksekusi

| Urutan | Entitas/relasi yang direncanakan | Dependensi dan rancangan batas | Gate sebelum migration |
|---|---|---|---|
| 0 | Rekonsiliasi identity, appointment, staff dan service yang sudah ada; belum ditemukan patient/appointment/staff table dalam schema lokal | Gunakan satu patient master dan struktur appointment/role yang kelak disetujui; review `service_catalog` unrun migration agar tidak membuat duplikat | Accepted S04 ERD/dictionary, katalog service, O-ADM-01/O-ADM-07/O-ADM-06 |
| 1 | Clinical patient reference | FK ke canonical patient PK saja; jangan duplikasi nama/identitas/diagnosis ke document row. Kolom ID/UUID, snapshot minimal, dan patient deletion/retention semantics menunggu ERD | Patient identity/matching/RM, access/disclosure, retention |
| 2 | Practitioner ownership/assignment | FK ke staff profile dan assignment/session/enrollment yang disetujui; `users` tetap identity/login, bukan satu-satunya bukti profesi. Model assignment/poli dan valid time belum ada | Role catalogue, staff profile, ownership/assignment matrix, service/appointment rules |
| 3 | `clinical_documents` | Relasi ke patient, approved template + template version, owner practitioner; nullable appointment reference hanya jika template/business rule menyatakannya wajib/opsional. State Draft/Signed/Amended dari D-013 tidak cukup untuk mendefinisikan transisi, concurrency atau void/correction | Accepted ERD; template approval; state/action matrix; patient assignment and scope |
| 4 | `clinical_document_versions` | Dokumen punya sequence/version immutable snapshot; draft update, signed snapshot dan amendment parent/reason perlu keputusan. Foreign-key deletes sebaiknya restrict sesuai retention review, tanpa cascade yang menghapus histori | Versioning, amendment, correction, hash/content retention policy |
| 5 | `document_signatures` | Signature record mengikat authenticated user/staff identity, exact document-version/hash, waktu dan authority; typed name bukan tanda tangan terautentikasi | Signer authority, role/assignment, signature meaning, version binding |
| 6 | `audit_events` klinis | Tabel domain terpisah; actor/action/object/result dan reason minimal, metadata allowlist tanpa salin konten klinis. FK, event vocabulary, tamper/access/retention perlu disahkan | O-MGT-02, O-CLN-03, privacy/audit policy |
| 7 | Constraints/indexes/rollback | Named FK/check/unique/index berbasis accepted ERD dan query/access patterns; down migration hanya schema baru dan tidak ada cascade lintas data existing | Migration review; test disposable PostgreSQL; documented rollback; approval |

No migration for these entities is authored or executed in Batch 2.5. Phase plan preserves existing patient/appointment/role structures by requiring discovery/reconciliation before FK or table creation.

## D. Authorization matrix (contract proposal, default deny)

The requested actions below are **target workflow requirements**, not grants. Current implementation has no clinical policies, assignments, patient tables, or clinical endpoints. Every clinical operation remains HTTP 403/default deny until decisions are approved and enforced server-side.

| Action | Admin Klinik | Terapis | Psikolog | Current contract |
|---|---|---|---|---|
| Patient administration | Requested | Deny unless separately approved | Deny unless separately approved | BLOCKED: field-level scope, duplicate resolution, guardian authority, and patient access not approved. |
| Initial-record tracking | Requested administrative status | No implied access | No implied access | BLOCKED: states/source variants/exceptions/disclosure unresolved. Metadata status does not authorize reading attached clinical content. |
| Appointment management | Requested | No implied create/edit/cancel; assignment alone is not enough | No implied create/edit/cancel | BLOCKED: scheduling ownership, allowed transitions, cancellation/reschedule authority, and appointment conflict rules unresolved. |
| Authorized document metadata | Requested, limited to explicitly authorized administrative metadata | Only assigned patient/document scope | Only assigned patient/document scope | BLOCKED until fields, service boundary and allowed statuses are approved. Admin does not inherit clinical content access. |
| Assigned patient list | No automatic clinical assignment | Requested for valid service/session assignment | Requested for valid service/assessment assignment | BLOCKED: canonical assignment object, temporal behavior, revocation and cross-service scope unresolved. |
| Therapy document read/create/update draft | Deny clinical content | Requested for approved therapy template and assigned eligible patient/session | Deny except separately approved cross-role case | BLOCKED: form-to-service/role mapping, appointment eligibility, field confidentiality and ownership unresolved. |
| Psychology document read/create/update draft | Deny clinical content | Deny except separately approved cross-role case | Requested for approved psychology template and assigned eligible patient/assessment | BLOCKED: O-PSY-01/03/04 and template/access mapping unresolved. |
| Sign | Deny | Requested only by authorized document owner and approved signer | Requested only by authorized document owner and approved signer | BLOCKED: signer authority, signature semantics, session context and re-authentication rules unresolved. |
| Amend | Deny | Requested only with explicit authority and reason; prior signed version retained | Requested only with explicit authority and reason; prior signed version retained | BLOCKED: amendment authority, reason codes, correction vs new document, and review workflow unresolved. |
| Audit log/content export | No implied clinical audit access | No implied global audit access | No implied global audit access | BLOCKED: audit reader, field minimization, export, break-glass and retention decisions unresolved. |

### Authorization checks to require after approval

Future policies must check authenticated active user, canonical role/permission, service or patient assignment, ownership, template approval and applicability, appointment eligibility when required, document state, and field/content scope. List, detail, version, sign and amend requests all need server-side checks; hiding links in Vue is not authorization. Cross-patient, cross-service and cross-role requests must deny by default. No system-administrator permission is implied by Admin Klinik.

## E. Batch 3 entry criteria and recommended scope

### Required approval/input

1. JMC Mapping Report 28 October 2026 with revision, author, reviewer and formal approval state.
2. Original blank JMC form files and approved form-to-service variants, codes, effective versions, provenance/usage rights, and clinical owner validation.
3. Accepted S04 logical ERD and data dictionary with revision and approval evidence; reconcile current local identity/intake draft and the existing `service_catalog` migration.
4. Canonical S10 task map/IDs and source status from the project work board.
5. Signed decisions for patient identity/RM matching, guardian/consent and required fields; appointment/session/attendance mapping; practitioner/staff and assignment lifecycle; role × action × object × field access; sign/amend semantics; audit, retention and deletion behavior.

### Recommended Batch 3 scope after gates

1. Freeze an approved shared data contract and API authorization matrix; reconcile existing tables before any create-table migration.
2. Add only approved additive patient/document reference and assignment migration(s), with documented constraints, indexes, rollback, and synthetic PostgreSQL tests on an isolated disposable DB.
3. Implement a first read-only authorized metadata endpoint or draft endpoint only if its role, patient-scope and approved-template rules are fully decided. Otherwise keep independent foundation work in documentation.
4. Do not activate form definitions until original form mappings and clinical approval exist. Do not run these migrations on development/staging or deploy without separate authorization.

### Final status

| Workstream | Status |
|---|---|
| Batch 2 registry/version foundation | Implemented and disposable-tested; no active template |
| Test runtime discovery | Resolved: use SITARA PHP wrapper; no host PHP configuration mutation |
| Source reconciliation | Blocked by missing originals, mapping report, accepted S04 artifacts and canonical S10 task map |
| Clinical persistence migration | Plan prepared only; no migration authored/executed |
| RBAC contract | Default-deny matrix documented; proposed actions remain unapproved |
| Batch 3 clinical document workflow | **BLOCKED pending listed approval evidence** |

