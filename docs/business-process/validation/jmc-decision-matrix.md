# JMC Stakeholder Decision Matrix

Tanggal: 2026-10-22. TASK 003 — paket DRAFT untuk validasi stakeholder, **bukan persetujuan klinis atau izin implementasi**. Tidak ada workshop/sign-off yang diklaim telah berlangsung.

Sumber: [register TASK 002](../jmc-decision-register.md), [rules](../jmc-business-rules.md), [traceability](../jmc-requirements-traceability.md), dan audit TASK 001. Semua 17 ID dipertahankan. Fakta diskusi berbeda dari SOP formal. Alternatif berikut bukan keputusan. Status yang tersedia: OPEN, PROPOSED, APPROVED, REJECTED; seluruh keputusan saat ini **OPEN**. Usulan parsial tidak menutup pertanyaan.

## JMC-DEC-01

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Approver referral: Kepala Poli asal, tujuan, keduanya; delegasi/absence/self-approval? |
| Fakta diketahui / evidence | JMC-01; O-CLN-03 terkait, bukan jawaban; BPMN 04/05/06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Kepala asal; Kepala tujuan; dua tahap dengan delegasi terbatas. |
| Implikasi operasional | Satu tahap lebih singkat; dua tahap menambah antrean. Tentukan pengganti, konflik kepentingan, dan larangan self-approval. |
| Implikasi keamanan/privacy | Akses reviewer dibatasi kasus referral dan evidence relevan; delegasi harus berbatas waktu. |
| Stakeholder konsultasi yang disarankan | Operasional, Kepala Poli asal/tujuan, privacy, manajemen; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Belum ada bukti untuk memilih asal atau tujuan. Pertahankan blok approval sampai authority disahkan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Authority matrix + approved/rejected/unauthorized examples. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-02

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Kapan Preliminary wajib lengkap terhadap fix/routing/booking; exception? |
| Fakta diketahui / evidence | JMC-02; R02.4/F02; O-ADM-02 resolved tidak dibatalkan; BPMN 01/02. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Lengkap sebelum routing; kelengkapan bertahap dengan batas yang eksplisit; pengecualian terotorisasi. |
| Implikasi operasional | Rekonsiliasi R02.4/F02 yang bukan booking gate; jangan menjadikan mandatory form sebagai larangan booking universal. |
| Implikasi keamanan/privacy | Tandai versi, field kosong dan koreksi; batasi alasan exception agar tidak memuat informasi berlebihan. |
| Stakeholder konsultasi yang disarankan | Admin, operasional, praktisi, pemilik form; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: semua pasien baru melengkapi Preliminary. Timing dan exception belum dapat ditetapkan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Rekonsiliasi trigger baru dengan bukan booking gate. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-03

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Siapa boleh melihat tiap field Preliminary dan medical history, lintas poli/profesi? |
| Fakta diketahui / evidence | JMC-03; O-PSY-04/O-CLN-03; BPMN 01–06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Akses per field/poli/assignment; ringkasan administratif; akses lintas poli melalui permintaan beralasan. |
| Implikasi operasional | Admin memerlukan informasi relevan untuk routing; reviewer membutuhkan evidence sesuai kasus, bukan seluruh rekam medis. |
| Implikasi keamanan/privacy | Minimum disclosure, default deny, audit akses dan pembatasan ekspor; emergency access memerlukan kebijakan tersendiri. |
| Stakeholder konsultasi yang disarankan | Privacy/rekam medis, praktisi, Admin, security; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Usulan berbukti R07.3: pisahkan metadata Admin dari isi klinis. Field dan cakupan konkret tetap OPEN. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Role/object/field/poli/assignment matrix. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-04

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Variant anak/dewasa, guardian authority, matching/RM, field wajib dan consent? |
| Fakta diketahui / evidence | JMC-02; O-ADM-01/O-ADM-07; BPMN 01. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Form anak/dewasa terpisah atau satu form berversi dengan varian; verifikasi wali dan matching manual. |
| Implikasi operasional | Sahkan field wajib, penerbitan RM, koreksi dan consent dari sumber JMC; jangan otomatis menggabungkan identitas. |
| Implikasi keamanan/privacy | Verifikasi kewenangan wali, minimisasi identitas dan pencatatan consent tanpa membuat ambang usia sendiri. |
| Stakeholder konsultasi yang disarankan | Admin, rekam medis/privacy, pemilik form, operasional; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: identitas pasien lintas layanan dan verifikasi duplikat manual; detail field/consent belum tersedia. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Field/identity/consent matrix dan contoh sintetis. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-05

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Katalog resmi layanan/poli/profesi dan actual forms, termasuk Pedagogik? |
| Fakta diketahui / evidence | JMC-04; O-CLN-01 dan konflik R08.3 vs D-013; BPMN 02/03/06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Katalog layanan/poli/profesi terpisah dengan relasi; form spesifik layanan atau template bersama hanya bila disahkan. |
| Implikasi operasional | Validasi Psikolog dan empat TKA; rekonsiliasi konflik R08.3 vs D-013 dan kualifikasi Pedagogik. |
| Implikasi keamanan/privacy | Hak instrumen dan profesi menentukan akses serta siapa boleh mendokumentasikan dan menandatangani. |
| Stakeholder konsultasi yang disarankan | Kepala Poli, psikolog, wakil empat TKA, pemilik instrumen; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Lima tujuan dibahas stakeholder; kode katalog, profesi dan form aktual belum disahkan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Katalog & form provenance/version; akses sumber yang sah. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-06

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Assessment/sign/amend, evidence minimum, versi referensi, practitioner assignment? |
| Fakta diketahui / evidence | JMC-05; O-CLN-03/O-PSY-01/03; BPMN 03/04. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Draft–signed–amended dengan versi; review kedua bila JMC mensyaratkan; evidence minimum per instrumen. |
| Implikasi operasional | Tentukan assignment, finalisasi dan koreksi; prasyarat TKA tidak otomatis berlaku pada Psikologi. |
| Implikasi keamanan/privacy | Penulis sah saja mengubah/menandatangani; signed record tidak ditimpa, referensi assessment stabil. |
| Stakeholder konsultasi yang disarankan | Psikolog, terapis, Kepala Poli, rekam medis; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: temuan/observasi/rekomendasi dan sumber assessment terdokumentasi. Kontrak signing tetap OPEN. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Clinical document contract dan authority per instrumen. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-07

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Siapa boleh modify/cancel/reschedule appointment lama, dengan kondisi apa? |
| Fakta diketahui / evidence | JMC-06/07; R05.3; O-ADM-03; BPMN 05/06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Scheduler mengubah dalam poli; Admin meminta perubahan; approval tambahan untuk pembatalan tertentu. |
| Implikasi operasional | Pisahkan mengusulkan, menyetujui dan mengeksekusi; tentukan pemberitahuan serta reason perubahan. |
| Implikasi keamanan/privacy | Audit before/after, aktor dan alasan; koordinasi Admin bukan izin mengedit seluruh appointment. |
| Stakeholder konsultasi yang disarankan | Admin, scheduler tujuan, operasional, Kepala Poli; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: appointment lama dipertahankan kecuali perubahan eksplisit oleh pihak berwenang; siapa berwenang belum diputuskan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Action/role scope, reason, approval dan audit change examples. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-08

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Bagaimana konflik patient/practitioner/room diselesaikan; durasi/buffer/timezone; block/warning/override? |
| Fakta diketahui / evidence | JMC-07; O-ADM-06; BPMN 05. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Hard block; warning dengan override berizin; kombinasi per resource/jenis konflik. |
| Implikasi operasional | Sahkan interval, durasi, buffer, timezone dan patient/practitioner/room; uji dua pemesan bersamaan. |
| Implikasi keamanan/privacy | Override tidak boleh menjadi bypass akses; audit alasan dan minimalkan informasi pasien lain pada pesan konflik. |
| Stakeholder konsultasi yang disarankan | Scheduler, Admin, operasional, praktisi, IT; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: konflik dideteksi/ditandai. Cara resolusi dan override belum memiliki bukti kebijakan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Conflict matrix dan concurrency acceptance scenarios. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-09

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Kapan enrollment tambahan aktif; boleh mulai sebelum appointment pertama? |
| Fakta diketahui / evidence | JMC-05; R06.1 supporting; tidak ada exact FR untuk timing; BPMN 04/05/06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Aktivasi setelah approval; setelah penerimaan tujuan; setelah appointment pertama dikonfirmasi atau dimulai. |
| Implikasi operasional | Bedakan approved, eligible, scheduled dan active; tentukan tindakan yang boleh sebelum kunjungan pertama. |
| Implikasi keamanan/privacy | Aktivasi tidak otomatis membuka seluruh catatan lintas layanan; perlu assignment dan scope sah. |
| Stakeholder konsultasi yang disarankan | Operasional, Kepala Poli, praktisi, scheduler; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: referral belum approved tidak mengaktifkan tujuan dan layanan asal tetap aktif. Timing setelah approval tetap OPEN. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Activation/pre-appointment rules, transition authority. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-10

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Notification audience/channel/read/ack/escalation/retry/dedup/retention? |
| Fakta diketahui / evidence | JMC-08; R12 reminders berbeda; BPMN 05. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Notifikasi internal per petugas/poli atau antrean Admin; read/ack dan eskalasi terpisah; kanal eksternal hanya jika disetujui. |
| Implikasi operasional | Tentukan penerima pengganti, SLA, retry/dedup serta tindakan saat gagal; R12 reminder pasien bukan requirement ini. |
| Implikasi keamanan/privacy | Isi minimum berupa metadata/tugas dan link terotorisasi; retensi serta akses penerima harus disahkan. |
| Stakeholder konsultasi yang disarankan | Admin, operasional, privacy, IT; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: otomatis memberi notifikasi internal Admin setelah approval. After-commit/idempotency merupakan PROPOSED DESIGN. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Internal notification contract; after-commit strategy direview. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-11

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Siapa boleh close/suspend layanan aktif dan pengaruhnya terhadap appointment/referral? |
| Fakta diketahui / evidence | JMC-05/09; O-CLN-02; R08.2; BPMN 06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Penutupan/suspend oleh profesional penanggung jawab; Kepala Poli; atau persetujuan berjenjang. |
| Implikasi operasional | Tentukan efek pada appointment/referral tertunda dan cara membuka kembali; tidak menutup layanan lain. |
| Implikasi keamanan/privacy | Batasi perubahan status per enrollment, simpan alasan dan histori tanpa menghapus assessment. |
| Stakeholder konsultasi yang disarankan | Kepala Poli, praktisi, operasional, rekam medis; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung R08.2: referral/evaluasi tidak otomatis menutup layanan asal. Authority closure belum diputuskan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Per-enrollment lifecycle/authority dan no-cross-service side effects. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-12

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Bagaimana referral withdrawn/corrected/reopened; stale evidence dan keputusan yang berubah? |
| Fakta diketahui / evidence | JMC-05; R01.3 supporting; BPMN 04/06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Tarik sebelum review; koreksi menjadi versi baru; keputusan berubah membutuhkan review ulang dan kompensasi terotorisasi. |
| Implikasi operasional | Tentukan stale evidence, revoke eligibility, notifikasi pembatalan dan penanganan jadwal yang sudah dibuat. |
| Implikasi keamanan/privacy | Jangan menghapus jejak keputusan lama; pemeriksaan authorization ulang pada setiap transisi. |
| Stakeholder konsultasi yang disarankan | Praktisi pengusul, Kepala Poli, scheduler, Admin, privacy; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Belum ada jawaban lifecycle lengkap. Riwayat dan alasan harus dipertahankan sebagai guardrail usulan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: State/transition/version table, notification/eligibility compensation. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-13

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Retensi, clinical document access/export, correction/deletion, consent/privacy owner? |
| Fakta diketahui / evidence | JMC-09; O-MGT-02/O-PSY-03/04; BPMN 01–06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Retensi per kelas dokumen; akses/ekspor berbasis tujuan; koreksi berjejak dan penghapusan hanya sesuai kebijakan sah. |
| Implikasi operasional | Tentukan pemilik kebijakan, masa retensi, archive/restore dan legal hold dari sumber yang berwenang. |
| Implikasi keamanan/privacy | Tidak menetapkan masa retensi sendiri; log teknis 90 hari bukan kebijakan RM. Hak akses dan ekspor terpisah. |
| Stakeholder konsultasi yang disarankan | Privacy/rekam medis yang ditunjuk, manajemen, security; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Belum ada bukti kebijakan retensi klinis. Jangan mengadopsi retensi security log. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Approved data policy; 90 hari security log bukan RM policy. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-14

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Siapa memvalidasi pilihan routing awal Admin, kapan escalation diperlukan? |
| Fakta diketahui / evidence | JMC-03/04; routine manual routing O-ADM-08 resolved; BPMN 02. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Routing rutin manual Admin dengan eskalasi kasus ragu; review supervisor tertentu; review klinis sesuai kebijakan JMC. |
| Implikasi operasional | Tetapkan validator, batas tanggung jawab dan waktu respons tanpa membuka ulang O-ADM-08 resolved. |
| Implikasi keamanan/privacy | Admin hanya mengakses subset informasi yang disahkan; catat alasan tanpa memberi kewenangan diagnosis. |
| Stakeholder konsultasi yang disarankan | Operasional, Admin, Kepala Poli, wakil praktisi; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung: pilihan awal manual Admin dari Preliminary/riwayat. Validator dan jalur eskalasi belum dapat ditentukan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Manual routing validation/escalation RACI; tanpa medical rules buatan. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-15

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Duplicate referral ke layanan sama / layanan sudah aktif: bagaimana ditangani? |
| Fakta diketahui / evidence | R06.1/R08.1 supporting; belum exact canonical FR; BPMN 04/06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Blok referral identik aktif; tampilkan peringatan untuk review; tautkan ke enrollment yang ada setelah keputusan berizin. |
| Implikasi operasional | Bedakan retry teknis dari rekomendasi klinis baru; jangan membuat enrollment ganda atau menggabungkan otomatis. |
| Implikasi keamanan/privacy | Periksa duplikasi tanpa membocorkan layanan yang tidak boleh dilihat; reason dan audit penanganan. |
| Stakeholder konsultasi yang disarankan | Praktisi, Kepala Poli, operasional, IT; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Usulan teknis idempotency tidak menentukan apakah dua rekomendasi klinis setara; aturan bisnis tetap OPEN. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Identity/idempotency rules dan synthetic duplicate scenarios. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-16

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | RACI Admin koordinasi vs poli tujuan scheduling: offer/confirm/acceptance/patient coordination? |
| Fakta diketahui / evidence | JMC-06; snapshot F04 Admin scheduling vs TASK 002 §E; BPMN 05. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Tujuan menawarkan/konfirmasi, Admin koordinasi; tujuan menawarkan dengan konfirmasi terpisah; exception eksplisit untuk delegasi. |
| Implikasi operasional | Rekonsiliasi F04 legacy berpusat Admin; definisikan offer, acceptance pasien/wali, confirm dan handoff. |
| Implikasi keamanan/privacy | Scheduler menerima metadata yang diperlukan, bukan seluruh temuan; delegasi tidak memperluas akses klinis. |
| Stakeholder konsultasi yang disarankan | Admin, petugas poli tujuan, operasional, Kepala Poli; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Didukung diskusi: tujuan menjadwalkan, Admin koordinasi. RACI rinci belum disahkan. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Rekonsiliasi ownership/RACI tanpa silent overwrite. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## JMC-DEC-17

