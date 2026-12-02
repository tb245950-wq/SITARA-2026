# Phase 4 — Requirements Recovery & Patient Identity/Intake Design

> **Catatan aturan terbaru (2026-11-06):** Pernyataan di bawah mengenai penerbitan RM manual oleh Admin menggambarkan snapshot sumber historis. Aturan itu telah digantikan untuk pengembangan saat ini oleh klarifikasi Product Owner yang dilaporkan pengguna. Lihat [paket keputusan fisik S04](../decisions/S04-PHYSICAL-DATABASE-CONTRACT-APPROVAL.md). Klarifikasi ini belum menyetujui skema fisik.

2026-10-20. Otorisasi: APPROVED WITH CONDITIONS. **Status keseluruhan: PARTIAL/BLOCKED.** Phase 4A recovery selesai; Phase 4B menghasilkan bounded draft bersumber; Phase 4C tidak dijalankan karena gate review, data rules dan patient access belum terpenuhi. **37/37 sumber FR terbaca; acceptance implementasi lokal seluruh 37 FR tetap NOT VERIFIED.** Tidak ada perubahan status canonical Notion.

## Baseline dan batas eksekusi

Repository bersih sebelum perubahan pada `baf80ad`, setelah implementasi Phase 3 `0bd7da5`. Git lokal main, tanpa remote. Instruksi lokal dan skill notion:notion-research-documentation dibaca. Kegagalan bwrap workspace ditangani dengan approval eksekusi di luar sandbox; tidak dianggap sebagai ketidaktersediaan sumber produk.

Pekerjaan hanya dokumentasi, snapshot read-only dan pemeriksaan konsistensi. Tidak ada perubahan backend/frontend/infrastructure runtime, dependency, model, migration, route, permission/role, atau data database. Metadata kolom PostgreSQL dibaca tanpa query record pasien; schema tetap empat tabel teknis. Tidak mengakses GitLab internal, restricted original patient artifact, data nyata, deployment, atau Phase 5. Canonical work-item instruksi mengakses GitLab dicatat sebagai perbedaan scope; larangan pengguna dipatuhi.

## Phase 4A — recovered sources

