# SITARA — Catatan review frontend Admin Klinik

Usulan judul PR **Refine the Admin Clinic workspace**

Branch kerja `frontend` · Baseline perubahan `96c186c` · Audit 5 Desember 2026

Perubahan ini merapikan alur kerja Admin Klinik dari Dashboard, Pendaftaran, dan Pasien hingga navigasi dan judul modul lain. Ringkasan ini mencocokkan riwayat chat **UI/UX - SITARA2026** dengan commit dan diff lokal. Halaman memakai `AppLayout`, Instrument Sans, serta rute dan API SITARA yang sudah ada.

## 1. Dashboard Admin Klinik

Rute `/admin/clinic-dashboard` · File utama [AdminClinicDashboard.vue](../../frontend/src/views/AdminClinicDashboard.vue)

- Ganti judul **Clinical Operations command** menjadi **Dashboard Admin Klinik** dan gunakan label biru **Ringkasan operasional**. Tambahkan **＋ Input pendaftaran** yang langsung membuka formulir lewat `/admin/registrations?new=1`.
- Sederhanakan ringkasan menjadi empat kartu putih dengan garis tepi tipis, angka dari API, dan satu pintasan per kartu. Kartu beralih dari empat kolom di desktop ke dua di tablet dan satu di ponsel.
- Letakkan **Janji hari ini** dan **Hambatan operasional** setelah kartu. Tabel janji menyiapkan kolom Waktu, Pasien, Layanan, Praktisi, dan Status. Isinya saat ini berupa pesan kesiapan dan tautan **Lihat kesiapan jadwal**. Panel hambatan menampilkan antrean yang masih perlu diperiksa dan modul penjadwalan yang berstatus belum siap.
- Turunkan **Pendaftaran terbaru** dan **Daftar Pasien A–Z** ke bawah panel kerja. Tampilkan hingga enam pendaftaran dengan tautan langsung ke detail, serta lima pasien dari halaman pertama direktori. Nama pasien membuka halaman detail pasien. Jika nomor kosong, tampilkan **No. RM belum diterbitkan**.
- Hapus grafik tujuh hari dan ringkasan alur lama. Dashboard berhenti meminta endpoint analitik pendaftaran. Sumber ringkasan yang gagal dimuat mendapat pesan dan aksi **Coba lagi**, sementara pintasan tetap tersedia.

| Kartu | Data dari API yang sudah ada | Tujuan pintasan |
|---|---|---|
| Pendaftaran perlu diperiksa | Total `/api/admin/patient-registrations` untuk `PENDING_VERIFICATION` | `/admin/registrations?status=PENDING_VERIFICATION` |
| Total pendaftaran | Total `/api/admin/patient-registrations` untuk `ALL` | `/admin/registrations` |
| Pasien terdaftar | Total dari `/api/admin/patients` | `/admin/patients` |
| Layanan di katalog | Total dari `/api/admin/services` | `/admin/services` |

Status penjadwalan dibaca dari modul `appointments_attendance` di `/api/operations/readiness`. **Janji hari ini** masih memerlukan sumber data jadwal aktual untuk menampilkan jumlah dan baris kunjungan.

## 2. Pendaftaran

Rute `/admin/registrations` · File utama [AdminRegistrations.vue](../../frontend/src/views/AdminRegistrations.vue)

### Daftar dan aksi

- Pertahankan judul **Pendaftaran masuk** dan tampilkan kembali label biru **Administrasi Klinik** serta catatan kuning. Catatan menjelaskan bahwa pendaftaran masuk ke antrean pemeriksaan dan nomor rekam medis serta jadwal diproses terpisah.
- Ubah label tabel menjadi **Nama pendaftar** dan **Tanggal masuk**, hapus kolom **Kebutuhan** yang kosong, dan tampilkan **Belum diisi** untuk kontak kosong. Nama ditulis langsung tanpa lingkaran inisial atau foto. Kode pendaftaran, kategori, dan kontak membantu membedakan nama yang serupa.
- Pertahankan filter **Semua**, **Perlu diperiksa**, **Terkonfirmasi**, dan **Ditolak**. Badge memakai teks dan latar berwarna. Titik dekoratif sudah dihapus. **Periksa** membuka panel pendaftaran yang perlu ditinjau. **Lihat detail** membuka pendaftaran yang sudah terkonfirmasi atau ditolak.
- Tambahkan paginasi API dengan pilihan 5 atau 10 baris, bawaan 10, nomor halaman, tombol sebelumnya dan berikutnya, serta rentang seperti **Menampilkan 11–20 dari 22 pendaftaran**. Perubahan filter, pencarian yang dikirim, atau jumlah baris mengembalikan daftar ke halaman pertama.
- Rapikan padding sel dan jarak antarfilter. Pada ponsel, gulir horizontal berada di dalam area tabel yang dapat difokuskan. Daftar membedakan keadaan memuat, hasil kosong, dan gagal dimuat dengan aksi **Coba lagi**.
- Dukung tautan `?new=1`, `?status=PENDING_VERIFICATION`, dan `?registration=<id>`. Saat panel detail dari tautan ditutup, parameter `registration` dibersihkan. ID yang tidak ditemukan menghasilkan pesan yang mengarahkan staf kembali ke daftar.

