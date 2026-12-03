# S11 — UI/UX Remediation Backlog

Tanggal: 2026-12-03  
Status: **PLANNED — backlog hasil audit source UI**  
Ruang lingkup: frontend SITARA, termasuk beranda/pendaftaran, login, area Admin, area Terapis/Psikolog, preview, area uji coba, akun, dan komponen bersama. Task ini memperbaiki kejelasan dan kegunaan UI; tidak menyetujui workflow klinis, akses data klinis, atau mengaktifkan fitur yang masih dibatasi.

## Sasaran

- Membuat tampilan konsisten dan nyaman dibaca tanpa ruang kosong/padding berlebihan.
- Membuat navigasi mudah dipahami dan tetap berfungsi di layar kecil.
- Mengganti istilah internal dengan bahasa Indonesia yang mudah dipahami pengguna.
- Memberi umpan balik yang jelas untuk proses memuat, berhasil, gagal, kosong, dan tindakan yang belum tersedia.
- Membuat form lebih mudah diisi dan mencegah kesan bahwa fitur preview atau sandbox adalah layanan operasional.

## Urutan dan daftar task

### S11-UX-01 — Perbaiki copy dan konsistensi bahasa

**Prioritas:** P0 · **Perkiraan:** S

Inventarisasi teks UI pada seluruh halaman dan komponen, lalu tetapkan glosarium singkat. Gunakan Bahasa Indonesia yang konsisten untuk staf/pasien; istilah teknis boleh muncul jika dijelaskan. Perbaiki typo campuran bahasa pada katalog formulir, judul `Clinical Operations command`, serta label campuran seperti `Exploratory UAT`, `Import`, `Sign dokumen`, `schema`, `checksum`, `assignment`, `mutasi`, dan `synthetic`.

**Kriteria selesai**

- Semua teks yang terlihat pengguna sudah ditinjau; tidak ada typo atau kalimat campuran bahasa yang tidak disengaja.
- Istilah `No. RM` dijelaskan sebagai `Nomor rekam medis` pada kemunculan pertama.
- Label status dan aksi menggunakan istilah sama di dashboard, tabel, detail, dialog, dan toast.
- Email contoh login sesuai lingkungan yang sedang dijalankan; instruksi local tidak memakai domain akun lain.
- Salinan untuk Admin/Terapis/Psikolog dapat dipahami staf nonteknis tanpa mengubah arti batas akses.

### S11-UX-02 — Bangun dasar visual: font, ukuran, jarak, dan lebar halaman

**Prioritas:** P0 · **Perkiraan:** M

Audit dan satukan tipografi serta tata letak ke token CSS bersama: font keluarga/berat, ukuran teks, tinggi baris, warna, skala jarak, radius, border, fokus, lebar konten, dan gutter halaman. Kurangi padding bertumpuk antar-layout, panel, dan kartu. Terapkan konsisten ke layar autentikasi, beranda, area kerja, tabel, form, dan dialog.

**Kriteria selesai**

- Ukuran teks isi, label, heading, bantuan, dan metadata memiliki hirarki konsisten serta terbaca pada desktop dan ponsel.
- Margin/gutter halaman dan padding komponen mengikuti skala bersama; tidak ada lapisan padding ganda yang membuat konten sempit.
- Konten panjang memiliki lebar baca yang wajar; tabel lebar memiliki pola gulir yang jelas.
- Tombol, input, kartu, dan dialog berbagi ukuran, tinggi kontrol, radius, serta jarak yang konsisten.
- Fokus keyboard terlihat jelas; warna status tidak menjadi satu-satunya pembeda.

### S11-UX-03 — Rapikan navigasi dan struktur area kerja

**Prioritas:** P0 · **Perkiraan:** M

Petakan menu berdasarkan tugas per peran. Buat sidebar/navbar responsif dengan status halaman aktif, dukungan keyboard, label yang mudah dipahami, dan pola mobile yang tidak menutupi konten. Tandai atau sembunyikan menu yang belum tersedia agar tidak tampak seperti fungsi aktif. Pastikan tautan kembali mengarah ke konteks sebelumnya/area kerja yang benar.

**Kriteria selesai**

- Pengguna dapat mengenali area kerja dan halaman aktif tanpa hanya mengandalkan warna.
- Navigasi dapat dibuka, ditutup, dan digunakan dengan keyboard serta layar sentuh.
- Pada ponsel, menu tidak memotong konten; drawer/menu tertutup setelah navigasi dan dapat ditutup dengan Escape.
- Tidak ada tautan menu yang diam-diam berujung pada halaman kosong tanpa penjelasan dan jalan kembali.
- Nama menu konsisten, ringkas, dan memakai istilah yang dipahami tiap peran.

### S11-UX-04 — Standarkan pesan status, alert, toast, dan konfirmasi

**Prioritas:** P0 · **Perkiraan:** M

Buat pola komponen bersama untuk `info`, `warning`, `success`, `error`, `loading`, `empty`, dan `unavailable`. Pesan menyebut apa yang terjadi, dampaknya, dan langkah berikutnya. Ganti dialog browser `window.confirm` untuk membuang draft dengan dialog SITARA yang aksesibel; gunakan notifikasi ringan untuk keberhasilan nonkritis dan alert tertanam untuk kesalahan yang memerlukan tindakan.

**Kriteria selesai**

