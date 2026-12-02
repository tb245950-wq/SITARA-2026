# SITARA — Laporan Status Menyeluruh dan UI/UX JMC Terbaru

**Tanggal laporan:** 9 November 2026  
**Lingkungan perubahan UI terbaru:** localhost, `http://localhost:18080`  
**Staging:** `https://stagging.sitaradev.my.id`  
**Status keseluruhan:** **PARTIAL**. Fondasi administratif dan intake telah tersedia; sebagian besar workflow operasional dan klinis belum terhubung ke API/data pasien. UI terbaru untuk alur operasional/klinis masih berupa pratinjau lokal. Laporan ini bukan klaim production-ready atau UAT-ready.

## Ringkasan eksekutif

SITARA saat ini memiliki autentikasi berbasis sesi, kontrol akses server, dashboard/admin teknis, intake pendaftaran FORM-001/002, direktori Pasien/RM, data sintetis staging, dashboard Terapis/Psikolog, katalog template klinis dan preview lokal. Form intake dapat menjadi pendaftaran administratif. Konfirmasi yang menghasilkan pasien dan RM resmi tetap ditutup oleh gate konfigurasi.

UI JMC terbaru yang disampaikan dalam percakapan sudah diterapkan sebagai layar pratinjau localhost untuk Pendaftaran, Pasien, detail Pasien, Janji/Kehadiran, Pembayaran, Paket TKA, Pengingat, Rekap, Evaluasi Terapis, workspace catatan sesi, jadwal/kasus Psikolog, dokumen, serta referensi instrumen. Sebagian layar latest tetap berada di route `/preview/...` yang didaftarkan hanya untuk mode development dan tidak masuk production build. Layar yang belum memiliki API memakai keadaan kosong dan label belum terhubung; isi contoh pasien, jadwal, jumlah, transaksi, dan nama pada screenshot tidak disalin ke data sistem.

**Belum ada integrasi penuh semua menu ke data pasien.** API yang tersedia belum menyediakan jadwal/appointment, assignment pasien-praktisi, attendance, paket dan mutasi sesi, pembayaran, WhatsApp, dokumen klinis tersimpan, tanda tangan/amendemen, atau rekap lintas modul. Dengan API dan kebijakan yang ada saat ini, UI tidak dapat secara aman mengisi layar-layar tersebut dari data pasien.

## Inventaris pekerjaan dari awal sampai sekarang

### 1. Fondasi aplikasi dan autentikasi

- Menyatukan workspace Vue dengan autentikasi sesi yang sudah ada, alur login/logout, perlindungan CSRF, pemulihan sesi, dan guard navigasi.
- Menggunakan pemeriksaan izin Laravel di server untuk route/API yang dilindungi. Role pada label UI tidak dianggap sebagai izin.
- Membangun fondasi Admin teknis: akses, dashboard teknis, akun internal, role/permission teknis, katalog layanan, dan audit administratif. Fondasi ini berbeda dari workflow klinis.
- Menyiapkan container terpisah untuk frontend/backend serta konfigurasi development/staging. Pada perubahan UI 9 November, hanya container frontend localhost yang dibangun ulang; staging tidak di-redeploy.

### 2. Halaman publik dan pendaftaran

- Halaman beranda publik SITARA mengikuti contoh JMC yang diberikan.
- Alur intake administratif FORM-001 (anak) dan FORM-002 (dewasa) tersedia dengan validasi dan ringkasan sebelum kirim.
- Admin Klinik memiliki daftar pendaftaran, pencarian/filter/pagination, detail, edit pendaftaran pending, pemeriksaan kandidat manual, dan keadaan gate konfirmasi.
- Analytics pendaftaran membaca jumlah/periode dari endpoint pendaftaran yang terlindungi.
- Intake menyimpan pendaftaran, bukan otomatis membuat pasien, RM, janji, layanan, atau dokumen klinis.

### 3. Pasien dan RM

- Tersedia fondasi tabel/model/API pendaftaran, pasien, RM, pemeriksaan identitas, generator format RM yang configurable, idempotency, serta pencatatan audit konfirmasi.
- UI direktori Pasien dan detail Pasien menampilkan bidang yang memang dikembalikan endpoint saat ini. Data wali, layanan aktif, jadwal, dan dokumen klinis belum direkayasa bila API tidak menyediakannya.
- Perintah staging untuk membuat/mengimpor **1.000 pendaftaran sintetis** tersedia dan bersifat idempotent. Bukti staging 7 November mencatat 1.002 pendaftaran sintetis/pending/rejected setelah dua pengiriman sintetis E2E, tetapi tabel `patients` dan `rm_records` masih kosong.
- Format calon RM `JMC-A-001-12506-1126` pernah dicatat sebagai format usulan. Arti segmen, aturan nomor, ruang lingkup, kebijakan gap/reset, dan field identitas wajib belum disetujui/dikonfigurasi untuk penerbitan resmi.

