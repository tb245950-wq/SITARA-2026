# Source snapshot: 📄 PRD — SITARA V1 (v1.1)

Retrieved: 2026-10-20 12:20:56 UTC
Source: https://app.notion.com/p/6313179f7dbf8373a8ca81b5358e1b31?pvs=204
Last edited supplied by Notion: 2026-09-25T17:58:55.581Z
Native verification: {"state":"unverified"}
Truncated / unknown_block_count: null / null (null = not returned)

This is a read-only local snapshot, not a canonical update or implementation evidence.

Here is the result of "fetch" for the Page with URL https://app.notion.com/p/6313179f7dbf8373a8ca81b5358e1b31 as of 2026-09-25T17:58:55.581Z:
<page url="https://app.notion.com/p/6313179f7dbf8373a8ca81b5358e1b31" icon="📄">
<ancestor-path>
<parent-page url="https://app.notion.com/p/f823179f7dbf82bc867681fe553e81bd" title="01 — Product"/>
<ancestor-2-page url="https://app.notion.com/p/6f73179f7dbf83ab953701d0bbf466b4" title="SITARA — Incubation HQ"/>
</ancestor-path>
<properties>
{"title":"PRD — SITARA V1 (v1.1)"}
</properties>
<iconMetadata>{"type":"emoji","emoji":"📄"}</iconMetadata>
<content>
> **Version:** 1.1 · **Effective:** 19 September 2026 · **Status:** Canonical product contract
> Existing JMC behavior tidak otomatis menjadi target SITARA; setiap perubahan target ditandai sebagai product decision.
> **Perubahan v1.1:** D-013 mengunci kontrak state operasional V1, membedakan form JMC template-backed dari instrumen eksternal, dan menegaskan WhatsApp V1 sebagai manual-assisted.
# Document Control
<table header-row="true">
<tr>
<td>Item</td>
<td>Value</td>
</tr>
<tr>
<td>Owner</td>
<td>Juan / Lead</td>
</tr>
<tr>
<td>Baseline</td>
<td>PRD v1.1 + canonical registers</td>
</tr>
<tr>
<td>Scope decision</td>
<td>D-001</td>
</tr>
<tr>
<td>Technical direction</td>
<td>D-002</td>
</tr>
<tr>
<td>State contract</td>
<td>D-013</td>
</tr>
<tr>
<td>Change mechanism</td>
<td>Evidence → Validation/Decision → Requirement → Flow → Work Item</td>
</tr>
<tr>
<td>Implementation source</td>
<td>GitLab</td>
</tr>
<tr>
<td>Supersedes</td>
<td>PRD v0.1–v0.4 sebagai active baseline</td>
</tr>
</table>
# Product Context
JMC saat ini menerima kontak melalui WhatsApp, telepon, dan walk-in dengan Admin sebagai pusat input, routing, dan penjadwalan. SITARA menambahkan web intake serta menyatukan data yang sudah diverifikasi untuk TKA dan Biro Psikologi. Balasan WhatsApp wali/pasien tetap dapat diinput Admin secara manual sebagai **Intake Submission**; balasan tersebut belum otomatis membuat Patient/RM, appointment, atau tagihan.
# Problem Statement
Informasi pasien, jadwal, layanan, counter/paket, dan dokumen tersebar atau manual; rule antar layanan tidak identik; akses klinis sensitif; beberapa authority dan exception belum terdokumentasi secara final.
# Goals
- satu alur intake terverifikasi lintas kanal;
- satu identitas Patient/RM dengan banyak enrollment/practitioner;
- state appointment, attendance, payment request, dan dokumen yang terpisah serta dapat diaudit;
- documentation workflow per layanan dengan Template Family dan external-document boundary yang jelas;
- owner-scoped clinical write, signature eksplisit, dan least privilege;
- migration/reporting/UAT yang mempunyai boundary jelas;
- traceability dari evidence sampai expected test/evidence delivery.
# Non-Goals
- auto-diagnosis, auto-scoring, atau auto-interpretation;
- produksi sebelum approval/gate;
- bulk migration seluruh historical RM;
- generic global package counter;
- full-RM access lintas role tanpa validation;
- instrumen berlisensi/sensitif didigitalisasi tanpa otorisasi.
# Users / Actors
Admin JMC, Terapis, Psikolog, Management/Authorized Owner JMC, Patient/Guardian sebagai sumber/konsumen komunikasi, serta tim SITARA untuk delivery. Tidak ada unit internal “JMC IT” dalam current evidence.
# Product Scope
## In Scope
Intake Submission, verification, Patient/Guardian/RM, preliminary, routing, enrollment, multi-service/practitioner, appointment/waiting list, attendance, Payment Request/Evidence manual, TKA assessment/session/daily report/evaluation/package, Psychology Anak/Dewasa dengan form JMC template-backed, special test/external instrument document-assisted, recommendation, reminder manual-assisted, active-data migration, reporting contract, dan UAT.
## Out of Scope
Historical bulk RM, clinical automation tanpa authority, auto-scoring/auto-interpretation, production provider messaging/integration/real-data migration tanpa approval, dan scope layanan di luar TKA/Biro Psikologi kecuali future decision.
## Not Yet Decided
Consent/privacy dan field wajib initial record, serta mapping assessment/evaluasi/tes klinis khusus; matriks attendance/package/payment dan cancellation per layanan; clinical recommendation/closure authority; co-sign/read/amendment/retention policy; lifecycle Psikologi per layanan; special-instrument rights/consent/output; report contract; direct-provider messaging contract; integration owner/contract; UAT signer; dan go-live authority.
# Product Principles
- Admin verification gates final operational objects.
- AS-IS JMC, fakta tervalidasi, keputusan internal SITARA, dan policy JMC yang masih OPEN selalu dipisah.
- Intake Submission, Appointment, Attendance, Payment Request, Clinical Document, dan External Clinical Document memiliki state serta side effect sendiri.
- Clinical recommendation precedes Admin scheduling untuk layanan lanjutan.
- Package adalah billing/session construct; bukan sinonim care plan.
- Attendance tidak otomatis memutasi paket atau pembayaran.
- Form JMC yang diterima adalah Template Family; instrumen eksternal/proprietary tetap document-assisted sampai rights dan authority jelas.
- Safe fallback bukan policy final.
# Functional Requirements
Canonical atomic requirements berada di **Requirements Register**. Capability groups:
- R01 Intake & verification.
- R02 Patient/Guardian/RM.
- R03 Preliminary.
- R04 Routing/enrollment/multi-service.
- R05 Appointment/waiting list.
- R06 Package/attendance/payment mutation.
- R07 TKA assessment/session/daily report.
- R08 Evaluation/recommendation/closure.
- R09 Psychology Anak.
- R10 Psychology Dewasa.
- R11 Special tests/document-assisted.
- R12 Reminder.
- R13 Security/RBAC/audit.
- R14 Migration/reporting.
- R15 Integration/UAT/go-live.
Requirement yang masih bergantung pada OPEN validation tidak boleh diterjemahkan menjadi final automation. Untuk requirement yang belum diimplementasikan, register menyatakan **expected test/evidence**, bukan hasil test atau Done yang dibuat-buat.
# State Contract & Evidence Boundary
<table header-row="true">
<tr>
<td>Lapisan</td>
<td>Yang berlaku untuk V1</td>
</tr>
<tr>
<td>Fakta tervalidasi</td>
<td>JMC memakai intake multi-channel, pola form anak/dewasa berbeda, dokumen JMC tersedia sebagai artefak, dan Admin saat ini menjalankan banyak langkah manual.</td>
</tr>
<tr>
<td>Keputusan internal SITARA</td>
<td>D-013 mengunci state object, audit/signature eksplisit, Template Family, dan WhatsApp manual-assisted. Ini tidak mengubah kebijakan klinis atau komersial JMC.</td>
</tr>
<tr>
<td>Masih OPEN</td>
<td>Policy uang/exception, authority klinis/akses, lifecycle spesifik Psikologi, rights instrumen khusus, dan activation produksi. Detail hidup berada di Validation Register.</td>
</tr>
</table>
# Security & Privacy Requirements
- owner-scoped clinical write;
- object-level authorization;
- unresolved read permission = deny-by-default;
- sensitive action audited;
- no destructive overwrite of clinical history;
- explicit signature records account, role, time, document version, dan audit;
- synthetic/de-identified delivery data;
- no secrets/PII in repository, fixture, screenshot, atau report;
- production activation gated by authorized owner.
# Data / Record Principles
- Intake Submission berbeda dari Patient/RM dan tidak otomatis menciptakan object operasional final.
- Patient dapat memiliki banyak Service Enrollment dan practitioner.
- External Clinical Document memiliki state Received → Linked → Awaiting Review → Reviewed/Not Used; file luar tidak otomatis menjadi diagnosis atau routing.
- Appointment berbeda dari enrollment dan memakai Draft → Offered → Reserved → Confirmed → Completed/Cancelled/Rescheduled.
- Attendance memakai state Unconfirmed → Present/Absent dan dapat dikonfirmasi Admin atau practitioner yang ditugaskan; cancellation/reschedule adalah state Appointment.
- Payment Request/Evidence berdiri sendiri; verifikasi atau konsekuensi paket/biaya hanya terjadi melalui rule/decision yang sah.
- Clinical Document memakai Draft → Signed → Amended revision; signature adalah aksi eksplisit oleh owner berwenang.
- Care Plan adalah target design, bukan existing JMC ontology.
- Package Allocation/Mutation terpisah dari attendance dan payment.
- Assessment, Daily Report, Evaluation, Recommendation, Closure mempunyai lifecycle sendiri.
- Existing **clinical** form membuktikan artefak/field, bukan permission/scoring atau mapping universal. Sebaliknya, semua pendaftaran fix wajib memiliki initial record dengan variant anak/dewasa yang berbeda; ini bukan booking gate.
# Integration Boundary
No production integration sampai external system/vendor owner, purpose, data contract, credential owner, error handling, audit, test environment, dan approval tersedia. Manual export/no-op menjadi fallback.
# Migration Boundary
Hanya active patients dan active schedules yang dimigrasikan bertahap setelah mapping/dedup/reconciliation disetujui. Historical RM sejak 2020 tidak diinput massal.
# Reporting Boundary
“All reports are needed” bukan report contract. Dataset, metric, filter, audience, export, privacy, cadence, dan acceptance harus ditentukan sebelum build report final.
# UAT / Acceptance Boundary
UAT direncanakan S11–S12 dengan Admin, Terapis, dan Psikolog memakai synthetic/de-identified data. Signer, entry criteria, environment, defect threshold, dan go-live authority tetap open.
# Open Product Decisions
Gunakan **Validation Register**; jangan menyisipkan jawaban asumtif ke PRD.
# References
- SITARA — State Snapshot — 16 September 2026 (historical context; not live source)
- Evidence Registry
- Decision Register
- Requirements Register
- Product & User Flows
- Service & Form Catalogue
- Domain Glossary
</content>
</page>
