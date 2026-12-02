# JMC Business Workflow Draft — TASK 001

Tanggal: 2026-10-22. **DRAFT; bukan SOP klinis yang disahkan; tidak diimplementasikan.** Basis terbaru adalah instruksi stakeholder pada TASK 001, dibandingkan source dan snapshot requirement lama. Label CONFIRMED BY STAKEHOLDER DISCUSSION berarti dinyatakan dalam diskusi yang diberikan user, bukan sign-off formal JMC atau perubahan status FR canonical.

## 1. Label otoritas

- **CONFIRMED BY STAKEHOLDER DISCUSSION:** fakta/alur yang disebut eksplisit dalam instruksi terbaru.
- **PROPOSED DESIGN:** rancangan teknis untuk direview; bukan schema, permission, atau transition yang telah disetujui.
- **REQUIRES FORMAL JMC APPROVAL:** keputusan yang belum boleh ditegakkan sebagai aturan klinis.

Aktor internal: Admin Pendaftaran, Psikolog, Terapis, Kepala Poli, Petugas Poli Tujuan. Pasien tidak memiliki login atau dashboard. Portal/public intake baru tidak diasumsikan diotorisasi oleh dokumen ini.

## 2. Alur yang dibahas

| Tahap | Tanggung jawab dan hasil yang dibahas | Label |
| --- | --- | --- |
| Pendaftaran | Admin mendaftarkan pasien dan memeriksa identitas; pasien tetap satu identitas lintas layanan | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Preliminary | Setiap pasien baru harus melengkapi Preliminary; Admin mengecek kelengkapan administratif | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Review awal | Admin meninjau jawaban, riwayat dan informasi relevan untuk menentukan jalur awal | CONFIRMED BY STAKEHOLDER DISCUSSION; batas field perlu approval |
| Jalur awal | Psikolog; TKA Okupasi, Wicara, Pedagogik, Perilaku | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Kriteria awal | Belum ada SOP tertulis yang terkonfirmasi; jangan menebak diagnosis, threshold, atau rekomendasi otomatis | REQUIRES FORMAL JMC APPROVAL |
| Assessment | Praktisi ditugaskan melakukan assessment dan dapat merekomendasikan tambahan layanan | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Recommendation | Wajib ada temuan konkret, assessment reference, dan alasan terdokumentasi | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Approval | Referral internal memerlukan Kepala Poli; Kepala Poli asal/tujuan belum pasti | CONFIRMED BY STAKEHOLDER DISCUSSION / REQUIRES FORMAL JMC APPROVAL untuk authority |
| Rejection | Tidak menghasilkan layanan tujuan aktif | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Approval effect | Referral approved menjadi eligible untuk scheduling | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Notification | Approval otomatis membuat notifikasi Admin untuk review/penyesuaian jadwal | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Scheduling tujuan | Poli tujuan bertanggung jawab menjadwalkan layanan tambahan; appointment lama tidak diam-diam berubah/dibatalkan | CONFIRMED BY STAKEHOLDER DISCUSSION |
| Konflik | Sistem mendeteksi/menandai potensi konflik; aturan penyelesaiannya belum lengkap | CONFIRMED BY STAKEHOLDER DISCUSSION / REQUIRES FORMAL JMC APPROVAL untuk detail |
| Multi-service | Layanan asal bisa tetap aktif bersama layanan baru; masing-masing punya jadwal dan catatan sendiri | CONFIRMED BY STAKEHOLDER DISCUSSION |

Contoh rekomendasi Okupasi → Wicara, Okupasi → Psikolog, Psikolog → Okupasi, Wicara → Pedagogik, Perilaku → Psikolog adalah contoh kemungkinan, bukan matriks clinical eligibility atau larangan terhadap arah lainnya.

## 3. Rekonsiliasi wajib dengan dokumen lama

