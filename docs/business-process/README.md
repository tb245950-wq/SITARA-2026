# SITARA TASK 002 — JMC Business Process Baseline

Tanggal: 2026-10-22. **Paket documentation/process modeling COMPLETE; seluruh model merupakan DRAFT non-executable dan belum formal JMC-approved. Implementation readiness: NO-GO.** Tidak ada perubahan kode Laravel/Vue, schema, database, deployment, Git history, atau build Docker.

## Dokumen

- [Business Rules Register](jmc-business-rules.md): 28 rule IDs lokal unik.
- [Clinical Workflow Decision Register](jmc-decision-register.md): 17 keputusan OPEN; tidak ada keputusan ditutup tanpa bukti.
- [Requirements Traceability Mapping](jmc-requirements-traceability.md): seluruh 37 FR existing dipetakan, status asli dan NOT VERIFIED dipertahankan; tujuh gap lokal eksplisit.
- [Workflow overview, module boundaries dan dependencies](jmc-workflow-overview.md).

| Model | File editable | Scope / key gate |
| --- | --- | --- |
| BPMN-01 | [patient registration](bpmn/BPMN-01-patient-registration.bpmn) | Pendaftaran hingga Preliminary lengkap; pasien/wali external pool, tanpa akun |
| BPMN-02 | [initial routing](bpmn/BPMN-02-initial-service-routing.bpmn) | Review dan pilihan layanan manual Admin; tanpa medical engine |
| BPMN-03 | [clinical assessment](bpmn/BPMN-03-clinical-assessment.bpmn) | Penugasan, dokumentasi assessment dan recommendation |
| BPMN-04 | [referral approval](bpmn/BPMN-04-internal-referral-approval.bpmn) | Authority OPEN menghalangi review; approve/reject reason dan audit |
| BPMN-05 | [notification scheduling](bpmn/BPMN-05-notification-scheduling.bpmn) | Approval sebelum notif/booking; Admin koordinasi dan poli tujuan menjadwalkan |
| BPMN-06 | [multi-service care](bpmn/BPMN-06-multi-service-care.bpmn) | Parallel care dan recurring assessment/referral; tidak auto-close asal |

## Sumber/provenance yang ditinjau

TASK 001 [audit](../audits/task-001-codebase-audit.md), [workflow draft](../architecture/jmc-business-workflow-draft.md), [plan](../plans/next-development-phases.md); [ADR register](../adr/decision-register.md), independent-baseline/database conventions; [existing patient design](../design/patient-identity-intake.md), [ERD](../database/logical-erd-draft.md)/[dictionary](../database/data-dictionary-draft.md); [FR register](../requirements/verification-register.md), [source index](../requirements/sources/README.md), [open decisions](../requirements/open-decisions.md), dan permission review. Instruksi TASK 002 adalah tambahan stakeholder discussion, bukan published canonical revision atau SOP signed.

Tidak ada file equivalent pada docs/business-process sebelum tugas ini; karena itu struktur yang diminta dibuat tanpa menimpa dokumen lama. Dokumen existing perlu direkonsiliasi melalui review kemudian; snapshot/history dipertahankan.

## Label konfirmasi dan cara membaca model

- CONFIRMED BY STAKEHOLDER DISCUSSION: dinyatakan pada instruksi, belum formal approved SOP.
- PROPOSED DESIGN: orchestration/guards/transaction/layout usulan; bukan implementasi.
- REQUIRES FORMAL JMC APPROVAL: decision register masih OPEN. Lane Kepala Poli tidak menetapkan asal atau tujuan; lane Sistem tidak berarti automation sudah tersedia.

Semua `process` memakai `isExecutable="false"`. User task berarti aktivitas internal manusia; bukan grant role. Pasien/Wali di BPMN-01 adalah black-box participant eksternal. Hanya message flow yang melintasi pools; sequence flow tetap dalam proses JMC dan boleh melintasi lanes. Tidak ada patient-facing application atau akun baru yang dimodelkan.

Parallel gateways BPMN-05 menyatakan dua workstream sesudah approval (Admin notification/review dan destination handoff) yang keduanya siap sebelum final coordination. Ini usulan koordinasi, bukan pernyataan bahwa Admin mendapat semua scheduling rights. BPMN-06 menggunakan dua contoh enrollment, tidak membatasi N layanan; join/end hanya akhir periode tinjauan dan tidak mengakhiri clinical enrollment. Call activities 06 merujuk Process_03/04/05 di paket melalui BPMN imports. Pending/rejected call outcomes tidak boleh mengaktifkan tujuan atau menutup asal.

Condition expressions adalah symbolic decision labels untuk diskusi, bukan clinical criteria atau executable engine code. Delivery failure/retry, re-entry pending, consent exceptions, closure dan correction tidak dianggap selesai oleh success-path diagrams; detailnya tetap di decision register. Aktivasi tambahan sengaja tidak dipilih waktunya: 06 hanya berjalan bila bukti approved dan activation authorized sudah ada; 05 tidak otomatis activate.

## BPMN validation

Validator aktual: PHP DOM/libxml terhadap lima schema resmi OMG yang diambil ke folder sementara: BPMN20.xsd, BPMNDI.xsd, Semantic.xsd, DI.xsd, DC.xsd dari `https://www.omg.org/spec/BPMN/20100501/`.

Keenam XML telah diuji well-formed dan lulus **OMG BPMN 2.0 XSD validation** menggunakan `DOMDocument::schemaValidate`. Perbaikan authoring awal dilakukan pada dokumen baru: metadata documentation dipindah ke process dan incoming/outgoing diurutkan sesuai XSD. Ini bukan error aplikasi atau build.

Pemeriksaan struktur tambahan mencakup ID/reference, lane membership, start/end connectivity, reachability, DI shapes/edges, message flow lintas participant, parallel split/join, gateway conditions, resolusi call activity terhadap paket, serta guard approved sebelum notification/scheduling. Hasil akhir pemeriksaan dicatat di bagian bawah setelah verifikasi.

**Batas klaim:** XSD/graph checks bukan simulasi token/soundness proof, bukan BPMN-engine execution, bukan editor rendering/UAT, dan bukan formal clinical/process approval. Tidak dilakukan import/render test pada editor BPMN. Buka file `.bpmn` dengan editor BPMN 2.0; shape/lane/edge coordinates tersedia dalam BPMN DI dan dapat diedit. Service tasks tidak memiliki implementation binding.

## Review dan next task

Recommended TASK 003: workshop JMC untuk keputusan DEC-01–17, terutama approver referral, Preliminary timing/access, activation, scheduling RACI/conflict dan form provenance, lalu sign-off revision baseline. Tetap documentation-only sampai explicit authorization implementasi diberikan. Tidak ada TASK 003, coding atau Docker build yang dimulai otomatis.

## Hasil verifikasi akhir TASK 002

- 6/6 file: XML well-formed dan OMG BPMN 2.0 XSD PASS.
- 6/6 file: structural/reference/DI/reachability checks PASS; total 86 flow nodes, 92 sequence flows, 4 cross-pool message flows.
- 28 rule IDs dan 17 decision IDs unik; semua decision tetap OPEN.
- Mapping memuat tepat 37 FR ID existing; status canonical 18/14/5 dan acceptance NOT VERIFIED dipertahankan.
- Seluruh tautan dokumen/paket call activity diperiksa; approval guards dan default unknown-conflict ke pending diperiksa.
- Verifikasi ini hanya pengujian file dokumentasi. Tidak ada test aplikasi, database query/mutation, Docker build, deployment, atau simulasi workflow engine.
