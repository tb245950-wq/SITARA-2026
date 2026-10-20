# Source snapshot: 🔀 Product & User Flows

Retrieved: 2026-10-20 12:20:56 UTC
Source: https://app.notion.com/p/0083179f7dbf82f2a2a001266790c043?pvs=204
Last edited supplied by Notion: 2026-09-25T17:59:01.098Z
Native verification: {"state":"unverified"}
Truncated / unknown_block_count: null / null (null = not returned)

This is a read-only local snapshot, not a canonical update or implementation evidence.

Here is the result of "fetch" for the Page with URL https://app.notion.com/p/0083179f7dbf82f2a2a001266790c043 as of 2026-09-25T17:59:01.098Z:
<page url="https://app.notion.com/p/0083179f7dbf82f2a2a001266790c043" icon="🔀">
<ancestor-path>
<parent-page url="https://app.notion.com/p/f823179f7dbf82bc867681fe553e81bd" title="01 — Product"/>
<ancestor-2-page url="https://app.notion.com/p/6f73179f7dbf83ab953701d0bbf466b4" title="SITARA — Incubation HQ"/>
</ancestor-path>
<properties>
{"title":"Product & User Flows"}
</properties>
<iconMetadata>{"type":"emoji","emoji":"🔀"}</iconMetadata>
<content>
> **Kontrak canonical business/user flow.** Flow ID pada halaman ini adalah identifier stabil. Dokumen lain boleh merangkum flow, tetapi tidak boleh mengubah maknanya.
> **Bahasa utama:** Bahasa Indonesia. Istilah English dipertahankan jika merupakan nama teknis, identifier, atau istilah kerja yang lebih presisi.
> **Sumber status:** keputusan berada di Decision Register, pertanyaan terbuka berada di Validation Register, evidence berada di Evidence Registry, dan implementation truth berada di GitLab.
## Peta Canonical Flow
<table header-row="true">
<tr>
<td>Flow ID</td>
<td>Nama canonical</td>
<td>Menggantikan / mapping sebelumnya</td>
</tr>
<tr>
<td>F01</td>
<td>Multi-channel Intake & Identity Verification</td>
<td>Snapshot F01 Intake + F02 Patient/Guardian/RM</td>
</tr>
<tr>
<td>F02</td>
<td>Preliminary</td>
<td>Snapshot F03</td>
</tr>
<tr>
<td>F03</td>
<td>Routing & Service Enrollment</td>
<td>Snapshot F04–F06</td>
</tr>
<tr>
<td>F04</td>
<td>Appointment & Waiting List</td>
<td>Snapshot F24</td>
</tr>
<tr>
<td>F05</td>
<td>Package, Attendance & Payment</td>
<td>Snapshot F10–F13</td>
</tr>
<tr>
<td>F06</td>
<td>TKA First Assessment & Therapy Session</td>
<td>Snapshot F07–F09</td>
</tr>
<tr>
<td>F07</td>
<td>Evaluation, Recommendation & Closure</td>
<td>Snapshot F14–F16</td>
</tr>
<tr>
<td>F08</td>
<td>Psychology Anak</td>
<td>Snapshot F17</td>
</tr>
<tr>
<td>F09</td>
<td>Psychology Dewasa & Special Tests</td>
<td>Snapshot F18–F19</td>
</tr>
<tr>
<td>F10</td>
<td>WhatsApp Reminder</td>
<td>Snapshot F23</td>
</tr>
<tr>
<td>F11</td>
<td>Migration</td>
<td>Snapshot F25</td>
</tr>
<tr>
<td>F12</td>
<td>Reporting</td>
<td>Snapshot F26</td>
</tr>
<tr>
<td>F13</td>
<td>Clinical Access, Ownership, Signature & Amendment</td>
<td>Snapshot F20–F22</td>
</tr>
<tr>
<td>F14</td>
<td>Integration, UAT & Go-Live</td>
<td>Snapshot F27–F29</td>
</tr>
</table>
Flow ID tidak boleh dipakai ulang untuk makna lain. Perubahan flow harus diikuti pembaruan Evidence, Decision, Requirement, Validation, Work Item, dan test yang relevan.
## Cara Membaca Flow
- **AS-IS JMC / Fakta tervalidasi** adalah apa yang benar-benar dikatakan, dilakukan, atau tersedia pada sumber tertentu. Gunakan kata kerja seperti “Admin mencari”, “JMC meminta”, atau “Psikolog tidak standby”; ini bukan otomatis target SITARA.
- **Keputusan internal SITARA** adalah pilihan produk/teknis yang sudah dikunci dalam Decision Register (misalnya D-013). Keputusan ini mengatur state, actor, audit, dan guardrail—tanpa mengklaim bahwa JMC sudah menjalankan state digital tersebut.
- **Target SITARA** adalah perilaku yang akan dibangun berdasarkan fakta dan keputusan internal. Ia hanya boleh mengotomasi bagian yang telah memiliki rule/authority; sisanya tetap explicit manual.
- **Masih terbuka / OPEN: O-** berarti hanya authority yang tepat yang boleh mengunci policy, lifecycle klinis, hak akses, uang, atau aktivasi produksi.
- **Keterangan pembantu** menjelaskan apa yang terjadi, mengapa langkah itu ada, dan apa yang tidak boleh diasumsikan oleh tim.
- **Safe fallback** adalah cara aman untuk tetap berjalan sementara, bukan keputusan bisnis final.
### Matriks keputusan per state — audit lengkap 20 September 2026
> **Terverifikasi** berarti sumber membuktikan praktik/artifact tertentu. **Keputusan internal** hanya mengatur state, audit, dan guardrail SITARA. **Authority JMC** diperlukan bila menentukan form yang dipakai, uang, clinical outcome, hak akses, atau aktivasi produksi.
<table header-row="true">
<tr>
<td>Area / Flow</td>
<td>AS-IS JMC yang terverifikasi</td>
<td>Yang dapat diputuskan internal SITARA sekarang</td>
<td>Yang tetap memerlukan konfirmasi/authority</td>
</tr>
<tr>
<td>F01 — Intake, identity, RM</td>
<td>Data awal anak/dewasa berbeda; anak diisi wali dan dewasa oleh pasien; RM diterbitkan manual oleh Admin mengikuti bulan daftar dan dapat menyusul; duplicate review manual.</td>
<td>Intake Submission, ID internal immutable, variant form, candidate duplicate, RM pending/issued, dan no auto-merge.</td>
<td>Threshold match record lama versus daftar ulang, field wajib final, serta privacy/consent digital; bukan lagi siapa penerbit RM rutin.</td>
</tr>
<tr>
<td>F02 — Initial record / Preliminary</td>
<td>Semua pendaftaran yang sudah fix wajib menerima initial record/form, termasuk Psikolog/Terapis dan pasien yang akhirnya tidak lanjut; Preliminary Anak dan form data dewasa adalah variant berbeda.D</td>
<td>Required/received/filed record, registry form/version, selector variant anak/dewasa, provenance, actor, dan audit; F02 bukan payment atau booking gate.</td>
<td>Consent/privacy final, field wajib final, serta mapping dokumen assessment/tes klinis khusus — bukan lagi apakah initial record diperlukan setelah fix.</td>
</tr>
<tr>
<td>F03 — Routing</td>
<td>Admin adalah pengarah operasional semua layanan: mengikuti keluhan, permintaan, dan surat rekomendasi; terapi tanpa rekomendasi diarahkan ke Psikolog/dokter lebih dulu.</td>
<td>Capture alasan, Service Enrollment, routing manual Admin, dan no diagnosis/auto-referral.</td>
<td>Hanya rule yang hendak diotomasi: masa berlaku/relevansi dokumen dan outcome klinis/recommendation/closure; bukan lagi otorisasi routing rutin Admin.</td>
</tr>
<tr>
<td>F04 — Appointment / waiting list</td>
<td>FIFO, promosi kandidat berikutnya, reschedule lewat Admin/slot, pola jadwal tetap setelah disepakati.</td>
<td>Offered/Reserved/Confirmed, audit offer/respons, explicit confirmation, no auto-reschedule.</td>
<td>Capacity, collision, offer window, priority/exception per layanan.</td>
</tr>
<tr>
<td>F05 — Attendance, payment, package</td>
<td>Exception berbeda menurut layanan: terapi umum, kelas sore, pedagogik, Psikologi, serta paket terapi.</td>
<td>Objek dan event dipisah; no auto-forfeit, no auto-debit, no payment-to-appointment side effect.</td>
<td>Matrix resmi cancel/reschedule/no-show/payment/package/waiver dan policy package Psikologi.</td>
</tr>
<tr>
<td>F06–F07 — TKA documents / evaluation</td>
<td>Assessment, Daily Report generik, form assessment spesifik, evaluasi dan status per layanan tersedia. Evaluasi Wicara/Perilaku memiliki mismatch source.</td>
<td>Draft/Signed/Amended, template/version registry, source/reference fallback, no fake Daily Report.</td>
<td>Mapping evaluasi Wicara/Perilaku, trigger form, closure/recommendation/signature/read policy.</td>
</tr>
<tr>
<td>F08–F09 — Psikologi / special tests</td>
<td>By appointment; form anak dan dewasa berbeda; Psikolog menentukan analisis/hasil dan dapat memakai instrumen sendiri.</td>
<td>Document-assisted/reference, owner-scoped write, explicit Sign, no auto-score/interpret.</td>
<td>Lifecycle per layanan, rights instrumen, storage/reproduction, cross-role access, commercial policy.</td>
</tr>
<tr>
<td>F10–F14 — Reminder, migration, reporting, activation</td>
<td>Manual administration/reminder; migrasi aktif bertahap; laporan belum dikontrak.</td>
<td>Manual-send worklist, staged import, report contract, synthetic UAT gate.</td>
<td>Provider production, retention, integration owner, UAT signer, data nyata, go-live.</td>
</tr>
</table>
## Urutan Membaca yang Disarankan
1. **Kontrak State Inti** — baca dulu objek dan batas side effect-nya.
2. **E2E** — lihat perjalanan manusia dari kontak awal sampai layanan/penutupan.
3. **F01–F05** — masuk, identitas, routing, jadwal, kehadiran, dan pembayaran.
4. **F06–F10** — dokumentasi TKA/Psikologi, template, instrumen eksternal, dan reminder.
5. **F13–F14** — signature, akses/audit, UAT, dan gate produksi.
> Jika suatu detail tidak terlihat di diagram, cari labelnya: **Fakta tervalidasi**, **Keputusan internal**, atau **OPEN**. Jangan mengubah pertanyaan OPEN menjadi perilaku otomatis.
## Kontrak State Inti — V1
> **Batas keputusan:** SITARA mengunci state, actor, audit, dan guardrail. JMC hanya perlu menetapkan nilai kebijakan yang mengubah uang, layanan/closure, legal/privacy, atau integrasi produksi. Form yang dikirim JMC adalah baseline template; bukan pertanyaan form-canonical baru.
<table header-row="true">
<tr>
<td>Objek</td>
<td>State target SITARA</td>
<td>Actor yang berwenang</td>
<td>Side effect yang dilarang</td>
</tr>
<tr>
<td>Intake Submission</td>
<td>Received → Needs Information / Duplicate Review → Verified → Routed atau Withdrawn</td>
<td>Admin</td>
<td>Submission tidak otomatis membuat RM, appointment, atau tagihan.</td>
</tr>
<tr>
<td>External Clinical Document</td>
<td>Received → Linked → Awaiting Review → Reviewed / Not Used</td>
<td>Admin input; professional assigned review</td>
<td>Dokumen eksternal tidak otomatis menjadi diagnosis, routing, atau isi dokumen internal.</td>
</tr>
<tr>
<td>Appointment</td>
<td>Draft → Offered → Reserved → Confirmed → Completed / Cancelled / Rescheduled</td>
<td>Admin; professional bila diberi assignment terkait</td>
<td>Payment state tidak boleh diam-diam mengubah attendance atau package.</td>
</tr>
<tr>
<td>Attendance</td>
<td>Unconfirmed → Present atau Absent</td>
<td>Admin atau Terapis/Psikolog/Dokter yang assigned pada appointment</td>
<td>Present/Absent tidak otomatis mendebit package atau menerapkan denda.</td>
</tr>
<tr>
<td>Payment Request</td>
<td>Not Required atau Requested → Evidence Submitted → Verified / Rejected / Waived / Expired</td>
<td>Admin/finance role</td>
<td>Bukti di WhatsApp pribadi tidak menjadi satu-satunya catatan pembayaran.</td>
</tr>
<tr>
<td>Clinical Document</td>
<td>Draft → Signed → Amended revision</td>
<td>Clinical owner yang assigned</td>
<td>Simpan draft tidak otomatis membubuhkan tanda tangan atau mengunci dokumen.</td>
</tr>
</table>
```mermaid
flowchart TD
    A["Intake Submission"] --> B["Identity + optional external document"]
    B --> C["Routing + Service Enrollment"]
    C --> D["Appointment: Offered / Reserved / Confirmed"]
    D --> E["Attendance: Unconfirmed / Present / Absent"]
    E --> F["Clinical Document: Draft / Signed / Amended"]
    D --> G["Payment Request bila layanan memang mensyaratkan"]
    G --> H["Evidence Submitted / Verified"]
    H -. "hanya bila rule layanan mensyaratkan" .-> D
```
## Mekanisme Dokumen & Instrumen Eksternal
<table header-row="true">
<tr>
<td>Jenis</td>
<td>Contoh</td>
<td>Yang dilakukan SITARA</td>
<td>Yang tidak dilakukan SITARA</td>
</tr>
<tr>
<td>External Clinical Document</td>
<td>Surat rujukan, hasil lab, hasil pemeriksaan/assessment lama, atau file medis yang dikirim wali/pasien.</td>
<td>Admin membuat record **Received**, mengunggah file asli, mencatat penerbit/tanggal/konteks layanan, menghubungkan ke patient atau appointment, lalu menugaskan review ke professional yang relevan. Professional memilih **Reviewed** atau **Not Used** dan menulis ringkasan/rekomendasi terpisah bila diperlukan.</td>
<td>Tidak menyalin file sebagai diagnosis internal, tidak auto-route, tidak auto-merge data, dan tidak mengubah isi file sumber.</td>
</tr>
<tr>
<td>External Instrument</td>
<td>Instrumen standar/berlisensi yang dipakai Psikolog, atau instrumen dari pihak luar.</td>
<td>SITARA menyimpan reference/attachment, metadata, hak akses minimum, dan kaitannya ke dokumen hasil clinical owner. Penggunaan, analisis, dan hasil tetap dibuat oleh profesional.</td>
<td>Tidak menyalin penuh instrumen pihak ketiga tanpa rights check, tidak auto-score, dan tidak auto-interpret.</td>
</tr>
</table>
**Urutan state:** Received → Linked → Awaiting Review → Reviewed / Not Used. *Not Used* hanya berarti instrumen/file tidak dipakai sebagai dasar kasus tersebut; file dan jejak keputusan tetap ada untuk audit.
## F01 — Multi-channel Intake & Identity Verification
### AS-IS JMC — fakta yang benar-benar didukung
- WhatsApp adalah kanal yang disebut langsung sebagai kanal pendaftaran dominan. Telepon dan walk-in tetap dicatat sebagai kanal operasional pada baseline proyek; web adalah target SITARA, bukan bukti self-booking JMC saat ini.
- Template chat anak dan dewasa berbeda. Arsip form dewasa juga menunjukkan data identitas, penanggung jawab, pilihan pembayaran, dan layanan yang dituju berbeda dari form anak.
- Admin menyatakan pasien dewasa mengisi/menyetujui data dirinya sendiri, sedangkan data anak diisi wali/orang tua. Form Preliminary Anak dan form data dewasa sama-sama memuat pernyataan/tanda tangan tertentu, tetapi bukti ini **belum** menetapkan privacy notice atau consent digital yang sah.
- RM dibuat manual oleh **Admin** mengikuti bulan daftar dan dapat mundur bila beban kerja tinggi. Pasien lama dicari melalui nama, konfirmasi wali, dan RM; data yang sangat lama/tidak ditemukan dapat diminta isi ulang. Tidak ada rule auto-merge yang dibuktikan.
### Keputusan internal SITARA
SITARA dapat dan perlu memisahkan **Intake Submission**, Patient/Guardian, candidate duplicate, ID internal immutable, dan RM **pending/issued**. Admin memilih match, create, atau needs review secara eksplisit; submit form tidak otomatis menciptakan RM, appointment, atau tagihan.
### Masih memerlukan otoritas JMC
Kriteria kapan record lama cukup dianggap match versus perlu daftar ulang, field wajib final per variant, serta consent/privacy final. Penerbitan RM rutin tidak lagi menjadi pertanyaan terbuka: sumber menyebut Admin melakukannya manual; sistem hanya tidak boleh mengotomasi atau memaksa pola nomor yang belum dibuktikan.
### Dampak bila diasumsikan salah
Auto-create/merge dapat membuat RM ganda atau salah sambung; menganggap pengisi data sebagai consent legal dapat membuka risiko privacy.
### Evidence
E-18-CHAT-INTAKE, E-18-VN-ADMIN-OPS, E-FORM-CHILD-PRELIM, E-FORM-ADULT-PSY-SET. Open: O-ADM-01 dan O-ADM-07.
## F02 — Preliminary dan Initial Record
### AS-IS JMC — fakta yang tervalidasi
- Session 1 dan Session 4 berulang kali menyatakan bahwa **semua** pasien yang pendaftarannya sudah dianggap **fix** wajib mengisi form prelim/initial record: baik menuju Terapis maupun Psikolog, baik terapi maupun hanya konsultasi, dan tetap berlaku bila pasien akhirnya tidak melanjutkan layanan.
- Preliminary menjadi bagian/arsip RM. Setelah diisi, form diberikan kepada praktisi; setelah konsultasi atau terapi, form masuk RM atau kembali kepada Admin.
- Bentuk initial record tidak tunggal: anak memakai *Formulir Preliminary Sebelum Assessment* yang memuat riwayat sensitif serta agreement/tanda tangan wali, sedangkan dewasa memakai form data pasien dewasa yang berbeda. Bukti ini mendukung **variant anak/dewasa**, bukan penggunaan form anak untuk pasien dewasa.
- F02 **bukan booking gate**: pada skenario terapi, form dapat dilengkapi sambil layanan berjalan.
### Keputusan internal SITARA
Setelah Intake Submission terverifikasi dan Admin menandai pendaftaran **fix**, SITARA membuat kewajiban initial record yang teraudit: **required → received → filed/returned**. Admin memilih variant anak atau dewasa yang sesuai, mencatat versi/provenance/actor/waktu, lalu menautkannya ke RM atau handoff praktisi. Kewajiban ini tidak otomatis membuat appointment, payment, package mutation, atau keputusan klinis.
### Yang masih memerlukan otoritas JMC
Yang tersisa bukan trigger dasar F02, melainkan consent/privacy digital dan field wajib final, serta pemetaan **dokumen assessment, evaluasi, dan tes klinis khusus** yang berbeda dari initial record. Form khusus tidak boleh dipaksa menjadi structured form atau syarat booking hanya karena tersedia sebagai file.
### Dampak bila diasumsikan salah
Menganggap F02 opsional dapat membuat pendaftaran fix berjalan tanpa record awal/RM; sebaliknya, memakai Preliminary Anak untuk semua pasien dapat meminta riwayat sensitif yang tidak relevan kepada pasien dewasa.
### Evidence
E-10-VN, E-18-VN-ADMIN-OPS, E-FORM-CHILD-PRELIM, E-FORM-ADULT-PSY-SET. O-ADM-02 **RESOLVED**; consent/field final tetap pada O-ADM-07.
## F03 — Routing & Service Enrollment
### AS-IS JMC — fakta operasional
Admin adalah pengarah operasional untuk semua layanan. Routing mengikuti keluhan, permintaan wali/pasien, surat rekomendasi, dan riwayat konsultasi. Jika pasien meminta terapi tetapi belum memiliki surat rekomendasi, Admin menyarankan Psikolog/dokter terlebih dahulu; jika sudah ada rekomendasi yang masih relevan, pasien dapat diarahkan ke Terapis. Session 1 memberi contoh hasil assessment luar maksimal enam bulan dan contoh konsultasi satu tahun perlu diulang. Contoh ini adalah praktik yang diceritakan, bukan rule engine otomatis.
### Keputusan internal SITARA
Verified intake → alasan routing dan dokumen pendukung tercatat → **Service Enrollment** atau routing manual oleh Admin. Sistem tidak membuat diagnosis, tidak menilai validitas klinis surat secara otomatis, dan tidak melakukan auto-referral dari keluhan.
### Masih memerlukan otoritas JMC
Tidak diperlukan konfirmasi lagi untuk **routing rutin Admin**. Yang masih perlu authority hanya jika SITARA ingin mengotomasi masa berlaku/relevansi dokumen atau mengubah outcome klinis menjadi rule: siapa menetapkan recommendation, referral lintas poli, atau closure per enrollment. Safe fallback: Admin memilih rute manual dengan reason; clinical owner mereview bila diperlukan.
### Evidence
E-10-VN dan E-18-VN-ADMIN-OPS. O-ADM-08 **RESOLVED**; Open: O-CLN-02.
## F04 — Appointment & Waiting List
### AS-IS JMC — fakta operasional
- Jika slot terapi penuh, waiting list mengikuti urutan daftar. Ketika kandidat pertama sudah mendapat tempat lain/keluar, tidak ada konsekuensi dan kandidat berikutnya dipromosikan.
- Admin menawarkan slot kosong melalui WhatsApp. Jika tidak waiting list dan jadwal disetujui, terdapat pola hari/jam/terapis yang berulang sampai pasien selesai/keluar atau terapis tidak tersedia.
- Reschedule dilakukan setelah konfirmasi Admin dan hanya jika slot ada; bila tidak, Admin menawarkan alternatif terdekat. Admin menyatakan belum pernah mengalami bentrok jadwal—ini **bukan** collision rule.
### Keputusan internal SITARA
Service Enrollment → availability → **Offered** atau waiting list FIFO → respons kandidat → **Reserved** → Admin melakukan konfirmasi eksplisit menjadi **Confirmed**. Payment Request dapat ditautkan sebagai kondisi layanan, tetapi perubahan Payment state tidak otomatis mengonfirmasi, membatalkan, atau menjadwal ulang appointment.
### Masih memerlukan otoritas JMC
Kapasitas per praktisi/slot, collision rule, masa offer, prioritas selain FIFO, batas reschedule, dan exception menurut layanan. Safe fallback: semua exception/offer tetap diputus Admin dan teraudit.
### Evidence
E-10-VN, E-18-VN-ADMIN-OPS, dan artefak jadwal. Open: O-ADM-06.
## F05 — Package, Attendance & Payment
### AS-IS JMC — bukti praktik, bukan satu policy
<table header-row="true">
<tr>
<td>Area</td>
<td>Yang didukung sumber</td>
<td>Yang belum dapat digeneralisasi</td>
</tr>
<tr>
<td>Terapi umum</td>
<td>Pembatalan yang dikonfirmasi disebut tidak hangus.</td>
<td>Deadline, no-show, refund/waiver, dan dampak package untuk semua layanan.</td>
</tr>
<tr>
<td>Kelas sore</td>
<td>Ada pembayaran di muka; Session 1 menyebut batas pukul 14.00, dan Session 2 menjelaskan kondisi dianggap tidak hadir/hangus bila terapis sudah berangkat.</td>
<td>Apakah rule masih sama untuk semua kelas/jadwal serta siapa yang boleh memberi exception.</td>
</tr>
<tr>
<td>Pedagogik</td>
<td>Disebut sebagai exception yang harus bayar dulu.</td>
<td>Nominal, deadline, reschedule, dan konsekuensi final.</td>
</tr>
<tr>
<td>Psikologi Anak/Dewasa</td>
<td>By appointment; Rp100.000 sebagai keep/konfirmasi jadwal; sumber menyebut hangus untuk pembatalan mendadak/hari-H dan pattern reschedule H-1 jam kerja. Operasi yang dilaporkan Admin tanpa package.</td>
<td>Policy komersial resmi, relasi dengan katalog publik, waiver/refund, dan implementasi per praktisi.</td>
</tr>
<tr>
<td>Package terapi</td>
<td>Ada paket/cicilan; cicilan pertama disebut mengaktifkan package. Evaluasi disebut punya price list sendiri di luar sesi/paket.</td>
<td>Aturan saldo, lintas layanan, reversal, dan apakah contoh alokasi sisa antar terapi berlaku umum.</td>
</tr>
</table>
Form Preliminary Anak juga memiliki aturan pembatalan assessment H-1; ia adalah ketentuan di artifact pre-assessment dan tidak boleh dipakai untuk menimpa rule layanan lain tanpa konfirmasi.
### Keputusan internal SITARA — D-013
SITARA memisahkan appointment, attendance, Payment Request/Evidence, dan Package Mutation. Admin/finance membuat keputusan eksplisit dengan reason/audit; **Present/Absent, bukti bayar, atau signature tidak pernah otomatis mendebit package, menghanguskan biaya, atau mengganti jadwal.**
### Target SITARA
Payment Request hanya dibuat bila Admin memilih rule layanan yang relevan: **Requested → Evidence Submitted → Verified / Rejected / Waived / Expired**. Attendance tetap **Unconfirmed → Present/Absent** oleh actor yang berwenang. Package Mutation adalah event terpisah dan hanya terjadi setelah rule resmi tersedia.
### Pertanyaan yang masih diperlukan
Satu matrix layanan × cancel/reschedule/no-show × pembayaran/package × deadline × waiver/refund × approver. Ini dapat dijawab bersama Admin untuk AS-IS dan owner operasional/komersial untuk policy resmi.
### Evidence
E-10-VN, E-15-VN-P, E-18-VN-ADMIN-OPS, E-FORM-CHILD-PRELIM, dan artefak rekap pembayaran. Open: O-ADM-03 dan O-PSY-02.
## F06 — TKA First Assessment & Therapy Session
### AS-IS JMC — fakta yang didukung
- Pada sesi awal terapi, Terapis menjelaskan adanya assessment; form assessment dan laporan harian dapat diisi. Sesi biasa memakai laporan harian dan home program di buku hijau yang dibawa pulang wali.
- Form assessment yang dikirim berbeda menurut Okupasi/Sensori, Wicara, Perilaku, dan Pedagogik. Form khusus seperti Tes Artikulasi/asesmen bahasa tidak membuktikan bahwa ia wajib pada setiap pasien.
- Daily Report yang dikirim untuk empat folder terapi adalah salinan biner-identik dan generik: No. RM, Nama/Inisial, No, Tanggal, Kode Terapi, Laporan, Paraf. Ini mendukung struktur record harian dan menegaskan bahwa ia bukan SOAP.
- Home program menurut Admin tidak perlu diunggah ke SITARA; hasil assessment luar dapat diterima sebagai PDF, disimpan Admin, lalu diberikan ke praktisi terkait untuk review.
### Keputusan internal SITARA
Appointment **Confirmed** dan attendance **Present** dapat membuka Clinical Document **Draft** untuk Terapis assigned. Template/attachment dipilih menurut mapping layanan yang tersedia; absence tidak membuat Daily Report palsu. Home program dapat dicatat sebagai metadata/referensi bila nanti diinginkan, tetapi tidak dipaksa menjadi upload V1.
### Masih memerlukan otoritas JMC
Trigger khusus per form, field terstruktur versus template-backed, hak pembacaan, dan apakah setiap special test boleh didigitalkan/di-reproduksi. Safe fallback: source form/reference dengan owner-scoped Draft dan explicit Sign.
### Evidence
E-10-VN, E-FORM-TKA-DAILY, dan E-FORM-TKA-ASSESSMENT-SET. Open: O-CLN-01, O-CLN-03, dan O-PSY-03.
## F07 — Evaluation, Recommendation & Closure
### AS-IS JMC — fakta yang didukung
- Terapis menggambarkan evaluasi saat goals awal tercapai; hasil evaluasi dapat disampaikan Terapis atau Psikolog. Session 2 menyebut evaluasi sebelum status selesai dicatat dan memungkinkan loop: setelah evaluasi Psikolog, pasien dapat kembali perlu terapi/layanan lain.
- Status selesai dicatat per jenis terapi; pasien dapat tetap aktif secara keseluruhan bila layanan lain masih berjalan. Admin dapat menandai selesai setelah konfirmasi bila pasien berhenti/hilang kontak.
- Artefak Pedagogik memiliki form evaluasi tersendiri. Sebaliknya, tiga file bernama "Form Evaluasi Terapi.docx" pada folder Okupasi, Wicara, dan Perilaku identik secara biner **dan** memiliki header "Laporan Perkembangan Terapi Okupasi". Ini adalah mismatch sumber, bukan bukti bahwa template Okupasi sah untuk Wicara/Perilaku.
### Keputusan internal SITARA
SITARA dapat menyediakan registry Template Family/variant ber-versi, provenance, owner, Draft/Signed/Amended, dan mapping status **candidate/confirmed/unavailable**. Sistem boleh menampilkan form yang sudah confirmed untuk layanan; untuk mapping yang belum confirmed, simpan source/reference dan jangan mengaktifkan structured evaluation yang salah.
### Masih memerlukan otoritas JMC
Clinical owner TKA perlu memastikan form evaluasi yang benar untuk Wicara dan Perilaku, versi aktif, owner/signature, dan hubungan recommendation/closure. O-CLN-01 kembali aktif khusus untuk mapping ini; O-CLN-02/O-CLN-03 tetap mengatur authority outcome/finalisasi.
### Dampak bila diasumsikan salah
Sistem dapat menampilkan indikator Okupasi sebagai evaluasi Wicara/Perilaku, menghasilkan hasil klinis yang keliru, atau mengunci closure dari template yang tidak sah.
### Evidence
E-10-VN, E-FORM-EVAL-CONFLICT, dan E-FORM-TKA-ASSESSMENT-SET. Open: O-CLN-01, O-CLN-02, dan O-CLN-03.
## F08 — Psychology Anak
### AS-IS JMC — fakta yang didukung
Psikologi Anak berjalan by appointment karena Psikolog tidak standby. Pendaftaran anak yang sudah fix wajib memiliki initial record; artefak anak mencakup Preliminary sebelum assessment, Form Laporan Assessment Psikolog, dan Form Hasil Assessment dengan rekomendasi. Bentuk/keberadaan form tidak menetapkan kapan form assessment/hasil wajib dipakai, siapa menyelesaikan lifecycle, atau rule biaya/paket final.
### Keputusan internal SITARA
Appointment, initial-record variant anak, template/reference, Clinical Document Draft/Signed, external document review, dan audit dapat disediakan tanpa menyalin lifecycle TKA. Instrumen khusus tetap document-assisted/reference; tidak ada auto-scoring atau auto-interpretation.
### Masih memerlukan otoritas JMC
Yang perlu dikonfirmasi adalah lifecycle assessment/konsultasi/evaluasi, policy package/booking fee, rights instrumen, access, dan finalization — bukan apakah pasien fix menerima initial record. Safe fallback: Admin/assigned Psikolog memakai form yang tersedia secara eksplisit; Payment dan closure tetap manual/authority-gated.
### Evidence
E-10-VN, E-15-VN-P, E-18-VN-ADMIN-OPS, dan E-FORM-CHILD-PRELIM. Open: O-ADM-03, O-PSY-01–04, dan O-CLN-03.
## F09 — Psychology Dewasa & Special Tests
### AS-IS JMC — fakta yang didukung
Psikologi Dewasa berjalan by appointment. Setelah pendaftaran dewasa fix, pasien memakai form data pasien dewasa yang berbeda dari artefak anak. Arsip membedakan form data baru, pemeriksaan awal klinis, rekam lanjutan, form asesmen ADHD, dan ADHD self-report scale. Psikolog dewasa dapat memakai instrumen miliknya sendiri; Psikolog menentukan analisis/hasil. Admin dilaporkan hanya membantu metadata seperti RM atau tanda tangan yang belum ada — bukan mengubah isi klinis.
### Keputusan internal SITARA
SITARA memisahkan intake dewasa dari Clinical Document. Untuk instrumen khusus, sistem menyimpan **reference/attachment + metadata + review/output milik Psikolog**; tidak ada auto-score, auto-interpret, atau reproduksi penuh sebelum rights terkonfirmasi.
### Masih memerlukan otoritas JMC
Yang masih perlu dikonfirmasi adalah mapping form klinis per konsultasi/test, siapa boleh sign versus menambah metadata, hak penyimpanan/penyalinan instrumen, access matrix, dan lifecycle final. Initial record dewasa setelah status fix sudah diperlakukan sebagai fakta operasional.
### Evidence
E-15-VN-D, E-FORM-ADULT-PSY-SET, dan E-18-VN-ADMIN-OPS. Open: O-PSY-03, O-PSY-04, dan O-CLN-03.
## F10 — WhatsApp Reminder
### Apa yang terjadi
WhatsApp adalah salah satu kanal komunikasi, bukan sumber data utama dan bukan workflow intake terpisah. **F01** menangani balasan/form awal WhatsApp yang kemudian diinput Admin menjadi Intake Submission. **F10 hanya menangani reminder appointment**.
### Target SITARA
Appointment eligible → H-1 pukul 15.45 WIB → SITARA membuat **Manual Send Worklist** + template prefilled → Admin preview, salin, dan kirim dari WhatsApp → catat **Manual Sent**, **Not Sent**, atau **Needs Follow-up**.
### Keterangan pembantu
- Target waktu dan fallback manual sudah dikunci di D-004.
- Template tidak memuat nomor RM; ia boleh berisi nama wali/pasien, layanan, tanggal, jam, dan instruksi yang relevan.
- Bila pesan tidak dapat dikirim, statusnya **Needs Follow-up**. SITARA tetap menyediakan teks yang sudah dipersonalisasi agar Admin tinggal menyalin dan mengirim manual; tidak ada retry otomatis yang diam-diam berjalan.
- Direct provider/API production adalah tahap berbeda: sistem sendiri mengirim ke kontak pasien nyata. Itu tidak diperlukan untuk V1 manual flow dan tetap gated di O-MGT-01.
- Reminder tidak mengubah appointment, attendance, package, atau pembayaran.
## F11 — Migration
### Apa yang terjadi
Migration hanya menangani pasien aktif dan jadwal aktif yang disepakati. Data dipetakan, ditinjau untuk duplikasi, direkonsiliasi, diuji melalui dry-run, lalu diimpor bertahap setelah ada acceptance.
### Target SITARA
Definisi active data → mapping → dedupe/reconciliation → dry-run → acceptance → staged import.D
### Keterangan pembantu
- Bukti Admin mendukung migrasi bertahap data aktif serta tidak ada transkripsi massal rekam medis historis.
- Arsip lama tetap controlled reference, bukan backlog import.
- Definisi pasien aktif, cut-off, field/saldo, dan signer masih IN VALIDATION pada O-ADM-04.
### Evidence
E-15-VN-M dan E-18-VN-ADMIN-OPS.
## F12 — Reporting
### Apa yang terjadi
Reporting dimulai dari kebutuhan laporan yang konkret, bukan dari permintaan “semua laporan”. Dataset, metric, audience, cadence, filter, export, dan batas PII harus jelas.
### Target SITARA
Validated reporting need → report contract → approval → controlled report/export.
### Keterangan pembantu
- Template rekap yang ada membuktikan bentuk pencatatan saat ini, bukan daftar laporan V1 yang harus dibuat seluruhnya.
- Dashboard prototype tidak sama dengan report contract final.
- Manual recap terkontrol adalah safe fallback.
- Katalog laporan dan data policy tetap OPEN pada O-ADM-05 dan O-MGT-02.
### Evidence
E-15-VN-M dan E-09-OPS-ARTIFACTS.
## F13 — Clinical Access, Ownership, Signature & Amendment
### AS-IS JMC — fakta yang didukung
Satu pasien memakai satu RM walaupun mengambil beberapa terapi. Terapis/Psikolog menulis isi klinis; Admin tidak mengubah isi catatan dan mengarsipkan/memastikan dokumen tersedia. Sumber juga menyebut praktisi dapat melihat data “sesuai kebutuhan”, tetapi tidak memberi access matrix formal. Untuk Psikologi Dewasa, Admin dilaporkan dapat membantu metadata seperti RM/tanda tangan yang belum ada, tanpa mengubah isi/analisis oleh Psikolog.
### Batas interpretasi
Pernyataan akses “bisa lihat semuanya” dan bantuan administratif pada tanda tangan **bukan** izin broad read, co-sign, atau Admin sign di SITARA. Ia adalah deskripsi praktik fisik/manual dengan scope dan audit yang belum dijelaskan.
### Keputusan internal SITARA
Access request → object-level authorization → minimum necessary access → owner-scoped **Draft** → explicit **Sign** → audit event + version lock → **Amended revision** bila ada koreksi. Admin dapat mengelola metadata operasional sesuai izin, tetapi tidak dapat menandatangani atau mengubah isi klinis.
### Masih memerlukan otoritas JMC
Matrix read lintas peran, co-sign, siapa boleh mengoreksi metadata/signature, amendment authority, retention, dan disclosure minimum. Safe fallback: deny-by-default dan owner-scoped write.
### Ringkas: mekanisme tanda tangan
<table header-row="true">
<tr>
<td>Aksi</td>
<td>Hasil state</td>
<td>Jejak yang disimpan</td>
</tr>
<tr>
<td>Save</td>
<td>Tetap Draft</td>
<td>Author, waktu perubahan, versi draft.</td>
</tr>
<tr>
<td>Sign oleh clinical owner assigned</td>
<td>Signed</td>
<td>Identitas akun, role, timestamp, versi dokumen, dan audit event.</td>
</tr>
<tr>
<td>Upload gambar tanda tangan profil</td>
<td>Tidak mengubah state</td>
<td>Aset visual opsional saja; dapat ditampilkan saat Signed bila diizinkan.</td>
</tr>
<tr>
<td>Koreksi setelah Signed</td>
<td>Amended revision → Signed baru</td>
<td>Alasan revisi, hubungan ke versi lama, dan signature baru.</td>
</tr>
</table>
### Evidence
E-10-VN, E-15-VN-D, E-18-VN-ADMIN-OPS, dan template JMC. Open: O-CLN-03 dan O-PSY-04.
## F14 — Integration, UAT & Go-Live
### Apa yang terjadi
Manual WhatsApp, test data, dan prototype internal boleh berjalan tanpa menjadi production. **Production activation** baru terjadi ketika SITARA memakai data pasien nyata sebagai record operasional, mengimpor data aktif, atau sistem langsung mengirim pesan melalui provider/API ke kontak pasien nyata.
### Target SITARA
Integration contract bila ada → feature gate/sandbox → UAT S11–S12 → defect closure → named approval untuk activation scope → go-live decision.
### Keterangan pembantu
- **Migration** = import data aktif legacy ke SITARA; **go-live** = SITARA dipakai sebagai sumber operasional oleh staf; **production WhatsApp** = sistem sendiri mengirim pesan melalui provider/API. Ketiganya bukan syarat untuk manual flow saat ini.
- UAT window sudah direncanakan, tetapi owner persetujuan untuk data nyata, migration, provider messaging, dan go-live belum final.
- Manual export/no-op, synthetic data, dan manual WhatsApp adalah fallback yang aman sebelum activation.
- Tidak ada production activation sebelum privacy, security, operational readiness, dan authority gate terpenuhi. Open: O-MGT-02, O-MGT-03, O-MGT-04.
## Template-backed, Document-assisted, dan External Instrument
> **Tiga istilah ini tidak sama.** Template-backed berarti SITARA mempunyai registry versi/provenance untuk form JMC dan hanya mengaktifkan mapping layanan yang sudah confirmed. Document-assisted berarti sistem membantu appointment, metadata, ownership, output, dan access tanpa mengambil alih pertimbangan profesional. External Instrument berarti file/instrumen pasien, referral, atau pihak ketiga diperlakukan sebagai reference/attachment yang direview profesional. Tidak satu pun istilah ini berarti auto-scoring, auto-interpretation, atau implementation selesai.
<table header-row="true">
<tr>
<td>Area artifact</td>
<td>Status bukti</td>
<td>Yang dapat dipakai sekarang</td>
<td>Yang belum boleh disimpulkan</td>
</tr>
<tr>
<td>Preliminary Anak</td>
<td>VERIFIED ARTIFACT + OPERATIONAL TRIGGER</td>
<td>Pendaftaran anak yang sudah fix wajib memiliki initial record; form pre-assessment delapan halaman, riwayat sensitif, agreement/tanda tangan wali dapat diregistrasi sebagai variant dengan provenance.</td>
<td>Consent/privacy final, field wajib, owner, scoring, serta mapping assessment/evaluation klinis khusus.</td>
</tr>
<tr>
<td>Form Psikologi Dewasa</td>
<td>VERIFIED ARTIFACT SET + OPERATIONAL TRIGGER</td>
<td>Pendaftaran dewasa yang sudah fix memakai variant data dewasa; intake dewasa, pemeriksaan awal, follow-up, dan kandidat special-test tetap tipe dokumen berbeda.</td>
<td>Mapping per layanan/test, access, signatory, rights, dan proses klinis.</td>
</tr>
<tr>
<td>TKA Daily Report</td>
<td>VERIFIED ARTIFACT</td>
<td>Struktur generik No/Tanggal/Kode/Laporan/Paraf dapat menjadi record harian template-backed; bukan SOAP.</td>
<td>Lifecycle evaluation, amendment, full read matrix, atau automation ke attendance/package.</td>
</tr>
<tr>
<td>TKA assessment-specific</td>
<td>PARTIAL</td>
<td>Form Okupasi, Wicara, Perilaku, dan Pedagogik dapat disimpan sebagai source variant/reference.</td>
<td>Form wajib/trigger, field structured, owner, dan applicability per pasien.</td>
</tr>
<tr>
<td>Evaluasi Okupasi/Wicara/Perilaku</td>
<td>CONFLICTED SOURCE</td>
<td>Registry boleh menyimpan tiga source file dan hash/provenance tanpa kehilangan fakta duplikasinya.</td>
<td>Bahwa form berjudul Okupasi sah dipakai Wicara/Perilaku. Mapping ini menunggu O-CLN-01.</td>
</tr>
<tr>
<td>Special test / external provenance</td>
<td>PARTIAL</td>
<td>Attachment/reference, metadata, reviewer, dan output milik practitioner.</td>
<td>Reproduksi penuh, penyimpanan, scoring, interpretasi, atau rights. Ini mencakup ADHD scale dan Form Evaluasi Bahasa yang memiliki provenance eksternal.</td>
</tr>
<tr>
<td>Operasi Psikologi</td>
<td>VERIFIED FACT dengan authority terbatas</td>
<td>By appointment dan current operation tanpa package dapat dimodelkan sebagai fakta operasional berkonfigurasi/manual.</td>
<td>Policy package/biaya final karena masih ada konflik sumber publik dan exception per layanan.</td>
</tr>
</table>
### Yang aman diperlakukan sebagai fakta saat ini
- Artefak asli tertentu tersedia, termasuk duplikasi file yang dapat diverifikasi.
- Registry template/version, provenance, actor, audit, dan reference/upload adalah kemampuan teknis yang aman.
- Clinical ownership, no auto-score/interpret, dan no destructive overwrite adalah boundary desain.
- Development/evidence memakai data synthetic atau de-identified.
### Yang masih berupa asumsi atau open question
- Preliminary berlaku sama untuk semua jalur.
- File di sebuah folder otomatis sah untuk layanan folder tersebut.
- Semua form dapat/harus menjadi structured form.
- Semua special test boleh disimpan atau disalin penuh ke web.
- Admin boleh memiliki full clinical read atau sign.
- Template artifact otomatis menetapkan closure, package, biaya, atau policy.
### Safe fallback saat ini
Untuk form dengan mapping confirmed, gunakan template-backed ber-versi. Untuk mapping belum confirmed, tampilkan sebagai source/reference atau pilihan manual beralasan; jangan enable structured clinical template lintas layanan. Gunakan External Instrument/reference untuk artefak pihak ketiga dan pertahankan appointment, metadata, practitioner-owned output, manual review, explicit signature, audit, dan deny-by-default.
## Decision State
### Sudah dikunci sebagai keputusan internal SITARA
- D-001: scope V1 = TKA + Biro Psikologi Anak/Dewasa.
- D-002: clean rebuild Laravel + Vue.
- D-003: web adalah kanal intake tambahan; Admin memverifikasi sebelum record operasional final.
- D-004: target reminder H-1 pukul 15.45 WIB ke satu primary guardian.
- D-005: document-assisted untuk Psikologi; tanpa auto-scoring dan auto-interpretation.
- D-006: deny-by-default, least privilege, object-level authorization, owner-scoped clinical write, audit.
- D-007: Notion sebagai product/governance truth; GitLab sebagai implementation truth.
- D-008: build freeze S10, UAT/re-UAT S11–S12, closure S13.
- D-010/D-011: data synthetic/de-identified dan production messaging/integration/migration/clinical automation tetap gated.
- D-013: state object dipisah dan registry Template Family/variant ber-versi tersedia; D-013 **tidak** menyetujui mapping klinis suatu source form ke layanan tertentu.
### Masih OPEN
- Admin/operational: O-ADM-01, O-ADM-03 sampai O-ADM-07. **O-ADM-02** (initial record setelah fix) dan **O-ADM-08** (routing rutin Admin) sudah RESOLVED oleh evidence lintas Session 1–4.
- Clinical/TKA: O-CLN-01 sampai O-CLN-03. O-CLN-01 aktif untuk memastikan mapping evaluasi Wicara/Perilaku; generic registry teknis tidak terblokir.
- Psychology: O-PSY-01 sampai O-PSY-04.
- Management/data: O-MGT-01 sampai O-MGT-04; O-MGT-01 deferred sampai direct provider/API messaging diusulkan.
- Mentor/governance: O-MEN-01.
- Internal engineering: O-INT-01 masih IN VALIDATION.
### Rancu atau conflicted yang harus dipertahankan
- Package Psikologi: praktik Admin versus katalog publik.
- Preliminary / initial record: kewajiban setelah pendaftaran fix sudah tervalidasi. Yang tidak boleh digeneralisasi adalah penggunaan form anak untuk dewasa atau mapping assessment/evaluasi/tes klinis khusus.
- Evaluasi Okupasi/Wicara/Perilaku: tiga file identik ber-header Okupasi; ini mismatch source dan bukan shared clinical template yang telah disahkan.
- Routing: batas routing operasional Admin versus recommendation klinis belum lengkap.
- Attendance/package/payment: state sudah dipisah, tetapi matrix exception belum ada.
- Read versus write: praktik fisik “sesuai kebutuhan” bukan access matrix digital; broad cross-role read belum diizinkan.
- UAT timing versus authority: S11–S12 direncanakan, signer dan go-live authority belum dikunci.
## E2E — Peta besar SITARA V1
```mermaid
flowchart TD
    A["Kontak awal: WA / telepon / walk-in / web"] --> B["F01 Intake Submission"]
    B --> C["Admin review: kelengkapan + kandidat duplikasi"]
    C --> D{"Pendaftaran sudah fix?"}
    D -- "Belum" --> E["Tetap Intake / follow-up; belum mewajibkan F02"]
    D -- "Ya" --> F["F02 Initial Record Required: variant anak / dewasa"]
    F --> G["Required → Received → Filed/Returned; bukan booking gate"]
    E --> H["F03 Routing + Service Enrollment"]
    G --> H
    H --> I{"Ada dokumen medis eksternal?"}
    I -- "Ya" --> J["External Clinical Document: Received → Linked → Awaiting Review"]
    I -- "Tidak" --> K["F04 Availability: Offered / Waiting List FIFO"]
    J --> K
    K --> L{"Offer diterima?"}
    L -- "Tidak" --> K
    L -- "Ya" --> M["Appointment Reserved"]
    M --> N{"Rule pembayaran berlaku?"}
    N -- "Ya" --> O["F05 Payment Request + Evidence"]
    O --> P{"Evidence Verified?"}
    P -- "Belum / ditolak" --> M
    P -- "Ya" --> Q["Appointment Confirmed"]
    N -- "Tidak" --> Q
    Q --> R["F10 Manual Send Worklist H-1 15.45"]
    R --> S["Admin salin/kirim WhatsApp + log outcome"]
    S --> T["Attendance: Admin atau professional assigned"]
    T --> U{"Jalur layanan"}
    U -- "TKA" --> V["F06 Assessment/Therapy → Draft → Signed"]
    U -- "Psikologi Anak" --> W["F08 Template/Instrument → Draft → Signed"]
    U -- "Psikologi Dewasa" --> X["F09 Template/Instrument → Draft → Signed"]
    V --> Y["F07 Evaluation, recommendation, closure by authority"]
    W --> Y
    X --> Y
    Y --> Z["F13 Access, signature, audit, amendment"]
    Z --> AA["F12 Reporting dari report contract"]
    AB["F11 Migration: data aktif, lane terpisah"] -. "setelah acceptance" .-> B
    AC["F14: UAT dan production activation gate"] -. "sesudah authority + readiness" .-> AA
```
## Flowcharts per Flow ID
### F01 — Multi-channel Intake & Identity Verification
```mermaid
flowchart TD
    A["Kontak WA / telepon / walk-in / web"] --> B["Intake Submission: Received"]
    B --> C["Admin input/review field variant anak atau dewasa"]
    C --> D{"Data cukup?"}
    D -- "Belum" --> E["Needs Information"]
    D -- "Ya" --> F{"Kandidat duplikasi?"}
    F -- "Ya" --> G["Duplicate Review; jangan auto-merge"]
    F -- "Tidak" --> H["Patient + Guardian diverifikasi"]
    G --> H
    H --> I{"Dokumen medis eksternal dilampirkan?"}
    I -- "Ya" --> J["Received → Linked → Awaiting Review"]
    I -- "Tidak" --> K{"RM sudah diterbitkan?"}
    J --> K
    K -- "Belum" --> L["RM pending; Admin menerbitkan manual"]
    K -- "Sudah" --> M["Hand-off ke routing"]
    L --> M
```
### F02 — Preliminary
```mermaid
flowchart TD
    A["Intake terverifikasi"] --> B{"Pendaftaran dianggap fix oleh Admin?"}
    B -- "Belum" --> C["Tetap Intake / follow-up; F02 belum wajib"]
    B -- "Ya" --> D["Initial Record Required"]
    D --> E{"Variant awal pasien"}
    E -- "Anak" --> F["Preliminary Anak"]
    E -- "Dewasa" --> G["Form data pasien dewasa"]
    F --> H["Received + provenance + actor/waktu"]
    G --> H
    H --> I["Dapat diisi sambil layanan berjalan; bukan booking gate"]
    I --> J["Berikan ke praktisi bila relevan"]
    J --> K["Filed in RM atau returned to Admin"]
    L["Assessment / evaluasi / tes khusus"] -. "mapping klinis berbeda" .-> M["O-CLN-01 / O-PSY-01 / O-PSY-03"]
```
### F03 — Routing & Service Enrollment
```mermaid
flowchart TD
    A["Intake terverifikasi"] --> B["Admin catat keluhan dan dokumen rekomendasi"]
    B --> C{"Ada rekomendasi layanan?"}
    C -- "Ya" --> D["Routing ke layanan/terapis yang direkomendasikan"]
    C -- "Tidak, meminta terapi" --> E["Arahkan ke Psikolog/dokter sesuai praktik Admin"]
    C -- "Psikologi diminta" --> F["Routing appointment Psikologi"]
    D --> G["Service Enrollment + alasan"]
    E --> G
    F --> G
    G -. "bukan diagnosis / escalation clinical open" .-> H["O-CLN-02"]
```
### F04 — Appointment & Waiting List
```mermaid
flowchart TD
    A["Service Enrollment"] --> B["Admin cek availability"]
    B --> C{"Slot tersedia?"}
    C -- "Tidak" --> D["Waiting List FIFO"]
    D --> E["Offer kandidat berikutnya saat slot tersedia"]
    E --> F["Appointment Offered"]
    C -- "Ya" --> F
    F --> G{"Offer diterima?"}
    G -- "Tidak" --> H["Catat response; kembali ke availability/waiting list"]
    G -- "Ya" --> I["Appointment Reserved"]
    I --> J{"Rule layanan mensyaratkan payment gate?"}
    J -- "Ya" --> K["Payment Request + evidence/manual review"]
    K --> L["Admin menerapkan rule dan memilih konfirmasi"]
    J -- "Tidak" --> L
    L --> M{"Admin mengonfirmasi appointment?"}
    M -- "Belum" --> I
    M -- "Ya" --> N["Appointment Confirmed"]
    N --> O["Audit offer, response, slot, actor"]
    O -. "kapasitas/collision/offer window" .-> P["O-ADM-06"]
```
### F05 — Package, Attendance & Payment
```mermaid
flowchart TD
    A["Appointment Confirmed"] --> B["Attendance Unconfirmed"]
    B --> C["Admin atau professional assigned mengonfirmasi"]
    C --> D["Present / Absent + actor + waktu"]
    A --> E{"Rule pembayaran layanan berlaku?"}
    E -- "Ya" --> F["Payment Request: Requested"]
    F --> G["Evidence Submitted"]
    G --> H["Verified / Rejected / Waived / Expired"]
    E -- "Tidak" --> I["Not Required"]
    D --> J{"Rule package memang berlaku?"}
    H --> J
    I --> J
    J -- "Ya, explicit" --> K["Package Mutation sebagai event terpisah"]
    J -- "Tidak / belum jelas" --> L["Tidak ada auto-mutasi"]
    K --> M["Audit"]
    L --> M
    M -. "nominal/deadline/refund/waiver" .-> N["O-ADM-03 / O-PSY-02"]
```
### F06 — TKA First Assessment & Therapy Session
```mermaid
flowchart TD
    A["TKA enrollment + appointment Confirmed"] --> B["Attendance oleh Admin/Terapis assigned"]
    B --> C{"Present?"}
    C -- "Tidak" --> D["Absent; jangan buat Daily Report palsu"]
    C -- "Ya" --> E{"Sesi pertama?"}
    E -- "Ya" --> F["TKA Assessment"]
    E -- "Tidak" --> G["Therapy Session"]
    F --> H["Pilih template Assessment/Daily Report"]
    G --> H
    H --> I["Clinical Document Draft oleh Terapis assigned"]
    I --> J["Explicit Signed + audit"]
    J --> K["F07 Evaluation bila relevan"]
    J -. "read/amendment tetap gated" .-> L["O-PSY-04 / O-CLN-03"]
```
### F07 — Evaluation, Recommendation & Closure
```mermaid
flowchart TD
    A["Assessment / output periodik"] --> B{"Mapping evaluasi layanan confirmed?"}
    B -- "Ya" --> C["Pilih template/version yang confirmed"]
    B -- "Belum" --> D["Simpan source/reference; jangan tampilkan form salah"]
    C --> E["Evaluation Draft oleh clinical owner"]
    D --> E
    E --> F["Explicit Signed + version audit"]
    F --> G["Recommendation / referral"]
    G --> H{"Authority menentukan outcome"}
    H -- "Continue / add service" --> I["Follow-up / enrollment berikutnya"]
    H -- "Referral / close" --> J["Closure oleh authority"]
    K["External Instrument/reference"] -. "dapat dilink; tanpa auto-score" .-> E
    D -. "mapping Wicara/Perilaku" .-> L["O-CLN-01"]
    J -. "authority/finalization" .-> M["O-CLN-02 / O-CLN-03"]
```
### F08 — Psychology Anak
```mermaid
flowchart TD
    A["Intake Anak terverifikasi"] --> B["Appointment Offered / Reserved / Confirmed"]
    B --> C{"Appointment Confirmed?"}
    C -- "Belum" --> D["Tetap Offered/Reserved; tunggu confirmation"]
    C -- "Ya" --> E["Attendance oleh Admin/Psikolog assigned"]
    E --> F["Pilih template JMC atau External Instrument"]
    F --> G["Assessment / konsultasi / test oleh Psikolog"]
    G --> H["Output Draft → Explicit Signed"]
    H --> I["Follow-up terkontrol"]
    F -. "instrumen pihak ketiga: reference, bukan auto-score" .-> J["O-PSY-03"]
    I -. "akses/finalization lintas role" .-> K["O-PSY-02 / O-PSY-04 / O-CLN-03"]
```
### F09 — Psychology Dewasa & Special Tests
```mermaid
flowchart TD
    A["Intake Dewasa terverifikasi"] --> B["Appointment Offered / Reserved / Confirmed"]
    B --> C{"Appointment Confirmed?"}
    C -- "Belum" --> D["Tetap Offered/Reserved; tunggu confirmation"]
    C -- "Ya" --> E["Attendance oleh Admin/Psikolog assigned"]
    E --> F{"Template JMC atau External Instrument?"}
    F -- "Template JMC" --> G["Pemeriksaan/konsultasi/follow-up Draft"]
    F -- "External Instrument" --> H["Received → Linked → Awaiting Review"]
    H --> I["Psikolog review dan buat hasil terpisah"]
    G --> J["Explicit Signed oleh Psikolog"]
    I --> J
    J --> K["Deny-by-default + audit"]
    K -. "rights/full access" .-> L["O-PSY-03 / O-PSY-04"]
```
### F10 — WhatsApp Reminder
```mermaid
flowchart TD
    A["Appointment eligible"] --> B["H-1 pukul 15.45 WIB"]
    B --> C["Manual Send Worklist"]
    C --> D["Template prefilled: wali, pasien, layanan, tanggal, jam"]
    D --> E["Admin preview → salin → kirim via WhatsApp"]
    E --> F{"Outcome?"}
    F -- "Terkirim" --> G["Manual Sent + waktu/actor"]
    F -- "Tidak dapat dikirim" --> H["Needs Follow-up; template tetap tersedia"]
    F -- "Belum dikirim" --> I["Not Sent"]
    G --> J["Tidak mengubah appointment, attendance, package, atau payment"]
    H --> J
    I --> J
    K["Provider/API production"] -. "fase kemudian; bukan syarat manual flow" .-> C
```
### F11 — Migration
```mermaid
flowchart TD
    A["Definisi data aktif disetujui<br>OPEN: O-ADM-04"] --> B["Mapping Patient dan schedule aktif"]
    B --> C["Deduplicate dan reconcile"]
    C --> D["Dry-run dengan legacy reference"]
    D --> E{"Signer menerima rekonsiliasi?"}
    E -- "Belum" --> F["Perbaiki mapping / carry forward"]
    E -- "Sudah" --> G["Staged active-data import"]
    G --> H["Tanpa historical RM bulk transcription"]
```
### F12 — Reporting
```mermaid
flowchart TD
    A["Kebutuhan laporan tervalidasi"] --> B["Definisikan dataset, metric, filter, audience, cadence, export"]
    B --> C{"Batas PII dan data policy jelas?<br>OPEN: O-MGT-02"}
    C -- "Belum" --> D["Manual recap terkontrol / defer report final"]
    C -- "Sudah" --> E["Approval terhadap report contract<br>OPEN: O-ADM-05"]
    E --> F["Controlled report / export"]
    F --> G["Audit akses dan retention"]
```
### F13 — Clinical Access, Ownership & Amendment
```mermaid
flowchart TD
    A["Role meminta clinical object"] --> B["Object-level authorization check"]
    B --> C{"Owner atau explicit case access?"}
    C -- "Tidak" --> D["Deny-by-default"]
    C -- "Ya" --> E["Minimum necessary read / owner-scoped Draft write"]
    E --> F["Clinical owner memilih Sign secara eksplisit"]
    F --> G["Simpan signer, role, waktu, document version, audit"]
    G --> H["Signed version terkunci"]
    H --> I{"Perlu koreksi?"}
    I -- "Tidak" --> J["Tetap signed + auditable"]
    I -- "Ya" --> K["Amended revision Draft"]
    K --> L["Sign ulang; versi lama tidak ditimpa"]
    M["Visual signature profil opsional"] -. "bukan bukti tunggal / tidak auto-stamp saat save" .-> F
```
### F14 — Integration, UAT & Go-Live
```mermaid
flowchart TD
    A["Prototype: synthetic data + manual WhatsApp"] --> B["UAT / re-UAT S11-S12"]
    B --> C{"Scope activation jelas?"}
    C -- "Belum" --> D["Tetap manual/test; jangan klaim production"]
    C -- "Ya" --> E["Feature gate + test/security/privacy checks"]
    E --> F{"Authority menyetujui scope?"}
    F -- "Belum" --> G["Tahan activation; defect/requirement ditutup"]
    F -- "Ya" --> H{"Scope yang diaktifkan"}
    H -- "Data nyata / migration" --> I["Operational record activation"]
    H -- "Provider WhatsApp" --> J["Direct production messaging"]
    I --> K["Go-live decision oleh authority"]
    J --> K
    K -. "signer/threshold" .-> L["O-MGT-02 / O-MGT-03 / O-MGT-04"]
```
## Traceability Note
Diagram dan keterangan di halaman ini adalah explanatory view dari kontrak flow canonical. Status pertanyaan tetap dimiliki Validation Register, keputusan tetap dimiliki Decision Register, dan bukti implementasi tetap harus berasal dari GitLab.
## Addendum S04 — Peta E2E Layanan, Form, Role & Logical Data Model
> **Tujuan addendum:** membuat jalur layanan, nama dokumen, role, state, dan kandidat data table terbaca sebagai satu sistem. Ini adalah **logical model candidate** untuk membantu ERD/API/UX/QA; bukan physical schema final, izin menyimpan PII nyata, atau izin mendigitalisasi instrumen eksternal penuh.
<callout icon="📬" color="blue_bg">
	**Single channel yang berlaku:** seluruh gap operasional maupun teknis-klinis dikirim dalam satu packet kepada Admin JMC. Admin mengoordinasikan jawaban Dokter/Psikolog/Terapis/management internal. Lihat D-014 dan packet S04; tim tidak mengirim pertanyaan paralel ke tenaga kesehatan.