[Requirements Register](https://app.notion.com/p/01e3179f7dbf82a7bcbf8195b162b56c) berhasil dibaca melalui connected Notion. Default view tanpa filter menghasilkan tepat **37 ID unik dan has_more=false**. Semua 37 detail halaman di-fetch dan dibandingkan dengan core properties pada rows; cocok, tanpa body requirement tambahan yang terbaca. Jumlah 37 kini terkonfirmasi, berbeda dari Phase 0 ketika akses web gagal. [Exact rows/detail/timestamps](../requirements/sources/requirements-register.json), [source index](../requirements/sources/README.md), [read-only recheck unchanged](../testing/evidence/phase-4-source-recheck.json).

| Canonical status — copied unchanged | Count | Makna untuk fase ini |
|---|---|---|
| Supported / Active | 18 | Source product contract, bukan implemented/accepted; beberapa masih memiliki bounded validation |
| Requires Refinement | 14 | Ada refinement/authority rule yang belum final |
| Blocked by Validation | 5 | Source sendiri menyatakan validation dependency |
| Total | 37 | Semua acceptance lokal NOT VERIFIED |

Native Notion verification pada halaman FR adalah **unverified**; label lokal SOURCE READ bukan pengubahan native verification atau stakeholder sign-off. Metadata truncation/unknown blocks yang tidak dikembalikan disimpan null. Retrieval dilakukan 20 Oct; last-edited/as-of dari tool sebagian besar 25 Sep 2026 dan dipertahankan. Pembacaan ulang register pada akhir recovery menunjukkan rows tidak berubah; snapshot beberapa dokumen bukan transactional export.

Sumber pendukung terbaca: PRD v1.1, Domain Glossary, Product & User Flows, Service & Form Catalogue, 19 Decision Register rows, 21 Validation Register rows dan 20 Evidence Registry metadata rows; seluruh query view tersebut has_more=false. Detail sembilan decision/validation Identity/security dibaca, termasuk body D-013. S04-FS-05 dan engineering contract adalah expected work/documentation, bukan accepted canonical ERD yang sudah tersedia. S04-FS-02 tercatat Backlog, Blocked=YES; expected evidence ID tidak diinterpretasikan sebagai test result.

Original forms/voice notes/screenshots berstatus restricted tidak diunduh/dibaca. Status VERIFIED pada Evidence Registry hanya diinventarisasi sebagai claim canonical, bukan revalidation sumber mentah. Search export lokal dibatasi workspace dan mengecualikan credential/dependency/backup areas; tidak ditemukan export canonical independen yang dapat dikenali sebelum recovery. Karena Notion berhasil, tidak ada blocker akses yang perlu disamarkan sebagai ketiadaan seluruh sumber. Snapshot baru bukan export yang sudah ada sebelumnya.

Deliverables recovery:

- [Updated local requirements register](../requirements/verification-register.md), per ID: domain, requirement, AC, canonical status, blocker, decision, flow, evidence dan required tests.
- [CSV inventory 37 FR](../requirements/requirements-inventory.csv), [RTM 37 FR](../requirements/traceability.md), [source snapshots + SHA256](../requirements/sources/README.md).
- [Working Domain Glossary](../requirements/domain-glossary.md), [conflicts/open decisions](../requirements/open-decisions.md).

Register/RTM diperbarui **lokal**. Tidak ada Notion write/status mutation, pesan/email/komunikasi stakeholder, atau klaim corporate delivery Done. Instruksi stack/fase dan evidence foundation tetap dibedakan dari business FR.

## Konflik dan kelengkapan requirement

[Open decisions](../requirements/open-decisions.md) mencatat:

1. PRD capability numbering berbeda dengan atomic register; ID R01.1–R15.3 dipertahankan apa adanya, tidak dibuat ID pengganti.
2. R08.3 Supported/Active menyebut shared evaluation template/normalisasi label, sedangkan body D-013, catalogue dan O-CLN-01 menyatakan mismatch dan clinical applicability belum confirmed. Binding clinical tidak diaktifkan.
3. Enam discrepancy ID teks versus relation: E-18-CHAT-INTAKE pada R09.1; O-ADM-03 pada R07.1; tambahan evidence relation pada R06.5/R04.3/R02.3/R13.3. [Exact reconciliation](../requirements/sources/link-reconciliation.json). Tidak diperbaiki sepihak.
4. D-012 menyebut PRD v1.0 sementara fetched PRD berjudul v1.1 effective 19 Sep; konfirmasi version ownership diperlukan.
5. D-007/GitLab engineering record berbeda dengan independent local/no GitLab authorization saat ini; local evidence tidak diklaim sebagai corporate CI/MR/Wiki.
6. Supported/Active tidak berarti implementation-ready; R01.2/R05.2/R06.3/R07.3 masih mencatat scoped validation.

Seluruh FR sudah teridentifikasi/dibaca, tetapi **kelengkapan dan acceptance seluruh 37 FR belum dapat dinyatakan verified**: refinement, validation, konflik sumber, restricted raw evidence dan belum adanya acceptance implementation/UAT tetap eksplisit. Phase 3 minimal audit tidak mencakup seluruh object/action/result/reason R01.3; ini bukan kegagalan retrospektif technical foundation, melainkan gap cakupan FR yang kini dapat dipetakan.

## Phase 4B — bounded domain design

Delapan FR domain Identity/RM + Intake (R02.1–R02.4, R03.1, R04.1–R04.3) mempunyai sumber terbaca dan dapat dipakai untuk konsep/guardrail, dengan dependensi security terkait. [Patient Identity/Intake draft](../design/patient-identity-intake.md), [logical ERD](../database/logical-erd-draft.md), [dictionary](../database/data-dictionary-draft.md) menautkan setiap konsep/relationship/atribut sumber/aturan pada FR, flow atau keputusan dan menandai physical unknown.

Perilaku yang didukung sumber: Intake Submission lintas kanal terpisah dari verified Patient/Guardian/RM; no automatic final object creation; duplicate review manual/no auto-merge; RM pending/issued manual Admin; initial record anak/dewasa wajib setelah Admin menandai pendaftaran fixed, bisa dilengkapi sambil layanan berjalan dan **bukan booking gate**. O-ADM-02 dan O-ADM-08 sudah RESOLVED dan tidak dibuka ulang sebagai pertanyaan generik.

Desain tidak menentukan format RM, NIK, umur batas anak/dewasa, key matching, unique phone, mandatory fields/consent, guardian cardinality/legal authority, patient permissions, retention period atau clinical role baru. Flowchart menjelaskan relationship existence tanpa memalsukan ER cardinality yang belum bersumber. Existing actual schema empat tabel dibedakan dari kandidat domain. [Read-only schema evidence](../testing/evidence/phase-4-schema-readonly.json).

[18 planned cases](../testing/patient-identity-intake-cases.md) mencakup identity, validation, duplicate review, constraint/concurrency decisions, 401/403, data isolation, audit, privacy, UI states dan foundation regression. **Ini test design, belum dieksekusi; bukan 18 test PASS.** Assertions yang bergantung policy diberi blocker, tanpa menulis test yang membuat aturan rekaan terlihat sah.

## Phase 4C — gate closed

| Syarat pengguna | Hasil |
|---|---|
| FR Identity/RM dan Intake terverifikasi | SOURCE READ 8/8; semantic readiness PARTIAL, khususnya O-ADM-01/O-ADM-07 |
| Logical ERD/dictionary direview | DRAFT, belum ada approval review untuk revision ini |
| Patient access disetujui | BLOCKED: O-PSY-04 OPEN, matrix action/object/field/scope belum approved; O-CLN-03 masih IN VALIDATION |
| AC dan test cases tersedia | AC source tersedia; planned cases tersedia, expected outcomes final menunggu keputusan |
| Tidak ada blocking conflict/gap | Belum terpenuhi; identity/field/access/review gaps tetap ada, source drift dicatat |

**Tidak ada clinical implementation.** Belum dibuat patients/guardians/RM/intake tables, model, API atau frontend. O-MGT-02 adalah production/privacy boundary dan tidak sendiri dianggap melarang semua synthetic build; gate ditahan oleh syarat pengguna, identity/field rules, access approval dan review yang belum tersedia. Tidak ada operasi database destruktif atau migration apa pun pada Phase 4.

## Evidence dan verifikasi

[Documentation checks](../testing/evidence/phase-4-documentation-checks.txt) memeriksa jumlah/unik 37 ID, core property agreement 37 detail, exact CSV mirror, 37 RTM entries, source checksums, canonical status counts, links, dan tidak adanya runtime/code change terhadap baseline. [Isolation/secret check](../testing/evidence/phase-4-isolation.txt) memeriksa candidate files/history, remotes, migration manifest, model allowlist dan service isolation. Git diff whitespace juga diperiksa. Tidak mengklaim menutup enam source discrepancy; check lulus karena discrepancynya dipertahankan/dilaporkan, bukan disembunyikan.

Verifier yang dapat diulang: `python3 docs/testing/verify-phase4.py` ([source](../testing/verify-phase4.py)); hasil final 21 pemeriksaan dokumen/sumber PASS, termasuk 142 tautan lokal. Pemeriksaan link awal menemukan file output pemeriksaan itu sendiri belum dibuat; urutan pembuatan output diperbaiki. Staged whitespace check juga menemukan newline ekstra di akhir file JSON snapshot; format dinormalisasi tanpa mengubah string/properties canonical dan checksum diperbarui. Seluruh pemeriksaan final lulus. Ini bukan kegagalan atau hasil test aplikasi.

Tidak menjalankan suite/migration rehearsal Phase 1–3 lagi: tidak ada application/config/schema change, dan conditional implementation testing tidak diaktifkan. Phase 3 hasil 39 test/11 checks tetap evidence historis pada commit baseline, bukan hasil rerun Phase 4 atau coverage pasien. Pemeriksaan dokumen/sumber dilaporkan terpisah dari automated product tests.

Commit lokal memuat dokumentasi dan evidence; hash commit yang berisi laporan tersedia melalui git log tanpa menanam hash diri sendiri. Git tetap tanpa remote/push. Phase 1–3 technical evidence tidak ditimpa.

## Yang diperlukan untuk melanjutkan

Review paket lokal ini dan rekam jawaban/keputusan otoritatif untuk O-ADM-01 (match/re-register/RM), O-ADM-07 (field/consent/minimization), patient access matrix (O-PSY-04 dan terkait O-CLN-03), privacy/retention owner (O-MGT-02), serta approval logical ERD/dictionary. Rekonsiliasi konflik canonical dilakukan hanya dengan persetujuan. Pertanyaan konsolidasi sudah disiapkan lokal di open-decisions.md, mengikuti D-014; tidak dikirim ke Admin atau pihak lain.

**Phase 4 berhenti pada PARTIAL/BLOCKED.** Pengguna diminta meninjau dan menyetujui langkah penutupan blocker/review sebelum melanjutkan Phase 4C. Phase 5 memerlukan persetujuan tersendiri dan belum dimulai.
