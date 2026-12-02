# Requirement verification register — Phase 4 recovery

Tanggal: 2026-10-20. **37/37 FR berhasil dibaca beserta detail halaman; 37/37 acceptance implementasi lokal tetap NOT VERIFIED.** Status canonical hanya disalin, tidak diubah. SOURCE READ berarti sumber dapat diperiksa, bukan bahwa policy lengkap, fitur lulus UAT, atau Notion native verification verified.

Sumber: [Requirements Register](https://app.notion.com/p/01e3179f7dbf82a7bcbf8195b162b56c), [snapshot exact rows + detail](sources/requirements-register.json), [source index](sources/README.md). Default view tanpa filter menghasilkan 37 rows, has_more=false; 37 halaman detail cocok pada field requirement/AC/status/blocker/decision/flow/required tests. Native verification halaman yang dikembalikan adalah unverified; field truncation/unknown block yang tidak dikembalikan dicatat null, bukan diasumsikan false. Tidak ada body detail FR tambahan yang terbaca di luar properties.

Canonical: 18 Supported / Active, 14 Requires Refinement, 5 Blocked by Validation. **Bukan 18 implemented/PASS.** Semua required tests di register adalah expected evidence. Jumlah 37 kini direkonsiliasi terhadap sumber; ID asli R01.1–R15.3 dipertahankan, tidak diganti FR-001.

Akses Notion yang gagal pada Phase 0 adalah temuan historis; koneksi Notion saat Phase 4 berhasil. Snapshot ini bukan live sync dan tidak memberi izin memperbarui status canonical.

## Inventory individual

### R01.1 — Security

Sumber: [R01.1](https://app.notion.com/p/5a63179f7dbf8363a9fc01f46b218561); last edited `2026-09-25T17:58:58.924Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Authentication dan session control harus ditegakkan server-side.
- **Acceptance criteria:** Unauthenticated/invalid session ditolak; logout/revocation dan rate limit dapat diuji.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R01 Security Foundation
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-006, D-010
- **Flow:** F13
- **Evidence IDs (source claims):** E-ENGINEERING-WF
- **Required tests / evidence (expected):** Positive/negative auth tests + CI evidence.
- **Work items (canonical, bukan pekerjaan lokal):** S03-FS-02, S04-FS-01
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9), [source 2](https://app.notion.com/p/adc3179f7dbf82068ace8178d2fda091)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/f473179f7dbf82fcad5081af1a3f248a)

### R01.2 — Security

Sumber: [R01.2](https://app.notion.com/p/89b3179f7dbf82a4b09981b20a962542); last edited `2026-09-25T17:59:00.383Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** RBAC dan object-level authorization menggunakan deny-by-default; UI hiding bukan kontrol keamanan.
- **Acceptance criteria:** Unauthorized API access ditolak dan menghasilkan audit/denial evidence.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R01 Security Foundation
- **Validation blocker:** O-PSY-04
- **Decision:** D-006
- **Flow:** F13
- **Evidence IDs (source claims):** E-15-VN-D, E-ENGINEERING-WF
- **Required tests / evidence (expected):** Authorization matrix + negative tests.
- **Work items (canonical, bukan pekerjaan lokal):** S03-FS-04, S04-FS-01
- **Notes canonical:** Cross-role read matrix tetap terbuka.
- **Decision links:** [source 1](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9)
- **Validation links:** [source 1](https://app.notion.com/p/1363179f7dbf8213918b015144737e02)
- **Evidence links:** [source 1](https://app.notion.com/p/74e3179f7dbf8330bbdb013cc028e048), [source 2](https://app.notion.com/p/f473179f7dbf82fcad5081af1a3f248a)

### R01.3 — Security

Sumber: [R01.3](https://app.notion.com/p/8a73179f7dbf82a698a9013b404df591); last edited `2026-09-25T17:58:59.932Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Sensitive action dan access menghasilkan AuditEvent yang dapat ditelusuri.
- **Acceptance criteria:** Actor, time, object, action, result, dan reason tersedia untuk event sensitif.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R01 Security Foundation
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-006
- **Flow:** F13
- **Evidence IDs (source claims):** E-ENGINEERING-WF
- **Required tests / evidence (expected):** Audit schema + tests.
- **Work items (canonical, bukan pekerjaan lokal):** S03-FS-04, S04-FS-01
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/f473179f7dbf82fcad5081af1a3f248a)

### R02.1 — Identity/RM

Sumber: [R02.1](https://app.notion.com/p/8e93179f7dbf82efa005817e7686df5f); last edited `2026-09-25T17:59:02.259Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Patient, Guardian, dan Medical Record dimodelkan sebagai konsep terpisah.
- **Acceptance criteria:** Relasi wali/pasien/RM dapat mewakili pasien anak dan kontak utama.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R02 Identity & RM
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-003
- **Flow:** F01
- **Evidence IDs (source claims):** E-10-VN, E-15-CHAT
- **Required tests / evidence (expected):** Schema/migration + UI flow test.
- **Work items (canonical, bukan pekerjaan lokal):** S04-FS-02
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/ed53179f7dbf82dd80db81c6254e0bcb)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d)

### R02.2 — Identity/RM

Sumber: [R02.2](https://app.notion.com/p/7233179f7dbf8387a20c81e6b8d168a0); last edited `2026-09-25T17:59:01.505Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement (later Product Owner correction, reported by user):** Satu pasien memakai satu RM permanen di semua layanan/praktisi; Intake saja tidak membuat RM; konfirmasi registrasi yang berhasil otomatis menerbitkan RM unik untuk pasien baru atau menggunakan RM yang sudah ada untuk pasien lama. Penerbitan harus atomik, concurrency-safe, idempotent saat retry, dan diaudit. Tidak ada auto-merge atau appointment/payment/clinical-document side effect.
- **Superseded source wording:** the recovered 2026-09 snapshot said Admin manually issued an RM and represented `pending/issued` RM states. That wording remains a historical source claim but is superseded for the current development baseline by the reported Product Owner correction. Do not implement manual issuance or a pending RM row as the default.
- **Acceptance criteria:** Intake-only submission creates no Patient/RM; confirmation of a new verified registration commits Patient + one unique RM + audit atomically; retry/concurrent confirmation reuses one RM; existing verified patient reuses existing RM; duplicate candidate remains under manual review; failure rolls back patient/RM/audit; no appointment/payment/document is created. No. RM format, counter scope, gap/reset rules, legacy exceptions, and stable confirmation/idempotency key remain decision-required.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R02 Identity & RM
- **Validation blocker:** O-ADM-01
- **Decision:** D-003, D-013
- **Flow:** F01
- **Evidence IDs (source claims):** E-10-VN, E-18-CHAT-INTAKE, E-18-VN-ADMIN-OPS
- **Required tests / evidence (expected):** Synthetic scenarios: intake-only creates no RM; successful confirmation of a new patient creates exactly one unique RM; retries/concurrent confirmation reuse that RM; a resolved existing patient reuses its permanent RM; ambiguous duplicate candidates remain for human review and are never auto-merged; failed transaction leaves no partial Patient/RM state; no appointment/payment/clinical-document side effects.
- **Work items (canonical, bukan pekerjaan lokal):** S04-FS-02
- **Notes / decision status:** The old manual-issuer and pending-RM statement is superseded by the reported Product Owner correction. The correction is recorded as conversation-reported, not as a signed canonical validation artifact; do not fabricate source-register approval. O-ADM-01 still governs duplicate/re-register criteria. Physical PK/FK, No. RM format and generator, idempotency subject, audit shape and historical exception still need approval.
- **Decision links:** [source 1](https://app.notion.com/p/ed53179f7dbf82dd80db81c6254e0bcb), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/f783179f7dbf8302a4d801f616b9fd9d)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/a493179f7dbf83f8b99001b5b0a9eecb), [source 3](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R02.3 — Identity/RM

Sumber: [R02.3](https://app.notion.com/p/8e03179f7dbf828f94d18195fe06d48a); last edited `2026-09-25T17:58:56.892Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Duplicate patient/RM diselesaikan melalui review manual, bukan auto-merge.
- **Acceptance criteria:** Candidate tetap terpisah sampai Admin mengambil keputusan; semua tindakan diaudit.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R02 Identity & RM
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-003, D-006
- **Flow:** F01
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Duplicate scenario + negative merge test.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-01, S04-FS-02
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/ed53179f7dbf82dd80db81c6254e0bcb), [source 2](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R02.4 — Identity/RM

Sumber: [R02.4](https://app.notion.com/p/4ba3179f7dbf82b5b9f08175197fb9c9); last edited `2026-09-25T17:58:56.838Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Setelah Admin menandai pendaftaran fix, sistem mewajibkan dan melacak initial record sesuai variant anak/dewasa, lalu mendukung handoff/filed ke RM atau return flow Admin; F02 bukan booking gate. Assessment/evaluasi/tes klinis khusus dimapping terpisah.
- **Acceptance criteria:** Setelah Admin menandai pendaftaran fix, sistem membuat state initial record wajib tanpa memblokir booking; variant anak/dewasa, completion audit, dan handoff/filed ke RM atau kembali ke Admin tersedia. Record tidak hilang bila layanan lanjutan tidak diambil.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R02 Identity & RM
- **Validation blocker:** O-ADM-07 untuk consent/field final; O-CLN/O-PSY untuk mapping assessment/evaluasi/tes klinis khusus bila berlaku.
- **Decision:** D-013
- **Flow:** F02
- **Evidence IDs (source claims):** E-15-CHAT, E-FORM-CHILD-PRELIM, E-18-VN-ADMIN-OPS
- **Required tests / evidence (expected):** Synthetic scenarios: anak menuju Terapis, dewasa menuju Psikolog, konsultasi saja, dan tidak lanjut. Verifikasi F02 required setelah fix, variant anak/dewasa, dapat dilengkapi sambil layanan berjalan, audit handoff/filed, serta tidak ada booking gate atau form klinis khusus yang dipaksakan universal.
- **Work items (canonical, bukan pekerjaan lokal):** S04-FS-02
- **Notes canonical:** Kondisi inti “pendaftaran fix” dan perilaku non-booking-gate sudah didukung oleh Session 1 dan Session 4. O-ADM-02 RESOLVED. Consent/field wajib final tetap O-ADM-07; mapping assessment/evaluasi/tes klinis khusus berada pada owner klinis. D-013 memisahkan form/template dari policy klinis khusus.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/9273179f7dbf8272929f81ec5fad0d7a)
- **Evidence links:** [source 1](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d), [source 2](https://app.notion.com/p/4b53179f7dbf827d94070131c376a2f5), [source 3](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R03.1 — Identity/RM

Sumber: [R03.1](https://app.notion.com/p/2873179f7dbf8331977f81d80f385eda); last edited `2026-09-25T17:58:58.623Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** External Clinical Document disimpan privat sebagai file asli + metadata sumber/tanggal/service context, lalu bergerak dari Received → Linked → Awaiting Review → Reviewed/Not Used; dokumen luar tidak otomatis menjadi diagnosis atau routing.
- **Acceptance criteria:** Dokumen tidak publik; access/download tercatat; state dan reviewer tercatat; validitas/retention policy tetap dikonfirmasi.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R03 Document Archive
- **Validation blocker:** O-MGT-02
- **Decision:** D-006, D-013
- **Flow:** F01, F13
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Synthetic upload/link/review/download authorization scenarios; negative test bahwa dokumen luar tidak mengubah diagnosis/routing otomatis.
- **Work items (canonical, bukan pekerjaan lokal):** S04-FS-02
- **Notes canonical:** D-013 mengunci state teknis; O-MGT-02 hanya untuk policy privacy/retention dan activation.
- **Decision links:** [source 1](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/cc03179f7dbf828fb0d781bdf983f9df)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d)

### R04.1 — Intake

Sumber: [R04.1](https://app.notion.com/p/c533179f7dbf82dc934f01839fd783dc); last edited `2026-09-25T17:58:56.938Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** SITARA menerima intake dari web dan input Admin untuk WA, telepon, serta walk-in dengan source channel tercatat sebagai Intake Submission.
- **Acceptance criteria:** Semua kanal masuk lifecycle Received → Needs Information/Duplicate Review → Verified → Routed/Withdrawn yang konsisten tanpa menghapus kanal existing.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R04 Multi-channel Intake
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-003, D-013
- **Flow:** F01
- **Evidence IDs (source claims):** E-10-VN, E-15-CHAT
- **Required tests / evidence (expected):** Synthetic channel-parity scenarios termasuk balasan WhatsApp yang diinput Admin; assert tidak ada Patient/RM/appointment otomatis.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-01, S04-FS-02
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/ed53179f7dbf82dd80db81c6254e0bcb), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d)

### R04.2 — Intake

Sumber: [R04.2](https://app.notion.com/p/c283179f7dbf82b2abe481f0314d1e03); last edited `2026-09-25T17:58:58.454Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Submission web atau input Admin tidak langsung membuat RM, enrollment, appointment final, atau Payment Request.
- **Acceptance criteria:** Admin memverifikasi dan menyelesaikan duplicate review lebih dahulu; object operasional final dibuat melalui aksi yang diaudit.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R04 Multi-channel Intake
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-003, D-013
- **Flow:** F01
- **Evidence IDs (source claims):** E-15-CHAT
- **Required tests / evidence (expected):** Negative tests untuk direct creation RM/enrollment/appointment/Payment Request dari submission yang belum Verified.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-01, S04-FS-02
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/ed53179f7dbf82dd80db81c6254e0bcb), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d)

### R04.3 — Intake

Sumber: [R04.3](https://app.notion.com/p/fca3179f7dbf83f1aeb2010f33362c7f); last edited `2026-09-25T17:58:58.872Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Field intake anak dan dewasa mengikuti template operasional terbaru sebagai form variant; field wajib per kanal dan consent final masih memerlukan validasi.
- **Acceptance criteria:** Child variant mencakup identitas anak, sekolah/kelas, wali, kontak, domisili, keluhan, dan riwayat terapi. Adult variant mencakup nama, usia, tempat/tanggal lahir, dan alamat. Tidak ada field yang diperlakukan universal tanpa authority.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R04 Multi-channel Intake
- **Validation blocker:** O-ADM-07
- **Decision:** D-013
- **Flow:** F01
- **Evidence IDs (source claims):** E-15-CHAT, E-18-CHAT-INTAKE
- **Required tests / evidence (expected):** Form validation with synthetic child/adult fixtures; date-of-birth/age consistency; missing/optional field states; consent role/error states; no Patient/RM auto-create on submit.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-01
- **Notes canonical:** Template awal confirmed sebagai form variant/Template Family; mandatory channel-specific fields dan consent capture tetap O-ADM-07. D-013 tidak mengubah policy consent.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/9273179f7dbf8272929f81ec5fad0d7a)
- **Evidence links:** [source 1](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d), [source 2](https://app.notion.com/p/a493179f7dbf83f8b99001b5b0a9eecb), [source 3](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R05.1 — Scheduling

Sumber: [R05.1](https://app.notion.com/p/4083179f7dbf82daa57c815a6a458c76); last edited `2026-09-25T17:58:58.566Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Appointment menyimpan layanan, practitioner, slot, status Draft/Offered/Reserved/Confirmed/Completed/Cancelled/Rescheduled, dan perubahan yang teraudit.
- **Acceptance criteria:** Slot dan perubahan konflik dapat ditelusuri; hanya transition yang sah yang dapat menghasilkan Appointment Confirmed.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R05 Scheduling
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-013
- **Flow:** F04
- **Evidence IDs (source claims):** E-10-VN, E-15-VN-P
- **Required tests / evidence (expected):** Synthetic state-transition, schedule-conflict, dan audit scenarios; no Attendance atau Payment consequence dipicu otomatis.
- **Work items (canonical, bukan pekerjaan lokal):** S05-\*
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/44c3179f7dbf8249a795811082561697)

### R05.2 — Scheduling

Sumber: [R05.2](https://app.notion.com/p/8d83179f7dbf83d1b79b01e7f3c60d75); last edited `2026-09-25T17:59:00.713Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Waiting list TKA mengikuti urutan pendaftaran dan Admin mengelola offer/accept/decline.
- **Acceptance criteria:** Joined order is traceable; Admin may offer an available slot to the earliest waiting candidate and record accept/decline/leave. Capacity/collision configuration remains manual until O-ADM-06 is final.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R05 Scheduling
- **Validation blocker:** O-ADM-06 (capacity/collision configuration only)
- **Decision:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Flow:** F04
- **Evidence IDs (source claims):** E-10-VN, E-18-VN-ADMIN-OPS, E-09-OPS-ARTIFACTS
- **Required tests / evidence (expected):** FIFO synthetic scenarios: full slot, ordered waitlist, earliest candidate accepts/declines/leaves, next candidate promoted; verify no hidden auto-reschedule or capacity inference.
- **Work items (canonical, bukan pekerjaan lokal):** S05-\*
- **Notes canonical:** FIFO/manual promotion is supported; service-specific capacity and offer expiry remain validation.
- **Decision links:** Tidak diisi
- **Validation links:** [source 1](https://app.notion.com/p/5263179f7dbf8283901c013adae39fbf)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2), [source 3](https://app.notion.com/p/2fb3179f7dbf837b989a0163567511dd)

### R05.3 — Scheduling

Sumber: [R05.3](https://app.notion.com/p/3133179f7dbf83f7bfba01b8841c6401); last edited `2026-09-25T17:59:00.011Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Cancellation, no-show, dan reschedule dicatat sebagai event/state Appointment, bukan overwrite jadwal atau Attendance; konsekuensi paket/pembayaran tetap terpisah dan manual sampai matrix disahkan.
- **Acceptance criteria:** Actor, time, reason, old/new slot, dan impact tercatat. Known exceptions tetap manual dan tidak memutasi paket/pembayaran otomatis.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R05 Scheduling
- **Validation blocker:** O-ADM-03
- **Decision:** D-013
- **Flow:** F04, F05
- **Evidence IDs (source claims):** E-10-VN, E-15-VN-P, E-18-VN-ADMIN-OPS, E-09-OPS-ARTIFACTS
- **Required tests / evidence (expected):** Synthetic exception-matrix tests for reschedule with availability, notified cancellation, late/no-show, afternoon/pedagogy prepayment, and Psychology fee; assert no automatic package/payment mutation until matrix is approved.
- **Work items (canonical, bukan pekerjaan lokal):** S05-\*
- **Notes canonical:** Observed rules partial dan mungkin beda per layanan; D-013 memisahkan object state, O-ADM-03 tetap diperlukan untuk matrix final.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/d7d3179f7dbf82379bf08109d07b1b2b)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/44c3179f7dbf8249a795811082561697), [source 3](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2), [source 4](https://app.notion.com/p/2fb3179f7dbf837b989a0163567511dd)

### R06.1 — TKA

Sumber: [R06.1](https://app.notion.com/p/5db3179f7dbf82a993ff811e82d4b5a1); last edited `2026-09-25T17:58:58.982Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** ServiceEnrollment memisahkan layanan aktif per pasien dan dapat memiliki banyak practitioner.
- **Acceptance criteria:** Closure/paket/jadwal satu enrollment tidak diam-diam mengubah enrollment lain.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R06 Enrollment & Package
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-001
- **Flow:** F03
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Multi-service isolation tests.
- **Work items (canonical, bukan pekerjaan lokal):** S05–S07 work
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/b263179f7dbf8318830201ab40b08b1c)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d)

### R06.2 — TKA

Sumber: [R06.2](https://app.notion.com/p/a223179f7dbf82fba69301c8ecc7e019); last edited `2026-09-25T17:59:01.681Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** PackageAllocation dapat dibagi Okupasi–Wicara; Perilaku dan Pedagogi terpisah.
- **Acceptance criteria:** Tidak ada satu counter global pasien; allocation dan balance dapat ditelusuri.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R06 Enrollment & Package
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Flow:** F05
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Ledger/allocation tests.
- **Work items (canonical, bukan pekerjaan lokal):** S05–S07 work
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** Tidak diisi
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d)

### R06.3 — TKA

Sumber: [R06.3](https://app.notion.com/p/dd23179f7dbf828c971d01c56d1b9133); last edited `2026-09-25T17:58:58.818Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Attendance untuk Appointment yang Confirmed dicatat sebagai Present atau Absent oleh Admin atau practitioner yang ditugaskan; cancel/reschedule adalah state Appointment, bukan Attendance.
- **Acceptance criteria:** Kehadiran mencatat actor, waktu, alasan bila ada, dan audit; tidak ada pemotongan paket atau perubahan pembayaran otomatis hanya dari status Present/Absent.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R06 Enrollment & Package
- **Validation blocker:** O-ADM-03 (hanya konsekuensi paket/biaya dan exception)
- **Decision:** D-013
- **Flow:** F05
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Synthetic role scenarios Admin/assigned therapist/psychologist/doctor dan negative test unassigned role; assert attendance tidak mengubah Package/Payment.
- **Work items (canonical, bukan pekerjaan lokal):** S05–S07 work
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/d7d3179f7dbf82379bf08109d07b1b2b)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d)

### R06.4 — TKA

Sumber: [R06.4](https://app.notion.com/p/3a63179f7dbf83b7a8f601c9bede0063); last edited `2026-09-25T17:58:56.738Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Package Mutation memakai ledger sebagai event eksplisit dengan reason/actor/audit; mutation tidak otomatis terjadi hanya karena Appointment, Attendance, atau Payment Evidence berubah.
- **Acceptance criteria:** Saldo dapat direkonsiliasi; setiap debit/correction punya reason, actor, dan link ke keputusan yang sah.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R06 Enrollment & Package
- **Validation blocker:** O-ADM-03
- **Decision:** D-006, D-013
- **Flow:** F05
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Ledger reconciliation/concurrency + negative tests bahwa Present/Absent dan Payment Evidence sendiri tidak memutasi saldo.
- **Work items (canonical, bukan pekerjaan lokal):** S05–S07 work
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/d7d3179f7dbf82379bf08109d07b1b2b)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d)

### R06.5 — TKA

Sumber: [R06.5](https://app.notion.com/p/dce3179f7dbf8359ba9e01f241579573); last edited `2026-09-25T17:59:00.067Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Payment Request/Evidence dicatat terpisah dan diverifikasi manual; konsekuensi pembayaran terhadap package/booking tetap keputusan operasional sampai matrix per layanan disahkan.
- **Acceptance criteria:** Sistem menyimpan Request → Evidence Submitted → Verified/Rejected/Waived/Expired tanpa auto-forfeit/no-show atau auto-mutation.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R06 Enrollment & Package
- **Validation blocker:** O-ADM-03 (matriks konsekuensi per layanan)
- **Decision:** D-013
- **Flow:** F05
- **Evidence IDs (source claims):** E-10-VN, E-15-VN-P
- **Required tests / evidence (expected):** Synthetic request/evidence/manual-verification scenarios; assert no automatic appointment/package mutation sebelum matrix disetujui.
- **Work items (canonical, bukan pekerjaan lokal):** S05-\*
- **Notes canonical:** D-013 mengunci state teknis; O-ADM-03 hanya memblokir policy consequence.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/d7d3179f7dbf82379bf08109d07b1b2b)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/44c3179f7dbf8249a795811082561697), [source 3](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R07.1 — TKA

Sumber: [R07.1](https://app.notion.com/p/5623179f7dbf8399a8f701218d6836a5); last edited `2026-09-25T17:58:59.874Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Sesi pertama TKA yang benar-benar terlaksana dapat menghasilkan assessment + Daily Report oleh practitioner; Package Mutation hanya terjadi sebagai event eksplisit sesuai allocation/rule yang sah.
- **Acceptance criteria:** Appointment Confirmed + Attendance Present menjadi prasyarat dokumen sesi; assessment/note tidak otomatis memutasi package.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R07 TKA Session
- **Validation blocker:** O-ADM-03 (Package Mutation only)
- **Decision:** D-001, D-013
- **Flow:** F06
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Synthetic first-session scenarios: confirmed+present creates Draft document; absent/cancelled cannot; assert no automatic package debit.
- **Work items (canonical, bukan pekerjaan lokal):** S06-\*
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/b263179f7dbf8318830201ab40b08b1c), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d)

### R07.2 — TKA

Sumber: [R07.2](https://app.notion.com/p/d253179f7dbf82d3869f01af42954746); last edited `2026-09-25T17:58:59.724Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Daily Report TKA mengikuti struktur JMC, bukan SOAP generik, sebagai Clinical Document Draft → Signed → Amended revision.
- **Acceptance criteria:** Field No/Tanggal/Kode Terapi/Laporan/Paraf tersedia dengan owner, signature eksplisit, versi, dan audit.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R07 TKA Session
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-013
- **Flow:** F06
- **Evidence IDs (source claims):** E-FORM-TKA-DAILY
- **Required tests / evidence (expected):** Template mapping + owner-write/sign/amendment/negative-authorization scenarios.
- **Work items (canonical, bukan pekerjaan lokal):** S06-\*
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/7b73179f7dbf821aada18163734dde0b)

### R07.3 — Security

Sumber: [R07.3](https://app.notion.com/p/be83179f7dbf83fabc2501a5202d1273); last edited `2026-09-25T17:58:56.990Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Profesional hanya mengubah dan menandatangani Clinical Document yang menjadi tanggung jawabnya; Admin mengelola metadata operasional tanpa menandatangani isi klinis.
- **Acceptance criteria:** Cross-owner edit/sign ditolak; metadata Admin dipisahkan dari isi klinis; setiap Sign mencatat account/role/time/version/audit.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R07 TKA Session
- **Validation blocker:** O-CLN-03
- **Decision:** D-006, D-013
- **Flow:** F13
- **Evidence IDs (source claims):** E-10-VN, E-15-VN-D
- **Required tests / evidence (expected):** Object-ownership dan signature negative tests: Admin/unassigned/cross-owner tidak dapat edit atau sign clinical content.
- **Work items (canonical, bukan pekerjaan lokal):** S03-QA-01, S04-FS-01
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/59b3179f7dbf825e94578116b36fde7e)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/74e3179f7dbf8330bbdb013cc028e048)

### R08.1 — TKA

Sumber: [R08.1](https://app.notion.com/p/2543179f7dbf82adb50401c786197245); last edited `2026-09-25T17:58:56.644Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Evaluation menghasilkan continuation, goal baru, layanan tambahan, atau kandidat selesai per enrollment; dokumen Signed tidak otomatis mengubah enrollment atau closure.
- **Acceptance criteria:** Outcome tersimpan per enrollment dan tidak mengubah layanan lain; closure/recommendation hanya terjadi melalui action/authority yang sah.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R08 Evaluation & Closure
- **Validation blocker:** O-CLN-02
- **Decision:** D-013
- **Flow:** F07
- **Evidence IDs (source claims):** E-10-VN, E-WEB-TKA
- **Required tests / evidence (expected):** Per-enrollment outcome + signed-not-auto-close synthetic tests.
- **Work items (canonical, bukan pekerjaan lokal):** S07-\*
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/9e63179f7dbf8297bf72017e6737c26b)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d), [source 2](https://app.notion.com/p/ad93179f7dbf8345ac790133d35f06ba)

### R08.2 — TKA

Sumber: [R08.2](https://app.notion.com/p/ab83179f7dbf83959829018988c055e3); last edited `2026-09-25T17:58:59.813Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Closure berlaku per enrollment; normal closure mengikuti evaluasi dan authority yang disetujui, administrative closure memerlukan recorded confirmation.
- **Acceptance criteria:** Reason/actor/time tersedia; enrollment lain tetap aktif; Signed Evaluation sendiri tidak mengubah closure.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R08 Evaluation & Closure
- **Validation blocker:** O-CLN-02
- **Decision:** D-013
- **Flow:** F07
- **Evidence IDs (source claims):** E-10-VN
- **Required tests / evidence (expected):** Isolation/authorization/negative auto-closure tests.
- **Work items (canonical, bukan pekerjaan lokal):** S07-\*
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/9e63179f7dbf8297bf72017e6737c26b)
- **Evidence links:** [source 1](https://app.notion.com/p/a423179f7dbf83b9be6981c78cf2b17d)

### R08.3 — TKA

Sumber: [R08.3](https://app.notion.com/p/5a43179f7dbf8258aaf101e916b07731); last edited `2026-09-25T17:58:58.679Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Form evaluasi JMC pada Okupasi/Wicara/Perilaku yang memiliki pola identik dipetakan sebagai shared Template Family; label service dinormalisasi internal tanpa menetapkan outcome/closure klinis.
- **Acceptance criteria:** Template Family yang tepat, label service, owner, signature, versi, dan audit tersedia; tidak ada auto-closure atau cross-role access.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R08 Evaluation & Closure
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-013
- **Flow:** F07
- **Evidence IDs (source claims):** E-FORM-EVAL-CONFLICT
- **Required tests / evidence (expected):** Template/version/authorization synthetic tests untuk Okupasi/Wicara/Perilaku; assert pemilihan template tidak memberi recommendation/closure otomatis.
- **Work items (canonical, bukan pekerjaan lokal):** S07-\*
- **Notes canonical:** O-CLN-01 RESOLVED oleh D-013. Provenance file tetap dipertahankan; O-CLN-02/03 tetap mengatur authority outcome/finalisasi.
- **Decision links:** [source 1](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/adc3179f7dbf8338b27801524db3b3d4)

### R09.1 — Psychology

Sumber: [R09.1](https://app.notion.com/p/48a3179f7dbf82eb9519018ea9af39f8); last edited `2026-09-25T17:59:02.359Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Psikologi Anak mendukung appointment, form JMC template-backed, dokumen/assessment Draft→Signed, hasil/rekomendasi yang ditulis owner, dan follow-up; instrumen eksternal tetap document-assisted sampai lifecycle tervalidasi.
- **Acceptance criteria:** Tidak ada universal TKA lifecycle atau auto-scoring; records owner-scoped; base appointment/template/signed document tersedia tanpa auto-closure.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R09 Psychology Child
- **Validation blocker:** O-PSY-01, O-PSY-03, O-PSY-04 (lifecycle, rights, dan read policy)
- **Decision:** D-005, D-006, D-013
- **Flow:** F08
- **Evidence IDs (source claims):** E-15-VN-P, E-FORM-CHILD-PRELIM, E-18-CHAT-INTAKE, E-18-VN-ADMIN-OPS
- **Required tests / evidence (expected):** Expected synthetic scenarios untuk child appointment, template selection, owner sign, external-document reference, dan deny-by-default read; UAT klinis sesudah authority tersedia.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-02, S04-L-01, S08-UX-01, S09-\*
- **Notes canonical:** By-appointment dan child/adult intake variants supported; open authority hanya membatasi lifecycle/output/rights final, bukan baseline state.
- **Decision links:** [source 1](https://app.notion.com/p/0d23179f7dbf83c3b8c301ca94c7a9c4), [source 2](https://app.notion.com/p/7d23179f7dbf82c191f481f8d188d5d9), [source 3](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/d1f3179f7dbf8385be7f812f0ca20893), [source 2](https://app.notion.com/p/0553179f7dbf827e9be4819e74bb97e6), [source 3](https://app.notion.com/p/1363179f7dbf8213918b015144737e02)
- **Evidence links:** [source 1](https://app.notion.com/p/44c3179f7dbf8249a795811082561697), [source 2](https://app.notion.com/p/4b53179f7dbf827d94070131c376a2f5), [source 3](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R10.1 — Psychology

Sumber: [R10.1](https://app.notion.com/p/cef3179f7dbf8357b1190145a2a0a467); last edited `2026-09-25T17:58:56.788Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Psikologi Dewasa memakai appointment, form JMC template-backed, dan operasi saat ini tanpa package counter; instrumen practitioner/external tetap document-assisted. Konflik website-package tidak di-auto-resolve.
- **Acceptance criteria:** V1 tidak membuat package counter Psikologi sampai policy resmi berbeda terbukti; base appointment/template/signed document tidak menunggu konflik website selesai.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R10 Psychology Adult
- **Validation blocker:** O-PSY-01, O-PSY-02 (lifecycle dan package policy bila berbeda)
- **Decision:** D-005, D-013
- **Flow:** F09
- **Evidence IDs (source claims):** E-15-VN-P, E-WEB-PSY, E-18-VN-ADMIN-OPS
- **Required tests / evidence (expected):** Catalogue reconciliation + synthetic adult appointment/template/external-instrument scenarios; assert no package counter or auto-scoring.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-02, S04-L-01, S08-UX-01, S10-\*
- **Notes canonical:** Admin operational evidence continues to support no-package practice; website conflict remains open and must not be auto-resolved.
- **Decision links:** [source 1](https://app.notion.com/p/0d23179f7dbf83c3b8c301ca94c7a9c4), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/d1f3179f7dbf8385be7f812f0ca20893), [source 2](https://app.notion.com/p/4d83179f7dbf8296bd68819cfae265e5)
- **Evidence links:** [source 1](https://app.notion.com/p/44c3179f7dbf8249a795811082561697), [source 2](https://app.notion.com/p/c113179f7dbf83ea8ffa81cb1715ae54), [source 3](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R11.1 — Psychology

Sumber: [R11.1](https://app.notion.com/p/1da3179f7dbf83669133818b95651bab); last edited `2026-09-25T17:58:57.096Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Layanan/tes khusus menyimpan reference/attachment, metadata, owner, review state, dan hasil yang ditulis profesional; tidak ada reproduction, scoring, atau interpretasi otomatis tanpa authority.
- **Acceptance criteria:** External instrument bergerak Received → Linked → Awaiting Review → Reviewed/Not Used; data/hasil tetap owner-scoped dan tidak ada auto-score.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R11 Special Psychology
- **Validation blocker:** O-PSY-03 (full reproduction, rights, consent, atau scoring instrumen)
- **Decision:** D-005, D-011, D-013
- **Flow:** F08, F09
- **Evidence IDs (source claims):** E-15-VN-D, E-FORM-CHILD-PRELIM
- **Required tests / evidence (expected):** Synthetic external-instrument attach/link/review/negative-auto-score scenarios; clinical owner evidence diperlukan hanya untuk digitalisasi penuh.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-02, S04-L-01, S08-UX-01, S09-*, S10-*
- **Notes canonical:** Form JMC yang diterima bukan blocker; boundary tersisa adalah rights/lifecycle instrumen khusus.
- **Decision links:** [source 1](https://app.notion.com/p/0d23179f7dbf83c3b8c301ca94c7a9c4), [source 2](https://app.notion.com/p/6993179f7dbf829ba23e8120c0f2ca58), [source 3](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/0553179f7dbf827e9be4819e74bb97e6)
- **Evidence links:** [source 1](https://app.notion.com/p/74e3179f7dbf8330bbdb013cc028e048), [source 2](https://app.notion.com/p/4b53179f7dbf827d94070131c376a2f5)

### R12.1 — Reminder

Sumber: [R12.1](https://app.notion.com/p/a1c3179f7dbf8274900b017be4697500); last edited `2026-09-25T17:59:01.944Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Reminder target dijadwalkan H-1 pukul 15.45 ke satu wali utama melalui worklist/manual-assisted V1; Admin mencatat sent/not-sent/follow-up.
- **Acceptance criteria:** Eligible Appointment masuk scheduled reminder/worklist tanpa mengubah Appointment/Attendance/Package/Payment; worklist menyimpan hasil manual send yang diaudit.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R12 Reminder
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-004, D-013
- **Flow:** F10
- **Evidence IDs (source claims):** E-15-CHAT
- **Required tests / evidence (expected):** Synthetic scheduling/timezone/template/worklist outcome tests; assert manual send failure/success has no appointment/package side effect.
- **Work items (canonical, bukan pekerjaan lokal):** S03-UX-03, S05-\*
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/9203179f7dbf8380b7cc81742c089877), [source 2](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d)

### R12.2 — Reminder

Sumber: [R12.2](https://app.notion.com/p/bc63179f7dbf825cab2701dc3909cbc6); last edited `2026-09-25T17:58:57.042Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Production messaging memerlukan provider, consent, template, retry/delivery, cost, dan incident ownership.
- **Acceptance criteria:** Without production provider contract, automated send remains blocked. Delivery failure creates an auditable Admin worklist with a copyable prefilled template (guardian/patient, service, date/time; no RM) and has no appointment/package side effect.
- **Canonical status:** Blocked by Validation
- **Capability group (as recorded):** R12 Reminder
- **Validation blocker:** O-MGT-01 (direct provider/API production only)
- **Decision:** D-004, D-011, D-013
- **Flow:** F10
- **Evidence IDs (source claims):** E-15-CHAT
- **Required tests / evidence (expected):** Synthetic transport-failure scenario: failed send → one idempotent worklist item → prefilled template without RM → Admin manual-send outcome/audit; provider sandbox only after O-MGT-01.
- **Work items (canonical, bukan pekerjaan lokal):** S03-L-02, S04-L-03
- **Notes canonical:** Exact manual fallback D-004 aktif dan O-MGT-01 sekarang DEFERRED; requirement ini hanya melarang/mengatur direct provider production, bukan worklist manual V1.
- **Decision links:** [source 1](https://app.notion.com/p/9203179f7dbf8380b7cc81742c089877), [source 2](https://app.notion.com/p/6993179f7dbf829ba23e8120c0f2ca58), [source 3](https://app.notion.com/p/f5e3179f7dbf83ca856201a975ebe6c5)
- **Validation links:** [source 1](https://app.notion.com/p/5a33179f7dbf823ca91101dc99147201)
- **Evidence links:** [source 1](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d)

### R13.1 — Migration/Reporting

Sumber: [R13.1](https://app.notion.com/p/56a3179f7dbf83e48e38812a98dbeb45); last edited `2026-09-25T17:58:56.690Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Migration bertahap mencakup pasien aktif dan jadwal aktif yang disepakati.
- **Acceptance criteria:** Import has mapping, dry-run, reconciliation, rollback, and signer.
- **Canonical status:** Blocked by Validation
- **Capability group (as recorded):** R13 Migration & Reporting
- **Validation blocker:** O-ADM-04
- **Decision:** D-011
- **Flow:** F11
- **Evidence IDs (source claims):** E-15-VN-M, E-18-VN-ADMIN-OPS
- **Required tests / evidence (expected):** Import rehearsal.
- **Work items (canonical, bukan pekerjaan lokal):** S04-FS-03
- **Notes canonical:** Active patient/schedule staged migration supported; definition/cut-off/fields/balances/signer remain O-ADM-04.
- **Decision links:** [source 1](https://app.notion.com/p/6993179f7dbf829ba23e8120c0f2ca58)
- **Validation links:** [source 1](https://app.notion.com/p/f423179f7dbf8283961701bfc21c75e9)
- **Evidence links:** [source 1](https://app.notion.com/p/cd13179f7dbf835ea389813f5485861b), [source 2](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R13.2 — Migration/Reporting

Sumber: [R13.2](https://app.notion.com/p/01e3179f7dbf8228978d81c3bf4408a9); last edited `2026-09-25T17:59:01.211Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Rekam medis historis sejak 2020 tidak ditranskrip massal.
- **Acceptance criteria:** Legacy archive remains controlled reference; new/active records follow approved cut-off.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R13 Migration & Reporting
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Flow:** F11
- **Evidence IDs (source claims):** E-15-VN-M, E-18-VN-ADMIN-OPS
- **Required tests / evidence (expected):** Boundary verification.
- **Work items (canonical, bukan pekerjaan lokal):** S04-FS-03
- **Notes canonical:** No bulk historical RM transcription remains active boundary.
- **Decision links:** Tidak diisi
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/cd13179f7dbf835ea389813f5485861b), [source 2](https://app.notion.com/p/6473179f7dbf8277a4270129dc02f6f2)

### R13.3 — Migration/Reporting

Sumber: [R13.3](https://app.notion.com/p/25d3179f7dbf82dfacdc0172a5fca0f5); last edited `2026-09-25T17:58:58.736Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Reporting tidak difinalkan dari pernyataan 'semua rekap'; report catalogue harus memiliki field, audience, frequency, filter/export, dan PII boundary.
- **Acceptance criteria:** Only minimum dashboard/export prototype allowed.
- **Canonical status:** Blocked by Validation
- **Capability group (as recorded):** R13 Migration & Reporting
- **Validation blocker:** O-ADM-05
- **Decision:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Flow:** F12
- **Evidence IDs (source claims):** E-15-VN-M
- **Required tests / evidence (expected):** Report acceptance samples.
- **Work items (canonical, bukan pekerjaan lokal):** S04-L-03
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** Tidak diisi
- **Validation links:** [source 1](https://app.notion.com/p/da53179f7dbf827c9643817b94a246c7)
- **Evidence links:** [source 1](https://app.notion.com/p/cd13179f7dbf835ea389813f5485861b), [source 2](https://app.notion.com/p/2fb3179f7dbf837b989a0163567511dd)

### R14.1 — Integration/UAT

Sumber: [R14.1](https://app.notion.com/p/cfe3179f7dbf82ef900d0105e31ea2cb); last edited `2026-09-25T17:59:02.155Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Integration remains readiness/inventory only until target system and owner are identified.
- **Acceptance criteria:** No real-time coupling; controlled export/import fallback.
- **Canonical status:** Blocked by Validation
- **Capability group (as recorded):** R14 Integration
- **Validation blocker:** O-MGT-04
- **Decision:** D-011
- **Flow:** F14
- **Evidence IDs (source claims):** E-15-CHAT
- **Required tests / evidence (expected):** Interface inventory + failure contract.
- **Work items (canonical, bukan pekerjaan lokal):** S04-FS-03
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/6993179f7dbf829ba23e8120c0f2ca58)
- **Validation links:** [source 1](https://app.notion.com/p/1903179f7dbf82d3996d8144ccc0744f)
- **Evidence links:** [source 1](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d)

### R15.1 — Integration/UAT

Sumber: [R15.1](https://app.notion.com/p/b6e3179f7dbf83efbae381be29df7fb0); last edited `2026-09-25T17:59:00.121Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** UAT participants include Admin, Terapis, and Psikolog; participant is not automatically signer.
- **Acceptance criteria:** Role-based scenarios exist; signer fields remain unassigned until authority confirms.
- **Canonical status:** Requires Refinement
- **Capability group (as recorded):** R15 UAT & Production
- **Validation blocker:** O-MGT-03
- **Decision:** D-008
- **Flow:** F14
- **Evidence IDs (source claims):** E-15-CHAT
- **Required tests / evidence (expected):** UAT role matrix.
- **Work items (canonical, bukan pekerjaan lokal):** S03-QA-03
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/8273179f7dbf8254bf5b81b8e8a1c113)
- **Validation links:** [source 1](https://app.notion.com/p/6d53179f7dbf836c98970149692931b0)
- **Evidence links:** [source 1](https://app.notion.com/p/9cf3179f7dbf825c97d3818a2e08b19d)

### R15.2 — Integration/UAT

Sumber: [R15.2](https://app.notion.com/p/4f83179f7dbf83babc9501098a84027a); last edited `2026-09-25T17:59:01.021Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Go-live requires authorized sign-off, 0 open P0/P1, recovery, migration/cutover, operational owner, monitoring, rollback, and residual-risk decision.
- **Acceptance criteria:** No production/go-live claim before all gates.
- **Canonical status:** Blocked by Validation
- **Capability group (as recorded):** R15 UAT & Production
- **Validation blocker:** O-MGT-02, O-MGT-03
- **Decision:** D-008, D-011
- **Flow:** F14
- **Evidence IDs (source claims):** E-ENGINEERING-WF
- **Required tests / evidence (expected):** UAT/recovery/operability evidence.
- **Work items (canonical, bukan pekerjaan lokal):** S11–S13 work
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/8273179f7dbf8254bf5b81b8e8a1c113), [source 2](https://app.notion.com/p/6993179f7dbf829ba23e8120c0f2ca58)
- **Validation links:** [source 1](https://app.notion.com/p/cc03179f7dbf828fb0d781bdf983f9df), [source 2](https://app.notion.com/p/6d53179f7dbf836c98970149692931b0)
- **Evidence links:** [source 1](https://app.notion.com/p/f473179f7dbf82fcad5081af1a3f248a)

### R15.3 — Security

Sumber: [R15.3](https://app.notion.com/p/00b3179f7dbf8271905a01e1f9cbed76); last edited `2026-09-25T17:58:58.508Z`; SOURCE READ; acceptance lokal **NOT VERIFIED**.

- **Requirement:** Test/evidence uses synthetic or de-identified data until real-data authorization.
- **Acceptance criteria:** No patient PII/secret appears in repo, fixture, screenshot, report, or prototype.
- **Canonical status:** Supported / Active
- **Capability group (as recorded):** R15 UAT & Production
- **Validation blocker:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision:** D-010
- **Flow:** F01–F14
- **Evidence IDs (source claims):** E-ENGINEERING-WF
- **Required tests / evidence (expected):** Evidence policy + scan/review.
- **Work items (canonical, bukan pekerjaan lokal):** S03-QA-02
- **Notes canonical:** Tidak diisi pada sumber; bukan keputusan NONE.
- **Decision links:** [source 1](https://app.notion.com/p/adc3179f7dbf82068ace8178d2fda091)
- **Validation links:** Tidak diisi
- **Evidence links:** [source 1](https://app.notion.com/p/f473179f7dbf82fcad5081af1a3f248a)

## Kelengkapan dan batas

[Konflik dan open decisions](open-decisions.md) memuat mismatch PRD/capability, R08.3 versus D-013/catalogue, dan enam perbedaan ID teks/relasi. [Traceability](traceability.md) memisahkan sumber canonical dari evidence lokal. Identity/Intake memiliki sumber terbaca untuk desain terbatas; aturan matching, field wajib/consent dan akses belum disahkan. Gate implementasi tetap BLOCKED. Tidak ada perubahan Notion canonical.