</callout>
## E2E: intake sampai dokumen, hasil, dan closure
```mermaid
flowchart TD
    A["Kontak masuk<br>WA / telepon / walk-in / web"] --> B["Intake Submission<br>intake_submissions"]
    B --> C["Admin: informasi cukup?<br>duplicate review"]
    C --> D["Patient + Guardian<br>patients / guardians / patient_guardians"]
    D --> E["RM pending atau issued<br>rm_records"]
    E --> F["Pendaftaran fix<br>Initial record required"]
    F --> G["Initial record received/filed<br>intake_documents"]
    G --> H["Routing manual Admin<br>service_enrollments"]
    H --> I["Appointment atau waiting list<br>appointments / waiting_list_entries"]
    I --> J["Payment Request bila diperlukan<br>payment_requests / payment_evidence"]
    I --> K["Attendance<br>attendance_records"]
    K --> L{"Layanan"}
    L --> M["TKA<br>assessment → session / daily report → evaluation"]
    L --> N["Psikologi Anak<br>preliminary → assessment → hasil"]
    L --> O["Psikologi Dewasa<br>biodata → pemeriksaan awal → konsultasi / special reference"]
    M --> P["Clinical document<br>draft → signed → amended revision"]
    N --> P
    O --> P
    P --> Q["Recommendation / referral / closure candidate<br>care_recommendations / closure_events"]
    P --> R["Audit + minimum-access control<br>audit_events / case access"]
    J -. "tidak mengubah appointment/attendance/package otomatis" .-> I
    Q -. "closure harus authority-gated" .-> H
```
**Batas state yang tidak boleh dilanggar:**
- Intake submission tidak otomatis menciptakan Patient, RM, enrollment, appointment, atau tagihan.
- Payment Request/Evidence, Attendance, dan Package Ledger adalah objek berbeda; jangan menjadikan bukti bayar atau kehadiran sebagai side effect otomatis.
- Dokumen klinis selalu Draft → Signed → Amended revision; Admin dapat mengelola administrasi, tetapi tidak menandatangani atau mengubah konten klinis.
- Recommendation/referral/closure tidak otomatis mengakhiri seluruh terapi/pasien. Ia membutuhkan authority dan reason per enrollment.
- External document/instrument menggunakan Received → Linked → Awaiting Review → Reviewed/Not Used; tidak menjadi diagnosis, auto-score, atau auto-route.
## Service → form/document → role → status mapping
<table header-row="true">
<tr>
<td>Layanan / tahap</td>
<td>Dokumen sumber yang diterima</td>
<td>Role & handoff canonical</td>
<td>Logical record/table candidate</td>
<td>Status digitalisasi</td>
</tr>
<tr>
<td>Intake Anak</td>
<td>Formulir Preliminary Sebelum Assessment</td>
<td>Wali mengisi; Admin verifikasi/file; Praktisi menerima saat diperlukan</td>
<td>intake_submissions, patients, guardians, patient_guardians, rm_records, intake_documents, consent_records candidate</td>
<td>Variant anak terkonfirmasi. Field wajib, legal consent, retention: O-ADM-07.</td>
</tr>
<tr>
<td>Intake Dewasa</td>
<td>Form Biodata Pasien Baru Psikolog Dewasa</td>
<td>Pasien/penanggung jawab mengisi; Admin verifikasi/file</td>
<td>intake_submissions, patients, rm_records, intake_documents, consent_records candidate</td>
<td>Variant dewasa terkonfirmasi. Jangan copy field sensitif tanpa minimisation/consent decision.</td>
</tr>
<tr>
<td>Routing & enrollment</td>
<td>Keluhan/permintaan/surat rekomendasi atau dokumen eksternal</td>
<td>Admin melakukan routing operasional; professional mereview bila membutuhkan judgment klinis</td>
<td>routing_decisions candidate, service_enrollments, external_documents, document_reviews</td>
<td>Routing rutin Admin terkonfirmasi; no auto-referral/validity rule. O-CLN-02 untuk authority outcome.</td>
</tr>
<tr>
<td>Appointment, queue, payment</td>
<td>Jadwal, bukti pembayaran, daftar tunggu, reminder manual</td>
<td>Admin menawarkan/konfirmasi/promosi dan mencatat evidence</td>
<td>appointments, appointment_assignments, waiting_list_entries, attendance_records, payment_requests, payment_evidence, reminder_worklist_entries</td>
<td>State baseline aman. Capacity/collision/money exception: O-ADM-03/O-ADM-06.</td>
</tr>
<tr>
<td>TKA — semua layanan</td>
<td>Laporan Terapi Harian (source identik pada 4 folder)</td>
<td>Terapis assigned membuat draft; clinical owner sign; Admin file/handoff seperlunya</td>
<td>clinical_document_templates, template_versions, clinical_documents, clinical_document_versions, document_signatures, audit_events</td>
<td>Template Family + signature/audit dapat dibangun. Trigger/format field final tetap di clinical mapping.</td>
</tr>
<tr>
<td>TKA Okupasi</td>
<td>Form Assessment Terapi Okupasi; Form Evaluasi Terapi</td>
<td>Terapis Okupasi membuat assessment/session/evaluation sesuai authority</td>
<td>service_enrollments, clinical_documents, care_recommendations, closure_events candidate</td>
<td>Source ada. Trigger evaluasi/closure/read policy: O-CLN-02/O-CLN-03.</td>
</tr>
<tr>
<td>TKA Wicara</td>
<td>Form Assessment Terapi Wicara; Form Tes Artikulasi; Form Evaluasi Terapi yang source-nya mismatch; Form Evaluasi Bahasa dari sumber eksternal</td>
<td>Terapis Wicara owner clinical; special test dapat reference/document-assisted</td>
<td>clinical_documents, external_instruments, external_documents, document_reviews</td>
<td>Assessment dapat Template Family. Mapping evaluasi O-CLN-01; rights/reproduction Form Evaluasi Bahasa O-PSY-03.</td>
</tr>
<tr>
<td>TKA Perilaku</td>
<td>Form Assessment Terapi Perilaku; Form Evaluasi Terapi yang source-nya mismatch</td>
<td>Terapis Perilaku owner clinical</td>
<td>clinical_documents, care_recommendations, closure_events candidate</td>
<td>Assessment candidate. Evaluation binding tetap O-CLN-01, jangan dipaksakan dari file Okupasi.</td>
</tr>
<tr>
<td>TKA Pedagogik</td>
<td>Format Assessment Pedagogik; Format Evaluasi Pedagogik</td>
<td>Terapis/pendidik Pedagogik owner assessment/evaluation sesuai policy</td>
<td>clinical_documents, care_recommendations, closure_events candidate</td>
<td>Source service-specific ada. Trigger/closure/sign/read tetap authority-gated.</td>
</tr>
<tr>
<td>Psikologi Anak</td>
<td>Form Preliminary Anak; Form Assessment Psikolog Anak; Form Hasil Assessment Psikolog Anak</td>
<td>Wali/pasien → Admin file → Psikolog Anak draft/sign hasil; Admin tidak menulis hasil klinis</td>
<td>intake_documents, clinical_documents, document_signatures, care_recommendations, external_documents</td>
<td>Template-backed baseline. Lifecycle/outcome/follow-up/closure: O-PSY-01.</td>
</tr>
<tr>
<td>Psikologi Dewasa — konsultasi</td>
<td>Form Biodata; Form Pemeriksaan Awal; Lanjutan Konsultasi Psikolog Dewasa</td>
<td>Pasien/Admin → Psikolog Dewasa owner pemeriksaan/konsultasi dan signature</td>
<td>intake_documents, clinical_documents, clinical_document_versions, document_signatures</td>
<td>Template-backed/document-assisted. No-package operation is fallback until O-PSY-02.</td>
</tr>
<tr>
<td>Psikologi Dewasa — ADHD / special</td>
<td>Form Asesmen Psikologis ADHD Dewasa; ADHD Self Report Scale versi Indonesia</td>
<td>Psikolog owner penggunaan, analisis, dan output; Admin hanya operational/file handling minimum</td>
<td>external_instruments, external_documents, document_reviews, clinical_documents</td>
<td>Reference/attachment only sampai rights, storage, UI reproduction, scoring, output owner dikunci di O-PSY-03.</td>
</tr>
</table>
## Kandidat physical data tables — dibangun bertahap setelah ERD review
<table header-row="true">
<tr>
<td>Table family</td>
<td>Entitas kandidat</td>
<td>Fungsi & relasi inti</td>
<td>Safety / unresolved rule</td>
</tr>
<tr>
<td>Identity & access</td>
<td>users, roles, user_roles, staff_profiles, case_team_assignments</td>
<td>Akun, role, staff, akses minimum ke kasus/enrollment/dokumen</td>
<td>Deny-by-default; full cross-role read tetap O-PSY-04/O-CLN-03.</td>
</tr>
<tr>
<td>Patient & RM</td>
<td>patients, guardians, patient_guardians, rm_records, identity_verification_reviews, duplicate_review_cases</td>
<td>Person, wali, relasi, RM pending/issued, review duplicate/match/re-register</td>
<td>No auto-merge. Threshold legacy match/re-register: O-ADM-01.</td>
</tr>
<tr>
<td>Intake & consent</td>
<td>intake_submissions, intake_field_values candidate, intake_documents, consent_records candidate</td>
<td>Source channel, variant anak/dewasa, initial record required/received/filed, artifact</td>
<td>Store only approved minimum field; consent/legal/retention O-ADM-07/O-MGT-02.</td>
</tr>
<tr>
<td>Service & schedule</td>
<td>service_catalog, service_enrollments, appointments, appointment_assignments, availability_rules candidate, waiting_list_entries</td>
<td>Service, patient enrollment, practitioner/slot, offer/reserve/confirm, wait queue</td>
<td>Capacity/collision/FIFO exception manual/configurable sampai O-ADM-06.</td>
</tr>
<tr>
<td>Attendance & money</td>
<td>attendance_records, payment_requests, payment_evidence, package_contracts, package_ledger_entries, exception_decisions candidate</td>
<td>Kehadiran, request/evidence/verifikasi, package ledger, exception/waiver reason</td>
<td>No automatic debit/forfeit/refund; O-ADM-03 and O-PSY-02.</td>
</tr>
<tr>
<td>Clinical template/doc</td>
<td>clinical_document_templates, template_versions, clinical_documents, clinical_document_versions, document_signatures</td>
<td>Template family/version, case document, immutable signed version, amendment/sign audit</td>
<td>Owner write/sign only; special clinical mapping and co-sign/read O-CLN-01/03 and O-PSY-01.</td>
</tr>
<tr>
<td>External file/instrument</td>
<td>file_objects candidate, external_documents, external_instruments, document_reviews, instrument_usage candidate</td>
<td>Original file/ref, source/provenance, link case, professional review, result link</td>
<td>Rights check first; no full reproduction/auto-score/auto-interpret. O-PSY-03.</td>
</tr>
<tr>
<td>Outcome & closure</td>
<td>care_recommendations, referral_handoffs candidate, closure_events, closure_reasons candidate</td>
<td>Professional recommendation, operational handoff, closure reason/authority per enrollment</td>
<td>No global auto-closure. Authority O-CLN-02/O-PSY-01.</td>
</tr>
<tr>
<td>Governance & integration</td>
<td>audit_events, access_events candidate, reminder_worklist_entries, import_batches, import_rows, report_definitions, report_runs</td>
<td>Audit, manual reminder outcome, staged import, report contract/execution</td>
<td>Real migration/integration/production only after owner/signer; O-ADM-04/05/O-MGT-02/03/04.</td>
</tr>
</table>
## Status sumber dan open question kritis
- **Terverifikasi sebagai artifact:** form-form yang disebut di atas diterima dan dapat dipetakan sebagai source/template candidate; kehadiran file tidak sama dengan form canonical yang aktif atau izin digitalisasi penuh.
- **Mismatched source:** Form Evaluasi Terapi di folder Wicara/Perilaku identik dengan header Okupasi. Ini bukan typo yang boleh diperbaiki sendiri; jawabannya melalui Admin JMC ke owner TKA pada O-CLN-01.
- **External/right-restricted candidate:** ADHD Self Report Scale dan Form Evaluasi Bahasa tidak boleh direproduksi sebagai UI atau di-auto-score tanpa keputusan rights/clinical pada O-PSY-03.
- **Internal yang sudah diputuskan:** state separation, explicit signature, manual WhatsApp worklist, no-auto merge, synthetic evidence, dan no clinical auto-score.
- **Paket penutupan:** pertanyaan yang tersisa tidak perlu dipisah ke banyak pihak; gunakan <mention-page url="https://app.notion.com/p/a833179f7dbf832ca6c281d1b0a5e8d1"/>.
## Handoff ke engineering, UX, dan QA
- **Mugni:** jadikan tabel di atas input ERD/data dictionary/API contract. Tabel/kolom baru wajib menyebut source/status/Validation ID bila belum final.
- **Darrel:** tunjukkan sumber form sebagai Template-backed, Reference, atau External Instrument; jangan gunakan UI yang menyiratkan scoring/closure otomatis.
- **Raihan:** test state, negative authorization, side-effect prohibition, provenance/version/signature, dan fallback manual—bukan hanya happy path.
- **Lead:** setelah respons Admin masuk, update Validation/Decision lalu keluarkan delta pada Flow, ERD/API, UX, QA, dan Issue; silence tetap fallback, bukan approval.
</content>
</page>
