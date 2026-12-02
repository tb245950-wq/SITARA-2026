# JMC Workshop Agenda & Workflow Consistency Review

Tanggal: 2026-10-22. TASK 003 — paket DRAFT untuk validasi stakeholder, **bukan persetujuan klinis atau izin implementasi**. Tidak ada workshop/sign-off yang diklaim telah berlangsung.

## Tujuan dan persiapan

Validasi enam BPMN dan 28 business rules; bahas 17 keputusan; tunjuk owner/signer dan bukti yang dibutuhkan; sepakati scope gate yang dapat ditinjau berikutnya. Hasil rapat dapat tetap OPEN. Undangan, pelaksanaan workshop, dan pengiriman pesan tidak dilakukan pada TASK 003.

Pre-read: [audit](../../audits/task-001-codebase-audit.md), [overview](../jmc-workflow-overview.md), [rules](../jmc-business-rules.md), [matrix](jmc-decision-matrix.md), [questionnaire](jmc-stakeholder-questionnaire.md), [RBAC](jmc-rbac-proposal.md), [gates](jmc-implementation-gates.md). Bawa form kosong resmi yang aksesnya diizinkan, versi dan pemiliknya; gunakan skenario sintetis.

| Peserta yang direkomendasikan | Tanggung jawab review, bukan penunjukan approver |
| --- | --- |
| Wakil operasional JMC | Batas proses, exception, ownership dan penunjukan otoritas |
| Wakil Admin pendaftaran | Kelengkapan, identitas, routing manual dan koordinasi |
| Kepala Poli asal dan tujuan | Approval, delegasi, konflik kepentingan dan lifecycle |
| Wakil Psikolog | Form, assessment, evidence dan akses profesi |
| Wakil Okupasi/Wicara/Pedagogik/Perilaku | Variasi layanan, dokumentasi dan multi-service |
| Petugas jadwal poli tujuan | Slot, konflik, offer/confirm dan perubahan appointment |
| IT/PM/QA | Fasilitasi, notulensi, traceability, acceptance dan risiko; tidak memutus kebijakan klinis |
| Privacy/rekam medis bila ditunjuk JMC | Minimum disclosure, retensi, export dan kewenangan wali |

## Agenda 75 menit

| Menit | Topik | Output |
| --- | --- | --- |
| 00–05 | Scope, bukti dan authority rapat | Identifikasi peserta/mandat; jangan menganggap quorum klinis tersedia |
| 05–15 | BPMN-01/02 | Preliminary, manual routing, DEC-02/04/05/14 |
| 15–25 | BPMN-03 | Form, assignment, sign/amend, DEC-03/05/06 |
| 25–40 | BPMN-04 | Authority dan lifecycle referral, DEC-01/12/15 |
| 40–55 | BPMN-05/06 | Notifikasi, jadwal dan multi-service, DEC-07/08/09/10/11/16 |
| 55–65 | RBAC/privacy | Akses dan retensi, DEC-03/13 |
| 65–75 | Read-back keputusan dan gate | DEC-17, owner/tenggat, final vs OPEN dan evidence |

Versi 60 menit: alokasikan 5 menit lebih singkat masing-masing untuk review 01/02, 03, dan RBAC dengan pre-read wajib; pertanyaan tertunda tetap OPEN. Versi 90 menit: tambah 15 menit untuk walkthrough koreksi referral, konflik slot dan akses ditolak. Bila keputusan belum cukup bukti, jadwalkan follow-up tanpa membuat approval semu.

## Enam checkpoint dan hasil consistency review dokumenter