### 4. Workspace Terapis dan Psikolog

- Dashboard Terapis dan Psikolog serta katalog form berbasis registry/schema lokal tersedia.
- Renderer form mendukung field/schema yang sudah dapat dipetakan; validasi preview berjalan di browser dan nilai preview tidak dikirim ke backend.
- Metadata sumber/checksum dan status preview/unavailable/blocked/restricted ditampilkan. FORM-015 tetap diblokir karena konflik bukti sumber. Instrumen eksternal tetap tanpa isi/scoring.
- UI terbaru menambahkan menu dan layar pratinjau Terapis untuk Janji & Sesi, Catatan Sesi, dan Evaluasi. UI Psikolog mencakup Jadwal, Kasus, Dokumen, Instrumen & Rujukan, dan Panduan. Tidak ada assignment pasien atau kasus contoh yang diaktifkan.
- Tombol simpan draft klinis, tanda tangan, amendemen, dan tindakan pasien tetap nonaktif karena endpoint, model otorisasi, dan keputusan klinis belum lengkap.

### 5. UI operasional Admin terbaru

- Menu dan layout diselaraskan dengan navigasi JMC yang diberikan.
- Janji & Kehadiran menggunakan layout kalender/tab; Pembayaran, Paket, Pengingat, dan Rekap menggunakan kartu ringkasan, filter/tabel/empty state sesuai layar rujukan.
- Karena backend modul tersebut belum tersedia, angka ditampilkan sebagai `—`, daftar kosong, dan aksi dinonaktifkan. UI ini belum merupakan sistem janji, pencatatan pembayaran, paket sesi, pengiriman WhatsApp, atau pelaporan operasional.

### 6. Status lingkungan

- Pemeriksaan hari ini: domain staging HTTPS memperoleh HTTP 200; `/api/health` memperoleh 200; API pendaftaran tanpa sesi memperoleh 401; endpoint `/api/clinical-documents` dan `/api/clinical-templates` memperoleh 404.
- Container yang sedang berjalan pada pemeriksaan hari ini mencakup stack development dan staging. Ini membuktikan service hidup, bukan login E2E terbaru atau semua fitur staging bekerja.
- Bukti E2E staging terakhir yang tersedia di laporan tertulis adalah 7 November 2026. UI terbaru 9 November **belum dipasang ke staging**.

## Peta integrasi fitur dengan data pasien

| Area / layar | Yang benar-benar tersedia | Yang belum dapat diintegrasikan sekarang |
|---|---|---|
| Beranda dan layanan | Beranda publik; endpoint katalog layanan teknis | Informasi ketersediaan praktisi, kuota/kapasitas, dan layanan per pasien/sesi |
| Pendaftaran | POST/GET/update pendaftaran; forms; analytics; data sintetis | Konfirmasi membuat pasien/RM masih fail-closed; duplicate match belum otomatis dan tidak boleh auto-merge |
| Pasien & RM | API daftar/detail terbatas ke nama, preferred name, tanggal terdaftar, No. RM, riwayat pendaftaran | Wali/kontak, tanggal lahir terstruktur, layanan aktif, status operasional pasien, assignment, appointment, dokumen klinis |
| Janji & antrean | UI pratinjau kosong | Model/API appointment, slot praktisi, antrean, pembatalan/perubahan jadwal, relasi pasien dan layanan |
| Kehadiran | UI status/kalender pratinjau | API attendance, aturan hadir/tidak hadir, koreksi, audit dan relasi ke sesi |
| Pembayaran | UI pratinjau; aksi sengaja nonaktif sesuai instruksi pemilik | Tabel/API/tagihan, bukti, verifikasi, refund, rekonsiliasi; **fitur pembayaran tetap diblokir** |
| Paket TKA | UI pratinjau kosong | Pembuatan paket, alokasi sesi, pemakaian/saldo, koreksi ledger, hubungan dengan pembayaran/layanan |
| Pengingat WhatsApp | UI pratinjau | Jadwal pengingat, persetujuan pesan, template resmi, API/provider WhatsApp, antrean/retry, pencatatan hasil |
| Rekap | UI pratinjau dengan nilai `—` | Definisi metrik/periode, sumber data konsisten, izin ekspor, audit, dan API laporan |
| Dokumen Terapis/Psikolog | Registry template dan preview lokal yang tidak menyimpan | Dokumen pasien, draft tersimpan, assignment, persetujuan, sign, amendemen, riwayat, ekspor |
| Instrumen & rujukan | Metadata terbatas dari registry | Hak reproduksi, instruksi administrasi, scoring/norma dan aturan penyimpanan belum dikonfirmasi |
| Import data | Perintah eksplisit untuk fixture sintetis staging | Import pasien resmi/legacy, mapping sumber, deduplikasi, pemeriksaan identitas, audit dan rollback bisnis |

