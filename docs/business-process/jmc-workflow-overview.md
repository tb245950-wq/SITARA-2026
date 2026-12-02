# JMC Workflow Overview & Proposed Module Boundaries

2026-10-22. **DRAFT FOR REVIEW — implementation NO-GO.** Dasar: TASK 001 dan diskusi TASK 002; tidak ada SOP/form/access approval baru yang diterima.

## Alur dan scope

1. **BPMN-01:** Admin memulai pendaftaran dan meminta Preliminary; pasien/wali mengirim informasi tanpa login; Admin mengecek kelengkapan, meminta pelengkapan, sistem mencatat versi/provenance. Model ini berakhir pada form lengkap, bukan menetapkan booking hard gate.
2. **BPMN-02:** Admin mereview informasi yang berhak dilihat, meminta klarifikasi bila perlu, memilih jalur awal secara manual, lalu mencatat pilihan dan alasan. Pilihan Psikolog/Okupasi/Wicara/Pedagogik/Perilaku tidak dijadikan diagnostic gateway otomatis.
3. **BPMN-03:** Profesional yang ditugaskan memeriksa prasyarat sesuai layanan, melakukan assessment dan mendokumentasikan findings/observations/applicable conclusions/recommendations/supporting evidence. Recommendation tambahan adalah keputusan profesional, bukan engine inference.
4. **BPMN-04:** Pengusul melengkapi reason/reference dan submit referral. Jika authority Kepala Poli belum disahkan, proses menunggu. Kepala Poli yang sah mencatat approve/reject dan alasan. Rejection tidak mengaktifkan tujuan; approved commit hanya membuka scheduling eligibility.
5. **BPMN-05:** Sistem mengecek approved commit sebelum dua cabang paralel: notification Admin/review jadwal dan handoff ke poli tujuan. Setelah kedua workstream siap berkoordinasi, poli tujuan mengusulkan slot; sistem menandai konflik; unresolved/unknown policy menuju pending. Konfirmasi dan penyimpanan appointment baru tidak mengubah jadwal lama diam-diam.
6. **BPMN-06:** Setelah approval dan aktivasi tambahan yang sah terbukti, layanan asal dan tambahan berjalan paralel pada patient yang sama, masing-masing melalui assessment dan referral/approval/scheduling lagi bila diperlukan. Dua cabang adalah ilustrasi N enrollment. Join/end berarti akhir periode tinjauan, bukan terminasi atau penutupan layanan.

Status proses yang dinyatakan dalam instruksi: **CONFIRMED BY STAKEHOLDER DISCUSSION**, bukan formal SOP approval. Koreksi loop, explicit transaction/notification work item, parallel coordination, repeat-cycle orchestration dan safe pending branches adalah **PROPOSED DESIGN**. Authority, source fields, activation dan exception policy tetap **REQUIRES FORMAL JMC APPROVAL**.

## Rekonsiliasi sebelum implementasi

- Snapshot R02.4/F02 menyebut initial record setelah fix dan bukan booking gate, dapat dilengkapi sambil layanan berjalan. Urutan normal enam model tidak membatalkan kontrak tersebut; DEC-02 terbuka.
- R04.2 memisahkan submission dari final Patient/RM/enrollment/appointment/payment. Model 01 tidak otomatis menciptakan final Patient/RM; detail verification tetap merujuk desain identity/intake existing.
- F03/O-ADM-08 mendukung manual routing rutin Admin. Tidak ada clinical rules atau batas usia/validitas dokumen yang dibuat di sini.
- R07.1 memiliki prasyarat khusus TKA; jangan menyalinnya ke semua Psikologi. R08.3/D-013 tentang shared forms masih conflicted; actual forms/rights perlu sumber resmi.
- Kepala Poli asal/tujuan belum dipilih. Staf yang disebut dalam lane bukan otomatis memiliki permission aplikasi; demo roles tidak mengotorisasi clinical operations.
- Scheduling tujuan vs Admin pada source lama perlu RACI formal. Approval bukan automatic service activation; kapan mulai sebelum appointment pertama tetap DEC-09.

## Proposed module boundaries (bukan tabel baru)

| Module | Responsibility / owned concepts | Dependencies | Boundary / no duplication |
| --- | --- | --- | --- |
| M01 Staff Identity & Authorization | Staff role/poli/assignment-aware policies | Approved access/authority | Reuse users/auth foundation; pasien bukan users |
| M02 Patient Identity & RM | Patient/Guardian/RM, matching and verification | M01; identity/consent decisions | Reconcile existing draft ERD/dictionary; satu shared identity |
| M03 Preliminary & Intake | Form variants/version/completeness/provenance | M01/M02; approved JMC sources | Submission bukan final patient otomatis |
| M04 Service & Department Catalog | Services/poli, staff linkage, valid labels | Approved catalogue | Jangan seed hanya dari Figma/nav labels |
| M05 Care Enrollment & Assignment | Multiple service enrollments per patient | M01/M02/M04 | Jangan pakai mutable single current_service_id |
| M06 Clinical Assessment & Documents | Findings/evidence/version/sign/amend | M01/M03/M05; form rights | Scope per practitioner/enrollment; no auto-score |
| M07 Referral & Approval | Recommendation/decision/evidence/history/eligibility | M01/M05/M06; DEC-01 | Tidak langsung overwrite enrollment/appointment |
| M08 Scheduling & Coordination | Slots/appointment changes/conflict review | M01/M04/M05; DEC-07/08/16 | Basic scheduling independen dari referral; destination handoff memakai M07 |
| M09 Internal Notifications | Approval event/worklist/delivery/dedup | M07 committed event; DEC-10 | Bukan chat support atau patient reminder R12 |
| M10 Audit & Care Timeline | Cross-module event contract and authorized timeline | Audit contract sejak awal; projections dari M02–M09 | Reuse audit foundation setelah gap direview; tidak menyalin seluruh clinical payload |
| M11 Role UI & Reporting Projection | Authorized shared data views per role | Domain APIs/policies; report audience | Bukan database per dashboard; 27 empty pages bukan completed modules |

## Proposed implementation dependency order

A. Formal decisions + approved baseline → B. Reconcile existing ERD/dictionary, permissions, event/API contracts → C. Staff/poli authorization and audit foundation → D. Patient/Preliminary manual routing vertical slice → E. Multi-service enrollment and basic conflict-aware scheduling → F. Clinical assessment/evidence → G. Referral/approval, internal notifications and destination coordination → H. Shared dashboard/timeline/UAT.

Audit/event contract dirancang sebelum feature writes. M08 basic scheduling tidak menunggu M07; hanya approved-referral scheduling integration menunggu M07, sehingga tidak membuat circular dependency. Notification worker/outbox adalah usulan yang perlu review, bukan komponen existing yang diasumsikan sudah bekerja.

Tidak ada coding, database operation, test aplikasi, build atau deploy pada TASK 002. Scope billing/package ledger, patient reminders, import/cutover dan external integration tidak dimodelkan lengkap oleh enam diagram; existing requirements-nya dipertahankan. Ini baseline proposed untuk alur yang diminta, bukan klaim seluruh operasi klinik telah tervalidasi.

## Form/source access

Yang tersedia adalah snapshot summaries requirement dan desain existing. Actual protected JMC forms belum dibaca/diotorisasi pada tugas ini. Mapping field rinci berstatus **PENDING SOURCE ACCESS / FORM OWNER REVIEW**, bukan diisi dari kebiasaan umum. Tidak ada data pasien sungguhan atau medical scoring criteria yang digunakan.