| Field | Isi untuk validasi |
| --- | --- |
| Pertanyaan bisnis | Siapa menandatangani baseline workflow/form/access dan UAT/go-live; revision mana? |
| Fakta diketahui / evidence | JMC-09; O-MGT-03; R15.1/R15.2; BPMN 01–06. Lihat jawaban parsial di bawah; fakta diskusi belum approval formal. |
| Opsi kebijakan/desain | Signer per domain dengan pemilik baseline; panel otoritas JMC; persetujuan bertahap menurut scope. |
| Implikasi operasional | Tetapkan nama/jabatan, mandat, revisi, tanggal berlaku dan siapa mengizinkan UAT serta go-live secara terpisah. |
| Implikasi keamanan/privacy | Peserta workshop/PM/QA bukan otomatis otoritas klinis. Simpan bukti approval tanpa secret/PII. |
| Stakeholder konsultasi yang disarankan | Manajemen/operasional JMC, pemilik klinis/privacy, PM/QA; otoritas final harus ditunjuk JMC. |
| Jawaban usulan / batas bukti | Belum tersedia penunjukan signer. Persetujuan dokumen, implementasi, Docker build dan go-live harus terpisah. |
| Keputusan final | BELUM DIISI — diisi oleh stakeholder berwenang. |
| Bukti approval | BELUM DITERIMA; dibutuhkan: Nama authority ditetapkan JMC, tanggal, scope dan bukti sign-off. Sertakan signer, mandat, tanggal dan revisi. |
| Status | OPEN |

## Prioritas dan closure

Prioritas pertama: JMC-DEC-01/03/04/06/13/14/17 (authority, akses, form, penanggung jawab). Berikutnya JMC-DEC-02/05/07/08/09/10/12/15/16; JMC-DEC-11 wajib sebelum lifecycle closure/suspend. Urutan workshop dapat menyesuaikan peserta; ini bukan penurunan risiko keputusan lainnya.

Gunakan [template sign-off](jmc-workflow-signoff-template.md). Catat opsi yang ditolak beserta alasan. APPROVED hanya setelah bukti eksplisit dari otoritas sesuai scope tersedia; diam atau waktu tunggu bukan approval. Penolakan opsi tidak otomatis menutup seluruh pertanyaan. Dokumen TASK 002 dan canonical FR tidak diperbarui diam-diam.
