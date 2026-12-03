# DEV-04 — Verifikasi pendaftaran anak dan dewasa

**2 Desember 2026 · LULUS untuk konfigurasi dev dan lab UAT sintetis.** Chromium menguji formulir publik, antrean Admin Klinik, validasi, pengiriman ulang, dan batas akses.

## Development

- Formulir publik anak dan dewasa bisa ditelusuri sampai langkah review. Kolom wajib kosong mencegah pengguna maju. Tombol kirim dinonaktifkan pada dev biasa sesuai konfigurasi aplikasi.
- API yang dipakai Admin Klinik menerima input sintetis `FORM-001` dan `FORM-002` dengan HTTP 201. Kedua record verifikasi tersedia di antrean UI, dapat dibuka, dan berstatus `PENDING_VERIFICATION` (registrasi 7 dan 10 pada run final).
- Field di luar kontrak ditolak dengan HTTP 422. Pengiriman ulang dengan payload dan idempotency key yang sama mengembalikan HTTP 200 dan ID awal. Payload berbeda dengan key yang sama ditolak dengan HTTP 409.
- Tombol **Buat pasien baru** tetap nonaktif. Endpoint konfirmasi mengembalikan HTTP 503 ketika gate tertutup. Kueri dev mengonfirmasi nol pasien dan nol nomor RM.
- Terapis dan Psikolog memperoleh HTTP 403 saat membaca atau membuat pendaftaran melalui API dev. Uji ini memakai akun sintetis DEV-03.

## Lab UAT sintetis

Stack `compose.exploratory-uat.yaml` berjalan di loopback `http://127.0.0.1:18088` dengan database disposable terpisah. Dua formulir publik dikirim dari browser dan dibuka oleh Admin Klinik dari antrean yang sama. Keduanya berstatus `PENDING_VERIFICATION` dan tidak menerbitkan nomor RM resmi (registrasi 2 dan 5 pada run final).

Setiap pengiriman awal mengembalikan HTTP 201. Pengiriman ulang dengan key dan payload yang sama juga mengembalikan HTTP 201 sesuai kontrak endpoint UAT, dengan ID yang sama dan satu baris hasil pencarian. Payload berbeda dengan key sama ditolak dengan HTTP 409. Payload tanpa data wajib ditolak dengan HTTP 422.

## Catatan pelaksanaan

Pemeriksaan browser awal disesuaikan dengan label tombol aktual sebelum dan sesudah pengiriman. Pengujian dev sempat menerima HTTP 429 setelah beberapa permintaan berdekatan dan dilanjutkan setelah jeda `Retry-After`. Data percobaan tetap berupa fixture sintetis pada environment masing-masing. Staging dan production tidak menerima perubahan.

Hasil ini memverifikasi pengiriman publik dalam lab sintetis dan jalur administratif dalam dev biasa. Aktivasi pendaftaran publik untuk penggunaan nyata dan penerbitan RM tetap mengikuti keputusan yang berlaku. [Backlog dev ke staging](../tasks/DEV-TO-STAGING.md)