### Kesenjangan penghubung data pasien yang paling besar

1. **Pendaftaran belum sama dengan pasien.** Endpoint intake menyimpan `patient_registrations`. Pembuatan/reuse pasien dan RM hanya terjadi lewat konfirmasi Admin Klinik yang permission-checked dan bergate. Data pendaftaran tidak boleh dianggap sebagai pasien aktif.
2. **Staging belum memiliki pasien/RM.** Snapshot staging 7 November menunjukkan 0 pasien dan 0 RM; 1.000 data fixture adalah pendaftaran administratif sintetis, bukan 1.000 rekam pasien.
3. **Tidak ada assignment pasien ke Terapis/Psikolog.** Tanpa sumber assignment yang server-verifiable, daftar kasus dan detail pasien per praktisi tidak bisa ditampilkan dengan aman.
4. **Tidak ada relasi appointment → attendance → dokumen.** Karena model/sumber kunjungan belum ada, laporan harian/evaluasi tidak dapat dipastikan terkait pasien, sesi, praktisi, layanan, atau kehadiran yang benar.
5. **Endpoint direktori saat ini sengaja tipis.** API pasien tidak mengembalikan seluruh profil intake, wali/kontak, riwayat layanan, atau data klinis. API detail hanya memproyeksikan identitas dasar, No. RM, dan riwayat formulir administratif.

## Hambatan dan keputusan yang diperlukan

### Dapat dilanjutkan oleh engineering setelah kontrak data disepakati

- Kontrak API dan skema appointment, slot, attendance, assignment praktisi, layanan pasien, paket sesi, pembayaran, reminder, dan rekap.
- Hubungan foreign key dan siklus status untuk pendaftaran/pasien/RM serta relasi pasien ke appointment, layanan, dan dokumen.
- Ekstensi endpoint Pasien sesuai prinsip minimum-disclosure dan peran yang berhak membaca setiap bidang.
- UI loading/error/empty/validation state, API integration, pagination/filter, audit, idempotency, serta pengujian integrasi per modul.
- Tahap import data pasien sintetis setelah kontrak mendukungnya; fixture intake yang ada tidak boleh dipromosikan menjadi rekam pasien dengan tebakan.

### Memerlukan keputusan/approval pemilik JMC yang berwenang

- Aturan resmi No. RM dan nilai per segmen; cakupan nomor serta kebijakan start/reset/gap.
- Field identitas wajib FORM-001/002, aturan pencocokan/duplikat, pasien wali/anak, re-use pasien lama, dan kasus koreksi legacy.
- Matriks role × aksi × pasien/assignment × layanan × bidang, termasuk akses Admin Klinik dan kerahasiaan dokumen Psikolog.
- Siapa yang membuat, mengubah, membatalkan, dan mengoreksi jadwal/kehadiran; kapan sesi layak menjadi konteks dokumen.
- Definisi paket, saldo, pemotongan sesi, pembatalan/no-show, koreksi ledger, harga/tarif dan kaitannya dengan pembayaran.
- Keputusan bahwa pembayaran boleh mulai dibangun/diaktifkan. Instruksi terakhir pemilik saat ini meminta pembayaran tetap diblokir.
- Penyedia/akun/template resmi WhatsApp, aturan consent/pesan, retry, jam kirim, dan siapa yang boleh mengirim.
- Approval per form, versi sumber kanonik, layanan dan spesialisasi; resolusi konflik FORM-015; hak pemakaian instrumen eksternal.
- Consent/guardian, atribusi sign, immutable version, amendemen, riwayat, audit klinis, retensi, arsip dan penghapusan.

