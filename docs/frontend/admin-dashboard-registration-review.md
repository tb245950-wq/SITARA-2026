# SITARA — Catatan review frontend Admin Klinik

Usulan judul PR **Rapikan Dashboard Admin dan alur Pendaftaran**

Branch kerja `frontend` · Baseline lokal `96c186c` · Lingkungan uji Dev lokal `127.0.0.1:18080`

Perubahan ini memudahkan Admin Klinik memulai pekerjaan dari dashboard, menemukan pendaftaran, dan memeriksa data. Kedua halaman tetap menggunakan `AppLayout`, Instrument Sans, serta rute dan API SITARA yang sudah ada.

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

## 3. Bagian yang menunggu fullstack

- Sumber **Janji hari ini** dan data untuk hambatan tambahan seperti bentrok jadwal atau kendala rekam medis perlu ditentukan bersama fullstack.
- **Perlu informasi** dan **Ditarik** belum didukung API daftar. Panel memberi keterangan bahwa permintaan informasi belum tersedia. **Kandidat ganda** memerlukan hasil pencocokan per pendaftaran sebelum dapat ditampilkan di tabel. Aksi **Bandingkan** saat ini berada di panel setelah pencarian kandidat melalui alur demo UAT.
- Daftar pilihan baku baru di server, penyeragaman data lama, dan perubahan aturan penerbitan nomor rekam medis berada di luar patch UI ini. Diff lokal untuk `backend/`, Compose, dan manifest dependensi frontend kosong.

## 4. Bukti uji dan fokus review

- `npm test` lulus **53 tes**. Mode provisional UAT untuk `tests/admin-registrations.test.ts` lulus **10 tes**. `npm run build` dan `git diff --check` lulus.
- Dashboard Dev menampilkan **18 perlu diperiksa, 22 total pendaftaran, 50 pasien, dan 5 layanan**, sesuai respons API saat diuji. Keempat pintasan, formulir Input, fokus keyboard, serta susunan 4/2/1 kolom pada **1440/768/390 px** lulus. Kondisi antrean kosong dan API kesiapan gagal diuji dengan respons simulasi di browser. Aksi **Coba lagi** berhasil memuat kembali status.
- Pada Dev lokal, alur Pendaftaran diuji dengan **22 data sintetis** pada lebar **1440, 768, dan 390 px**. Pemeriksaan meliputi pilihan 5/10 baris, rentang halaman, navigasi keyboard, reset halaman saat ganti filter, aksi **Periksa** dan **Lihat detail**, serta pengembalian fokus setelah Escape.
- Tes komponen mencakup tautan langsung dan ID tidak ditemukan, pemuatan daftar, akses ditolak, dropdown Anak dan Dewasa, nilai lama, Batal, dan payload penyimpanan. Skenario E2E yang berubah juga menyesuaikan label dan kontrol UI. Status hasil uji di sini berlaku untuk Dev lokal dan tes frontend.

## 5. Alur commit dan push

Jalankan dari root repo. Branch aktif saat audit adalah `frontend`. Branch lokal dan ref lokal `origin/frontend` saat itu sama-sama menunjuk `96c186c` dan staging area kosong. Periksa ulang posisi remote sebelum memulai.

```bash
git status --short --branch
git fetch origin
git rev-list --left-right --count origin/frontend...HEAD
git diff --cached --name-status
```

Hasil `0 0` berarti remote dan branch lokal sejajar. Jika angka kiri lebih dari nol, ada commit remote yang belum ada di lokal. Tinjau dengan `git log --left-right --oneline origin/frontend...HEAD` dan selesaikan sinkronisasi sebelum push. Jika staging area berisi file, tinjau isinya sebelum menambah perubahan dari langkah berikut.

### Commit 1 — Pendaftaran dan tombol bersama

Masukkan daftar, formulir, panel detail, dukungan tautan langsung, komponen input baru, gaya tombol, dan tes yang terkait. `style.css` juga berisi perapihan format. Perbandingan aturan CSS terhadap baseline menemukan bahwa perubahan aturannya terbatas pada penambahan `.page-primary-action` beserta keadaan hover, fokus, dan nonaktif.

```bash
git add -- frontend/src/views/AdminRegistrations.vue \
  frontend/src/components/RegistrationIntakeField.vue \
  frontend/src/style.css \
  frontend/tests/admin-registrations.test.ts \
  frontend/e2e/exploratory-uat-end-to-end.spec.ts \
  frontend/e2e/ft04.spec.ts \
  frontend/e2e/staging-registration.spec.ts
git diff --cached --name-status
git diff --cached --check
```

Periksa bahwa staging berisi tujuh file di atas dan `RegistrationIntakeField.vue` bertanda `A`. Tes E2E ikut commit ini karena label dan jenis kontrol formulir berubah.

```bash
git commit -m "feat(frontend): improve admin registration list and forms"
```

### Commit 2 — Dashboard Admin

Masukkan susunan dashboard, kartu, pintasan, status kesiapan jadwal, dan perubahan judul pada tes. Tautan antrean, formulir baru, dan detail pendaftaran memakai dukungan yang sudah masuk pada commit pertama.

```bash
git add -- frontend/src/views/AdminClinicDashboard.vue frontend/e2e/ft01-staging.spec.ts
git diff --cached --name-status
git diff --cached --check
```

Periksa bahwa staging hanya berisi dua file di atas. Perapihan umum pada file lain dapat ditinjau melalui commit format tersendiri setelah perubahan di luar dua halaman ini diperiksa. Gunakan daftar file eksplisit karena working tree juga memuat perubahan frontend dari pekerjaan sebelumnya.

```bash
git commit -m "feat(frontend): simplify admin dashboard and add shortcuts"
```

### Commit 3 — Catatan untuk fullstack

```bash
git add -- docs/frontend/admin-dashboard-registration-review.md
git diff --cached --name-status
git diff --cached --check
```

Setelah memastikan staging hanya berisi laporan ini, buat commit dokumentasi.

```bash
git commit -m "docs(frontend): document dashboard and registration changes"
```

### Cek akhir dan push

```bash
git fetch origin
git rev-list --left-right --count origin/frontend...HEAD
git log --oneline origin/frontend..HEAD
git diff --stat origin/frontend...HEAD
git status --short --branch
```

Jika angka kiri `0` dan daftar log hanya berisi dua commit fitur dan satu commit laporan, jalankan `git push origin frontend`. File lokal yang masih belum masuk commit tetap terlihat di `git status`. Jika membuat PR, pilih `frontend` sebagai branch pembanding dan gunakan branch tujuan review yang disepakati tim. Tautkan dokumen ini dari deskripsi PR agar fullstack bisa melihat rincian perubahan dan bukti uji.