| Model / checkpoint | Poin diskusi dan rule existing | Hasil review / asumsi yang harus divalidasi |
| --- | --- | --- |
| [BPMN-01](../bpmn/BPMN-01-patient-registration.bpmn) | Semua pasien baru Preliminary; pasien/wali memberi informasi; Admin memeriksa dan mengembalikan koreksi. JMC-BR-001–006 | Konsisten pada cakupan diskusi. Tidak membuat patient login. Timing mandatory terhadap booking tetap DEC-02. |
| [BPMN-02](../bpmn/BPMN-02-initial-service-routing.bpmn) | Admin review Preliminary/riwayat berizin, manual memilih Psikolog atau Okupasi/Wicara/Pedagogik/Perilaku. JMC-BR-007/008 | Konsisten; tidak ada medical rules otomatis. Hak baca, validator dan escalation belum disahkan. |
| [BPMN-03](../bpmn/BPMN-03-clinical-assessment.bpmn) | Profesional mencatat findings/observations/conclusions yang berlaku/recommendations/support; evidence sebelum referral. JMC-BR-009–011 | Konsisten; form aktual, signing dan assignment belum diputuskan. Prasyarat TKA tidak universal untuk Psikologi. |
| [BPMN-04](../bpmn/BPMN-04-internal-referral-approval.bpmn) | Kepala Poli approve/reject dengan alasan; belum approved tidak mengaktifkan layanan. JMC-BR-012–015 | Konsisten; lane asal/tujuan sengaja OPEN. Approval memberi eligibility, bukan otomatis aktivasi. |
| [BPMN-05](../bpmn/BPMN-05-notification-scheduling.bpmn) | Approved dahulu, otomatis notifikasi Admin, tujuan scheduling, Admin koordinasi, konflik ditandai, jadwal lama utuh. JMC-BR-016–019/025 | Konsisten. Parallel handoff/join kedua pihak merupakan PROPOSED DESIGN, dapat menahan scheduling sampai Admin siap; wajib dikonfirmasi, bukan kewajiban dari diskusi. Retry/compensation dan penanganan pending belum runtime-complete. |
| [BPMN-06](../bpmn/BPMN-06-multi-service-care.bpmn) | Satu pasien dengan enrollment/jadwal/assessment mandiri, siklus rekomendasi berulang. JMC-BR-020–022 | Konsisten. Dua cabang hanya ilustrasi N layanan; join/end adalah periode review, bukan closure. Timing aktivasi DEC-09 dan closure DEC-11 tetap OPEN. |

Cross-cutting JMC-BR-023–028: audit, least privilege, after-commit usulan, koreksi referral, retensi dan data sintetis. Tidak ditemukan pertentangan terhadap sepuluh poin diskusi pada cakupan review ini; ini tidak membuktikan SOP, engine execution atau clinical safety approval. Berkas BPMN tidak diubah. TASK 002 mencatat XSD/graph validation historis; TASK 003 hanya parsing XML dan review konsistensi, bukan formal BPMN validation ulang.

## Pencatatan dan blockers setelah workshop

Notulis menggunakan [template keputusan/sign-off](jmc-workflow-signoff-template.md). Bacakan keputusan, alasan, authority, exception, versi terdampak dan evidence. Reviewer yang berbeda pendapat dicatat; tidak ada persetujuan tersirat.

**Kondisi aktual sebelum workshop: 17/17 keputusan OPEN, belum ada approval evidence.** Setelah workshop, isi tabel berikut; jangan mengasumsikan semuanya terselesaikan.

| Decision ID tersisa | Pertanyaan/bukti belum tersedia | Owner yang ditunjuk JMC | Tenggat | Gate terdampak | Status |
| --- | --- | --- | --- | --- | --- |
| [diisi hasil rapat] | [diisi] | [diisi] | [diisi] | [A–H] | OPEN / PROPOSED |

Baseline blocker: signer belum ditunjuk; sumber form/field dan consent belum disahkan; authority Kepala Poli, field access, retention, routing escalation, correction dan scheduling belum diputuskan. Traceability memiliki tujuh gap TASK 002; 37 acceptance tetap NOT VERIFIED. Hasil workshop wajib membedakan keputusan terselesaikan, ditolak, dan ditunda.