Keputusan yang belum memiliki bukti tetap tercatat **PENDING/OPEN** pada [S10 Clinical Decision Register](../decisions/S10-CLINICAL-DECISION-REGISTER.md), [approval RBAC](../decisions/S10-CLINICAL-RBAC-APPROVAL.md), [lifecycle approval](../decisions/S10-CLINICAL-LIFECYCLE-APPROVAL.md), dan [S04 RM activation request](../decisions/S04-PATIENT-INTAKE-RM-ACTIVATION-REQUEST.md). Status di dokumen tersebut adalah batas implementasi; desain UI sendiri bukan persetujuan kebijakan.

## Keamanan dan batasan

- API pendaftaran tanpa sesi ditolak (401); pemeriksaan role/permission harus tetap dilakukan di backend untuk tiap objek dan aksi.
- Tidak ada clinical API operasional yang terdaftar pada staging saat diperiksa (404 untuk dua path klinis); tidak ada pasien/RM pada snapshot staging 7 November.
- Data 1.000 fixture adalah sintetis dan dimasukkan sebagai pendaftaran; contoh pasien pada screenshot UI adalah materi desain dan bukan fixture produksi.
- Tidak ada migrasi, endpoint, permission grant, atau integrasi provider klinis/WhatsApp/pembayaran yang dibuat dalam perubahan UI 9 November.
- RM resmi, konfirmasi pendaftaran, pembayaran, instrumen terbatas, penyimpanan dokumen klinis, sign dan amendemen tetap terkunci/nonaktif.
- Jangan menggunakan staging/production untuk uji destructive. Laporan ini tidak mengubah DNS, tunnel, kredensial, database, atau layanan staging.

## Validasi dan bukti

| Pemeriksaan | Hasil | Waktu/cakupan |
|---|---|---|
| Vue TypeScript check dan production build | PASS | 9 Nov; `npm run build` menjalankan `vue-tsc -b` dan `vite build` |
| Frontend container lokal | PASS | Rebuild frontend saja; container sehat; localhost merespons 200 |
| Kompilasi modul workspace terbaru di Vite | PASS | HTTP 200 untuk `/src/views/WorkspaceFeature.vue`; memuat UI Terapis/Psikolog terbaru |
| `git diff --check` | PASS | Perubahan terbaru |
| Staging HTTPS root + `/api/health` | PASS | Pemeriksaan read-only 9 Nov; keduanya HTTP 200, TLS valid |
| Pendaftaran API anonim | PASS | Pemeriksaan read-only staging 9 Nov: HTTP 401 |
| Clinical documents/templates API | Tetap tidak tersedia | Pemeriksaan staging 9 Nov: HTTP 404 untuk path yang dicek |
| Frontend Vitest pada staging activation | PASS — 46 tes, 7 file | Laporan QA staging tanggal 7 Nov; bukan rerun 9 Nov |
| TypeScript/build pada staging activation | PASS | Laporan QA 7 Nov; build terbaru lokal juga PASS 9 Nov |
| Browser E2E staging | PASS — 11 login/role/logout + 1 intake/RM gate | Laporan QA 7 Nov; UI baru 9 Nov tidak termasuk dalam E2E tersebut |
| Backend PostgreSQL 17 regression documented | PASS — 71 tes, 2.931 assertions | Laporan QA 7 Nov pada disposable PostgreSQL; bukan rerun 9 Nov |
| Patient/RM PostgreSQL suite | PASS — 7 tes, 91 assertions | Laporan QA 7 Nov pada disposable PostgreSQL |
| Migration up/rollback/reapply | PASS pada disposable DB | Laporan QA 7 Nov; tidak dijalankan pada update UI 9 Nov |
| Laravel Pint | PASS — 106 file | Laporan QA 7 Nov; tidak ada file PHP diubah pada update UI 9 Nov |
| Uji visual/browser untuk UI baru 9 Nov | BELUM DILAKUKAN | Build/module smoke saja; halaman memerlukan sesi role yang sesuai |
| Deployment UI baru ke staging/production | TIDAK DILAKUKAN | Pembaruan terbaru hanya localhost |

Laporan QA staging 7 November juga mencatat satu percobaan menjalankan seluruh grup PHPUnit sekaligus menghasilkan 82 lulus, 13 gagal, dan 25 skipped karena grup memerlukan identitas database disposable berbeda dan sebagian route lokal mengganti `APP_ENV` setelah route boot. Perintah regression terpisah yang terdokumentasi lulus. Ini bukan alasan untuk menyebut seluruh suite omnibus lulus.

