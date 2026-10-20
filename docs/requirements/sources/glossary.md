# Source snapshot: 📘 Domain Glossary — SITARA V1

Retrieved: 2026-10-20 12:20:56 UTC
Source: https://app.notion.com/p/07b3179f7dbf8291aa4601f09921c5fc?pvs=204
Last edited supplied by Notion: 2026-09-25T17:58:55.767Z
Native verification: {"state":"unverified"}
Truncated / unknown_block_count: null / null (null = not returned)

This is a read-only local snapshot, not a canonical update or implementation evidence.

Here is the result of "fetch" for the Page with URL https://app.notion.com/p/07b3179f7dbf8291aa4601f09921c5fc as of 2026-09-25T17:58:55.767Z:
<page url="https://app.notion.com/p/07b3179f7dbf8291aa4601f09921c5fc" icon="📘">
<ancestor-path>
<parent-page url="https://app.notion.com/p/f823179f7dbf82bc867681fe553e81bd" title="01 — Product"/>
<ancestor-2-page url="https://app.notion.com/p/6f73179f7dbf83ab953701d0bbf466b4" title="SITARA — Incubation HQ"/>
</ancestor-path>
<properties>
{"title":"Domain Glossary — SITARA V1"}
</properties>
<iconMetadata>{"type":"emoji","emoji":"📘"}</iconMetadata>
<content>
> Istilah pada halaman ini adalah kontrak bahasa internal SITARA. Existing term JMC dan target design dibedakan bila maknanya tidak identik.
<table header-row="true">
<tr>
<td>Term</td>
<td>Definition</td>
<td>Do Not Conflate With</td>
</tr>
<tr>
<td>Intake Submission</td>
<td>Data awal yang masuk dari web atau dimasukkan Admin dari WA/telepon/walk-in sebelum verifikasi; state: Received → Needs Information/Duplicate Review → Verified → Routed/Withdrawn</td>
<td>Patient/RM final, enrollment, appointment, Payment Request</td>
</tr>
<tr>
<td>External Clinical Document</td>
<td>Dokumen medis dari pihak luar yang disimpan sebagai file asli + metadata dan ditinjau profesional; state: Received → Linked → Awaiting Review → Reviewed/Not Used</td>
<td>diagnosis internal, routing otomatis, instrumen internal</td>
</tr>
<tr>
<td>Patient</td>
<td>Individu penerima layanan yang telah diverifikasi</td>
<td>calon pasien/intake</td>
</tr>
<tr>
<td>Guardian</td>
<td>Kontak penanggung jawab/wali; umumnya satu primary contact</td>
<td>Patient</td>
</tr>
<tr>
<td>RM</td>
<td>Identitas rekam medis yang ditetapkan setelah verifikasi sesuai aturan JMC</td>
<td>nomor submission</td>
</tr>
<tr>
<td>Service</td>
<td>Jenis layanan klinis/operasional</td>
<td>practitioner</td>
</tr>
<tr>
<td>Service Enrollment</td>
<td>Hubungan aktif Patient dengan suatu Service</td>
<td>appointment tunggal</td>
</tr>
<tr>
<td>Practitioner</td>
<td>Terapis, Psikolog, atau dokter yang ditugaskan</td>
<td>Admin</td>
</tr>
<tr>
<td>Appointment</td>
<td>Satu komitmen waktu untuk layanan/praktisi; state: Draft → Offered → Reserved → Confirmed → Completed/Cancelled/Rescheduled</td>
<td>enrollment, waiting list, attendance, payment</td>
</tr>
<tr>
<td>Attendance</td>
<td>Status kehadiran untuk Appointment yang sudah dikonfirmasi: Unconfirmed → Present atau Absent; dapat dikonfirmasi Admin atau practitioner yang ditugaskan</td>
<td>cancel/reschedule, package mutation, payment consequence</td>
</tr>
<tr>
<td>Payment Request / Evidence</td>
<td>Permintaan pembayaran dan bukti yang masuk/ditinjau; state: Not Required/Requested → Evidence Submitted → Verified/Rejected/Waived/Expired</td>
<td>Appointment, Attendance, Package Mutation</td>
</tr>
<tr>
<td>Waiting List</td>
<td>Daftar tunggu/kandidat slot; bukan otomatis nomor antrean fisik</td>
<td>appointment confirmed</td>
</tr>
<tr>
<td>Package</td>
<td>Penawaran/jumlah sesi pada layanan yang memang memakai paket</td>
<td>care plan, semua layanan pasien</td>
</tr>
<tr>
<td>Package Allocation</td>
<td>Alokasi sesi ke program/service sesuai rule yang valid</td>
<td>global counter</td>
</tr>
<tr>
<td>Package Mutation</td>
<td>Perubahan alokasi sesi yang dilakukan melalui keputusan bisnis/operasional yang eksplisit dan diaudit</td>
<td>sekadar menyimpan kehadiran atau bukti pembayaran</td>
</tr>
<tr>
<td>Assessment</td>
<td>Penilaian klinis oleh praktisi berwenang</td>
<td>intake keluhan Admin</td>
</tr>
<tr>
<td>Clinical Document</td>
<td>Dokumen klinis milik owner profesional; state: Draft → Signed → Amended revision</td>
<td>administrative note, file eksternal, closure otomatis</td>
</tr>
<tr>
<td>Signature</td>
<td>Aksi eksplisit owner berwenang yang merekam akun, role, waktu, versi dokumen, dan audit</td>
<td>gambar tanda tangan otomatis atau approval Admin atas konten klinis</td>
</tr>
<tr>
<td>Clinical Note</td>
<td>Catatan klinis practitioner untuk suatu encounter</td>
<td>administrative note</td>
</tr>
<tr>
<td>Daily Report</td>
<td>Artefak per sesi TKA dengan struktur existing; tidak otomatis SOAP</td>
<td>assessment/evaluation</td>
</tr>
<tr>
<td>Evaluation</td>
<td>Penilaian perkembangan/hasil sesuai service dan form yang valid</td>
<td>daily report</td>
</tr>
<tr>
<td>Recommendation</td>
<td>Rekomendasi praktisi untuk tindak lanjut/layanan lain</td>
<td>booking otomatis</td>
</tr>
<tr>
<td>Closure</td>
<td>Penutupan enrollment/care path dengan reason/authority yang belum final</td>
<td>appointment completed</td>
</tr>
<tr>
<td>Reminder</td>
<td>Pesan pengingat appointment; target SITARA H-1 15.45 melalui worklist/manual-assisted di V1</td>
<td>class-sore confirmation/payment message, direct provider messaging</td>
</tr>
<tr>
<td>Manual Send Worklist</td>
<td>Daftar Admin untuk menyalin template reminder, mengirim manual, lalu mencatat sent/not-sent/follow-up</td>
<td>izin production WhatsApp/API</td>
</tr>
<tr>
<td>UAT</td>
<td>Uji penerimaan oleh perwakilan pengguna JMC setelah sistem siap diuji</td>
<td>meeting validasi saat ini</td>
</tr>
<tr>
<td>Registration</td>
<td>Istilah umum; gunakan Intake Submission atau Patient creation sesuai kejadian</td>
<td>self-registration</td>
</tr>
<tr>
<td>Self-registration</td>
<td>Submission yang diisi pengguna sendiri melalui web</td>
<td>verifikasi Admin</td>
</tr>
<tr>
<td>Booking</td>
<td>Hindari sebagai state ambigu; gunakan Offered, Reserved, atau Confirmed sesuai kejadian</td>
<td>enrollment, attendance</td>
</tr>
<tr>
<td>Enrollment</td>
<td>Keikutsertaan pasien pada service/program</td>
<td>appointment</td>
</tr>
</table>
## Naming Rules
- Gunakan **Intake Submission** untuk data awal yang belum diverifikasi; jangan menjadikannya Patient/RM/appointment otomatis.
- Gunakan **External Clinical Document** untuk file dari pihak luar; jangan mengubahnya menjadi diagnosis internal.
- Gunakan **Patient/RM** hanya setelah verifikasi.
- Gunakan **Service Enrollment** untuk hubungan layanan yang berlangsung.
- Gunakan **Appointment** untuk satu jadwal dan state Offered/Reserved/Confirmed; gunakan **Attendance** untuk Unconfirmed → Present/Absent, bukan cancel/reschedule.
- Gunakan **Payment Request/Evidence** dan **Package Allocation/Mutation** sebagai object terpisah.
- Gunakan **Template Family** untuk form JMC yang diterima; gunakan **External Instrument** untuk instrumen proprietary/luar yang document-assisted.
- Jangan menyebut Admin melakukan diagnosis atau menandatangani konten klinis.
- Jangan menyebut daily report sebagai SOAP tanpa evidence baru.
- Jangan menyebut UAT sebagai pertemuan validasi awal.
## Istilah Tambahan S04 — Bahasa Kerja yang Wajib Konsisten
> Gunakan istilah berikut saat menulis Notion, GitLab Wiki, Figma, test case, MR, dan laporan. Bila istilah pada sumber JMC lebih umum/ambigu, tulis istilah source lalu padankan ke term canonical SITARA.
<table header-row="true">
<tr>
<td>Term</td>
<td>Arti dalam SITARA</td>
<td>Jangan disamakan dengan</td>
</tr>
<tr>
<td>Canonical</td>
<td>Versi istilah, flow, state, atau keputusan yang menjadi rujukan utama aktif. Dokumen lain boleh merangkum, tidak boleh mengubah maknanya.</td>
<td>Dokumen paling baru, screenshot, atau opini terakhir di chat</td>
</tr>
<tr>
<td>AS-IS</td>
<td>Praktik/sumber JMC yang benar-benar didukung evidence saat ini; dapat manual dan belum tentu target sistem.</td>
<td>Desain target SITARA atau policy formal yang belum dikunci</td>
</tr>
<tr>
<td>Target SITARA</td>
<td>Perilaku produk yang sengaja akan dibangun berdasarkan evidence + keputusan internal.</td>
<td>Klaim bahwa JMC sudah melakukan proses digital tersebut</td>
</tr>
<tr>
<td>Source Artifact</td>
<td>File/form/chat/screenshot/record sumber yang diterima; dapat menjadi bahan audit dan provenance.</td>
<td>Template aktif final atau bukti hak digitalisasi</td>
</tr>
<tr>
<td>Evidence Direct</td>
<td>Bukti yang dapat diperiksa langsung, misalnya URL GitLab, commit, MR, job CI, file sumber, atau log test.</td>
<td>Rencana, screenshot tanpa link, atau laporan lisan</td>
</tr>
<tr>
<td>Validation</td>
<td>Proses meminta dan mencatat keputusan/konfirmasi pada authority yang tepat. Di S4 disampaikan melalui Admin JMC sebagai satu pintu.</td>
<td>Keputusan internal otomatis atau polling informal</td>
</tr>
<tr>
<td>Open Question</td>
<td>Pertanyaan yang belum dapat diputuskan dari evidence/authority yang ada dan mempunyai dampak scope/risk.</td>
<td>Hal yang dapat tim putuskan sendiri dari Decision yang sudah aktif</td>
</tr>
<tr>
<td>Safe Fallback</td>
<td>Perilaku sementara yang aman dan explisit bila jawaban belum tersedia, misalnya manual review atau configurable state.</td>
<td>Policy final, approval diam-diam, atau permanent workaround tanpa owner</td>
</tr>
<tr>
<td>Template Family</td>
<td>Keluarga form/dokumen dengan versi/variant yang dapat dikelola tanpa menganggap semua field atau lifecycle sama.</td>
<td>Satu form universal untuk seluruh layanan</td>
</tr>
<tr>
<td>Template-backed</td>
<td>Dokumen yang memakai template JMC yang sumbernya diterima dan dapat diberi versi/provenance.</td>
<td>Instrumen eksternal yang otomatis boleh disalin ke UI</td>
</tr>
<tr>
<td>Document-assisted</td>
<td>Pola di mana SITARA menyimpan/menautkan dokumen atau reference dan membantu workflow, tetapi professional tetap membuat judgment/output.</td>
<td>Auto-scoring, auto-diagnosis, atau interpretasi sistem</td>
</tr>
<tr>
<td>External Instrument</td>
<td>Instrumen milik pihak luar/proprietary/clinical owner yang rights, storage, reproduction, scoring, dan output-nya perlu dipastikan.</td>
<td>Clinical Document internal atau template bebas pakai</td>
</tr>
<tr>
<td>Provenance</td>
<td>Jejak asal artifact: penerbit, versi, tanggal, file/hash/link, context, dan siapa yang memberi/mereview.</td>
<td>Sekadar nama file atau hasil salin tanpa sumber</td>
</tr>
<tr>
<td>State</td>
<td>Kondisi eksplisit suatu object, misalnya Appointment Offered atau Clinical Document Signed.</td>
<td>Status umum “proses” tanpa actor/transition</td>
</tr>
<tr>
<td>State Transition</td>
<td>Perpindahan state yang memiliki actor, precondition, audit, dan larangan side effect.</td>
<td>Edit field bebas yang diam-diam mengubah status lain</td>
</tr>
<tr>
<td>Side Effect</td>
<td>Perubahan object lain akibat suatu aksi, misalnya payment mengubah appointment atau attendance mengurangi package.</td>
<td>Hubungan data biasa; side effect harus explicit dan policy-gated</td>
</tr>
<tr>
<td>Idempotency</td>
<td>Jaminan aksi/request yang diulang tidak menggandakan akibat, misalnya submission atau payment evidence.</td>
<td>Retry tanpa key/audit yang dapat membuat record ganda</td>
</tr>
<tr>
<td>Logical ERD</td>
<td>Diagram entitas, relasi, cardinality, ownership, state, dan constraint candidate pada level domain.</td>
<td>Physical database schema yang sudah final/bermigrasi</td>
</tr>
<tr>
<td>Data Dictionary</td>
<td>Daftar field/table/tipe/tujuan/sensitivitas/constraint/owner/source yang menjelaskan ERD secara detail.</td>
<td>Daftar kolom tanpa makna, provenance, atau privacy classification</td>
</tr>
<tr>
<td>API Contract</td>
<td>Kesepakatan endpoint/resource, actor, schema request/response/error, validation, versioning, audit, dan side-effect boundary.</td>
<td>Implementasi backend yang belum dibuktikan atau endpoint tanpa authorization</td>
</tr>
<tr>
<td>RBAC</td>
<td>Role-Based Access Control: izin berdasarkan role, dilengkapi object-level authorization untuk kasus/dokumen tertentu.</td>
<td>Role name saja atau read access luas otomatis</td>
</tr>
<tr>
<td>Object-level Authorization</td>
<td>Pemeriksaan apakah actor boleh mengakses record spesifik, bukan hanya memiliki role umum.</td>
<td>Login berhasil atau permission global tanpa ownership</td>
</tr>
<tr>
<td>PII</td>
<td>Personally Identifiable Information: data yang dapat mengidentifikasi pasien/wali/staf.</td>
<td>Data synthetic atau identifier internal yang sudah terredaksi</td>
</tr>
<tr>
<td>Synthetic / De-identified</td>
<td>Data uji fiktif atau data yang cukup terredaksi sehingga tidak mengidentifikasi individu nyata.</td>
<td>Screenshot/form pasien asli dengan nama dihapus sebagian</td>
</tr>
<tr>
<td>Issue</td>
<td>Unit kerja GitLab yang mempunyai scope, AC, dependency, evidence, dan link MR.</td>
<td>Work Item Notion, note chat, atau daftar to-do tanpa acceptance</td>
</tr>
<tr>
<td>Milestone</td>
<td>Wadah GitLab untuk mengelompokkan Issue yang benar-benar siap dalam batas sprint/release.</td>
<td>Nama sprint tanpa issue/contract siap</td>
</tr>
<tr>
<td>MR / PR</td>
<td>Merge Request / Pull Request: perubahan yang direview, ditautkan ke issue, dan melewati evidence/CI.</td>
<td>Commit langsung atau screenshot code</td>
</tr>
<tr>
<td>CI</td>
<td>Continuous Integration: job otomatis yang menjalankan build/test/check pada perubahan repository.</td>
<td>Code scaffold, local run tanpa log, atau status green tanpa job URL</td>
</tr>
</table>
## Ringkasan cara menulis yang benar
- Tulis **AS-IS terverifikasi**, **Keputusan internal**, **Target SITARA**, atau **OPEN + Safe Fallback** secara eksplisit.
- Gunakan nama object/state canonical, bukan “booking”, “register”, atau “form selesai” yang ambigu.
- Untuk setiap data/feature baru, tulis provenance, role/ownership, privacy sensitivity, Flow ID, dan Validation/Decision dependency.
- Untuk engineering evidence, tulis URL Wiki/Issue/MR/CI/test result; screenshot bersifat pendukung, bukan pengganti.
</content>
</page>