- Setiap proses async punya indikator memuat dan mencegah klik ganda saat menyimpan.
- Pesan sukses/gagal diumumkan ke pembaca layar (`role=status`/`role=alert` sesuai urgensi) dan tidak hilang sebelum sempat dibaca untuk error penting.
- Pesan error memakai bahasa pengguna, tidak membocorkan stack/API detail, serta menyediakan `Coba lagi` atau jalan pemulihan yang relevan.
- Kondisi kosong membedakan `belum ada data` dari `fitur belum tersedia` dan menjelaskan langkah selanjutnya.
- Konfirmasi tindakan destruktif menjelaskan akibat dan menyediakan pilihan batal yang jelas; fokus dikembalikan setelah dialog ditutup.

### S11-UX-05 — Benahi form, validasi, dan alur pendaftaran

**Prioritas:** P0 · **Perkiraan:** M

Audit seluruh form untuk label, format, bantuan, validasi dekat field, ringkasan kesalahan, persistensi draft, serta status submit. Khusus pendaftaran publik: jelaskan dari awal jika submit/lampiran belum aktif di lingkungan tersebut. Jangan tampilkan unggah berkas yang tidak dapat diproses. Tambahkan penjelasan privasi dan tujuan pengumpulan data sebelum meminta informasi sensitif, setelah kebijakan pemilik produk disetujui.

**Kriteria selesai**

- Tidak ada alur yang mengundang pengguna mengisi form lalu baru memberi tahu pengiriman tidak tersedia.
- Validasi memberi tahu field yang perlu diperbaiki, mempertahankan isian yang valid, dan memindahkan fokus ke kesalahan pertama.
- Required/opsional, format, batas ukuran/jenis berkas, dan konsekuensi submit ditulis dekat kontrol terkait.
- Draft dan peringatan meninggalkan halaman konsisten; dialog konfirmasi menjelaskan apakah isian disimpan atau dibuang.
- Isi dan kebijakan privasi yang ditampilkan telah ditinjau pemilik produk; task ini tidak mengarang periode retensi atau janji kebijakan.

### S11-UX-06 — Bedakan preview, area uji coba, dan fitur operasional

**Prioritas:** P0 · **Perkiraan:** S

Satukan banner dan label untuk preview/area uji coba. Jelaskan secara ringkas apakah data contoh, apakah perubahan disimpan, dan apakah tindakan berdampak di luar lingkungan lokal. Tinjau kartu/menu yang menampilkan angka kosong, data aktual, atau status koneksi agar tidak menyiratkan kemampuan yang belum ada.

**Kriteria selesai**

- Setiap halaman nonoperasional menampilkan status yang mudah terlihat sebelum pengguna mengisi atau mengubah data.
- Tidak ada angka atau label yang tampak sebagai data produksi jika bersumber dari data demo.
- Tombol yang tidak berfungsi dihilangkan atau dinonaktifkan dengan alasan yang terlihat dan dapat dibaca screen reader.
- Aksi preview menjelaskan batas penyimpanan dan penghapusan nilai sementara.
- Fitur klinis tetap mengikuti keputusan role, akses, dan persetujuan yang sudah berlaku; UI tidak membuka akses baru.

### S11-UX-07 — Audit aksesibilitas dan responsivitas seluruh halaman

**Prioritas:** P1 · **Perkiraan:** M

Uji halaman dan komponen umum pada lebar ponsel/tablet/desktop, keyboard saja, pembaca layar, pembesaran 200%, dan kontras. Periksa heading, landmark, nama kontrol, dialog, tabel, tab, status dinamis, target sentuh, dan overflow.

**Kriteria selesai**

- Tidak ada scroll horizontal halaman pada viewport ponsel; tabel yang perlu digulir memberi petunjuk dan tetap dapat dioperasikan.
- Urutan fokus mengikuti urutan visual dan semua aksi dapat dilakukan dengan keyboard.
- Tab mengikuti pola keyboard yang benar atau menggunakan kontrol navigasi biasa tanpa semantik tab yang keliru.
- Dialog mengunci/mengembalikan fokus dengan benar; Escape menutup dialog non-destructive.
- Label, error, instruksi, dan perubahan status diumumkan dengan benar oleh screen reader.
- Kontras teks/kontrol dan area target memenuhi standar aksesibilitas yang dipilih proyek; hasil uji dicatat.

### S11-UX-08 — Verifikasi visual dan alur per peran

**Prioritas:** P1 · **Perkiraan:** M

Setelah task P0 selesai, lakukan walkthrough browser untuk Admin Klinik, Terapis, Psikolog, dan pengunjung publik. Gunakan data sintetis. Catat screenshot/viewport, isu yang ditemukan, dan hasil perbaikannya.

**Kriteria selesai**

- Alur login, keluar, pendaftaran, pencarian/filter, detail, error/retry, empty state, dan area preview diperiksa pada ukuran desktop dan ponsel.
- Tidak ada clipping, overlap, modal keluar layar, tombol tanpa respons, atau label yang tertutup.
- Perubahan visual konsisten antarperan dan tidak menimbulkan perbedaan izin.
- Hasil uji manual serta temuan yang belum selesai ditautkan pada laporan task.

## Dependensi dan batas

- S11-UX-01 sampai S11-UX-06 dapat dikerjakan paralel setelah pemilik produk menyetujui glosarium dan keputusan teks privasi.
- S11-UX-07 dan S11-UX-08 dilakukan setelah perbaikan terkait tersedia di branch yang sama.
- Perubahan aturan klinis, RBAC, API, kebijakan privasi/retensi, dan workflow bisnis tidak termasuk task UI/UX ini; buat task terpisah dengan persetujuan yang sesuai.
- Task ini adalah backlog lokal di repo. Belum ada issue eksternal yang dibuat dan belum ada implementasi UI yang diubah.