Dokumen `docs/design/patient-identity-intake.md`, requirement R02.4 dan snapshot F02 menyatakan Preliminary/initial record wajib setelah pendaftaran fix, dapat dilengkapi sambil layanan berjalan, dan bukan booking gate. Instruksi terbaru menyebut Preliminary sebelum pengecekan dan penentuan jalur. Harus diputuskan apakah ini hanya urutan normal operasional atau hard gate baru, serta apakah ada exception. Draft ini tidak diam-diam membatalkan kontrak lama.

Snapshot lama juga memisahkan Intake Submission dari Patient/RM final yang diverifikasi, mendukung varian anak/dewasa, dan mencatat routine routing manual Admin sudah resolved (O-ADM-08). Istilah baru “Admin registers a new patient” perlu dipetakan ke langkah draft/verification/final identity yang sama tanpa membuat dua identitas. Review field anak/dewasa/guardian, matching dan consent tetap terbuka (O-ADM-01/07).

Peran Admin meninjau riwayat untuk routing bukan izin membaca seluruh rekam klinis. Field minimum yang diperlukan dan cara eskalasi ke praktisi harus disahkan. Konflik pemetaan form Okupasi/Wicara/Perilaku pada dokumen lama juga tidak diselesaikan hanya dari contoh referral terbaru.

## 4. PROPOSED DESIGN — alur operasional aman untuk review

1. Admin memulai pendaftaran, menelusuri identitas yang sudah ada, dan melakukan verification/duplicate review sesuai kontrak yang kelak disahkan. Jangan auto-merge atau menciptakan RM tambahan hanya karena beberapa layanan dipilih.
2. Preliminary dikumpulkan dengan variant/version/provenance yang disetujui. Tampilkan completeness; jangan menciptakan aturan hard-block booking yang belum disepakati.
3. Admin mencatat pilihan layanan awal dan alasan administratif/evidence yang boleh diakses. Bila perlu keputusan klinis, lakukan eskalasi manual ke pihak berwenang. Tidak ada automatic clinical routing.
4. Buat/link enrollment dan practitioner assignment hanya melalui action yang sah. Assessment tersimpan pada konteks layanan dan praktisi yang berwenang.
5. Recommendation mencatat asal, layanan tujuan, findings, supporting assessment/version dan reason. Draft recommendation belum memberi akses layanan tujuan atau membuat appointment.
6. Submit referral ke antrean review Kepala Poli yang ditentukan policy. Sistem menolak approve/reject oleh actor tanpa authority; delegation dan self-approval tetap perlu keputusan.
7. Rejection mencatat decision/reason dan tidak menciptakan layanan tujuan aktif. Tidak ada penghapusan histori recommendation atau perubahan layanan asal.
8. Approval dicatat sebagai keputusan teraudit dan membuat referral eligible untuk scheduling. Eligibility bukan appointment confirmed, bukan pembatalan jadwal lama, dan belum menetapkan kapan enrollment tujuan menjadi aktif.
9. Setelah commit approval, buat notification Admin dan work item scheduling poli tujuan. Mekanisme transaction/outbox/idempotency adalah usulan teknis agar rollback tidak menimbulkan notification palsu dan retry tidak menggandakan aktivitas.
10. Petugas poli tujuan meninjau ketersediaan dan konflik lintas layanan sebelum menambahkan appointment. Jadwal lama hanya berubah lewat tindakan eksplisit yang diotorisasi, dengan reason, before/after, actor dan waktu.
11. Satu patient timeline menampilkan enrollment, appointment, assessment dan referral yang boleh dilihat actor; masing-masing layanan tetap mempertahankan record dan lifecycle sendiri.

## 5. PROPOSED DESIGN — invariants data