### Formulir Input pendaftaran

- Samakan tampilan tombol **＋ Input pendaftaran** dengan Dashboard lewat `.page-primary-action` dalam `frontend/src/style.css`. Di Dashboard tombol berupa tautan, sedangkan di Pendaftaran tombol membuka formulir di halaman yang sama.
- Gunakan **Jenis pendaftaran** dengan pilihan **Anak** dan **Dewasa**, serta aksi **Batal** dan **Simpan pendaftaran**. Jika berhasil, tampilkan **Pendaftaran tersimpan dan masuk antrean pemeriksaan**.
- Pakai label **Alamat Domisili** pada formulir Anak. Pindahkan instruksi huruf kapital dari label ke catatan merah di bawah **Nama lengkap**, terhubung ke kolom melalui `aria-describedby`.

### Panel Periksa dan Ubah data

- Letakkan nama, kode, tanggal masuk, dan status di header. Kelompokkan isi menjadi **Data pendaftar**, **Kontak atau penanggung jawab**, dan **Aktivitas pendaftaran**.
- Jadikan bagian isi yang bergulir agar header dan footer tetap terlihat. Tombol **Tutup** minimal 80 × 44 px, tombol **×** 44 × 44 px, dan tindakan footer turun baris jika sempit. Escape menutup panel. Fokus kembali ke tombol pembuka atau ke judul Pendaftaran jika tombol baris tidak tersedia.
- Dalam mode baca, tampilkan **Tutup** dan aksi yang tersedia. Dalam mode edit, tampilkan **Batal** dan **Simpan perubahan**. Batal memulihkan data terakhir yang tersimpan, kegagalan simpan mempertahankan isian, dan penyimpanan mengirim kolom yang berubah.
- Gunakan komponen bersama untuk kedua formulir. Dropdown mencakup jenis kelamin, agama atau kepercayaan, dan pendidikan. Formulir Anak juga memakai kewarganegaraan. Formulir Dewasa juga memakai status pernikahan dan hubungan penanggung jawab. [RegistrationIntakeField.vue](../../frontend/src/components/RegistrationIntakeField.vue)
- Pilihan opsi server tetap menjadi acuan untuk kolom yang dibatasi. Untuk kolom teks bebas, **Lainnya** membuka kolom tambahan dan yang dikirim adalah teks yang ditulis. **Belum diisi** mewakili nilai kosong pada kolom opsional. Nilai lama tetap ditampilkan sampai Admin mengubahnya.

## 3. Pasien

### Daftar Pasien

Rute `/admin/patients` · [AdminPatients.vue](../../frontend/src/views/AdminPatients.vue)

- Gunakan judul dan tombol utama dengan pola yang sama seperti Pendaftaran. **＋ Tambah pasien** membuka formulir pendaftaran yang ada lewat `/admin/registrations?new=1`.
- Tampilkan nama pasien langsung dengan huruf tebal, tanpa foto atau lingkaran inisial. Biarkan nama panjang turun baris. Aksi **Lihat detail** rata kanan dan membuka laporan pasien.
- Samakan footer dengan Pendaftaran. Tampilkan 10 pasien secara bawaan atau 5 berdasarkan pilihan, nomor halaman, tombol sebelumnya dan berikutnya, serta rentang hasil. Pencarian, filter nomor rekam medis, dan perubahan jumlah baris kembali ke halaman 1.
- Gunakan parameter `page`, `per_page`, `search`, dan `rm_status` pada `/api/admin/patients`. Tampilkan keadaan memuat, hasil kosong, dan tombol **Coba lagi** saat pemuatan gagal. Kontak utama, layanan aktif, dan formulir awal di tabel masih memakai tanda kosong.

### Detail Pasien

Rute `/admin/patients/:patientId/report` · [AdminPatientReport.vue](../../frontend/src/views/AdminPatientReport.vue)

- Pertahankan nama pasien sebagai judul. Rapikan padding dan jarak antarpanel, dengan jarak 20 px di desktop dan 16 px di ponsel. Gunakan aksen biru untuk tab aktif dan tombol **Janji & kehadiran** yang membuka halaman kesiapan jadwal.
- Pulihkan gaya lama **Kembali ke daftar pasien** berupa tombol putih dengan garis tepi tipis dan teks gelap. Aksi **Edit data** tetap nonaktif.
- Pertahankan isi tab **Data Pasien**, **Wali**, **Form Awal**, dan **Layanan**. **Form Awal** memakai riwayat pendaftaran dari `/api/admin/patients/:patientId/report` jika tersedia. **Wali** dan **Layanan** masih menampilkan pesan kosong.