Lihat [staging activation report](staging-activation-2026-11-07.md), [master implementation report](master-implementation-2026-11-07.md), dan hasil TASK 006–010 untuk rincian bukti historis. Hitungan dari laporan-laporan itu tidak dijumlahkan karena lingkungan dan suite pengujiannya berbeda.

## File/komponen terkait UI terbaru

- [`WorkspaceFeature.vue`](../../frontend/src/views/WorkspaceFeature.vue): layout pratinjau Janji/Kehadiran, Pembayaran, Paket, Pengingat, Rekap, workspace sesi Terapis, Evaluasi, jadwal/kasus/dokumen/referensi Psikolog.
- [`workspaces.ts`](../../frontend/src/workspaces.ts): navigasi Admin, Terapis, Psikolog berdasarkan referensi JMC yang tersedia; konfigurasi ini bukan matriks permission canonical.
- [`AdminRegistrations.vue`](../../frontend/src/views/AdminRegistrations.vue): daftar, pencarian, filter, drawer dan input pendaftaran administratif.
- [`AdminPatients.vue`](../../frontend/src/views/AdminPatients.vue) dan [`AdminPatientReport.vue`](../../frontend/src/views/AdminPatientReport.vue): direktori serta detail pasien dengan bidang yang didukung API.
- [`ClinicalFormCatalog.vue`](../../frontend/src/views/ClinicalFormCatalog.vue), [`ClinicalFormPreview.vue`](../../frontend/src/views/ClinicalFormPreview.vue), dan [`catalog.ts`](../../frontend/src/clinicalForms/catalog.ts): metadata registry, ketersediaan, provenance dan preview lokal.
- [`PatientRegistrationController.php`](../../backend/app/Http/Controllers/PatientRegistrationController.php), [`PatientDirectoryController.php`](../../backend/app/Http/Controllers/PatientDirectoryController.php), dan [`RegistrationConfirmationService.php`](../../backend/app/Patients/RegistrationConfirmationService.php): API intake/direktori dan gate konfirmasi RM.

## Rencana agar fitur terintegrasi dengan data pasien

1. JMC menetapkan kontrak data dan approval matriks akses untuk setiap modul serta memutuskan aturan RM/identitas.
2. Engineering menyusun migration/API berurutan: pendaftaran→pasien/RM; layanan/assignment; appointment→attendance; paket/ledger; pembayaran (setelah izin eksplisit); reminder; dokumen klinis setelah lifecycle/RBAC/retensi disetujui; lalu rekap.
3. Untuk setiap API, terapkan policy server-side, audit minimum, validasi, idempotency, dan pembatasan field; buat test pada PostgreSQL disposable.
4. Hubungkan UI JMC ke API yang sudah diuji dan hilangkan indikator preview hanya setelah operasi benar-benar aktif.
5. Impor hanya data sintetis yang cocok dengan skema yang disetujui; periksa duplikasi dan integritas relasi; jangan buat No. RM atau assignment palsu.
6. Jalankan frontend/backend regression, browser E2E per role, akses langsung/cross-role, sesi/CSRF, mobile/aksesibilitas, migration rehearsal dan rollback pada environment disposable.
7. Setelah evidence review dan persetujuan operator, rilis ke staging; ulangi E2E pada domain; minta UAT JMC; production memerlukan gate deployment tersendiri.

## Kesimpulan status

**UI foundation:** PARTIAL — layar JMC baru tersedia lokal sebagai shell/pratinjau.  
**Intake administratif:** IMPLEMENTED — API dan alur Admin tersedia; bukan pasien/RM sampai konfirmasi lolos gate.  
**Data pasien/RM:** PARTIAL — model/API dasar tersedia; gate RM tetap tertutup dan staging belum memiliki pasien/RM pada snapshot terakhir yang diverifikasi.  
**Jadwal, kehadiran, paket, pengingat, rekap, pembayaran:** NOT IMPLEMENTED sebagai workflow data/API. Pembayaran tetap BLOCKED sesuai instruksi pemilik.  
**Form klinis:** PREVIEW ONLY; tidak ada persistensi/sign/amend. FORM-015 dan instrumen terbatas tetap tidak tersedia.  
**Staging:** domain dan service sehat pada pemeriksaan read-only 9 Nov; UI terbaru belum dipasang; E2E terbaru sesudah perubahan UI belum dijalankan.  
**Production/UAT:** BELUM SIAP dan tidak diklaim.