- Satu patient identity/RM dapat memiliki beberapa Service Enrollment, bukan satu mutable `current_service_id` yang menimpa layanan sebelumnya.
- Appointment, assessment, therapy session dan referral membawa konteks enrollment dan practitioner/department sesuai kontrak yang disahkan.
- Referral mengacu ke evidence yang dapat dilacak; perubahan assessment setelah submit tidak diam-diam mengubah dasar keputusan. Pilihan snapshot/version/revision perlu review.
- Approve/reject memerlukan authorization server-side dan kontrol concurrent transition. Request retry atau dua reviewer tidak boleh menghasilkan dua keputusan final bertentangan.
- Rejected/pending referral tidak boleh menciptakan layanan tujuan aktif. Aturan reapply/reopen/withdraw/addendum dan duplicate referral masih perlu approval.
- Event notification dan scheduling memakai ID/domain record yang sama dengan dashboard. Tidak ada database pasien per role atau localStorage sebagai sumber kebenaran.
- Notifikasi Admin cukup memuat metadata operasional minimum; detail clinical findings tidak disebar ke penerima yang belum berhak.
- Audit clinical harus melacak actor, time, object/enrollment/patient scope yang diperlukan, action, result, reason dan versi; tanpa menyalin seluruh data sensitif ke log.

Ini adalah konsep tambahan untuk direkonsiliasi ke ERD/dictionary yang sudah ada, bukan nama tabel final atau instruksi membuat migrasi baru. Jangan membuat tabel User/Patient/Guardian duplikat.

## 6. REQUIRES FORMAL JMC APPROVAL — decision register draft

| ID lokal TASK 001 | Pertanyaan keputusan | Bukti penutupan yang diperlukan |
| --- | --- | --- |
| JMC-01 | Kepala Poli asal, tujuan, atau keduanya yang approve? Delegasi, absence, self-approval, override? | Matriks authority dan contoh authorized/denied scenarios yang ditandatangani |
| JMC-02 | Preliminary harus lengkap pada tahap apa; variant/field/consent/guardian; exception? | Kontrak trigger/field/version yang merekonsiliasi R02.4/F02 dan O-ADM-07 |
| JMC-03 | Field medical history/assessment apa yang boleh dibaca Admin dan tiap profesi? | Matriks role/object/action/field/poli/assignment, termasuk denial |
| JMC-04 | Katalog layanan/poli/profesi dan mapping Pedagogik serta instrumen/form? | Katalog serta otoritas klinis yang menyetujui penggunaannya |
| JMC-05 | Evidence minimum recommendation; lifecycle amendment/reject/reopen/withdraw; kapan tujuan aktif? | State table + evidence/version contract dan contoh kasus |
| JMC-06 | Batas review/penyesuaian Admin vs hak scheduling poli tujuan? | RACI, appointment ownership dan confirmation/reschedule rules |
| JMC-07 | Konflik patient/practitioner/room, durasi/buffer/timezone, warning vs block dan override? | Conflict matrix serta acceptance examples, tanpa silent overwrite |
| JMC-08 | Notification audience/channel/read/ack/escalation/retention? | Notification contract dan minimisasi payload |
| JMC-09 | Retensi, correction/deletion, consent/privacy, UAT/go-live signer? | Policy dan approval review untuk revision tertentu |

ID di atas adalah label pertanyaan audit lokal, bukan pengganti ID FR/validation canonical. Konfirmasi peran penandatangan harus diberikan JMC; penyebutan jabatan pada diskusi tidak otomatis memberi authority.

## 7. Acceptance scenarios yang diusulkan, belum dieksekusi

- Satu pasien punya Okupasi aktif; approval tambahan Wicara tidak menutup/mengubah jadwal atau catatan Okupasi.
- Referral tanpa findings/evidence/reason tidak dapat disubmit setelah kontrak validasi disetujui.
- Actor yang tidak berwenang gagal approve; rejection tidak menghasilkan active destination service.
- Approval menghasilkan satu notification/work item logis walau request/job diulang; rollback tidak mengirim notification.
- Konflik appointment lintas layanan ditandai dan jadwal lama tidak berubah diam-diam; concurrent booking tidak menghasilkan double-booking sesuai aturan disahkan.
- User poli lain dan Admin dengan field scope terbatas tidak membaca clinical content yang tidak diizinkan.
- Tidak ada patient login/dashboard; identitas pasien dipisahkan dari akun staf.

Tidak ada test klinis atau implementation PASS dari skenario ini. **Next step: review keputusan dan approval dokumen; implementasi NO-GO.** Lihat [audit](../audits/task-001-codebase-audit.md) dan [rencana fase](../plans/next-development-phases.md).