## 4. Judul dan tombol utama sembilan halaman Admin

[AdminPageHeading.vue](../../frontend/src/components/AdminPageHeading.vue) menyatukan label biru di atas judul, ukuran dan bobot judul, teks penjelas, jarak, serta slot aksi dan status. Aksi berada di kanan pada desktop dan turun ke bawah pada ponsel. Judul Pendaftaran tetap dapat menerima fokus setelah panel ditutup. Desain topbar memakai komponen yang sudah ada.

| Halaman | Penerapan |
|---|---|
| Dashboard, Pendaftaran, Pasien | Judul bersama dengan aksi **Input pendaftaran** atau **Tambah pasien** pada layar masing-masing. |
| Janji & Antrean | Judul bersama pada halaman kesiapan Admin serta aksi **Buat janji** yang masih nonaktif. Cabang Dev yang memakai hub UAT mempertahankan tampilan hub-nya. |
| Pembayaran | Status **Belum terhubung** dipisahkan dari judul. Aksi **Catat pembayaran** nonaktif. |
| Paket TKA | Judul **Paket terapi** dan aksi **Tambah paket** nonaktif. |
| Pengingat | Judul **Pengingat janji** dan aksi **Salin batch** nonaktif selama integrasi belum tersedia. |
| Rekap | Status **Belum terhubung** dipisahkan dari judul. Aksi **Ekspor** nonaktif. |
| Impor Data | Judul bersama dengan tautan **Kembali ke dashboard**. |

Integrasi ada di [AdminClinicDashboard.vue](../../frontend/src/views/AdminClinicDashboard.vue), [AdminRegistrations.vue](../../frontend/src/views/AdminRegistrations.vue), [AdminPatients.vue](../../frontend/src/views/AdminPatients.vue), [OperationsReadiness.vue](../../frontend/src/views/OperationsReadiness.vue), dan [WorkspaceFeature.vue](../../frontend/src/views/WorkspaceFeature.vue). Dua file terakhir juga menangani workspace lain. Perubahan fungsional yang direncanakan di sini adalah penyelarasan header untuk Admin.

## 5. Sidebar Workspace Admin

- Beri sembilan menu ikon SVG sesuai fungsi, dari Dashboard dan Pendaftaran hingga Rekap dan Impor Data. Ikon 20 px memakai garis lebih tebal. Warna putih kebiruan digunakan pada menu tidak aktif dan warna teks gelap mengikuti menu aktif di atas latar hijau.
- Perubahan ada di [AppSidebar.vue](../../frontend/src/components/AppSidebar.vue) dan sembilan aset `frontend/public/assets/jmc/admin-nav*.svg`. Logo JMC, Dukungan staf, tombol Keluar, profil Admin, dan rute menu tetap mengikuti perilaku yang ada.
- Dev `18080` dan UAT `18088` sempat menyajikan aset berbeda. Sinkronisasi container UAT pada sesi sebelumnya hanya berlaku pada container lokal yang sedang berjalan. Build berikutnya perlu mengambil seluruh aset dari commit sidebar.

## 6. Bagian yang menunggu fullstack

- **Janji hari ini** masih memakai status kesiapan. Penampilan kunjungan aktual dan hambatan lain seperti bentrok jadwal membutuhkan sumber data masing-masing.
- **Perlu informasi** dan **Ditarik** belum tersedia pada API daftar Pendaftaran. **Kandidat ganda** memerlukan data pencocokan per pendaftaran sebelum dapat menjadi penanda tabel. Aksi **Bandingkan** berada di panel pencarian kandidat demo UAT.
- Tab **Wali** dan **Layanan** pada Detail Pasien serta data pendukung di tabel Daftar Pasien menunggu data API yang relevan. Akses, penerbitan nomor rekam medis, dan aturan operasional tetap mengikuti kontrak yang ada.
- Pada audit ini, diff lokal untuk `backend/`, Compose, dan manifest dependensi frontend kosong. Data demo, kredensial, serta hasil build lokal berada di luar daftar commit.

## 7. Bukti uji

