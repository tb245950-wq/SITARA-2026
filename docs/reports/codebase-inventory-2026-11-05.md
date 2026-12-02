# SITARA — inventaris source untuk increment berikutnya

Tanggal: 2026-11-05  
Metode: inspeksi statis repo yang dipulihkan. Tidak ada test yang dijalankan dan tidak ada klaim bahwa layanan sedang berjalan.

## Aplikasi dan route yang ditemukan

### Frontend

Route di `frontend/src/router.ts` mencakup login, forgot/reset password, support, home dashboard, technical admin, dan development-only workspace preview. Workspace Admin, Psikolog, dan Terapis/TKA didefinisikan di `frontend/src/workspaces.ts`, yang menyatakan bahwa konfigurasi itu visual saja, bukan pemetaan role/permission canonical.

Workspace preview memuat navigasi pendaftaran, pasien/RM, layanan, janji/antrean, kehadiran, pembayaran, paket TKA, reminder, dokumen, rekap, settings, jadwal, asesmen, evaluasi, dan dokumen saya. Menu/route preview tidak membuktikan workflow bisnis atau persistence tersedia. Auth guard memulihkan sesi; technical admin guard meminta technical permission ke API.

### Backend API

Route yang ditemukan di `backend/routes/api.php` dan `backend/routes/web.php`:

- `GET /api/health` untuk health check.
- Login, forgot/reset password, current user, dan logout melalui session/Sanctum.
- Support status/conversation/messages; presence, inbox, dan reply memerlukan sesi.
- Security audit listing memerlukan `security.audit.read`.
- Technical admin: access, dashboard, roles, users, services, dan update administratif; dilindungi session dan throttling.

Daftar ini berasal dari source; belum diverifikasi dengan HTTP request pada runtime.

## Data, security boundary, dan test source

- Model yang ditemukan mencakup `User` dan komponen technical admin. Tidak terlihat model Patient, Guardian, Medical Record, Intake Submission, appointment, atau clinical workflow pada folder model yang diperiksa.
- Migration yang ditemukan berada pada area framework, auth, dan technical admin. Tidak terlihat migration domain pasien/klinis.
- Technical permissions/role admin bukan canonical clinical access matrix.
- Test source backend meliputi authentication, database integrity, development database identity, migration guard, health, infrastructure, local staff help, dan technical admin. Frontend memiliki auth, health, serta workspace tests. File ditemukan lewat inspeksi; test suite tidak dijalankan.

## Layanan Docker Compose

`docker-compose.yml` mendefinisikan lima service: `backend`, `frontend`, `postgres`, `redis`, dan `nginx`; internal network dan named volumes untuk PostgreSQL/Redis; Nginx mengikat port ke loopback. File konfigurasi tersedia, tetapi image/container tidak dapat diverifikasi aktif pada pemeriksaan ini karena akses ke Docker daemon ditolak environment.

## Capability dan batas verifikasi

| Capability | Source | Batas saat ini |
|---|---|---|
| Foundation health / Compose | Ya | Konfigurasi ada; build/start belum berhasil dijalankan. |
| Session auth dan recovery | Ya | Route/controller/frontend/test source ada; runtime belum diverifikasi. |
| Technical admin dan support | Ya | Source dan test source ada; bukan workflow klinis. |
| Dashboard / workspace navigation | Ya, sebagian preview/placeholder | UI/menu tidak membuktikan data atau workflow bisnis tersedia. |
| Patient Identity / Intake | Belum terlihat implementasi model/migration domain pada area yang diperiksa | Design draft ada; Phase 4C gate tertutup. |
| Clinical workflows, scheduling, notification, reporting | Belum terbukti dari inventory ini | Perlu requirement scope dan pemeriksaan lanjut; seluruh acceptance FR tetap NOT VERIFIED. |

## Kesimpulan

Langkah produk berikutnya tetap review/penutupan keputusan Phase 4. Source menyediakan foundation auth/admin/workspace sebagai konteks teknis, tetapi tidak menentukan matching pasien, consent, akses pasien, retention, atau schema klinis. Untuk infrastruktur, Compose file sudah tersedia; langkah berikutnya memerlukan akses Docker daemon yang sah lalu build/start dan review runtime sesuai prosedur TASK 010.