- Pengecekan sebelumnya di Dev mencocokkan empat angka Dashboard dengan API, menguji pintasan dan kondisi gagal muat, serta menguji 22 pendaftaran dan 50 pasien sintetis. Lebar **1440, 768, dan 390 px** dipakai untuk Dashboard, Pendaftaran, Daftar dan Detail Pasien, serta sembilan judul Admin.
- Pada pengecekan Detail Pasien sebelumnya, keempat tab dapat dibuka. Tampilan **Form Awal** berisi data diuji dengan respons simulasi karena pasien yang dipakai dalam verifikasi Dev belum memiliki riwayat.
- Pengecekan sidebar sebelumnya mencakup desktop dan ponsel di Dev. Setelah sinkronisasi lokal, status warna ikon Dashboard, Pasien, dan Janji & Antrean ketika Pendaftaran aktif dicek di Dev dan UAT.
- Pada audit ini, salinan `HEAD` ditambah 17 file fitur yang direncanakan lulus **53 tes frontend**, **10 tes Pendaftaran dalam mode provisional UAT**, dan `npm run build`. Hasil browser di atas berasal dari pengujian lokal sebelumnya. Status CI dan staging belum diverifikasi.

## 8. Rencana commit

### Commit yang sudah ada di lokal

| Commit | Cakupan |
|---|---|
| `38c8ddb` · `feat(frontend): improve admin registration list and forms` | Daftar, formulir, panel detail, tombol bersama, dan tes Pendaftaran. |
| `ce09661` · `feat(frontend): simplify admin dashboard and add shortcuts` | Dashboard dan tes judul terkait. |
| `1c1d911` · `docs(frontend): document dashboard and registration changes` | Versi awal laporan ini. |

Saat audit, `frontend` memiliki tiga commit di depan ref lokal `origin/frontend`, dan staging kosong. Mulai dari grup berikut pada root repo. Tinjau `git diff --cached --name-status` dan `git diff --cached --check` tiap kali sebelum menjalankan `git commit`.

### 4 — Judul Admin dan Daftar Pasien

Judul dan paginasi Daftar Pasien berada di file yang sama. Masukkan bersama komponen judul dan lima layar penggunanya supaya komponen baru dan seluruh pemakainya masuk dalam satu commit.

```bash
git add -- \
  frontend/src/components/AdminPageHeading.vue \
  frontend/src/views/AdminClinicDashboard.vue \
  frontend/src/views/AdminRegistrations.vue \
  frontend/src/views/AdminPatients.vue \
  frontend/src/views/OperationsReadiness.vue \
  frontend/src/views/WorkspaceFeature.vue
git diff --cached --name-status
git diff --cached --check
```

```bash
git commit -m "feat(frontend): standardize admin headings and improve the patient directory"
```

### 5 — Detail Pasien

```bash
git add -- frontend/src/views/AdminPatientReport.vue
git diff --cached --name-status
git diff --cached --check
```

```bash
git commit -m "feat(frontend): refine the admin patient detail layout"
```

### 6 — Ikon Sidebar Admin

Stage komponen dan semua aset ikon dalam satu commit agar ikon bisa dimuat di lingkungan lain.

```bash
git add -- \
  frontend/src/components/AppSidebar.vue \
  frontend/public/assets/jmc/admin-navDashboard.svg \
  frontend/public/assets/jmc/admin-navClipboard.svg \
  frontend/public/assets/jmc/admin-navPatients.svg \
  frontend/public/assets/jmc/admin-navAppointments.svg \
  frontend/public/assets/jmc/admin-navPayment.svg \
  frontend/public/assets/jmc/admin-navMedicalBag.svg \
  frontend/public/assets/jmc/admin-navBellRing.svg \
  frontend/public/assets/jmc/admin-navBarChart.svg \
  frontend/public/assets/jmc/admin-navFileUpload.svg
git diff --cached --name-status
git diff --cached --check
```

```bash
git commit -m "feat(frontend): update admin sidebar navigation icons"
```

### 7 — Perluasan laporan review

```bash
git add -- docs/frontend/admin-dashboard-registration-review.md
git diff --cached --name-status
git diff --cached --check
```

```bash
git commit -m "docs(frontend): document the admin workspace changes"
```

### Cek akhir dan push

Perapihan source sudah ada pada beberapa file yang dipilih dalam rencana, terutama file yang sebelumnya ditulis rapat dalam satu baris. Working tree juga memuat 45 file terlacak lain di luar 17 file fitur. File seperti `auth.ts`, `router.ts`, halaman klinis, login, dan frontend publik perlu ditinjau sendiri jika perapihannya akan ikut. Gunakan daftar file eksplisit di atas untuk push Admin ini.

```bash
git fetch origin
git rev-list --left-right --count origin/frontend...HEAD
git log --oneline origin/frontend..HEAD
git diff --stat origin/frontend...HEAD
```

Jika belum ada push lain dan empat commit lanjutan dibuat sesuai rencana, hasil yang diharapkan adalah `0 7`. Jika angka kiri lebih dari nol, tinjau commit yang masuk ke remote sebelum push. Setelah daftar sesuai dan revisi selesai, jalankan `git push origin frontend` sekali. Buka atau perbarui PR dengan branch pembanding `frontend` dan tautkan laporan ini untuk fullstack.
